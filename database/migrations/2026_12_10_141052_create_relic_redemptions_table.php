<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relic_redemptions', function (Blueprint $table) {
            $table->id();

            // Relacionamento e produto resgatado
            $table->foreignId('captain_id')
                ->constrained('captains')
                ->restrictOnDelete();

            $table->foreignId('catalog_product_id')
                ->nullable()
                ->constrained('catalog_products')
                ->nullOnDelete();

            // Snapshot do produto e da operação
            $table->string('product_name');
            $table->unsignedInteger('relics_spent');
            $table->string('status', 30)->default('requested');

            // Proteção contra solicitações duplicadas
            $table->uuid('idempotency_key')->unique();

            // Identificação do destinatário
            $table->string('recipient_name', 150);
            $table->string('recipient_phone', 40)->nullable();
            $table->string('recipient_email', 254)->nullable();
            $table->string('contact_preference', 20);

            // Endereço internacional
            $table->char('country_code', 2);
            $table->string('postal_code', 30)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 120);
            $table->string('locality', 120)->nullable();

            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->text('delivery_instructions')->nullable();

            // Informações de envio e rastreamento
            $table->string('shipping_carrier', 100)->nullable();
            $table->string('tracking_code', 100)->nullable();
            $table->text('tracking_url')->nullable();

            $table->timestamps();

            $table->index(['captain_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relic_redemptions');
    }
};
