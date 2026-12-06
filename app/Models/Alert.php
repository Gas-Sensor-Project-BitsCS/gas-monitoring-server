<?php

namespace App\Models;

use App\Enums\SensorType;
use app\Enums\AlertType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Alert extends Model
{
    protected $fillable = [
        'device_id',
        'sensor_data_id',
        'alert_type',
        'sensor_type',
        'measured_value',
        'threshold_value',
        'severity',
        'message',
        'status',
        'triggered_at',
        'last_triggered_at',
        'acknowledged_at',
        'acknowledged_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'alert_type' => AlertType::class,
            'sensor_type' => SensorType::class,
            'measured_value' => 'decimal:2',
            'threshold_value' => 'decimal:2',
            'triggered_at' => 'datetime',
            'last_triggered_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function sensorData(): BelongsTo
    {
        return $this->belongsTo(SensorData::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
