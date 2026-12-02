<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $db = DB::connection('client_provisioning');

        $firmName = trim((string) $db->table('settings')->where('key', 'firm_name')->value('value')) ?: 'کمپنی کھاتہ';
        $shopName = trim((string) $db->table('settings')->where('key', 'shop_name')->value('value')) ?: 'دکان کھاتہ';
        $storeAccountName = $shopName === $firmName ? 'سٹور کھاتہ' : $shopName;

        $incomeTypeId = $db->table('account_types')->where('name_en', 'Income')->value('id');
        $db->table('account_types')->insertOrIgnore([
            'name_en' => 'Store Khata',
            'name_ur' => 'سٹور کھاتہ',
            'normal_balance' => 'banam',
            'is_system' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $storeTypeId = $db->table('account_types')->where('name_en', 'Store Khata')->value('id');

        // Firm account (code 12) — Commission destination
        $firmId = $db->table('accounts')->where('code', '12')->value('id');
        if ($firmId === null) {
            $firmId = $db->table('accounts')->insertGetId([
                'code' => '12',
                'account_type_id' => $incomeTypeId,
                'name_ur' => $firmName,
                'name_en' => 'Company Account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $db->table('accounts')->where('id', $firmId)->update([
                'account_type_id' => $incomeTypeId,
                'name_ur' => $firmName,
                'name_en' => 'Company Account',
                'is_active' => true,
                'updated_at' => now(),
            ]);
        }
        $db->table('account_roles')->updateOrInsert(
            ['role_key' => 'commission'],
            ['account_id' => $firmId, 'created_at' => now(), 'updated_at' => now()],
        );
        $db->table('charge_heads')
            ->where('name_en', 'Commission')
            ->update(['account_id' => $firmId, 'updated_at' => now()]);

        // Store account (code 13) — Store Khata destination
        $storeId = $db->table('accounts')->where('code', '13')->value('id');
        if ($storeId === null) {
            $storeId = $db->table('accounts')->insertGetId([
                'code' => '13',
                'account_type_id' => $storeTypeId,
                'name_ur' => $storeAccountName,
                'name_en' => 'Store Account',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $db->table('accounts')->where('id', $storeId)->update([
                'account_type_id' => $storeTypeId,
                'name_ur' => $storeAccountName,
                'name_en' => 'Store Account',
                'is_active' => true,
                'updated_at' => now(),
            ]);
        }
        $db->table('account_roles')->updateOrInsert(
            ['role_key' => 'store_rent'],
            ['account_id' => $storeId, 'created_at' => now(), 'updated_at' => now()],
        );
        $db->table('charge_heads')
            ->where('name_en', 'Store Rent')
            ->update(['account_id' => $storeId, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Do not delete — data safety
    }
};
