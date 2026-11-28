<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_opname_counts', function (Blueprint $table) {
            $table->id();
            $table->string('opname_number')->unique();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('opname_date');
            $table->string('status', 30)->default('draft'); // draft, confirmed
            $table->text('notes')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_opname_count_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_count_id')->constrained('stock_opname_counts')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->integer('system_qty')->default(0);
            $table->integer('physical_qty')->default(0);
            $table->integer('difference')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->foreignId('stock_opname_count_id')->nullable()->after('warehouse_id')->constrained('stock_opname_counts')->nullOnDelete();
            $table->foreignId('adjustment_account_id')->nullable()->after('stock_opname_count_id')->constrained('chart_of_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropForeign(['stock_opname_count_id']);
            $table->dropForeign(['adjustment_account_id']);
            $table->dropColumn(['stock_opname_count_id', 'adjustment_account_id']);
        });

        Schema::dropIfExists('stock_opname_count_items');
        Schema::dropIfExists('stock_opname_counts');
    }
};
