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
        Schema::create('transactions', static function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->enum('direction', ['credit', 'debit']);
            $table->unsignedBigInteger('amount');
            $table->enum('status', ['pending', 'posted', 'void'])->index();
            $table->string('ref', 160)->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'ref']);
            $table->unique(['account_id', 'idempotency_key']);
            $table->index(['account_id', 'status', 'direction']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
