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
        Schema::create('bot_user', function (Blueprint $table) {
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->unique(['bot_id', 'user_id'], 'user_belongs_to_bot');
            $table->string('callback_query_id')->nullable()->default(null);
            $table->string('last_payment_state')->nullable()->default(null);
            $table->string('last_state')->nullable()->default(null);
            $table->integer('last_state_time')->nullable()->default(null);
            $table->string('prompt_message_id')->nullable()->default(null);
            $table->string('menu_message_id')->nullable()->default(null);
            $table->boolean('is_active')->default(true);
        });
        Schema::table('bot_user', function (Blueprint $table) {
            $table->foreign('bot_id')->references('id')->on('bots');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_user');
    }
};
