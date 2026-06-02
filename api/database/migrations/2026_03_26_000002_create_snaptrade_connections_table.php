<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('snaptrade_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('connections')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('snaptrade_user_id')->constrained('snaptrade_users')->cascadeOnDelete();
            $table->string('snaptrade_connection_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snaptrade_connections');
    }
};
