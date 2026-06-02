<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Models\IBGateway\Connection\Connection;
use App\Models\User;
use App\Services\SnapTrade\SnapTradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SnapTrade\ApiException;

class SnaptradeTradesController extends Controller
{
    public function __invoke(User $user, Connection $connection, Request $request, SnapTradeService $snapTrade): JsonResponse
    {
        $snaptradeConnection = $connection->snaptradeConnection()->with(['snaptradeUser', 'userAccounts'])->firstOrFail();
        $snaptradeUser = $snaptradeConnection->snaptradeUser;

        $userId = $snaptradeUser->snaptrade_user_id;
        $userSecret = $snaptradeUser->getRawOriginal('snaptrade_user_secret');
        $accountId = $snaptradeConnection->userAccounts->first()?->account_id;

        $trades = $request->input('trades', []);
        $results = [];
        $errors = [];

        foreach ($trades as $trade) {
            $ticker = $trade['ticker_symbol'] ?? '';

            try {
                $result = $snapTrade->placeOrder(
                    userId: $userId,
                    userSecret: $userSecret,
                    accountId: $accountId,
                    action: $trade['action'],
                    ticker: $ticker,
                    units: (float) $trade['quantity'],
                );
                $results[] = $result;
            } catch (ApiException $e) {
                $errors[] = ['symbol' => $ticker, 'error' => $e->getMessage()];
            }
        }

        if (empty($results) && ! empty($errors)) {
            return response()->json([
                'trades_count' => 0,
                'results' => [],
                'errors' => $errors,
            ], 422);
        }

        return response()->json([
            'trades_count' => count($results),
            'results' => $results,
            'errors' => $errors,
        ]);
    }
}
