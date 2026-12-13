<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relic_redemptions', function (Blueprint $table) {
            $table->string('delivery_type', 20)->default('physical');

            $table->string('pix_key_type', 20)->nullable();
            $table->text('pix_key')->nullable();

            $table->timestamp('pix_paid_at')->nullable();
            $table->string('pix_transaction_id', 120)->nullable();

            $table->char('country_code', 2)->nullable()->change();
            $table->string('city', 120)->nullable()->change();
            $table->string('address_line1', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('relic_redemptions', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_type',
                'pix_key_type',
                'pix_key',
                'pix_paid_at',
                'pix_transaction_id',
            ]);
        });
    }
};
