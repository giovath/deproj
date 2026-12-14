<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monetag_ad_events', function (Blueprint $table) {
            $table->id();

            $table->string('ymid', 100)->unique();

            $table->foreignId('captain_id')
                ->constrained('captains')
                ->cascadeOnDelete();

            $table->string('status', 20)->default('pending');

            $table->unsignedInteger('reward_amount')->default(100);

            $table->string('event_type', 30)->nullable();
            $table->string('reward_event_type', 30)->nullable();

            $table->unsignedBigInteger('zone_id')->nullable();
            $table->unsignedBigInteger('sub_zone_id')->nullable();

            $table->decimal('estimated_price', 12, 8)->nullable();

            $table->timestamp('credited_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(['captain_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monetag_ad_events');
    }
};
