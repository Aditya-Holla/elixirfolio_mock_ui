<?php

namespace App\Http\Controllers\Darwin\V5\PlayerAnalysis;

use Exception;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Darwin\V5\Optimize\AnalysisReportV5Service;
use App\Http\Requests\Darwin\V5\PlayerAnalysis\AnalysisReportV5Request;

class AnalysisReportV5Controller extends Controller
{
    public function show(AnalysisReportV5Request $request)
    {
        $analysisReportConfiguration = [
            'optimization_id' => $request->input('optimization_id'),
            'report_type' => $request->input('report_type'),
            'report_configuration' => $request->input('report_configuration'),
            'report_data' => $request->input('report_data'),
        ];

        try {
            $response = (new AnalysisReportV5Service())->get($analysisReportConfiguration);
            return response($response, Response::HTTP_OK)
                ->withHeaders($response->headers());
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
