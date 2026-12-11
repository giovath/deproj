<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('economy_rule_sets', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('version')->unique();

            $table->jsonb('config');

            $table->boolean('is_active')->default(false);

            $table->timestamp('activated_at')->nullable();

            $table->timestamps();
        });

        // Garante no PostgreSQL que somente uma versão
        // possa estar ativa simultaneamente.
        DB::statement("
            CREATE UNIQUE INDEX economy_rule_sets_single_active_idx
            ON economy_rule_sets (is_active)
            WHERE is_active = true
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_rule_sets');
    }
};
