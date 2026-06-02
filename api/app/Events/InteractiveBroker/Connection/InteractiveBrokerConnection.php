<?php

namespace App\Events\InteractiveBroker\Connection;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class InteractiveBrokerConnection implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $timestamp;
    public $connectionId;

    /**
     * Create a new event instance.
     */
    public function __construct($userId, $connectionId = null)
    {
        $this->userId = $userId;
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
            'connection_id' => $this->connectionId,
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
        return 'ib-user-accounts';
    }
}
