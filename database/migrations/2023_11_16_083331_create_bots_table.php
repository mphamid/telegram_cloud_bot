<?php

use App\Enums\ServerSelectionType;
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
        Schema::create('bots', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name',250);
            $table->string('username',250);
            $table->string('token',250);
            $table->float('credit', 20, 2)->default(0);
            $table->float('fee_percentage', 4, 2)->default(0);
            $table->text('welcome_message');
            $table->string('server_selection')->default(ServerSelectionType::Manual->value);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bots');
    }
};
