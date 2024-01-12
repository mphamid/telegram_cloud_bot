<?php

use App\Enums\PaymentStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->string('payment_method');
            $table->string('file_id')->nullable()->default(null);
            $table->string('status')->default(PaymentStatusEnum::inProgress->value);
            $table->double('amount', 20, 2)->nullable()->default(null);
            $table->string('description');
            $table->string('acceptor_id', 26)->nullable()->default(null);
            $table->timestamps();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('bot_id')->references('id')->on('bots');
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreign('acceptor_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
