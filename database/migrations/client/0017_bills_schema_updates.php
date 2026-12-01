<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Make customer_account_id nullable in bill_lines
        //    (Khareed Bill lines may not have customers)
        Schema::connection('client_provisioning')->table('bill_lines', function (Blueprint $table) {
            $table->foreignId('customer_account_id')->nullable()->change();
        });

        // 2. Add nag_sold to bills (for completion tracking)
        if (! Schema::connection('client_provisioning')->hasColumn('bills', 'nag_sold')) {
            Schema::connection('client_provisioning')->table('bills', function (Blueprint $table) {
                $table->decimal('nag_sold', 10, 2)->default(0)
                    ->after('lot_nag')
                    ->comment('Nag sold against this bill (for completion tracking)');
                $table->unsignedBigInteger('linked_bill_id')->nullable()
                    ->after('reversal_of')
                    ->comment('For Customer Khareed: points to Khareed Bill');
            });
        }

        // 3. Add bill:customer_kharid sequence if missing
        DB::connection('client_provisioning')->table('doc_sequences')->insertOrIgnore([
            'doc_type' => 'bill:customer_kharid',
            'prefix' => '',
            'current_number' => 1,
            'reset_policy' => 'never',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4. Add bill:global sequence if missing
        DB::connection('client_provisioning')->table('doc_sequences')->insertOrIgnore([
            'doc_type' => 'bill:global',
            'prefix' => '',
            'current_number' => 1,
            'reset_policy' => 'never',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::connection('client_provisioning')->table('bill_lines', function (Blueprint $table) {
            $table->foreignId('customer_account_id')->nullable(false)->change();
        });
        Schema::connection('client_provisioning')->table('bills', function (Blueprint $table) {
            $table->dropColumn(['nag_sold', 'linked_bill_id']);
        });
    }
};
