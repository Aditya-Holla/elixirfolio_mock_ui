<?php

namespace App\Events\IBFrontend;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class GatewayLogsReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $connectionId;
    public $logs;

    public function __construct($data)
    {
        $this->userId = $data['user_id'];
        $this->connectionId = $data['connection_id'];
        $this->logs = $data['logs'] ?? [];
    }

    public function broadcastWith(): array
    {
        return [
            'logs' => $this->logs,
        ];
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel("ib-connection.{$this->userId}.{$this->connectionId}");
    }

    public function broadcastAs(): string
    {
        return 'gateway-logs-data';
    }
}
