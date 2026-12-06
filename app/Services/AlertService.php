<?php

namespace App\Services;

use App\Enums\AlertType;
use App\Enums\SensorType;
use App\Models\Alert;
use App\Models\Device;
use App\Models\SensorData;
use Illuminate\Support\Facades\DB;

class AlertService
{
    /**
     * Process all sensor values for a device.
     *
     * Returns the alerts created, updated, or resolved.
     */
    public function process(SensorData $reading, Device $device): array
    {
        return DB::transaction(function () use ($reading, $device) {

            // Lock the device while processing its incidents.
            $device = Device::whereKey($device->id)
                ->lockForUpdate()
                ->firstOrFail();

            $sensors = [
                [
                    'type' => SensorType::GAS->value,
                    'alert_type' => AlertType::GAS_THRESHOLD->value,
                    'value' => $reading->gas_value,
                    'moderate' => $device->gas_mod_threshold,
                    'high' => $device->gas_threshold,
                    'unit' => 'PPM',
                ],
                [
                    'type' => SensorType::TEMPERATURE->value,
                    'alert_type' => AlertType::TEMPERATURE_THRESHOLD->value,
                    'value' => $reading->temperature,
                    'moderate' => $device->temperature_mod_threshold,
                    'high' => $device->temperature_threshold,
                    'unit' => '°C',
                ],
                [
                    'type' => SensorType::HUMIDITY->value,
                    'alert_type' => AlertType::HUMIDITY_THRESHOLD->value,
                    'value' => $reading->humidity,
                    'moderate' => $device->humidity_mod_threshold,
                    'high' => $device->humidity_threshold,
                    'unit' => '%',
                ],
            ];

            $processedAlerts = [];

            foreach ($sensors as $sensor) {
                $alert = $this->processSensor($reading, $device, $sensor);

                if ($alert) {
                    $processedAlerts[] = $alert;
                }
            }

            return $processedAlerts;
        });
    }

    /**
     * Process one sensor type.
     */
    private function processSensor(
        SensorData $reading,
        Device $device,
        array $sensor
    ): ?Alert {

        $value = $sensor['value'];
        $moderateThreshold = $sensor['moderate'];
        $highThreshold = $sensor['high'];

        // Ignore missing sensor values or unconfigured thresholds.
        if (
            !is_numeric($value) ||
            !is_numeric($highThreshold)
        ) {
            return null;
        }

        $value = (float) $value;
        $highThreshold = (float) $highThreshold;

        // If no separate moderate threshold exists,
        // use the high threshold as the minimum alert threshold.
        $moderateThreshold = is_numeric($moderateThreshold)
            ? (float) $moderateThreshold
            : $highThreshold;

        $severity = $this->calculateSeverity(
            $value,
            $moderateThreshold,
            $highThreshold
        );

        // Find the existing incident for this device and sensor.
        $alert = Alert::where('device_id', $device->id)
            ->where('alert_type', $sensor['alert_type'])
            ->whereIn('status', ['active', 'acknowledged'])
            ->lockForUpdate()
            ->latest('id')
            ->first();

        // Sensor has returned to its safe range.
        if ($severity === null) {

            if (!$alert) {
                return null;
            }

            $alert->update([
                'status' => 'resolved',
                'resolved_at' => now(),
            ]);

            return $alert;
        }

        $thresholdValue = match ($severity) {
            'moderate' => $moderateThreshold,
            'high' => $highThreshold,
            'critical' => $highThreshold * 1.5,
        };

        $message = ucfirst($sensor['type'])
            . ' value is '
            . $severity
            . ': '
            . $value
            . ' '
            . $sensor['unit'];

        $data = [
            'sensor_data_id' => $reading->id,
            'sensor_type' => $sensor['type'],
            'measured_value' => $value,
            'threshold_value' => $thresholdValue,
            'severity' => $severity,
            'message' => $message,
            'last_triggered_at' => now(),
        ];

        // Update the existing incident.
        if ($alert) {
            $alert->update($data);

            return $alert->fresh();
        }

        // Create a new incident.
        return Alert::create(array_merge($data, [
            'device_id' => $device->id,
            'alert_type' => $sensor['alert_type'],
            'status' => 'active',
            'triggered_at' => now(),
        ]));
    }

    /**
     * Determine the current severity.
     */
    private function calculateSeverity(
        float $value,
        float $moderateThreshold,
        float $highThreshold
    ): ?string {

        if ($value >= $highThreshold * 1.5) {
            return 'critical';
        }

        if ($value >= $highThreshold) {
            return 'high';
        }

        if ($value >= $moderateThreshold) {
            return 'moderate';
        }

        return null;
    }
}
