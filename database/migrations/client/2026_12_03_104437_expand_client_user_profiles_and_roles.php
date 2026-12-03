<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $schema = Schema::connection('client_provisioning');
        if (! $schema->hasTable('client_users')) {
            return;
        }

        $schema->table('client_users', function (Blueprint $table) use ($schema): void {
            if (! $schema->hasColumn('client_users', 'username')) {
                $table->string('username', 100)->nullable()->unique();
            }
            if (! $schema->hasColumn('client_users', 'avatar_path')) {
                $table->string('avatar_path')->nullable();
            }
        });

        if (DB::connection('client_provisioning')->getDriverName() === 'mysql') {
            DB::connection('client_provisioning')->statement(
                "ALTER TABLE client_users MODIFY role ENUM('owner','admin','manager','staff','data_entry_operator','deo','viewer') NOT NULL DEFAULT 'data_entry_operator'"
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $schema = Schema::connection('client_provisioning');
        if (! $schema->hasTable('client_users')) {
            return;
        }

        if (DB::connection('client_provisioning')->getDriverName() === 'mysql') {
            DB::connection('client_provisioning')->table('client_users')
                ->whereIn('role', ['owner', 'manager', 'staff', 'data_entry_operator'])
                ->update(['role' => 'deo']);
            DB::connection('client_provisioning')->statement(
                "ALTER TABLE client_users MODIFY role ENUM('admin','deo','viewer') NOT NULL DEFAULT 'deo'"
            );
        }

        $schema->table('client_users', function (Blueprint $table) use ($schema): void {
            if ($schema->hasColumn('client_users', 'username')) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            }
            if ($schema->hasColumn('client_users', 'avatar_path')) {
                $table->dropColumn('avatar_path');
            }
        });
    }
};
