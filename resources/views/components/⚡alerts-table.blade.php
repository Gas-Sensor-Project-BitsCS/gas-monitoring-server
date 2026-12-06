
<?php

use App\Models\Alert;
use App\Models\Device;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {

    use WithPagination;

    public $search = '';
    public $status = '';
    public $severity = '';
    public $alertType = '';
    public $deviceId = '';

    public $selectedAlertId = null;
    public $showAlertModal = false;

    public function updated($property): void
    {
        if (in_array($property, [
            'search',
            'status',
            'severity',
            'alertType',
            'deviceId',
        ])) {
            $this->resetPage();
        }
    }

    public function getAlertsProperty()
    {
        return Alert::query()
            ->with('device')
            ->when($this->status !== '', function ($query) {
                $query->where('status', $this->status);
            })
            ->when($this->severity !== '', function ($query) {
                $query->where('severity', $this->severity);
            })
            ->when($this->alertType !== '', function ($query) {
                $query->where('alert_type', $this->alertType);
            })
            ->when($this->deviceId !== '', function ($query) {
                $query->where('device_id', $this->deviceId);
            })
            ->when($this->search !== '', function ($query) {
                $search = trim($this->search);

                $query->where(function ($q) use ($search) {
                    $q->where('message', 'like', "%{$search}%")
                        ->orWhereHas('device', function ($deviceQuery) use ($search) {
                            $deviceQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('uid', 'like', "%{$search}%");
                        });

                    if (is_numeric($search)) {
                        $q->orWhere('id', (int) $search);
                    }
                });
            })
            ->latest('triggered_at')
            ->paginate(15);
    }

    public function getDevicesProperty()
    {
        return Device::orderBy('name')->get(['id', 'name']);
    }

    public function severityClass(string $severity): string
    {
        return match ($severity) {
            'critical' => 'bg-red-200 text-red-800',
            'high' => 'bg-orange-200 text-orange-800',
            'moderate' => 'bg-yellow-200 text-yellow-800',
            default => 'bg-gray-200 text-gray-800',
        };
    }

    public function statusClass(string $status): string
    {
        return match ($status) {
            'active' => 'bg-red-100 text-red-700',
            'acknowledged' => 'bg-blue-100 text-blue-700',
            'resolved' => 'bg-green-100 text-green-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function showAlertDetails(int $alertId): void
    {
        $alert = Alert::findOrFail($alertId);

        $this->selectedAlertId = $alert->id;
        $this->showAlertModal = true;
    }

    public function closeAlertDetails(): void
    {
        $this->showAlertModal = false;
        $this->selectedAlertId = null;
    }

    public function getSelectedAlertProperty()
    {
        if (!$this->selectedAlertId) {
            return null;
        }

        return Alert::with([
            'device',
            'acknowledgedBy',
            'sensorData',
        ])->find($this->selectedAlertId);
    }

    public function acknowledgeAlert(int $alertId): void
    {
        $alert = Alert::findOrFail($alertId);

        if ($alert->status !== 'active') {
            return;
        }

        $alert->update([
            'status' => 'acknowledged',
            'acknowledged_at' => now(),
            'acknowledged_by' => auth()->id(),
        ]);
    }

    public function resolveAlert(int $alertId): void
    {
        $alert = Alert::findOrFail($alertId);

        if (!in_array($alert->status, ['active', 'acknowledged'])) {
            return;
        }

        $alert->update([
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);
    }

};
?>

<div>

    <div class="card p-2.5 w-full">

        {{-- Filters --}}
        <div class="flex flex-wrap items-center gap-3 justify-between pb-4">

            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search alert or device..."
                class="border rounded-lg p-2"
            >

            <div class="flex flex-wrap gap-3">

                <select wire:model.live="status" class="border rounded-lg p-2">
                    <option value="">All Status</option>
                    <option value="active">Active</option>
                    <option value="acknowledged">Acknowledged</option>
                    <option value="resolved">Resolved</option>
                </select>

                <select wire:model.live="severity" class="border rounded-lg p-2">
                    <option value="">All Severity</option>
                    <option value="critical">Critical</option>
                    <option value="high">High</option>
                    <option value="moderate">Moderate</option>
                </select>

                <select wire:model.live="alertType" class="border rounded-lg p-2">
                    <option value="">All Alert Types</option>

                    @foreach(\App\Enums\AlertType::cases() as $type)
                        <option value="{{ $type->value }}">
                            {{ ucwords(str_replace('_', ' ', $type->value)) }}
                        </option>
                    @endforeach
                </select>

                <select wire:model.live="deviceId" class="border rounded-lg p-2">
                    <option value="">All Devices</option>

                    @foreach($this->devices as $device)
                        <option value="{{ $device->id }}">
                            {{ $device->name }}
                        </option>
                    @endforeach
                </select>

            </div>
        </div>

        {{-- Alerts table --}}
        <div class="users-table w-full overflow-x-auto">

            <table class="w-full text-left text-sm border border-gray-200">

                <thead class="bg-gray-200 ">
                    <tr>
                        <th class="p-2">ID</th>
                        <th class="p-2">Severity</th>
                        <th class="p-2">Alert Type</th>
                        {{-- <th class="p-2">Sensor</th> --}}
                        <th class="p-2">Message</th>
                        <th class="p-2">Device</th>
                        <th class="p-2">Value</th>
                        <th class="p-2">Status</th>
                        <th class="p-2">Triggered At</th>
                        <th class="p-2">Resolved At</th>
                        <th class="p-2">Actions</th>
                    </tr>
                </thead>

                <tbody class="text-xs">

                    @forelse($this->alerts as $alert)

                        <tr wire:key="alert-{{ $alert->id }}"
                            class="border-b border-gray-100">

                            <td class="p-2 whitespace-nowrap">
                                #ALT-{{ $alert->id }}
                            </td>

                            <td class="p-1">
                                <span class="rounded-full px-2 py-1 text-xs font-medium {{ $this->severityClass($alert->severity) }}">
                                    {{ ucfirst($alert->severity) }}
                                </span>
                            </td>

                            <td class="p-1 whitespace-nowrap">
                                {{ ucwords(str_replace('_', ' ', $alert->alert_type->value)) }}
                            </td>

                            {{-- <td class="p-1">
                                {{ $alert->sensor_type?->value
                                    ? ucfirst($alert->sensor_type->value)
                                    : '—' }}
                            </td> --}}

                            <td class="p-1 min-w-48">
                                {{ $alert->message ?? 'No description available' }}
                            </td>

                            <td class="p-1 whitespace-nowrap">
                                {{ $alert->device->name ?? 'Unknown Device' }}
                            </td>

                            <td class="p-1 whitespace-nowrap">
                                {{ $alert->measured_value ?? '—' }}
                            </td>

                            <td class="p-1">
                                <span class="rounded-full px-2 py-1 text-xs font-medium {{ $this->statusClass($alert->status) }}">
                                    {{ ucfirst($alert->status) }}
                                </span>
                            </td>

                            <td class="p-1 whitespace-nowrap">
                                {{ $alert->triggered_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="p-1 whitespace-nowrap">
                                {{ $alert->resolved_at?->format('d M Y, h:i A') ?? '—' }}
                            </td>

                            <td class="p-3">
                                <div class="flex items-center gap-2">

                                    {{-- View Details --}}
                                    <button
                                        type="button"
                                        wire:click="showAlertDetails({{ $alert->id }})"
                                        title="View details"
                                        aria-label="View alert details"
                                        class="p-2 rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition"
                                    >
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </button>

                                    {{-- Acknowledge --}}
                                    @if($alert->status === 'active')
                                        <button
                                            type="button"
                                            wire:click="acknowledgeAlert({{ $alert->id }})"
                                            wire:loading.attr="disabled"
                                            title="Acknowledge alert"
                                            aria-label="Acknowledge alert"
                                            class="p-2 rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition"
                                        >
                                            <i data-lucide="check-check" class="w-4 h-4"></i>
                                        </button>
                                    @endif

                                    {{-- Resolve --}}
                                    @if(in_array($alert->status, ['active', 'acknowledged']))
                                        <button
                                            type="button"
                                            wire:click="resolveAlert({{ $alert->id }})"
                                            wire:confirm="Are you sure you want to resolve this alert?"
                                            wire:loading.attr="disabled"
                                            title="Resolve alert"
                                            aria-label="Resolve alert"
                                            class="p-2 rounded-lg text-gray-500 hover:text-green-600 hover:bg-green-50 transition"
                                        >
                                            <i data-lucide="check-circle" class="w-4 h-4"></i>
                                        </button>
                                    @endif

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="10" class="text-center p-5 text-gray-500">
                                No alerts found.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pagination --}}
        <div class="mt-4">
            {{ $this->alerts->links() }}
        </div>

        {{-- Alert Detail Modal --}}
        @if($showAlertModal && $this->selectedAlert)

        @php
            $alert = $this->selectedAlert;
        @endphp

        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            wire:click.self="closeAlertDetails"
        >
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">

                {{-- Header --}}
                <div class="flex justify-between items-center p-2.5 border-b">
                    <div>
                        <h2 class="text-xl font-semibold">Alert Details</h2>
                        <p class="text-sm text-gray-500">
                            #ALT-{{ $alert->id }}
                        </p>
                    </div>

                    <button
                        type="button"
                        wire:click="closeAlertDetails"
                        class="text-gray-500 hover:text-gray-800 text-xl"
                    >
                        &times;
                    </button>
                </div>

                <div class="p-5 space-y-6">

                    {{-- Alert summary --}}
                    <div>
                        <div class="flex flex-wrap gap-2 mb-3">

                            <span class="px-3 py-1 rounded-full text-sm
                                {{ match($alert->severity) {
                                    'critical' => 'bg-red-100 text-red-700',
                                    'high' => 'bg-orange-100 text-orange-700',
                                    'moderate' => 'bg-yellow-100 text-yellow-700',
                                    default => 'bg-gray-100 text-gray-700',
                                } }}">
                                {{ ucfirst($alert->severity) }}
                            </span>

                            <span class="px-3 py-1 rounded-full text-sm
                                {{ match($alert->status) {
                                    'active' => 'bg-red-100 text-red-700',
                                    'acknowledged' => 'bg-blue-100 text-blue-700',
                                    'resolved' => 'bg-green-100 text-green-700',
                                    default => 'bg-gray-100 text-gray-700',
                                } }}">
                                {{ ucfirst($alert->status) }}
                            </span>

                        </div>

                        <h3 class="text-lg font-semibold">
                            {{ $alert->message ?? 'Alert details unavailable' }}
                        </h3>

                        <p class="text-sm text-gray-500 mt-1">
                            {{ ucwords(str_replace('_', ' ', $alert->alert_type->value)) }}
                        </p>
                    </div>

                    {{-- Device information --}}
                    <div>
                        <h3 class="font-semibold mb-3">Device Information</h3>

                        <div class="grid grid-cols-2 gap-4 bg-gray-50 rounded-lg p-4">

                            <div>
                                <p class="text-sm text-gray-500">Device Name</p>
                                <p class="font-medium">
                                    {{ $alert->device->name ?? 'Unknown Device' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">Device UID</p>
                                <p class="font-medium break-all">
                                    {{ $alert->device->uid ?? '—' }}
                                </p>
                            </div>

                        </div>
                    </div>

                    {{-- Sensor information --}}
                    <div>
                        <h3 class="font-semibold mb-3">Sensor Information</h3>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">

                            <div class="bg-gray-50 rounded-lg p-3">
                                <p class="text-sm text-gray-500">Sensor</p>
                                <p class="font-medium">
                                    {{ $alert->sensor_type?->value
                                        ? ucfirst($alert->sensor_type->value)
                                        : '—' }}
                                </p>
                            </div>

                            <div class="bg-gray-50 rounded-lg p-3">
                                <p class="text-sm text-gray-500">Measured Value</p>
                                <p class="font-medium">
                                    {{ $alert->measured_value ?? '—' }}
                                </p>
                            </div>

                            <div class="bg-gray-50 rounded-lg p-3">
                                <p class="text-sm text-gray-500">Threshold</p>
                                <p class="font-medium">
                                    {{ $alert->threshold_value ?? '—' }}
                                </p>
                            </div>

                        </div>

                        <div class="mt-3 text-sm text-gray-500">
                            Sensor reading ID:
                            {{ $alert->sensor_data_id ?? '—' }}
                        </div>
                    </div>

                    {{-- Timeline --}}
                    <div>
                        <h3 class="font-semibold mb-3">Incident Timeline</h3>

                        <div class="border-l-2 border-gray-200 ml-2 space-y-5 pl-5">

                            <div>
                                <p class="font-medium">Alert Triggered</p>
                                <p class="text-sm text-gray-500">
                                    {{ $alert->triggered_at?->format('d M Y, h:i:s A') ?? '—' }}
                                </p>
                            </div>

                            @if($alert->last_triggered_at)
                                <div>
                                    <p class="font-medium">Last Updated</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $alert->last_triggered_at->format('d M Y, h:i:s A') }}
                                    </p>
                                </div>
                            @endif

                            @if($alert->acknowledged_at)
                                <div>
                                    <p class="font-medium">Acknowledged</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $alert->acknowledged_at->format('d M Y, h:i:s A') }}
                                    </p>

                                    <p class="text-sm text-gray-500">
                                        By: {{ $alert->acknowledgedBy->name ?? 'Unknown User' }}
                                    </p>
                                </div>
                            @endif

                            @if($alert->resolved_at)
                                <div>
                                    <p class="font-medium text-green-700">
                                        Alert Resolved
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        {{ $alert->resolved_at->format('d M Y, h:i:s A') }}
                                    </p>
                                </div>
                            @endif

                        </div>
                    </div>

                </div>

                {{-- Footer --}}
                <div class="flex justify-end p-2.5 border-t">
                    <button
                        type="button"
                        wire:click="closeAlertDetails"
                        class="px-4 py-2 rounded-lg bg-gray-100 hover:bg-gray-200"
                    >
                        Close
                    </button>
                </div>

            </div>
        </div>

    @endif

    </div>

</div>
