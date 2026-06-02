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
        Schema::table('player_subscriptions', function (Blueprint $table) {
            $table->boolean('reallocate_monthly')->default(false)->change();
            $table->boolean('reallocate_weekly')->default(false)->change();
            $table->boolean('reallocate_quarterly')->default(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('player_subscriptions', function (Blueprint $table) {
            $table->string('reallocate_monthly')->default(false)->change();
            $table->string('reallocate_weekly')->default(false)->change();
            $table->string('reallocate_quarterly')->default(false)->change();
        });
    }
};
