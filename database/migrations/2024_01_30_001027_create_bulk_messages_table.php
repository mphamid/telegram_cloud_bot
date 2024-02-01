<?php

use App\Enums\BulkMessageStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bulk_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('text');
            $table->dateTime('send_date')->nullable();
            $table->tinyInteger('progress');
            $table->string('status')->default(BulkMessageStatusEnum::Init->value);
            $table->string('type')->nullable();
            $table->nullableUlidMorphs('send_to');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulk_messages');
    }
};
