<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use App\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\InteractiveBrokerGateway\FetchInteractiveBrokerLogsRequest;
use App\Events\InteractiveBrokerLogs;
use App\Models\IBGateway\IBConnection;
use App\Models\IBGateway\Connection\Connection;

class InteractiveBrokerLogsController extends Controller
{
    public function __invoke(User $user, Connection $connection, FetchInteractiveBrokerLogsRequest $request)
    {
        $ibConnection = IBConnection::where('user_id', $user->id)
            ->where('connection_id', $connection->id)
            ->where('connection_type', 'fargate')
            ->active()
            ->latest()
            ->first();

        if (!$ibConnection) {
            return response()->json([
                'success' => false,
                'message' => 'No active IB Gateway connection found for this user',
                'user_id' => $user->id,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        $connectionId = $ibConnection->connection_id;

        broadcast(new InteractiveBrokerLogs($user->id, $connectionId));

        return response()->json([
            'message' => 'logs request sent to IB Gateway!',
            'user_id' => $user->id,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
