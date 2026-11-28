<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $oldRoles = ['admin', 'purchasing', 'gudang', 'sales', 'finance'];
    private array $newRoles = ['superadmin', 'admin', 'purchasing', 'gudang', 'sales', 'finance'];

    public function up(): void
    {
        // Role superadmin: satu-satunya yang boleh closing, unclose (reopen) periode dan unpost transaksi
        $this->setRoles($this->newRoles);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'superadmin')->update(['role' => 'admin']);
        $this->setRoles($this->oldRoles);
    }

    private function setRoles(array $roles): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Enum Laravel di Postgres = varchar + CHECK constraint users_role_check.
            // Ganti constraint-nya saja; data user tidak disentuh.
            $list = implode(', ', array_map(fn ($r) => DB::getPdo()->quote($r), $roles));
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ({$list}))");
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($roles) {
            $table->enum('role', $roles)->default('sales')->change();
        });
    }
};
