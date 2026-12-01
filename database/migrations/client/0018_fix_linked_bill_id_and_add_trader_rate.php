<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('client_provisioning');

        // BUG FIX: migration 0017 wrapped the linked_bill_id column inside the
        // same `if (! hasColumn('bills', 'nag_sold'))` guard used for nag_sold.
        // Since migration 0016 already adds nag_sold, that guard is already
        // satisfied on every database that ran 0016 first — so linked_bill_id
        // was silently skipped and never created. This is what produced the
        // "Unknown column 'linked_bill_id'" error. Add it here independently.
        if (! $schema->hasColumn('bills', 'linked_bill_id')) {
            $schema->table('bills', function (Blueprint $table): void {
                $table->unsignedBigInteger('linked_bill_id')->nullable()
                    ->after('reversal_of')
                    ->comment('For Customer Khareed: points to Khareed Bill');
            });
        }

        // Beopari Rate (بیوپاری ریٹ) per customer-wise sale row — shown for
        // profit/difference reference only. Never posted to the ledger and
        // never part of the customer's total_amount.
        if (! $schema->hasColumn('customer_bill_sales', 'trader_rate')) {
            $schema->table('customer_bill_sales', function (Blueprint $table): void {
                $table->decimal('trader_rate', 10, 2)->nullable()->after('lagana');
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection('client_provisioning');

        if ($schema->hasColumn('customer_bill_sales', 'trader_rate')) {
            $schema->table('customer_bill_sales', function (Blueprint $table): void {
                $table->dropColumn('trader_rate');
            });
        }

        // linked_bill_id intentionally left in place on rollback — bills may
        // already reference it and it carries no data-loss risk by staying.
    }
};
