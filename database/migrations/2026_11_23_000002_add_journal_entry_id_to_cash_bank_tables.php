<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('cash_bank_receipts')) {
            Schema::table('cash_bank_receipts', function (Blueprint $table) {
                if (!Schema::hasColumn('cash_bank_receipts', 'journal_entry_id')) {
                    $table->foreignId('journal_entry_id')
                        ->nullable()
                        ->constrained('journal_entries')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('cash_bank_expenses')) {
            Schema::table('cash_bank_expenses', function (Blueprint $table) {
                if (!Schema::hasColumn('cash_bank_expenses', 'journal_entry_id')) {
                    $table->foreignId('journal_entry_id')
                        ->nullable()
                        ->constrained('journal_entries')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('cash_bank_receipts') && Schema::hasColumn('cash_bank_receipts', 'journal_entry_id')) {
            Schema::table('cash_bank_receipts', function (Blueprint $table) {
                $table->dropForeign(['journal_entry_id']);
                $table->dropColumn('journal_entry_id');
            });
        }

        if (Schema::hasTable('cash_bank_expenses') && Schema::hasColumn('cash_bank_expenses', 'journal_entry_id')) {
            Schema::table('cash_bank_expenses', function (Blueprint $table) {
                $table->dropForeign(['journal_entry_id']);
                $table->dropColumn('journal_entry_id');
            });
        }
    }
};
