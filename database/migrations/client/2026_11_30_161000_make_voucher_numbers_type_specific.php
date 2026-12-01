<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('client_provisioning');

        if (! $schema->hasTable('vouchers')
            || ! $schema->hasColumn('vouchers', 'voucher_type')
            || ! $schema->hasColumn('vouchers', 'inv_no')) {
            return;
        }

        if ($schema->hasIndex('vouchers', ['voucher_type', 'inv_no'], 'unique')) {
            return;
        }

        $singleColumnIndex = collect($schema->getIndexes('vouchers'))
            ->first(fn (array $index): bool => $index['unique'] && $index['columns'] === ['inv_no']);

        $schema->table('vouchers', function (Blueprint $table) use ($singleColumnIndex): void {
            if ($singleColumnIndex !== null) {
                $table->dropUnique($singleColumnIndex['name']);
            }

            $table->unique(['voucher_type', 'inv_no']);
        });
    }

    public function down(): void
    {
        $database = DB::connection('client_provisioning');
        $schema = Schema::connection('client_provisioning');

        if (! $schema->hasTable('vouchers')
            || ! $schema->hasIndex('vouchers', ['voucher_type', 'inv_no'], 'unique')) {
            return;
        }

        $hasDuplicateNumbers = $database->table('vouchers')
            ->select('inv_no')
            ->groupBy('inv_no')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicateNumbers) {
            throw new LogicException('Voucher numbers overlap across voucher types and cannot be made globally unique.');
        }

        $schema->table('vouchers', function (Blueprint $table): void {
            $table->dropUnique(['voucher_type', 'inv_no']);
            $table->unique('inv_no');
        });
    }
};
