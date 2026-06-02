<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class PlaceTrade implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $connectionId;
    public $accountId;
    public $trades;
    public $timestamp;

    /**
     * Create a new event instance.
     */
    public function __construct($userId, $accountId, $trades, $connectionId = null)
    {
        $this->userId = $userId;
        $this->accountId = $accountId;
        $this->trades = $trades;
        $this->connectionId = $connectionId;
        $this->timestamp = now()->toIso8601String();
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'account_id' => $this->accountId,
            'connection_id' => $this->connectionId,
            'trades' => $this->trades,
            'timestamp' => $this->timestamp,
        ];
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel("interactive-broker-connections.{$this->userId}.{$this->connectionId}");
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'place_trades';
    }
}
