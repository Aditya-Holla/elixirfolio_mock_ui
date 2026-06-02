<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class InteractiveBrokerLogs implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $connectionId;
    public $timestamp;

    public function __construct($userId, $connectionId = null)
    {
        $this->userId = $userId;
        $this->connectionId = $connectionId;
        $this->timestamp = now()->toIso8601String();
    }

    public function broadcastWith(): array
    {
        return [
            'user_id' => $this->userId,
            'connection_id' => $this->connectionId,
            'timestamp' => $this->timestamp,
        ];
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel("interactive-broker-connections.{$this->userId}.{$this->connectionId}");
    }

    public function broadcastAs(): string
    {
        return 'ib-logs';
    }
}
