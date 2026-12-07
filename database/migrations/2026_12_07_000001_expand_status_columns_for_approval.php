<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $tables = [
        'purchase_invoices',
        'sales_invoices',
        'purchase_payments',
        'sales_payments',
        'purchase_returns',
        'sales_returns',
        'warehouse_transfers',
        'stock_opnames',
        'journal_entries',
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        foreach ($this->tables as $table) {
            if ($driver === 'pgsql') {
                DB::statement("ALTER TABLE \"{$table}\" DROP CONSTRAINT IF EXISTS \"{$table}_status_check\"");
                DB::statement("ALTER TABLE \"{$table}\" ALTER COLUMN \"status\" TYPE VARCHAR(30), ALTER COLUMN \"status\" SET DEFAULT 'draft'");
            } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `status` VARCHAR(30) NOT NULL DEFAULT 'draft'");
            }
        }
    }

    public function down(): void
    {
        // Keep VARCHAR(30) to prevent data truncation on rollback
    }
};
