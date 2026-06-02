<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\TradesReceived;

class AccountTrades
{
    public function handle(Request $request): array
    {
        info(['account-trades' => $request->all()]);
        broadcast(new TradesReceived($request->all()));

        return [
            'status' => 'trades got',
            'timestamp' => now()->toIso8601String(),
            'data' => $request->all(),
        ];
    }
}
