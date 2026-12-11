<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expeditions', function (Blueprint $table) {
            $table->id();

            // Proprietário da expedição
            $table->foreignId('captain_id')
                ->constrained()
                ->restrictOnDelete();

            // Versão das regras econômicas utilizada
            $table->foreignId('economy_rule_set_id')
                ->constrained('economy_rule_sets')
                ->restrictOnDelete();

            // Identificação histórica do jogo
            $table->string('provider', 50);
            $table->string('game_id', 100);
            $table->string('game_slug', 255)->nullable();
            $table->string('game_title');
            $table->text('game_url');

            // Controle da expedição
            $table->string('status', 20)->default('started');
            $table->unsignedInteger('duration_seconds');

            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();

            // Resultado econômico
            $table->unsignedInteger('relics_awarded')->default(0);
            $table->unsignedSmallInteger('reward_roll')->nullable();

            // Proteção contra processamento duplicado
            $table->uuid('idempotency_key')->unique();

            $table->timestamps();

            $table->index(['captain_id', 'status']);
            $table->index(['status', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expeditions');
    }
};
