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
        Schema::create('spent_bot_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('server_id')->nullable()->default(null);
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->float('credit', 20, 2);
            $table->float('profit', 20, 2);
            $table->string('type');
            $table->boolean('withdraw_by_admin')->default(false);
            $table->timestamps();
        });
        Schema::table('spent_bot_credits', function (Blueprint $table) {
            $table->foreign('server_id')->references('id')->on('servers');
            $table->foreign('bot_id')->references('id')->on('bots');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spent_bot_credits');
    }
};
