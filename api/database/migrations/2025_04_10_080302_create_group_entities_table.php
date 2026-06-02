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
        Schema::create('group_entities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('group_id');
            $table->morphs('entity');
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->onDelete('cascade');
            // No foreign key constraint for entity_id as it's polymorphic and will be set manually

            // Add a unique constraint to prevent duplicates
            $table->unique(['group_id', 'entity_id', 'entity_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('group_entities');
    }
};
