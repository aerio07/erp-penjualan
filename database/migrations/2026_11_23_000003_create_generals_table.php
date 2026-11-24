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
        if (!Schema::hasTable('generals')) {
            Schema::create('generals', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('group', 100)->index();
                $table->string('code', 100)->index();
                $table->string('key1')->nullable();
                $table->text('value1')->nullable();
                $table->text('value2')->nullable();
                $table->text('value3')->nullable();
                $table->text('value4')->nullable();
                $table->text('value5')->nullable();
                $table->boolean('status')->default(true)->index();
                $table->timestamps();

                $table->index(['group', 'code']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('generals');
    }
};
