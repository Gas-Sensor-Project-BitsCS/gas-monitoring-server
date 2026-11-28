<?php

use Livewire\Component;
use Livewire\Attributes\Computed;
use App\Models\Device;
use App\Models\SensorData;

new class extends Component
{
    #[Computed]
    public function stats(): array
    {
        $total = Device::count();

        // Devices that have sent a reading within the last 15 seconds
        $onlineDeviceIds = SensorData::query()
            ->where('recorded_at', '>=', now()->subSeconds(15))
            ->distinct()
            ->pluck('device_id');

        $online = Device::whereIn('id', $onlineDeviceIds)->count();

        return [
            'total' => $total,
            'online' => $online,
            'offline' => $total - $online,
            'readings_today' => SensorData::whereDate(
                'recorded_at',
                today()
            )->count(),
            'total_readings' => SensorData::count(),
        ];
    }
};
?>

<div class="p-5 w-full" wire:poll.10s>
    <div class="info-data flex justify-center">

        {{-- Total Devices --}}
        <div class="card flex flex-row flex-1 justify-between shadow-s">
            
            <div class="info ">
                <h3 class="card-title pb-3">Total Devices</h3>
                <h1 class="text-purple-700 pb-3">{{ number_format($this->stats['total']) }}</h1>
                <p>All registered devices</p>
            </div>
            <div class="card-icon text-purple-700 bg-purple-100">
                <i data-lucide="cpu"></i>
            </div>
        </div>

        {{-- Online Devices --}}
        <div class="card shadow-s flex flex-row flex-1 justify-between">
            
            <div>
                <h3 class="card-title pb-3">Online Devices</h3>
                <h1 class="text-green-500 pb-3">{{ number_format($this->stats['online']) }}</h1>
                <p>Currently reporting</p>
            </div>
            <div class="card-icon text-green-500 bg-green-100">
                <i data-lucide="wifi"></i>
            </div>
        </div>

        {{-- Offline Devices --}}
        <div class="card shadow-s flex flex-row flex-1 justify-between">
            
            <div class="Offline">
                <h3 class="card-title pb-3">Offline Devices</h3>
                <h1 class="text-red-500 pb-3">{{ number_format($this->stats['offline']) }}</h1>
                <p>Not responding</p>
            </div>
            <div class="card-icon text-red-500 bg-red-100">
                <i data-lucide="wifi-off"></i>
            </div>
        </div>

        {{-- Readings Today --}}
        <div class="card shadow-s flex flex-row flex-1 justify-between">
            <div>
                <h3 class="card-title pb-3">Readings Today</h3>
                <h1 class="text-blue-600 pb-3">{{ number_format($this->stats['readings_today']) }}</h1>
                <p>Received today</p>
            </div>
            <div class="card-icon text-blue-600 bg-blue-100">
                <i data-lucide="activity"></i>
            </div>
        </div>

        {{-- Total Readings --}}
        <div class="card shadow-s flex flex-row flex-1 justify-between">

            <div>
                <h3 class="card-title pb-3">Total Readings</h3>
                <h1 class="text-pink-500 pb-3">{{ number_format($this->stats['total_readings']) }}</h1>
                <p>All recorded readings</p>
            </div>
            <div class="card-icon text-pink-500 bg-pink-100">
                <i data-lucide="database"></i>
            </div>
        </div>

    </div>
</div>