<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection('client_provisioning');
        $schema = Schema::connection('client_provisioning');

        if (! $schema->hasTable('bills')) {
            return;
        }

        $billIds = $database->table('bills')
            ->whereIn('bill_type', [2, 3])
            ->pluck('id')
            ->all();

        if ($billIds === []) {
            return;
        }

        $database->transaction(function () use ($database, $schema, $billIds): void {
            if ($schema->hasTable('customer_bill_sales')) {
                $database->table('customer_bill_sales')->whereIn('bill_id', $billIds)->delete();
            }

            if ($schema->hasTable('bill_lines')) {
                $database->table('bill_lines')->whereIn('bill_id', $billIds)->delete();
            }

            if ($schema->hasTable('bill_charges')) {
                $database->table('bill_charges')->whereIn('bill_id', $billIds)->delete();
            }

            if ($schema->hasTable('ledger_txns')) {
                $transactionIds = $database->table('ledger_txns')
                    ->whereIn('source_type', ['bill', 'bill_reversed', 'bill_reversal'])
                    ->whereIn('source_id', $billIds)
                    ->pluck('id')
                    ->all();

                if ($transactionIds !== []) {
                    if ($schema->hasTable('ledger_entries')) {
                        $database->table('ledger_entries')
                            ->whereIn('ledger_txn_id', $transactionIds)
                            ->delete();
                    }

                    $database->table('ledger_txns')->whereIn('id', $transactionIds)->delete();
                }
            }

            $database->table('bills')->whereIn('id', $billIds)->delete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Khareed bill data is permanently deleted and cannot be restored.');
    }
};
