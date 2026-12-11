<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (!Schema::hasColumn('stock_movements', 'expired_date')) {
                $table->date('expired_date')->nullable()->after('movement_date');
            }
            if (!Schema::hasColumn('stock_movements', 'batch_number')) {
                $table->string('batch_number', 50)->nullable()->after('expired_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('stock_movements', 'batch_number')) {
                $table->dropColumn('batch_number');
            }
            if (Schema::hasColumn('stock_movements', 'expired_date')) {
                $table->dropColumn('expired_date');
            }
        });
    }
};
