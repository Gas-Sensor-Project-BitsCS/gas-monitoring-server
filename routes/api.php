<?php

use App\Http\Controllers\Api\SensorReadingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\DeviceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Events\PredictionReceived;
use App\Models\Device;
use App\Models\MlPrediction;

use Illuminate\Support\Facades\Validator;

Route::post('/sensor-readings', [SensorReadingController::class,'store']);
Route::get('/sensor-readings/latest',[DashboardController::class,'latestSensorData']);
Route::get('/alerts', [AlertController::class, 'index']);
Route::get(
    '/devices/{device}',
    [DeviceController::class, 'show']
);
Route::put(
    '/devices/{device}/thresholds',
    [DeviceController::class, 'updateThresholds']
);


Route::post('/internal/reverb-auth', function (Request $request) {

    // Verify Python service token
    $expectedToken = config('services.ml_service.token');
    $providedToken = $request->header('X-ML-Service-Token');

    abort_unless(
        is_string($expectedToken) &&
        is_string($providedToken) &&
        hash_equals($expectedToken, $providedToken),
        401,
        'Unauthorized ML service'
    );

    // Validate subscription request
    $validated = $request->validate([
        'socket_id' => ['required', 'string'],
        'channel_name' => [
            'required',
            'string',
            'in:private-gas-monitoring'
        ],
    ]);

    // Get Reverb credentials from Laravel configuration
    $reverb = config('broadcasting.connections.reverb');

    $key = $reverb['key'];
    $secret = $reverb['secret'];

    // Generate Pusher-compatible private channel signature
    $signature = hash_hmac(
        'sha256',
        $validated['socket_id'] . ':' . $validated['channel_name'],
        $secret
    );

    return response()->json([
        'auth' => $key . ':' . $signature
    ]);
});

Route::post('/internal/ml-predictions', function (Request $request) {

    // 1. Authenticate ML service
    $expectedToken = config('services.ml_service.token');
    $providedToken = $request->header('X-ML-Service-Token');

    abort_unless(
        is_string($expectedToken) &&
        is_string($providedToken) &&
        hash_equals($expectedToken, $providedToken),
        401,
        'Unauthorized ML service'
    );

    // 2. Validate incoming prediction
    $validated = $request->validate([
        'device_id' => ['required', 'integer', 'exists:devices,id'],
        'device_uid' => ['required', 'string', 'exists:devices,uid'],

        'prediction' => ['required', 'in:Critical,Warning,Normal'],
        'confidence' => ['required', 'numeric', 'between:0,100'],

        'gas_value' => ['required', 'numeric'],
        'temperature' => ['required', 'numeric'],
        'humidity' => ['required', 'numeric'],

        'recorded_at' => ['nullable', 'date'],
    ]);

    // 3. Verify device ID and UID belong to the same device
    $device = Device::query()
        ->where('id', $validated['device_id'])
        ->where('uid', $validated['device_uid'])
        ->firstOrFail();

    // 4. Store only Warning and Critical predictions
    if (in_array($validated['prediction'], ['Warning', 'Critical'])) {

        MlPrediction::create([
            'device_id' => $device->id,
            'prediction' => $validated['prediction'],
            'confidence' => $validated['confidence'],
            'gas_value' => $validated['gas_value'],
            'temperature' => $validated['temperature'],
            'humidity' => $validated['humidity'],
            'predicted_at' => $validated['recorded_at'] ?? now(),
        ]);
    }

    // 5. Broadcast ALL predictions, including Normal
    event(new PredictionReceived($validated));

    return response()->json([
        'success' => true,
        'message' => 'Prediction processed successfully',
        'stored' => in_array(
            $validated['prediction'],
            ['Warning', 'Critical']
        ),
    ]);
});