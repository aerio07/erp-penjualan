<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Audit trail UNPOST: jurnal dokumen dihapus saat unpost, jadi snapshot-nya disimpan di sini
        Schema::create('unpost_logs', function (Blueprint $table) {
            $table->id();
            $table->string('document_type', 50);
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->string('document_number')->nullable();
            $table->date('document_date')->nullable();
            $table->string('previous_status', 30)->nullable();
            $table->string('journal_entry_number')->nullable();
            $table->json('journal_snapshot')->nullable();
            $table->text('reason');
            $table->foreignId('unposted_by')->constrained('users');
            $table->timestamp('unposted_at');
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unpost_logs');
    }
};
