<?php

namespace App\Http\Controllers\Darwin\V5\PlayerAnalysis;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Darwin\V5\Optimize\PlayerAnalysisV5Service;
use App\Http\Requests\Darwin\V5\PlayerAnalysis\PlayerAnalysisV5Request;

class PlayerAnalysisV5Controller extends Controller
{
    public function show(PlayerAnalysisV5Request $request)
    {

        $playerAnalysisConfiguration = [
            'optimizationId' => $request->input('optimization_id'),
            'period' => (int) $request->input('period'),
            'period_type' => $request->input('period_type'),
            'chartType' => $request->input('chart_type'),
            'samplingFrequency' => $request->input('sampling_frequency'),
            'analysisType' => $request->input('analysis_type'),
            'riskLevel' => $request->input('risk_level'),
            'riskLevels' => $request->input('risk_levels'),
            'indicators' => $request->input('indicators'),
            'include_players' => (bool) $request->input('include_players'),
            'initialInvestment' => $request->input('initial_investment'),
            'annualContribution' => $request->input('annual_contribution'),
            'years' => $request->input('years'),
            'accountType' => $request->input('account_type'),
            'withdrawalAmount' => $request->input('withdrawal_amount'),
            'inflationRate' => $request->input('inflation_rate'),
            'managementFee' => $request->input('management_fee'),
            'replayPreset' => $request->input('replay_preset'),
            'replayStartYear' => $request->input('replay_start_year'),
            'replayMode' => $request->input('replay_mode'),
        ];

        try {
            $response = (new PlayerAnalysisV5Service())->get($playerAnalysisConfiguration);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
