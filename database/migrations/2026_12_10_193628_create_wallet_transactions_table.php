<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('captain_id')
                ->constrained()
                ->restrictOnDelete();

            // Tipo de saldo movimentado.
            $table->string('type', 20);

            // Crédito ou débito.
            $table->string('operation', 10);

            // Quantidade movimentada.
            $table->unsignedInteger('amount');

            // Saldo imediatamente após a movimentação.
            $table->unsignedInteger('balance_after');

            // Origem da movimentação.
            $table->string('source', 50);

            // Identificador do registro que originou a operação.
            $table->unsignedBigInteger('reference_id')->nullable();

            $table->string('description')->nullable();

            $table->timestamps();

            $table->index(['captain_id', 'type', 'created_at']);
            $table->index(['source', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
