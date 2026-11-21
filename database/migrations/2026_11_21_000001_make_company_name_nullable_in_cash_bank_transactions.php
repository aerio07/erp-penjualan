<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // Ubah column company_name agar nullable di PostgreSQL
            DB::statement('ALTER TABLE cash_bank_expenses ALTER COLUMN company_name DROP NOT NULL;');
            if (Schema::hasTable('cash_bank_receipts')) {
                DB::statement('ALTER TABLE cash_bank_receipts ALTER COLUMN company_name DROP NOT NULL;');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("UPDATE cash_bank_expenses SET company_name = '' WHERE company_name IS NULL;");
            DB::statement('ALTER TABLE cash_bank_expenses ALTER COLUMN company_name SET NOT NULL;');
            if (Schema::hasTable('cash_bank_receipts')) {
                DB::statement("UPDATE cash_bank_receipts SET company_name = '' WHERE company_name IS NULL;");
                DB::statement('ALTER TABLE cash_bank_receipts ALTER COLUMN company_name SET NOT NULL;');
            }
        }
    }
};
