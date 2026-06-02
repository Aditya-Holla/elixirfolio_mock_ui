<?php

namespace App\Http\Controllers\Ticker;

use Exception;
use App\Http\Controllers\Controller;
use App\Services\MirrorTrading\MirrorTradingService;
use App\Http\Requests\Ticker\TickerFieldsRequest;

class TickerFieldsController extends Controller
{
    public function __invoke(TickerFieldsRequest $request)
    {
        try {
            $mirrorTradingService = new MirrorTradingService();
            $data = $mirrorTradingService->getTickersFields($request->input('symbols'));

            return response()->json(['data' => $data]);
        } catch (Exception $e) {
            return response()->json(['message' => 'Failed to fetch ticker fields.'], $e->getCode() ?: 500);
        }
    }
}
