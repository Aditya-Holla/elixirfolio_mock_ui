<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;


use App\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\InteractiveBrokerGateway\FetchInteractiveBrokerPositionRequest;
use App\Models\IBGateway\IBConnection;
use App\Events\InteractiveBrokerPositions;
use App\Models\IBGateway\Account\IbUserAccount;
use App\Models\IBGateway\Connection\Connection;

class InteractiveBrokerPositionController extends Controller
{
    public function __invoke(User $user, Connection $connection, IbUserAccount $account, FetchInteractiveBrokerPositionRequest $request)
    {
        $connection = IBConnection::where('user_id', $user->id)
            ->where('connection_id', $connection->id)
            ->where('connection_type', 'fargate')
            ->active()
            ->latest()
            ->first();

        if (!$connection) {
            return response()->json([
                'success' => false,
                'message' => 'No active IB Gateway connection found for this user',
                'user_id' => $user->id,
                'timestamp' => now()->toIso8601String(),
            ], 404);
        }

        $accountId = $account->account_id;
        $connectionId = $connection->connection_id;

        broadcast(new InteractiveBrokerPositions($user->id, $accountId, $connectionId));

        return response()->json([
            'message' => 'position request sent to IB Gateway!',
            'user_id' => $user->id,
            'account_id' => $accountId,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
