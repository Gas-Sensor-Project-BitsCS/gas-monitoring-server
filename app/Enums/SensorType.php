<?php

namespace App\Enums;

enum SensorType: string
{
    //
    case GAS = 'gas';
    case TEMPERATURE = 'temperature';
    case HUMIDITY = 'humidity';
}
