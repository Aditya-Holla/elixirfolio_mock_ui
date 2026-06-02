<?php

namespace App\Events\IBFrontend;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class IBGatewayLog implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $connectionId;
    public $level;
    public $message;

    public function __construct($data)
    {
        $this->userId = $data['user_id'] ?? null;
        $this->connectionId = $data['connection_id'] ?? null;
        $this->level = $data['level'] ?? 'INFO';
        $this->message = $data['message'] ?? '';
    }

    public function broadcastWith(): array
    {
        return [
            'level'   => $this->level,
            'message' => $this->message,
        ];
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel("ib-connection.{$this->userId}.{$this->connectionId}");
    }

    public function broadcastAs(): string
    {
        return 'ib-gateway-log';
    }
}
