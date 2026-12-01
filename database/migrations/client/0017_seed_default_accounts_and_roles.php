<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SYSTEM_ACCOUNTS = [
        ['1', 'نقدی کھاتہ', 'Cash Account', 'Cash', 'cash'],
        ['2', 'Firm Account', 'Firm Account', 'Income', 'commission'],
        ['3', 'لگانہ کھاتہ', 'Lagana Account', 'Income', 'lagana'],
        ['4', 'ڈیفرنس کھاتہ', 'Difference Account', 'Expense', 'difference'],
        ['5', 'مزدوری کھاتہ', 'Labour Account', 'Expense', 'mazdoori'],
        ['6', 'مارکیٹ فیس', 'Market Fee Account', 'Expense', 'market'],
        ['7', 'منشیانہ', 'Munshiana Account', 'Expense', 'munshiana'],
        ['8', 'خرچہ کھاتہ', 'General Expense Account', 'Expense', 'kharch'],
        ['9', 'کرایہ کھاتہ', 'Rent Account', 'Expense', 'karaya'],
        ['10', 'لوکل کرایہ', 'Local Rent Account', 'Expense', 'local_karaya'],
        ['11', 'زکوٰۃ مدرسہ', 'Zakat Madrasa Account', 'Expense', 'zakat'],
        ['12', '', null, 'Expense', 'store_rent'],
    ];

    private const CHARGE_HEADS = [
        ['کمیشن', 'Commission', 'percent', 2, true, 1],
        ['کرایہ', 'Karaya', 'per_nag', 9, false, 2],
        ['خرچہ', 'Kharch', 'per_nag', 8, false, 3],
        ['مزدوری', 'Mazdoori', 'per_nag', 5, false, 4],
        ['مارکیٹ', 'Market Fee', 'per_nag', 6, false, 5],
        ['منشیانہ', 'Munshiana', 'per_nag', 7, false, 6],
        ['سٹور کرایہ', 'Store Rent', 'manual', 12, false, 7],
        ['نقدی بل', 'Cash Payment', 'manual', 1, false, 8],
    ];

    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $accountTypeIds = $database->table('account_types')->pluck('id', 'name_en');
        $settings = $database->table('settings')->pluck('value', 'key');
        $accountIds = [];

        foreach (self::SYSTEM_ACCOUNTS as [$code, $nameUr, $nameEn, $typeName, $roleKey]) {
            if (! isset($accountTypeIds[$typeName])) {
                throw new RuntimeException("Required account type is missing: {$typeName}");
            }

            $account = $database->table('accounts')->where('code', $code)->first(['id', 'account_type_id']);
            if ($account !== null && (int) $account->account_type_id !== (int) $accountTypeIds[$typeName]) {
                throw new RuntimeException("Reserved system account code {$code} is already used by another account type.");
            }

            if ($account === null) {
                $accountId = $database->table('accounts')->insertGetId([
                    'code' => $code,
                    'account_type_id' => $accountTypeIds[$typeName],
                    'name_ur' => match ($roleKey) {
                        'commission' => $settings['firm_name'] ?? $nameUr,
                        'store_rent' => trim((string) ($settings['shop_name'] ?? '')),
                        default => $nameUr,
                    },
                    'name_en' => $roleKey === 'store_rent'
                        ? ($settings['shop_name'] ?? null)
                        : $nameEn,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $accountId = (int) $account->id;
            }

            $accountIds[$roleKey] = (int) $accountId;
        }

        foreach ($accountIds as $roleKey => $accountId) {
            $database->table('account_roles')->updateOrInsert(
                ['role_key' => $roleKey],
                ['account_id' => $accountId, 'created_at' => now(), 'updated_at' => now()],
            );
        }

        foreach (self::CHARGE_HEADS as [$nameUr, $nameEn, $calcType, $accountCode, $isSystem, $sortOrder]) {
            $accountId = $database->table('accounts')->where('code', (string) $accountCode)->value('id');
            $head = $database->table('charge_heads')->where('name_en', $nameEn)->first(['id']);

            if ($head === null) {
                $database->table('charge_heads')->insert([
                    'name_ur' => $nameUr,
                    'name_en' => $nameEn,
                    'calc_type' => $calcType,
                    'account_id' => $accountId,
                    'is_system' => $isSystem,
                    'is_hidden' => false,
                    'sort_order' => $sortOrder,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $database->table('charge_heads')->where('id', $head->id)->update([
                    'account_id' => $accountId,
                    'updated_at' => now(),
                ]);
            }
        }

        $database->table('doc_sequences')->insertOrIgnore([
            'doc_type' => 'account:user',
            'prefix' => '',
            'current_number' => 100,
            'reset_policy' => 'never',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        throw new LogicException('Default accounts and account roles may have ledger history and cannot be rolled back safely.');
    }
};
