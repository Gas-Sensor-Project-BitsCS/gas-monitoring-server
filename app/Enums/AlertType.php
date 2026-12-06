<?php

namespace App\Enums;

enum AlertType: string
{
    //
    case GAS_THRESHOLD = 'gas_threshold';
    case TEMPERATURE_THRESHOLD = 'temperature_threshold';
    case HUMIDITY_THRESHOLD = 'humidity_threshold';

    case DEVICE_OFFLINE = 'device_offline';
    case SENSOR_ERROR = 'sensor_error';
    
    /**
     * Get all values as a simple array for validation.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
