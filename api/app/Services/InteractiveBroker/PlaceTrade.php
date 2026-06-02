<?php

namespace App\Services\InteractiveBroker;

use Illuminate\Http\Request;
use App\Events\IBFrontend\UIPlaceTrade;

class PlaceTrade
{
    public function handle(Request $request): array
    {
        info(['placed-trades' => $request->all()]);

        broadcast(new UIPlaceTrade($request->all()));
        return [
            'status' => 'trades got',
            'timestamp' => now()->toIso8601String(),
            'data' => $request->all(),
        ];
    }
}
