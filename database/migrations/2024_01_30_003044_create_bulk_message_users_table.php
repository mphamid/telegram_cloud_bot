<?php

use App\Enums\BulkMessageUserStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bulk_message_users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('bulk_message_id');
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->string('message_id')->nullable()->default(null);
            $table->string('status')->default(BulkMessageUserStatusEnum::Init->value);
            $table->timestamps();
        });
        Schema::table('bulk_message_users', function (Blueprint $table) {
            $table->foreign('bulk_message_id')->references('id')->on('bulk_messages')
                ->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('bot_id')->references('id')->on('bots');
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulk_message_users');
    }
};
