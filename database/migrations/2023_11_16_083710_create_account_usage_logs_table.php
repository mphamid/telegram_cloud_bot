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
        Schema::create('account_usage_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id');
            $table->unsignedBigInteger('upload_bandwidth');
            $table->unsignedBigInteger('download_bandwidth');
            $table->integer('checked_timestamp')->index();
            $table->timestamps();
        });
        Schema::table('account_usage_logs', function (Blueprint $table) {
            $table->foreign('account_id')->references('id')->on('accounts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_usage_logs');
    }
};
