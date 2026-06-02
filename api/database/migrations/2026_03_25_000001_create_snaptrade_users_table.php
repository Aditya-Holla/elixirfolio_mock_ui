<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('snaptrade_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('custodian_id')->nullable()->constrained()->nullOnDelete();
            $table->string('snaptrade_user_id')->unique();
            $table->string('snaptrade_user_secret');
            $table->timestamp('connection_setup_at')->nullable();
            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snaptrade_users');
    }
};
