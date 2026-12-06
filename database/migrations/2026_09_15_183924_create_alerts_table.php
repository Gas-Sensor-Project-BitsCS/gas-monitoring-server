
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        
Schema::create('alerts', function (Blueprint $table) {
    $table->id();

    $table->foreignId('device_id')
        ->constrained()
        ->cascadeOnDelete();

    $table->unsignedBigInteger('sensor_data_id')->nullable();

    $table->string('alert_type');
    // gas_threshold, temperature_threshold,
    // humidity_threshold, device_offline, sensor_error

    $table->string('sensor_type')->nullable();
    // gas, temperature, humidity

    $table->decimal('measured_value', 10, 2)->nullable();
    $table->decimal('threshold_value', 10, 2)->nullable();

    $table->enum('severity', [
        'critical',
        'high',
        'moderate',
    ]);

    $table->text('message')->nullable();

    $table->enum('status', [
        'active',
        'acknowledged',
        'resolved',
    ])->default('active');

    $table->timestamp('triggered_at');
    $table->timestamp('last_triggered_at')->nullable();

    $table->timestamp('acknowledged_at')->nullable();

    $table->foreignId('acknowledged_by')
        ->nullable()
        ->constrained('users')
        ->nullOnDelete();

    $table->timestamp('resolved_at')->nullable();

    $table->timestamps();

    $table->index(['device_id', 'alert_type', 'status']);
});

    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
        
    }
};
