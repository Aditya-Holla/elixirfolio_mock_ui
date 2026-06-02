<?php

namespace App\Http\Controllers\InteractiveBrokerGateway\Connection;

use App\Http\Controllers\Controller;
use App\Events\IBFrontend\IBConnectionStatus;
use App\Models\IBGateway\IBConnection;
use App\Http\Requests\InteractiveBrokerGateway\Connection\IBConnectionStatusRequest;

class IBConnectionStatusController extends Controller
{
    public function __invoke(IBConnectionStatusRequest $request)
    {
        $connection = IBConnection::where('connection_id', $request->input('connection_id'))
            ->where('status', 'connecting')
            ->latest()
            ->first();

        if ($connection) {
            $connection->markAsConnected();
        }

        broadcast(new IBConnectionStatus($request->all()));
    }
}
