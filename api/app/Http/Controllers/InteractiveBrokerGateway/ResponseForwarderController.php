<?php

namespace App\Http\Controllers\InteractiveBrokerGateway;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\InteractiveBroker\PlaceTrade;
use App\Services\InteractiveBroker\AccountTrades;
use App\Services\InteractiveBroker\AccountDetails;
use App\Services\InteractiveBroker\GatewayLogs;
use App\Services\InteractiveBroker\IBUserAccounts;
use App\Services\InteractiveBroker\AccountPositions;

class ResponseForwarderController extends Controller
{
    public function __invoke(Request $request)
    {
        $services = [
            'account-details' => AccountDetails::class,
            'positions' => AccountPositions::class,
            'trades' => AccountTrades::class,
            'place-trades' => PlaceTrade::class,
            'ib-user-accounts' => IBUserAccounts::class,
            'ib-logs' => GatewayLogs::class,
        ];

        $serviceKey = $request->input('service');

        if (!isset($services[$serviceKey])) {
            return response()->json([
                'error' => 'Invalid service',
            ], 400);
        }

        $service = app($services[$serviceKey], ['request' => $request]);
        $service->handle($request);

        return response()->json([
            'status' => 'account IDs received',
            'timestamp' => now()->toIso8601String(),
            'data' => $request->all(),
        ]);
    }
}

