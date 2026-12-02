<?php

use Illuminate\Database\Connection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $now = now();
        $settings = $database->table('settings')->pluck('value', 'key');
        $firmName = trim((string) ($settings['firm_name'] ?? '')) ?: 'کمپنی کھاتہ';
        $shopName = trim((string) ($settings['shop_name'] ?? '')) ?: 'دکان کھاتہ';
        $storeAccountName = $shopName === $firmName ? 'سٹور کھاتہ' : $shopName;

        $database->table('account_types')->insertOrIgnore([
            [
                'name_en' => 'Income',
                'name_ur' => 'آمدنی',
                'normal_balance' => 'jama',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name_en' => 'Store Khata',
                'name_ur' => 'سٹور کھاتہ',
                'normal_balance' => 'banam',
                'is_system' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
        $database->table('account_types')->where('name_en', 'Income')->update([
            'name_ur' => 'آمدنی',
            'normal_balance' => 'jama',
            'is_system' => true,
            'updated_at' => $now,
        ]);
        $database->table('account_types')->where('name_en', 'Store Khata')->update([
            'name_ur' => 'سٹور کھاتہ',
            'normal_balance' => 'banam',
            'is_system' => false,
            'updated_at' => $now,
        ]);

        $accountTypeIds = $database->table('account_types')->pluck('id', 'name_en');
        $companyAccountId = $this->ensureAccount(
            $database,
            '12',
            $accountTypeIds['Income'],
            $firmName,
            'Company Account',
            $now,
        );
        $storeAccountId = $this->ensureAccount(
            $database,
            '13',
            $accountTypeIds['Store Khata'],
            $storeAccountName,
            'Store Account',
            $now,
        );

        foreach ([
            'commission' => $companyAccountId,
            'lagana' => $companyAccountId,
            'store_rent' => $storeAccountId,
        ] as $roleKey => $accountId) {
            $database->table('account_roles')->updateOrInsert(
                ['role_key' => $roleKey],
                ['account_id' => $accountId, 'created_at' => $now, 'updated_at' => $now],
            );
        }

        $database->table('charge_heads')
            ->where('name_en', 'Commission')
            ->update(['account_id' => $companyAccountId, 'updated_at' => $now]);
        $database->table('charge_heads')
            ->where('name_en', 'Store Rent')
            ->update(['account_id' => $storeAccountId, 'updated_at' => $now]);

        $oldIncomeAccountIds = $database->table('accounts')
            ->whereIn('code', ['2', '3'])
            ->pluck('id');
        if ($oldIncomeAccountIds->isNotEmpty()) {
            $database->table('ledger_entries')
                ->whereIn('account_id', $oldIncomeAccountIds)
                ->update(['account_id' => $companyAccountId, 'updated_at' => $now]);
            $database->table('vouchers')
                ->whereIn('account_id', $oldIncomeAccountIds)
                ->update(['account_id' => $companyAccountId, 'updated_at' => $now]);
            if (Schema::connection('client_provisioning')->hasTable('voucher_lines')) {
                $database->table('voucher_lines')
                    ->whereIn('account_id', $oldIncomeAccountIds)
                    ->update(['account_id' => $companyAccountId, 'updated_at' => $now]);
            }
            if (Schema::connection('client_provisioning')->hasColumn('accounts', 'marfat_account_id')) {
                $database->table('accounts')
                    ->whereIn('marfat_account_id', $oldIncomeAccountIds)
                    ->update(['marfat_account_id' => $companyAccountId, 'updated_at' => $now]);
            }
            if (Schema::connection('client_provisioning')->hasColumn('vouchers', 'marfat_account_id')) {
                $database->table('vouchers')
                    ->whereIn('marfat_account_id', $oldIncomeAccountIds)
                    ->update(['marfat_account_id' => $companyAccountId, 'updated_at' => $now]);
            }

            $database->table('accounts')
                ->whereIn('id', $oldIncomeAccountIds)
                ->update([
                    'name_ur' => 'کمپنی میں ضم شدہ',
                    'name_en' => 'Merged into Company Account',
                    'is_active' => false,
                    'updated_at' => $now,
                ]);
        }

        $cashAccountId = $database->table('account_roles')
            ->where('role_key', 'cash')
            ->value('account_id');
        $agraiVoucherIds = $database->table('vouchers')
            ->where('voucher_type', 'agrai')
            ->pluck('id');

        if ($agraiVoucherIds->isNotEmpty()) {
            $agraiTransactionIds = $database->table('ledger_txns')
                ->whereIn('source_type', ['voucher', 'voucher_reversed', 'voucher_reversal'])
                ->whereIn('source_id', $agraiVoucherIds)
                ->pluck('id');

            if ($agraiTransactionIds->isNotEmpty()) {
                $database->table('ledger_entries')
                    ->whereIn('ledger_txn_id', $agraiTransactionIds)
                    ->when($cashAccountId !== null, fn ($query) => $query->where('account_id', '!=', $cashAccountId))
                    ->update(['account_id' => $companyAccountId, 'updated_at' => $now]);
            }
        }
    }

    /**
     * Ensure reserved account codes are assigned to their single canonical account.
     */
    private function ensureAccount(
        Connection $database,
        string $code,
        int $accountTypeId,
        string $nameUr,
        string $nameEn,
        Carbon $now,
    ): int {
        $account = $database->table('accounts')->where('code', $code)->first(['id']);

        if ($account === null) {
            return (int) $database->table('accounts')->insertGetId([
                'code' => $code,
                'account_type_id' => $accountTypeId,
                'name_ur' => $nameUr,
                'name_en' => $nameEn,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $database->table('accounts')->where('id', $account->id)->update([
            'account_type_id' => $accountTypeId,
            'name_ur' => $nameUr,
            'name_en' => $nameEn,
            'is_active' => true,
            'updated_at' => $now,
        ]);

        return (int) $account->id;
    }

    public function down(): void
    {
        throw new LogicException('Company and store ledger entries have been unified and cannot be safely rolled back.');
    }
};
