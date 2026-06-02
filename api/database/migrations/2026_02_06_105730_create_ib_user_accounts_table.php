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
        Schema::create('ib_user_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('account_id');
            $table->decimal('net_liquidation', 24, 4);
            $table->decimal('cash', 24, 4);
            $table->json('positions')->nullable();
            $table->timestamp('details_reported_at');
            $table->foreignId('connection_id')->constrained('connections')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ib_user_accounts');
    }
};
