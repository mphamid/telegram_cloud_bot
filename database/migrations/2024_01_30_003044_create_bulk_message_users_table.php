<?php

use App\Enums\BulkMessageUserStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bulk_message_users', function (Blueprint $table) {
            $table->foreignUlid('bulk_message_id');
            $table->foreignUlid('user_id');
            $table->string('status')->default(BulkMessageUserStatusEnum::Init->value);
            $table->timestamps();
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
