<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\GatewayLogsReceived;

class GatewayLogs
{
    public function handle(Request $request): array
    {
        $data = $request->all();

        broadcast(new GatewayLogsReceived($data));

        return [
            'status' => 'logs received',
            'timestamp' => now()->toIso8601String(),
        ];
    }
}
