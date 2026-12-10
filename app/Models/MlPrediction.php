<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlPrediction extends Model
{
    protected $fillable = [
        'device_id',
        'sensor_reading_id',
        'prediction',
        'confidence',
        'gas_value',
        'temperature',
        'humidity',
        'predicted_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'decimal:2',
            'gas_value' => 'decimal:2',
            'temperature' => 'decimal:2',
            'humidity' => 'decimal:2',
            'predicted_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function sensorReading(): BelongsTo
    {
        return $this->belongsTo(SensorData::class);
    }
}
