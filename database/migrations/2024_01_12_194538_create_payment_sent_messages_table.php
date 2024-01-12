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
        Schema::create('payment_sent_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('payment_id');
            $table->foreignUlid('user_id');
            $table->string('message_id');
            $table->enum('receiver_type', ['buyer', 'support']);
            $table->timestamps();
        });

        Schema::table('payment_sent_messages', function (Blueprint $table) {
            $table->foreign('payment_id')->references('id')->on('payments');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_sent_messages');
    }
};
