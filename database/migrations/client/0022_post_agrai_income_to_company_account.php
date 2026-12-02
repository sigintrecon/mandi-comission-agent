<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $companyAccountId = $database->table('account_roles')
            ->where('role_key', 'commission')
            ->value('account_id');

        if ($companyAccountId === null) {
            throw new RuntimeException('The Company Income account role is required to repair Agrai ledger entries.');
        }

        $agraiVoucherIds = $database->table('vouchers')
            ->where('voucher_type', 'agrai')
            ->pluck('id');

        if ($agraiVoucherIds->isEmpty()) {
            return;
        }

        $transactionIds = $database->table('ledger_txns')
            ->whereIn('source_type', ['voucher', 'voucher_reversed', 'voucher_reversal'])
            ->whereIn('source_id', $agraiVoucherIds)
            ->pluck('id');

        if ($transactionIds->isEmpty()) {
            return;
        }

        $cashAccountId = $database->table('account_roles')
            ->where('role_key', 'cash')
            ->value('account_id');

        if ($cashAccountId === null) {
            throw new RuntimeException('The Cash account role is required to repair Agrai ledger entries.');
        }

        $database->table('ledger_entries')
            ->whereIn('ledger_txn_id', $transactionIds)
            ->whereNotIn('account_id', [$cashAccountId, $companyAccountId])
            ->update([
                'account_id' => $companyAccountId,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        throw new LogicException('Agrai receipts now post to the Company Income account and cannot be safely rolled back.');
    }
};
