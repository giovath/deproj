<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catalog_products', function (Blueprint $table) {
            $table->id();

            $table->string('name');
            $table->text('description')->nullable();
            $table->text('image_url')->nullable();

            // Custos em centavos.
            $table->unsignedInteger('acquisition_cost')->default(0);
            $table->unsignedInteger('shipping_cost')->default(0);
            $table->unsignedInteger('additional_cost')->default(0);

            // Preço de resgate em relíquias.
            $table->unsignedInteger('relic_price');

            // NULL representa estoque ilimitado.
            $table->unsignedInteger('stock')->nullable();

            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index(['starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_products');
    }
};
