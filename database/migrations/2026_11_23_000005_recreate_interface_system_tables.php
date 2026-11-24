<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Hapus tabel lama jika ada
        Schema::dropIfExists('account_interfaces');

        // 1. Master Unit Business / Company
        if (!Schema::hasTable('unit_businesses')) {
            Schema::create('unit_businesses', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('code', 50)->nullable()->index();
                $table->string('name', 255);
                $table->text('address')->nullable();
                $table->boolean('status')->default(true)->index();
                $table->timestamps();
            });
        }

        // 2. Table Header: interfaces
        if (!Schema::hasTable('interfaces')) {
            Schema::create('interfaces', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('unit_bussiness_id')->nullable()->index();
                $table->uuid('variable_id')->nullable()->index();
                $table->text('notes')->nullable();
                $table->boolean('status')->default(true)->index();
                $table->timestamps();

                $table->foreign('unit_bussiness_id')->references('id')->on('unit_businesses')->nullOnDelete();
                $table->foreign('variable_id')->references('id')->on('generals')->cascadeOnDelete();
            });
        }

        // 3. Table Detail: interface_details (m_interface_ds)
        if (!Schema::hasTable('interface_details')) {
            Schema::create('interface_details', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('interface_id')->index();
                $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts')->cascadeOnDelete();
                $table->boolean('status')->default(true)->index();
                $table->timestamps();

                $table->foreign('interface_id')->references('id')->on('interfaces')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interface_details');
        Schema::dropIfExists('interfaces');
        Schema::dropIfExists('unit_businesses');
    }
};
