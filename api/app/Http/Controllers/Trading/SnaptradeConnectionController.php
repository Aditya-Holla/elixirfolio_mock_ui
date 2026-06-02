<?php

namespace App\Http\Controllers\Trading;

use App\Http\Controllers\Controller;
use App\Models\IBGateway\Custodian;
use App\Models\SnapTrade\SnaptradeUser;
use App\Models\User;
use App\Http\Requests\Trading\SnaptradeConnectionRequest;
use App\Services\SnapTrade\SnapTradeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use SnapTrade\ApiException;

class SnaptradeConnectionController extends Controller
{
    public function __invoke(User $user, SnaptradeConnectionRequest $request, SnapTradeService $snapTrade): JsonResponse
    {
        $custodian = Custodian::findOrFail($request->input('custodian_id'));

        $snaptradeUserId = implode('_', [
            $user->id,
            $custodian->slug,
            Str::random(8),
        ]);

        try {
            $registration = $snapTrade->registerUser($snaptradeUserId);
        } catch (ApiException $e) {
            return response()->json(['message' => 'Failed to register SnapTrade user: ' . $e->getMessage()], 422);
        }

        $snaptradeUser = SnaptradeUser::create([
            'user_id' => $user->id,
            'custodian_id' => $custodian->id,
            'snaptrade_user_id' => $registration['user_id'],
            'snaptrade_user_secret' => $registration['user_secret'],
        ]);

        try {
            $portal = $snapTrade->getConnectionPortalUrl(
                userId: $snaptradeUser->snaptrade_user_id,
                userSecret: $snaptradeUser->snaptrade_user_secret,
                options: [
                    'broker' => strtoupper($custodian->slug),
                    'connection_type' => $request->input('connection_type', 'trade'),
                    'redirect_uri' => config('snaptrade.redirect_url') . '/trading',
                ],
            );
        } catch (ApiException $e) {
            return response()->json(['message' => 'Failed to generate connection portal URL: ' . $e->getMessage()], 422);
        }

        return response()->json([
            'redirect_uri' => $portal['redirect_uri'],
            'snaptrade_user_id' => $snaptradeUser->snaptrade_user_id,
        ]);
    }
}
