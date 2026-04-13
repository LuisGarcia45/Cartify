<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RestaurantOrdersUpdated implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $restaurantId,
        public ?int $orderId = null,
        public string $action = 'updated',
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("restaurants.{$this->restaurantId}.orders")];
    }

    public function broadcastAs(): string
    {
        return 'orders.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'restaurant_id' => $this->restaurantId,
            'order_id' => $this->orderId,
            'action' => $this->action,
            'broadcasted_at' => now()->toIso8601String(),
        ];
    }
}