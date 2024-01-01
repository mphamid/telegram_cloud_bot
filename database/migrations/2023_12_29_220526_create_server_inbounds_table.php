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
        Schema::create('server_inbounds', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('server_id');
            $table->unsignedInteger('inbound_id');
            $table->string('remark');
            $table->boolean('enable');
            $table->string('listen');
            $table->unsignedInteger('port');
            $table->string('protocol');
            $table->json('stream_settings');
            $table->json('sniffing');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('server_inbounds');
    }
};
