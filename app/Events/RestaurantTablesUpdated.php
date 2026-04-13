<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RestaurantTablesUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $restaurantId,
        public ?int $tableId = null,
        public string $status = 'updated',
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("restaurants.{$this->restaurantId}.tables")];
    }

    public function broadcastAs(): string
    {
        return 'tables.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'restaurant_id' => $this->restaurantId,
            'table_id' => $this->tableId,
            'status' => $this->status,
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }
}