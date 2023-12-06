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
        Schema::create('server_configurations', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('server_id');
            $table->foreignUlid('bot_id');
            $table->foreignUlid('user_id');
            $table->ipAddress();
            $table->string('panel_url');
            $table->string('sni');
            $table->string('header_type');
            $table->text('request_header');
            $table->text('response_header');
            $table->string('security',10);
            $table->text('tlsSettings');
            $table->string('type',100);
            $table->string('username',100);
            $table->string('password',100);
            $table->string('port_type',10);
            $table->boolean('reality');
            $table->timestamps();
        });
        Schema::table('server_configurations', function (Blueprint $table) {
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
        Schema::dropIfExists('server_configurations');
    }
};
