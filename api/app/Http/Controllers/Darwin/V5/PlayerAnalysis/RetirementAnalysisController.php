<?php

namespace App\Http\Controllers\Darwin\V5\PlayerAnalysis;

use Exception;
use App\Http\Controllers\Controller;
use App\Services\Optimize\RetirementAnalysisService;
use Symfony\Component\HttpFoundation\Response;
use App\Http\Requests\Darwin\V5\PlayerAnalysis\ViewRetirementAnalysisRequest;

class RetirementAnalysisController extends Controller
{
    public function show(ViewRetirementAnalysisRequest $request)
    {
        $params = [
            'player_id'          => $request->input('player_id'),
            'player_type'        => $request->input('player_type'),
            'initial_investment' => $request->input('initial_investment'),
            'annual_contribution'=> $request->input('annual_contribution'),
            'years'              => $request->input('years'),
            'account_type'       => $request->input('account_type'),
            'withdrawal_amount'  => $request->input('withdrawal_amount'),
            'inflation_rate'     => $request->input('inflation_rate'),
            'management_fee'     => $request->input('management_fee'),
            'return_penalty'     => $request->input('return_penalty'),
            'replay_preset'      => $request->input('replay_preset'),
            'replay_start_year'  => $request->input('replay_start_year'),
            'replay_mode'        => $request->input('replay_mode'),
        ];

        try {
            $response = (new RetirementAnalysisService())->get($params);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
