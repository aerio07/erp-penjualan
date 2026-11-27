<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_asset_categories', 'accumulated_depreciation_account_id')) {
                $table->foreignId('accumulated_depreciation_account_id')
                    ->nullable()
                    ->after('chart_of_account_id')
                    ->constrained('chart_of_accounts')
                    ->nullOnDelete();
            }
            if (!Schema::hasColumn('fixed_asset_categories', 'depreciation_expense_account_id')) {
                $table->foreignId('depreciation_expense_account_id')
                    ->nullable()
                    ->after('accumulated_depreciation_account_id')
                    ->constrained('chart_of_accounts')
                    ->nullOnDelete();
            }
        });

        Schema::table('fixed_assets', function (Blueprint $table) {
            if (!Schema::hasColumn('fixed_assets', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('name');
            }
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE fixed_assets ALTER COLUMN purchase_date DROP NOT NULL');
            DB::statement('ALTER TABLE fixed_assets ALTER COLUMN purchase_cost SET DEFAULT 0');
            DB::statement('ALTER TABLE fixed_assets DROP CONSTRAINT IF EXISTS fixed_assets_status_check');
        } else {
            Schema::table('fixed_assets', function (Blueprint $table) {
                $table->date('purchase_date')->nullable()->change();
                $table->decimal('purchase_cost', 15, 2)->default(0)->change();
                $table->string('status', 30)->default('active')->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('fixed_asset_categories', function (Blueprint $table) {
            if (Schema::hasColumn('fixed_asset_categories', 'depreciation_expense_account_id')) {
                $table->dropConstrainedForeignId('depreciation_expense_account_id');
            }
            if (Schema::hasColumn('fixed_asset_categories', 'accumulated_depreciation_account_id')) {
                $table->dropConstrainedForeignId('accumulated_depreciation_account_id');
            }
        });

        Schema::table('fixed_assets', function (Blueprint $table) {
            if (Schema::hasColumn('fixed_assets', 'photo_path')) {
                $table->dropColumn('photo_path');
            }
        });
    }
};
