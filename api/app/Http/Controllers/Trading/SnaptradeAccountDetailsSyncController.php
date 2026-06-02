<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use App\Services\SnapTrade\SnapTradeService;
use Illuminate\Http\JsonResponse;
use SnapTrade\ApiException;

class SnaptradeAccountDetailsSyncController extends Controller
{
    public function __invoke(User $user, Connection $connection, SnapTradeService $snapTrade): JsonResponse
    {
        $snaptradeConnection = $connection->snaptradeConnection()
            ->with(['snaptradeUser', 'userAccounts'])
            ->firstOrFail();
        $snaptradeUser = $snaptradeConnection->snaptradeUser;
        $userAccount = $snaptradeConnection->userAccounts->first();

        $userId = $snaptradeUser->snaptrade_user_id;
        $userSecret = $snaptradeUser->getRawOriginal('snaptrade_user_secret');
        $accountId = $userAccount?->account_id;

        try {
            $balances = $snapTrade->getAccountBalances($userId, $userSecret, $accountId);
            $accountDetails = $snapTrade->getAccountDetails($userId, $userSecret, $accountId);
        } catch (ApiException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $totalCash = collect($balances)->sum('cash');
        $netLiquidation = (float) ($accountDetails['balance']['total']['amount'] ?? 0);

        $userAccount?->update([
            'cash' => $totalCash,
            'net_liquidation' => $netLiquidation,
            'balances' => $balances,
        ]);

        return response()->json(['data' => [
            'balances' => $balances,
            'net_liquidation' => $netLiquidation,
        ]]);
    }
}
