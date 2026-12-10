<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ml_predictions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('device_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('sensor_reading_id')
                ->nullable()
                ->constrained('sensor_readings')
                ->nullOnDelete();

            $table->string('prediction', 20);

            $table->decimal('confidence', 5, 2);

            $table->decimal('gas_value', 10, 2);
            $table->decimal('temperature', 8, 2);
            $table->decimal('humidity', 8, 2);

            $table->timestamp('predicted_at');

            $table->timestamps();

            $table->index(['device_id', 'predicted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ml_predictions');
    }
};