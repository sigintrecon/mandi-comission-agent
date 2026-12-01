<?php

use App\Models\Client;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$clients = Client::withTrashed()
    ->whereNotNull('database_name')
    ->where('database_name', '!=', '')
    ->get(['id', 'database_name']);

if ($clients->isEmpty()) {
    fwrite(STDOUT, "[INFO] No registered client databases found.\n");
    exit(0);
}

$baseConnection = config('database.default');
$connectionConfig = config("database.connections.{$baseConnection}");

if (! is_array($connectionConfig)) {
    fwrite(STDERR, "[ERROR] The application database connection is not configured.\n");
    exit(1);
}

$migration = require database_path('migrations/client/2026_11_30_154100_add_marfat_account_id_to_accounts_table.php');
$processedDatabases = [];

foreach ($clients as $client) {
    $databaseName = $client->database_name;

    if (isset($processedDatabases[$databaseName])) {
        continue;
    }

    $processedDatabases[$databaseName] = true;
    config([
        'database.connections.client_provisioning' => array_merge($connectionConfig, [
            'database' => $databaseName,
        ]),
    ]);
    DB::purge('client_provisioning');

    $database = DB::connection('client_provisioning');

    try {
        $database->statement('SELECT 1');
    } catch (QueryException $exception) {
        if ((int) ($exception->errorInfo[1] ?? 0) !== 1049) {
            throw $exception;
        }

        fwrite(STDOUT, "[SKIP] {$databaseName}: tenant database not found.\n");

        continue;
    }

    if (! Schema::connection('client_provisioning')->hasTable('accounts')) {
        fwrite(STDOUT, "[SKIP] {$databaseName}: accounts table not found.\n");

        continue;
    }

    $migration->up();
    fwrite(STDOUT, "[OK] {$databaseName}: added accounts.marfat_account_id when missing.\n");
}

DB::purge('client_provisioning');
