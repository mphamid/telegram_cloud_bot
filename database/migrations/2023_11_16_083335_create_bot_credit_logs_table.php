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
        Schema::create('bot_credit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('bot_id');
            $table->float('credit', 20, 2);
            $table->string('description');
            $table->timestamps();
        });
        Schema::table('bot_credit_logs', function (Blueprint $table) {
            $table->foreign('bot_id')->references('id')->on('bots');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_credit_logs');
    }
};
