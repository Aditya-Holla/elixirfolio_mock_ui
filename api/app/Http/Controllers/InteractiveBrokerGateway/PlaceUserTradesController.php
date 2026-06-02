<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use Exception;
use App\Models\User;
use App\Events\PlaceTrade;
use App\Http\Controllers\Controller;
use App\Http\Requests\InteractiveBrokerGateway\PlaceUserTradesRequest;
use App\Models\IBGateway\IBConnection;
use App\Models\IBGateway\Account\IbUserAccount;
use App\Models\IBGateway\Connection\Connection;

class PlaceUserTradesController extends Controller
{
    public function __invoke(User $user, Connection $connection, IbUserAccount $account, PlaceUserTradesRequest $request)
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
        $trades = $request->input('trades');

        try {
            broadcast(new PlaceTrade($user->id, $accountId, $trades, $connectionId));

            return response()->json([
                'message' => 'Trades placement request sent.',
                'user_id' => $user->id,
                'trades_count' => count($trades),
                'timestamp' => now()->toIso8601String(),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }
}
