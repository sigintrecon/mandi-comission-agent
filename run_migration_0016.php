<?php

use App\Models\Client;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$clientDatabase = env('CLIENT_MIGRATION_DB', '');
if ($clientDatabase === '') {
    fwrite(STDERR, "[ERROR] Set CLIENT_MIGRATION_DB in .env to the target tenant database.\n");
    exit(1);
}

$client = Client::query()
    ->where('database_name', $clientDatabase)
    ->first();
if ($client === null) {
    fwrite(STDERR, "[ERROR] No registered client uses the configured tenant database.\n");
    exit(1);
}

$baseConnection = config('database.default');
$connectionConfig = config("database.connections.{$baseConnection}");
config([
    'database.connections.client_provisioning' => array_merge($connectionConfig, [
        'database' => $clientDatabase,
    ]),
]);

DB::purge('client_provisioning');
DB::connection('client_provisioning')->statement('SELECT 1');
DB::connection('client_provisioning')->table('settings')->updateOrInsert(
    ['key' => 'firm_name'],
    ['value' => $client->name, 'created_at' => now(), 'updated_at' => now()],
);
if ($client->shop_name !== null && trim($client->shop_name) !== '') {
    DB::connection('client_provisioning')->table('settings')->updateOrInsert(
        ['key' => 'shop_name'],
        ['value' => trim($client->shop_name), 'created_at' => now(), 'updated_at' => now()],
    );
}

foreach ([
    '0016_create_customer_bill_sales_tables.php',
    '0017_seed_default_accounts_and_roles.php',
    '0018_backfill_store_account_name.php',
] as $migrationFile) {
    $migration = require database_path('migrations/client/'.$migrationFile);
    $migration->up();
    fwrite(STDOUT, "[OK] Ran {$migrationFile} on {$clientDatabase}\n");
}
