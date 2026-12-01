<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('client_provisioning');

        if (! $schema->hasColumn('vouchers', 'marfat_account_id')) {
            $schema->table('vouchers', function (Blueprint $table): void {
                $table->foreignId('marfat_account_id')
                    ->nullable()
                    ->after('account_id')
                    ->constrained('accounts')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('client_provisioning');

        if ($schema->hasColumn('vouchers', 'marfat_account_id')) {
            $schema->table('vouchers', function (Blueprint $table): void {
                $table->dropForeign(['marfat_account_id']);
                $table->dropColumn('marfat_account_id');
            });
        }
    }
};
