<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('client_provisioning')->table('bill_lines', function (Blueprint $table): void {
            $table->foreignId('customer_account_id')->nullable()->change();
        });

        $schema = Schema::connection('client_provisioning');
        if (! $schema->hasColumn('bills', 'nag_sold') || ! $schema->hasColumn('bills', 'completion_status')) {
            $schema->table('bills', function (Blueprint $table) use ($schema): void {
                if (! $schema->hasColumn('bills', 'nag_sold')) {
                    $table->decimal('nag_sold', 10, 2)->default(0)->after('lot_nag');
                }
                if (! $schema->hasColumn('bills', 'completion_status')) {
                    $table->string('completion_status')->default('incomplete')->after('status');
                }
            });
        }
        if (! $schema->hasIndex('bills', ['bill_type', 'completion_status'])) {
            $schema->table('bills', function (Blueprint $table): void {
                $table->index(['bill_type', 'completion_status']);
            });
        }

        if (! Schema::connection('client_provisioning')->hasTable('customer_bill_sales')) {
            Schema::connection('client_provisioning')->create('customer_bill_sales', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('bill_id')->constrained('bills')->restrictOnDelete();
                $table->foreignId('customer_account_id')->constrained('accounts')->restrictOnDelete();
                $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
                $table->date('sale_date');
                $table->decimal('nag', 10, 2);
                $table->decimal('wazan', 10, 2)->nullable();
                $table->decimal('rate', 10, 2)->default(0);
                $table->decimal('lagana', 10, 2)->default(0);
                $table->timestamps();

                $table->index(['bill_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        throw new LogicException('Customer sales contain historical records and cannot be rolled back safely.');
    }
};
