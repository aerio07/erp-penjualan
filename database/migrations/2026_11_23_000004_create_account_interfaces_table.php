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
        if (!Schema::hasTable('account_interfaces')) {
            Schema::create('account_interfaces', function (Blueprint $table) {
                $table->id();
                $table->uuid('general_id')->index();
                $table->string('module', 50)->index(); // SALES, PURCHASE, INVENTORY, CASH_BANK, OTHER
                $table->string('interface_name')->nullable();
                $table->foreignId('debit_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
                $table->foreignId('credit_account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->foreign('general_id')->references('id')->on('generals')->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_interfaces');
    }
};
