<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use App\Services\SnapTrade\SnapTradeService;
use Illuminate\Http\JsonResponse;
use SnapTrade\ApiException;

class SnaptradeOrdersSyncController extends Controller
{
    public function __invoke(User $user, Connection $connection, SnapTradeService $snapTrade): JsonResponse
    {
        $snaptradeConnection = $connection->snaptradeConnection()
            ->with(['snaptradeUser', 'userAccounts'])
            ->firstOrFail();
        $snaptradeUser = $snaptradeConnection->snaptradeUser;
        $userAccount = $snaptradeConnection->userAccounts->first();

        try {
            $orders = $snapTrade->getAccountOrders(
                userId: $snaptradeUser->snaptrade_user_id,
                userSecret: $snaptradeUser->getRawOriginal('snaptrade_user_secret'),
                accountId: $userAccount?->account_id,
            );
        } catch (ApiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $userAccount?->update(['orders' => $orders]);

        return response()->json(['data' => $orders]);
    }
}
