<?php

namespace App\Http\Controllers\Trading;

use App\Events\SnapTrade\SnaptradeConnectionReady;
use App\Http\Controllers\Controller;
use App\Models\SnapTrade\SnaptradeConnection;
use App\Models\SnapTrade\SnaptradeUser;
use App\Models\SnapTrade\SnaptradeUserAccount;
use App\Models\User;
use App\Services\SnapTrade\SnapTradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SnapTrade\ApiException;

class SnaptradeConnectionCallbackController extends Controller
{
    public function __invoke(User $user, Request $request, SnapTradeService $snapTrade): JsonResponse
    {
        $connectionId = $request->input('connection_id');

        $snaptradeUser = SnaptradeUser::where('user_id', $user->id)
            ->where('snaptrade_user_id', $request->input('snaptrade_user_id'))
            ->first();

        if (!$snaptradeUser) {
            return response()->json(['message' => 'SnapTrade user not found.'], 404);
        }

        $userId = $snaptradeUser->snaptrade_user_id;
        $userSecret = $snaptradeUser->snaptrade_user_secret;

        try {
            $accounts = $snapTrade->listAccounts(
                userId: $userId,
                userSecret: $userSecret,
            );
        } catch (ApiException $e) {
            return response()->json(['message' => 'Failed to fetch accounts: ' . $e->getMessage()], 422);
        }

        $matchedAccount = collect($accounts)->first(
            fn($account) => ($account['brokerage_authorization'] ?? null) === $connectionId
        );

        if (!$matchedAccount) {
            return response()->json(['message' => 'No account found matching this connection.'], 404);
        }

        $accountId = $matchedAccount['id'];

        DB::beginTransaction();

        try {
            $connection = $user->connections()->create([
                'name' => 'Connection ' . Str::upper(Str::random(6)),
                'custodian_id' => $snaptradeUser->custodian_id,
            ]);

            $snaptradeConnection = SnaptradeConnection::create([
                'connection_id' => $connection->id,
                'user_id' => $user->id,
                'snaptrade_user_id' => $snaptradeUser->id,
                'snaptrade_connection_id' => $connectionId,
            ]);

            $userAccount = SnaptradeUserAccount::create([
                'connection_id' => $snaptradeConnection->id,
                'account_id' => $accountId,
                'name' => $matchedAccount['name'] ?? null,
                'institution_account_id' => $matchedAccount['institution_account_id'] ?? null,
                'net_liquidation' => $matchedAccount['balance']['total']['amount'] ?? null,
            ]);

            $snaptradeUser->update(['connection_setup_at' => now()]); // informational only

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to save connection: ' . $e->getMessage()], 500);
        }

        // Populate cache before broadcasting so the account page has data ready
        try {
            $rawSecret = $snaptradeUser->getRawOriginal('snaptrade_user_secret');

            $balances = $snapTrade->getAccountBalances($userId, $rawSecret, $accountId);
            $accountDetails = $snapTrade->getAccountDetails($userId, $rawSecret, $accountId);
            $positions = $snapTrade->getAccountPositions($userId, $rawSecret, $accountId);
            $orders = $snapTrade->getAccountOrders($userId, $rawSecret, $accountId);

            $userAccount->update([
                'cash' => collect($balances)->sum('cash'),
                'net_liquidation' => (float) ($accountDetails['balance']['total']['amount'] ?? 0),
                'balances' => $balances,
                'positions' => $positions,
                'orders' => $orders,
            ]);
        } catch (ApiException) {
            // Cache population failed — user can manually refresh from the UI
        }

        broadcast(new SnaptradeConnectionReady($snaptradeConnection));

        return response()->json([
            'connection_id' => $connection->id,
            'account_id' => $accountId,
        ]);
    }
}
