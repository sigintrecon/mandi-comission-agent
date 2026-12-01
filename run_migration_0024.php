<?php

use App\Models\Client;
use App\Services\BillLedgerPoster;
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

$connectionConfig = config('database.connections.'.config('database.default'));
if (! is_array($connectionConfig)) {
    fwrite(STDERR, "[ERROR] The application database connection is not configured.\n");
    exit(1);
}

$ledgerPoster = app(BillLedgerPoster::class);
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

    $schema = Schema::connection('client_provisioning');
    if (! $schema->hasTable('bills') || ! $schema->hasTable('bill_lines')) {
        fwrite(STDOUT, "[SKIP] {$databaseName}: Sale Maal tables not found.\n");

        continue;
    }
    if (! $schema->hasColumn('bill_charges', 'allocation_type')
        || ! $schema->hasColumn('bill_charges', 'customer_account_id')) {
        throw new RuntimeException("{$databaseName}: run run_migration_0023.php before posting pending bills.");
    }

    $postedCount = 0;
    $pendingBillIds = $database->table('bills')
        ->where('bill_type', 1)
        ->where('status', 'pending')
        ->orderBy('id')
        ->pluck('id');

    foreach ($pendingBillIds as $pendingBillId) {
        $database->transaction(function () use ($database, $ledgerPoster, $pendingBillId, &$postedCount): void {
            $bill = $database->table('bills')
                ->where('id', $pendingBillId)
                ->where('bill_type', 1)
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first(['id']);
            if ($bill === null || $database->table('ledger_txns')
                ->where('source_type', 'bill')
                ->where('source_id', $bill->id)
                ->exists()) {
                return;
            }

            if (! $database->table('bill_lines')->where('bill_id', $bill->id)->exists()) {
                fwrite(STDOUT, "[SKIP] Pending bill {$bill->id} has no Sale Maal lines.\n");

                return;
            }

            $ledgerPoster->post($database, (int) $bill->id);
            $postedCount++;
        });
    }

    fwrite(STDOUT, "[OK] {$databaseName}: posted {$postedCount} pending Sale Maal bill(s) to account ledgers.\n");
}

DB::purge('client_provisioning');
