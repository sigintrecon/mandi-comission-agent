<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $shopName = trim((string) $database->table('settings')->where('key', 'shop_name')->value('value'));
        $accountId = $database->table('account_roles')
            ->where('role_key', 'store_rent')
            ->value('account_id');

        if ($accountId === null) {
            $accountId = $database->table('accounts')->where('code', '12')->value('id');
        }

        if ($accountId === null) {
            throw new RuntimeException('The Store Rent account was not provisioned.');
        }

        $account = $database->table('accounts')->where('id', $accountId)->first(['name_ur', 'name_en']);

        if ($shopName !== '') {
            $database->table('accounts')->where('id', $accountId)->update([
                'name_ur' => $shopName,
                'name_en' => $shopName,
                'updated_at' => now(),
            ]);

            return;
        }

        if ($account->name_ur === 'Store Account' && $account->name_en === 'Store Account') {
            $database->table('accounts')->where('id', $accountId)->update([
                'name_ur' => '',
                'name_en' => null,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        throw new LogicException('The Store Name backfill cannot be rolled back without the original name.');
    }
};
