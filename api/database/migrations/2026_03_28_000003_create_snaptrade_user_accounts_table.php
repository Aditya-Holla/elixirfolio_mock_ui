<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('snaptrade_user_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('connection_id')->constrained('snaptrade_connections')->cascadeOnDelete();
            $table->string('account_id');
            $table->string('name')->nullable();
            $table->string('institution_account_id')->nullable();
            $table->decimal('cash', 24, 4)->nullable();
            $table->decimal('net_liquidation', 24, 4)->nullable();
            $table->json('positions')->nullable();
            $table->json('balances')->nullable();
            $table->json('orders')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snaptrade_user_accounts');
    }
};
