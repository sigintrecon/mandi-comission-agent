<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // System accounts: code 1-20 reserved
    // User accounts start from 100 (enforced in AccountController)
    private const SYSTEM_ACCOUNTS = [
        // code, name_ur, name_en, type_name_en
        ['1',  'نقدی کھاتہ',    'Cash Account',       'Cash'],
        ['2',  'کمیشن کھاتہ',   'Commission Account', 'Income'],
        ['3',  'لگانہ کھاتہ',   'Lagana Account',     'Income'],
        ['4',  'ڈیفرنس کھاتہ',  'Difference Account', 'Expense'],
        ['5',  'مزدوری کھاتہ',  'Labour Account',     'Expense'],
        ['6',  'مارکیٹ فیس',    'Market Fee Account', 'Expense'],
        ['7',  'منشیانہ',       'Munshiana Account',  'Expense'],
        ['8',  'خرچہ کھاتہ',    'Expense Account',    'Expense'],
        ['9',  'کرایہ کھاتہ',   'Rent Account',       'Expense'],
        ['10', 'لوکل کرایہ',    'Local Rent Account', 'Expense'],
        ['11', 'زکوٰۃ مدرسہ',   'Zakat Madrasa',      'Expense'],
        // codes 12-20 reserved for firm + store (set dynamically)
    ];

    private const ROLE_MAP = [
        // role_key => code
        'cash' => '1',
        'lagana' => '3',
        'difference' => '4',
        'mazdoori' => '5',
        'market' => '6',
        'munshiana' => '7',
        'kharch' => '8',
        'karaya' => '9',
        'local_karaya' => '10',
        'zakat' => '11',
        'commission' => '2',  // Will be overridden to firm account after firm is created
    ];

    public function up(): void
    {
        $db = DB::connection('client_provisioning');

        // --- 1. Get account type IDs ---
        $typeIds = $db->table('account_types')
            ->whereIn('name_en', ['Cash', 'Income', 'Expense', 'Party', 'Customer'])
            ->pluck('id', 'name_en');

        // --- 2. Insert system accounts (idempotent) ---
        foreach (self::SYSTEM_ACCOUNTS as [$code, $nameUr, $nameEn, $typeName]) {
            if ($db->table('accounts')->where('code', $code)->exists()) {
                continue;
            }
            $db->table('accounts')->insert([
                'code' => $code,
                'account_type_id' => $typeIds[$typeName] ?? $typeIds['Expense'],
                'name_ur' => $nameUr,
                'name_en' => $nameEn,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // --- 3. Seed account_roles (idempotent) ---
        foreach (self::ROLE_MAP as $roleKey => $code) {
            $accountId = $db->table('accounts')->where('code', $code)->value('id');
            if (! $accountId) {
                continue;
            }
            if ($db->table('account_roles')->where('role_key', $roleKey)->exists()) {
                continue;
            }
            $db->table('account_roles')->insert([
                'role_key' => $roleKey,
                'account_id' => $accountId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // --- 4. Fix charge_heads to point to correct accounts (not Cash placeholder) ---
        $chargeAccountMap = [
            'Commission' => '2',  // Commission Account (will be replaced by firm account via provisioner)
            'Karaya' => '9',  // Rent
            'Kharch' => '8',  // Expense
            'Mazdoori' => '5',  // Labour
            'Market Fee' => '6',  // Market Fee
            'Munshiana' => '7',  // Munshiana
            'Store Rent' => '8',  // General Expense (store-specific account created later)
            'Cash Payment' => '1',  // Cash
        ];

        foreach ($chargeAccountMap as $nameEn => $code) {
            $accountId = $db->table('accounts')->where('code', $code)->value('id');
            if (! $accountId) {
                continue;
            }
            $db->table('charge_heads')
                ->where('name_en', $nameEn)
                ->update(['account_id' => $accountId, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Do not delete accounts or roles in down() — data safety
    }
};
