<?php

namespace App\Events\SnapTrade;

use App\Http\Resources\SnapTrade\SnaptradeConnectionResource;
use App\Models\SnapTrade\SnaptradeConnection;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SnaptradeConnectionReady implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public SnaptradeConnection $snaptradeConnection)
    {
    }

    public function broadcastOn(): Channel
    {
        return new PrivateChannel("snaptrade-connection.{$this->snaptradeConnection->user_id}");
    }

    public function broadcastAs(): string
    {
        return 'snaptrade-connection-ready';
    }

    public function broadcastWith(): array
    {
        $this->snaptradeConnection->loadMissing('snaptradeUser');

        return (new SnaptradeConnectionResource($this->snaptradeConnection))
            ->toArray(request());
    }
}
