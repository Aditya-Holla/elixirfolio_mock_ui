<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class SnaptradeAccountDetailsController extends Controller
{
    public function __invoke(User $user, Connection $connection): JsonResponse
    {
        $snaptradeConnection = $connection->snaptradeConnection()
            ->with('userAccounts')
            ->firstOrFail();
        $userAccount = $snaptradeConnection->userAccounts->first();

        return response()->json(['data' => [
            'balances' => $userAccount?->balances ?? [],
            'net_liquidation' => (float) ($userAccount?->net_liquidation ?? 0),
        ]]);
    }
}
