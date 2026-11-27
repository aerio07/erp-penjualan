<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_requests', 'type')) {
                $table->string('type', 20)->default('non_asset')->after('pr_number');
            }
        });

        Schema::table('purchase_request_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_request_items', 'fixed_asset_id')) {
                $table->foreignId('fixed_asset_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('fixed_assets')
                    ->nullOnDelete();
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_orders', 'type')) {
                $table->string('type', 20)->default('non_asset')->after('po_number');
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_order_items', 'fixed_asset_id')) {
                $table->foreignId('fixed_asset_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('fixed_assets')
                    ->nullOnDelete();
            }
        });

        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_invoice_items', 'fixed_asset_id')) {
                $table->foreignId('fixed_asset_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('fixed_assets')
                    ->nullOnDelete();
            }
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE purchase_request_items ALTER COLUMN product_id DROP NOT NULL');
            DB::statement('ALTER TABLE purchase_order_items ALTER COLUMN product_id DROP NOT NULL');
            DB::statement('ALTER TABLE purchase_invoice_items ALTER COLUMN product_id DROP NOT NULL');
        } else {
            Schema::table('purchase_request_items', fn (Blueprint $table) => $table->unsignedBigInteger('product_id')->nullable()->change());
            Schema::table('purchase_order_items', fn (Blueprint $table) => $table->unsignedBigInteger('product_id')->nullable()->change());
            Schema::table('purchase_invoice_items', fn (Blueprint $table) => $table->unsignedBigInteger('product_id')->nullable()->change());
        }
    }

    public function down(): void
    {
        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_invoice_items', 'fixed_asset_id')) {
                $table->dropConstrainedForeignId('fixed_asset_id');
            }
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_order_items', 'fixed_asset_id')) {
                $table->dropConstrainedForeignId('fixed_asset_id');
            }
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_orders', 'type')) {
                $table->dropColumn('type');
            }
        });

        Schema::table('purchase_request_items', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_request_items', 'fixed_asset_id')) {
                $table->dropConstrainedForeignId('fixed_asset_id');
            }
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_requests', 'type')) {
                $table->dropColumn('type');
            }
        });
    }
};
