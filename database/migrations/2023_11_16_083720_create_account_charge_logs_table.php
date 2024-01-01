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
        Schema::create('account_charge_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_charge_id');
            $table->float('amount', 20, 2);
            $table->timestamps();
        });
        Schema::table('account_charge_logs', function (Blueprint $table) {
            $table->foreign('account_charge_id')->references('id')->on('account_charges');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_charge_logs');
    }
};
