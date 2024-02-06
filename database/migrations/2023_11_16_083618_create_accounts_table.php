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
        Schema::create('accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->string('client_id');
            $table->string('key')->unique();
            $table->unsignedInteger('inbound_id');
            $table->foreignUlid('server_id');
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->text('link');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('payment_cycle');
            $table->unsignedBigInteger('paid_bandwidth')->default(0);
            $table->unsignedBigInteger('unpaid_bandwidth')->default(0);
            $table->integer('last_alert_time')->index();
            $table->timestamps();
        });
        Schema::table('accounts', function (Blueprint $table) {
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
        Schema::dropIfExists('accounts');
    }
};
