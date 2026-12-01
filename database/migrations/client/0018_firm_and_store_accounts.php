<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // This migration reads firm/store name from settings table
        // The provisioner must insert 'firm_name' and 'shop_name' into settings
        // before running this migration (or after — idempotent)

        $db = DB::connection('client_provisioning');

        $firmName = $db->table('settings')->where('key', 'firm_name')->value('value') ?? 'کمپنی کھاتہ';
        $shopName = $db->table('settings')->where('key', 'shop_name')->value('value') ?? 'دکان کھاتہ';

        $incomeTypeId = $db->table('account_types')->where('name_en', 'Income')->value('id');
        $expenseTypeId = $db->table('account_types')->where('name_en', 'Expense')->value('id');

        // Firm account (code 12) — Commission destination
        if (! $db->table('accounts')->where('code', '12')->exists()) {
            $firmId = $db->table('accounts')->insertGetId([
                'code' => '12',
                'account_type_id' => $incomeTypeId,
                'name_ur' => $firmName,
                'name_en' => 'Firm Account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Set firm account as commission role (overrides code=2 set in 0016)
            if ($db->table('account_roles')->where('role_key', 'commission')->exists()) {
                $db->table('account_roles')->where('role_key', 'commission')
                    ->update(['account_id' => $firmId, 'updated_at' => now()]);
            } else {
                $db->table('account_roles')->insert([
                    'role_key' => 'commission',
                    'account_id' => $firmId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Update Commission charge_head to firm account
            $db->table('charge_heads')
                ->where('name_en', 'Commission')
                ->update(['account_id' => $firmId, 'updated_at' => now()]);
        }

        // Store account (code 13) — Shop Expense destination
        if (! $db->table('accounts')->where('code', '13')->exists()) {
            $storeId = $db->table('accounts')->insertGetId([
                'code' => '13',
                'account_type_id' => $expenseTypeId,
                'name_ur' => $shopName,
                'name_en' => 'Store Account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Update Store Rent charge_head to store account
            $db->table('charge_heads')
                ->where('name_en', 'Store Rent')
                ->update(['account_id' => $storeId, 'updated_at' => now()]);

            if (! $db->table('account_roles')->where('role_key', 'store_rent')->exists()) {
                $db->table('account_roles')->insert([
                    'role_key' => 'store_rent',
                    'account_id' => $storeId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Do not delete — data safety
    }
};
