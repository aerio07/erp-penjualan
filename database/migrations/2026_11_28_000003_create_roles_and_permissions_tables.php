<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $legacyRoles = [
        'superadmin' => 'Super Admin',
        'admin'      => 'Admin',
        'purchasing' => 'Purchasing',
        'gudang'     => 'Gudang',
        'sales'      => 'Sales',
        'finance'    => 'Finance',
    ];

    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_system')->default(false); // superadmin: tidak bisa diubah/dihapus
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // mis. sales.invoices.create
            $table->string('module');
            $table->string('action');
            $table->timestamps();
            $table->index('module');
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
        });

        // Kolom users.role tetap dipertahankan (sinkron dengan roles.slug) agar kode lama
        // dan rollback tetap aman, tapi tidak lagi dibatasi daftar enum supaya role baru bisa dipakai.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('sales')->change();
            });
        }

        $now = now();

        foreach ($this->legacyRoles as $slug => $name) {
            DB::table('roles')->insert([
                'name' => $name, 'slug' => $slug, 'is_system' => $slug === 'superadmin',
                'description' => $slug === 'superadmin' ? 'Akses penuh termasuk Closing, Unclose & Unpost' : null,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $roleIds = DB::table('roles')->pluck('id', 'slug');

        // Tanam permission + hak akses role bawaan persis seperti middleware role:... sebelumnya
        $legacy = require database_path('data/legacy_role_permissions.php');

        // Menu baru Role & Hak Akses: khusus Super Admin (tanpa role bawaan)
        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $legacy["master.roles.{$action}"] ??= [];
        }
        foreach ($legacy as $permission => $roles) {
            $pos = strrpos($permission, '.');
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => $permission,
                'module' => substr($permission, 0, $pos),
                'action' => substr($permission, $pos + 1),
                'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($roles as $slug) {
                DB::table('permission_role')->insert(['role_id' => $roleIds[$slug], 'permission_id' => $permissionId]);
            }
        }

        foreach ($roleIds as $slug => $id) {
            DB::table('users')->where('role', $slug)->update(['role_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        // Kembalikan users.role ke daftar role bawaan
        DB::table('users')->whereNotIn('role', array_keys($this->legacyRoles))->update(['role' => 'sales']);
        if (DB::getDriverName() === 'pgsql') {
            $list = implode(', ', array_map(fn ($r) => DB::getPdo()->quote($r), array_keys($this->legacyRoles)));
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$list}))");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', array_keys($this->legacyRoles))->default('sales')->change();
            });
        }

        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
