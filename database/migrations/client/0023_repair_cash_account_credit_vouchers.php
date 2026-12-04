<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $cashAccountId = $database->table('account_roles')
            ->where('role_key', 'cash')
            ->value('account_id');
        $companyAccountId = $database->table('account_roles')
            ->where('role_key', 'commission')
            ->value('account_id');

        if ($cashAccountId === null || $companyAccountId === null) {
            throw new RuntimeException('Cash and Company Income account roles are required to repair cash credit vouchers.');
        }

        if ((int) $cashAccountId === (int) $companyAccountId) {
            throw new RuntimeException('Cash and Company Income must be separate accounts to repair cash credit vouchers.');
        }

        $malformedTransactions = $database->table('vouchers as v')
            ->join('ledger_txns as t', function ($join): void {
                $join->on('t.source_id', '=', 'v.id')
                    ->where('t.source_type', '=', 'voucher');
            })
            ->join('ledger_entries as debit_entry', function ($join) use ($cashAccountId): void {
                $join->on('debit_entry.ledger_txn_id', '=', 't.id')
                    ->where('debit_entry.account_id', '=', $cashAccountId)
                    ->where('debit_entry.debit', '>', 0)
                    ->where('debit_entry.credit', '=', 0);
            })
            ->join('ledger_entries as credit_entry', function ($join) use ($cashAccountId): void {
                $join->on('credit_entry.ledger_txn_id', '=', 't.id')
                    ->where('credit_entry.account_id', '=', $cashAccountId)
                    ->where('credit_entry.credit', '>', 0)
                    ->where('credit_entry.debit', '=', 0);
            })
            ->where('v.voucher_type', 'credit')
            ->where('v.status', 'posted')
            ->where('v.account_id', $cashAccountId)
            ->whereColumn('debit_entry.debit', 'v.amount')
            ->whereColumn('credit_entry.credit', 'v.amount')
            ->get([
                't.id as transaction_id',
                'debit_entry.id as debit_entry_id',
                'credit_entry.id as credit_entry_id',
                'v.amount',
            ]);

        foreach ($malformedTransactions as $transaction) {
            $entries = $database->table('ledger_entries')
                ->where('ledger_txn_id', $transaction->transaction_id)
                ->get(['id', 'account_id', 'debit', 'credit']);

            if ($entries->count() !== 2) {
                continue;
            }

            $debitEntry = $entries->firstWhere('id', $transaction->debit_entry_id);
            $creditEntry = $entries->firstWhere('id', $transaction->credit_entry_id);

            if ($debitEntry === null || $creditEntry === null
                || (int) $debitEntry->account_id !== (int) $cashAccountId
                || (int) $creditEntry->account_id !== (int) $cashAccountId
                || (float) $debitEntry->debit !== (float) $transaction->amount
                || (float) $creditEntry->credit !== (float) $transaction->amount) {
                continue;
            }

            $database->table('ledger_entries')
                ->where('id', $creditEntry->id)
                ->update([
                    'account_id' => $companyAccountId,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        throw new LogicException('Cash account credit voucher repairs cannot be safely rolled back.');
    }
};
