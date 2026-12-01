<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection('client_provisioning');
        if (! $schema->hasTable('bill_charges')) {
            return;
        }

        $hasAllocationType = $schema->hasColumn('bill_charges', 'allocation_type');
        $hasCustomerAccountId = $schema->hasColumn('bill_charges', 'customer_account_id');
        if ($hasAllocationType && $hasCustomerAccountId) {
            return;
        }

        $schema->table('bill_charges', function (Blueprint $table) use ($hasAllocationType, $hasCustomerAccountId): void {
            if (! $hasAllocationType) {
                $table->string('allocation_type')->default('party');
            }
            if (! $hasCustomerAccountId) {
                $table->unsignedBigInteger('customer_account_id')->nullable();
            }
        });
    }

    public function down(): void
    {
        throw new LogicException('Charge allocation history cannot be removed safely.');
    }
};
