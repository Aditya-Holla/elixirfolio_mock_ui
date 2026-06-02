<?php

namespace App\Http\Controllers\Darwin\V5\PlayerAnalysis;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Services\Optimize\FearAndGreedService;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\Darwin\V5\PlayerAnalysis\ViewFearAndGreedRequest;

class FearAndGreedController extends Controller
{
    public function show(ViewFearAndGreedRequest $request)
    {
        $params = [
            'player_id' => $request->input('player_id'),
            'player_type' => $request->input('player_type'),
            'chart_type' => $request->input('chart_type'),
            'sampling_frequency' => $request->input('sampling_frequency'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
            'slippage_percentage' => $request->input('slippage_percentage')
        ];


        try {
            $response = (new FearAndGreedService())->get($params);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
