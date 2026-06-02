<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('player_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('player_id');
            $table->string('player_type');
            $table->string('frequency')->nullable();
            $table->json('configuration')->nullable();
            $table->boolean('is_manually_subscribed')->default(false);
            $table->foreignId('group_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'player_id', 'player_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('player_subscriptions');
    }
};
