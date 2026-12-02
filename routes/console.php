<?php

use App\Models\Client;
use App\Services\ClientDatabaseProvisioner;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('clients:repair-company-accounts', function (ClientDatabaseProvisioner $provisioner): int {
    $failed = false;

    foreach (Client::query()->orderBy('id')->get(['id', 'database_name']) as $client) {
        if (! $provisioner->databaseExists($client->database_name)) {
            $this->warn("Skipped client {$client->id}: tenant database is missing.");

            continue;
        }

        try {
            $provisioner->repairCompanyAccounts($client->database_name);
            $this->info("Repaired client {$client->id} ({$client->database_name}).");
        } catch (Throwable $exception) {
            Log::error('Tenant company account repair failed.', [
                'client_id' => $client->id,
                'database' => $client->database_name,
                'error' => $exception->getMessage(),
            ]);
            $this->error("Failed client {$client->id} ({$client->database_name}): {$exception->getMessage()}");
            $failed = true;
        }
    }

    return $failed ? 1 : 0;
})->purpose('Repair company, store, and Agrai customer account postings across client databases');
