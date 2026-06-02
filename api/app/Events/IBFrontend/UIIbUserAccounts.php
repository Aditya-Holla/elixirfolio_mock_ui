<?php

namespace App\Events\IBFrontend;

use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

class UIIbUserAccounts implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $accounts;
    public $userId;
    public $connectionId;

    /**
     * Create a new event instance.
     */
    public function __construct($accounts, $userId, $connectionId)
    {
        $this->accounts = $accounts;
        $this->userId = $userId;
        $this->connectionId = $connectionId;
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'saved' => true,
        ];
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): Channel
    {
        return new PrivateChannel("ib-connection.{$this->userId}.{$this->connectionId}");
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'ib-user-accounts';
    }
}
