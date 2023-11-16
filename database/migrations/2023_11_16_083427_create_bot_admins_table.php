<?php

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
        Schema::create('bot_admins', function (Blueprint $table) {
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->unique(['bot_id','user_id'],'user_admin_bot');
            $table->boolean('is_active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_admins');
    }
};
