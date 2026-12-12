<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('purchase_orders') && !Schema::hasColumn('purchase_orders', 'discount_percent')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->decimal('discount_percent', 5, 2)->default(0)->after('discount_amount');
            });
        }

        if (Schema::hasTable('sales_orders') && !Schema::hasColumn('sales_orders', 'discount_percent')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->decimal('discount_percent', 5, 2)->default(0)->after('discount_amount');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('purchase_orders') && Schema::hasColumn('purchase_orders', 'discount_percent')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropColumn('discount_percent');
            });
        }

        if (Schema::hasTable('sales_orders') && Schema::hasColumn('sales_orders', 'discount_percent')) {
            Schema::table('sales_orders', function (Blueprint $table) {
                $table->dropColumn('discount_percent');
            });
        }
    }
};
