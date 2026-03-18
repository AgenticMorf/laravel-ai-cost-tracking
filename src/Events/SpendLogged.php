<?php

namespace AgenticMorf\AiCostTracking\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use AgenticMorf\AiCostTracking\Models\SpendLog;

class SpendLogged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public SpendLog $spendLog
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel(config('ai-cost-tracking.broadcast_channel', 'global.spend.updated')),
        ];
    }

    public function broadcastAs(): string
    {
        return 'spend.logged';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->spendLog->id,
            'model' => $this->spendLog->model,
            'spend' => (float) $this->spendLog->spend,
            'created_at' => $this->spendLog->created_at?->toIso8601String(),
        ];
    }
}
