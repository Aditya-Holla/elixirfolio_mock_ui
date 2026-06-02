<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('darwin_saved_optimizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('darwin_saved_configuration_id')->constrained()->cascadeOnDelete();
            $table->json('darwin_result');
            $table->boolean('is_manual')->default(false);
            $table->string('optimization_id');
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('darwin_saved_optimizations');
    }
};
