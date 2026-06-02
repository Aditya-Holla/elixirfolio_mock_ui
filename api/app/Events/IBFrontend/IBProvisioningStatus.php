<?php

namespace App\Events\IBFrontend;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class IBProvisioningStatus implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $userId,
        public readonly string $stage,
        public readonly string $message,
        public readonly ?int $connectionId = null,
    ) {}

    public function broadcastOn(): Channel
    {
        return new PrivateChannel("ib-connection.{$this->userId}.{$this->connectionId}");
    }

    public function broadcastAs(): string
    {
        return 'ib-provisioning-status';
    }

    public function broadcastWith(): array
    {
        return [
            'stage'   => $this->stage,
            'message' => $this->message,
        ];
    }
}
