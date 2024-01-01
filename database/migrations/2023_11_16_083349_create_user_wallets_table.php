<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_wallets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->string('currency')->default('IRT');
            $table->float('balance', 20, 2);
            $table->float('blocked_balance', 20, 2);
            $table->timestamps();
        });
        Schema::table('user_wallets', function (Blueprint $table) {
            $table->foreign('bot_id')->references('id')->on('bots');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_wallets');
    }
};
