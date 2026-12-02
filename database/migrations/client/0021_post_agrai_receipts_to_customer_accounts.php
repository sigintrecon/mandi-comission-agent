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

        if ($cashAccountId === null) {
            throw new RuntimeException('The Cash account role is required to repair Agrai ledger entries.');
        }

        $vouchers = $database->table('vouchers')
            ->where('voucher_type', 'agrai')
            ->whereNotNull('account_id')
            ->get(['id', 'account_id']);

        foreach ($vouchers as $voucher) {
            $transactionIds = $database->table('ledger_txns')
                ->whereIn('source_type', ['voucher', 'voucher_reversed', 'voucher_reversal'])
                ->where('source_id', $voucher->id)
                ->pluck('id');

            if ($transactionIds->isEmpty()) {
                continue;
            }

            $database->table('ledger_entries')
                ->whereIn('ledger_txn_id', $transactionIds)
                ->where('account_id', '!=', $cashAccountId)
                ->update([
                    'account_id' => $voucher->account_id,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        throw new LogicException('Agrai receipts now reduce customer balances and cannot be safely rolled back.');
    }
};
