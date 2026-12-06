
<?php

use App\Models\Alert;
use Livewire\Component;

new class extends Component {

        public function getAlertsProperty()
    {
        return Alert::with('device')
            ->latest('triggered_at')
            ->limit(3)
            ->get();
    }

    public function getHighlightedAlertProperty()
    {
        return Alert::with('device')
            ->whereIn('status', ['active', 'acknowledged'])
            ->whereIn('severity', ['critical', 'high'])
            ->latest('triggered_at')
            ->first();
    }

};

?>


<div wire:poll.10s.visible class="alert-card shadow-s flex-col">

    <div class="card-title mb-3.5">
        <p>Recent Alerts</p>

        <a href="{{ route('alerts') }}" class="card-title-right link">
            View All
        </a>
    </div>

    @if($this->highlightedAlert)
        @php $alert = $this->highlightedAlert; @endphp

        {{-- Highlighted Alert --}}
        <div class="p-4 rounded-xl border border-red-200 bg-red-50 mb-3">

            <div class="flex items-start justify-between gap-3">

                <div class="flex items-center gap-2">
                    <i data-lucide="triangle-alert"
                       class="w-5 h-5 text-red-600 shrink-0"></i>

                    <span class="text-xs font-bold uppercase text-red-600">
                        {{ $alert->severity }} Alert
                    </span>
                </div>

                <span class="text-xs text-red-600">
                    {{ ucfirst($alert->status) }}
                </span>

            </div>

            <p class="font-semibold text-gray-800 mt-2">
                {{ $alert->message ?? 'Threshold exceeded' }}
            </p>

            <div class="flex justify-between items-center mt-3 text-xs text-gray-500">
                <span>{{ $alert->device?->name ?? 'Unknown device' }}</span>
                <span>{{ $alert->triggered_at?->format('h:i A') }}</span>
            </div>

        </div>
    @endif

    {{-- Other Recent Alerts --}}
    <div class="flex flex-col gap-2">

        @forelse($this->alerts->reject(fn($item) =>
            $this->highlightedAlert && $item->id === $this->highlightedAlert->id
        )->take(2) as $alert)

            <div class="flex items-center justify-between gap-3 p-3 rounded-lg bg-gray-50">

                <div class="flex items-center gap-3 min-w-0">

                    <i data-lucide="alert-circle"
                       class="w-5 h-5 shrink-0
                       {{ $alert->severity === 'moderate' ? 'text-yellow-500' : 'text-orange-500' }}">
                    </i>

                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-800 capitalize">
                            {{ $alert->severity }} Alert
                        </p>

                        <p class="text-xs text-gray-500 truncate">
                            {{ $alert->message ?? 'Threshold exceeded' }}
                        </p>
                    </div>

                </div>

                <span class="text-xs text-gray-400 shrink-0">
                    {{ $alert->triggered_at?->format('h:i A') }}
                </span>

            </div>

        @empty

            @if(!$this->highlightedAlert)
                <p class="text-center text-sm text-gray-400 py-4">
                    No recent alerts
                </p>
            @endif

        @endforelse

    </div>

</div>

