<?php

namespace App\Http\Controllers\PlayerAnanlysis;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Optimize\PlayerAnalysisService;
use App\Http\Requests\PlayerAnalysis\PlayerAnalysisRequest;

class PlayerAnalysisController extends Controller
{
    public function show(PlayerAnalysisRequest $request)
    {
        $optimizationId = $request->input('optimization_id');
        $period = (int) $request->input('period');
        $chartType = $request->input('chart_type');
        $samplingFrequency = $request->input('sampling_frequency');
        $analysisType = $request->input('analysis_type');

        try {
            $response = (new PlayerAnalysisService())->get($optimizationId, $analysisType, $chartType, $samplingFrequency, $period);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
