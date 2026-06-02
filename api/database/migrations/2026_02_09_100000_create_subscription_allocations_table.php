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
        Schema::create('subscription_allocations', function (Blueprint $table) {
            $table->id();
            $table->morphs('accountable');
            $table->unsignedBigInteger('player_id');
            $table->string('player_type');
            $table->decimal('target_allocation', 8, 2);
            $table->timestamps();

});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_allocations');
    }
};
