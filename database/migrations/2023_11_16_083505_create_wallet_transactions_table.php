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
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_wallet_id');
            $table->string('type', 20);
            $table->float('balance', 20, 2);
            $table->ulidMorphs('applicator');
            $table->timestamps();
        });
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->foreign('user_wallet_id')->references('id')->on('user_wallets');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
