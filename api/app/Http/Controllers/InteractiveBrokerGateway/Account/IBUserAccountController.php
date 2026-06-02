<?php

namespace App\Http\Controllers\InteractiveBrokerGateway\Account;

use Exception;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Http\Requests\InteractiveBrokerGateway\Account\FetchIBUserAccountsRequest;
use App\Models\IBGateway\IBConnection;
use App\Models\IBGateway\Connection\Connection;
use App\Events\InteractiveBroker\Connection\InteractiveBrokerConnection;

class IBUserAccountController extends Controller
{
    public function __invoke(User $user, Connection $connection, FetchIBUserAccountsRequest $request)
    {
        try {
            DB::beginTransaction();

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
                ], 404);
            }

            broadcast(new InteractiveBrokerConnection($user->id, $ibConnection->connection_id));

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                "data" => "Failed to establish interactive broker connection: {$e->getMessage()}"
            ], 500);
        }
    }
}
