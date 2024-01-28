<?php

use App\Enums\ServerSaleStatusEnum;
use App\Enums\ServerStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('servers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 255);
            $table->string('show_title', 255);
            $table->string('domain', 255);
            $table->string('address', 255)->nullable();
            $table->unsignedSmallInteger('port');
            $table->string('username', 255);
            $table->string('password', 255);
            $table->string('panel', 255);
            $table->unsignedInteger('inbound_id')->nullable();
            $table->unsignedBigInteger('payment_cycle')->default('1073741824');
            $table->float('payment_price', 20, 2);
            $table->string('status')->default(ServerStatusEnum::Disable->value);
            $table->string('sale_status')->default(ServerSaleStatusEnum::Active->value);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('servers');
    }
};
