<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PredictionReceived implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public array $prediction
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('gas-monitoring'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'prediction.received';
    }

    public function broadcastWith(): array
    {
        return [
            'prediction' => $this->prediction,
        ];
    }
}
