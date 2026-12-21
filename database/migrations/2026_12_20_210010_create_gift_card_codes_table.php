
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gift_card_codes', function (Blueprint $table) {
            $table->id();

            // Produto ao qual o código pertence.
            $table->foreignId('catalog_product_id')
                ->constrained('catalog_products')
                ->restrictOnDelete();

            // Resgate que recebeu o código.
            // NULL significa que o código ainda está disponível.
            $table->foreignId('relic_redemption_id')
                ->nullable()
                ->unique()
                ->constrained('relic_redemptions')
                ->restrictOnDelete();

            // Código armazenado com criptografia Laravel.
            $table->text('code');

            // HMAC-SHA256 para impedir cadastros duplicados.
            $table->char('code_hash', 64)->unique();

            // Momento em que o código foi atribuído.
            $table->timestamp('assigned_at')->nullable();

            $table->timestamps();

            $table->index([
                'catalog_product_id',
                'relic_redemption_id',
            ], 'gift_card_codes_inventory_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_card_codes');
    }
};
