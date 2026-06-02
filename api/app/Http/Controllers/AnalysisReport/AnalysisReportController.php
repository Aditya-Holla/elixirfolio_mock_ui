<?php

namespace App\Http\Controllers\AnalysisReport;

use Exception;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Optimize\AnalysisReportService;
use App\Http\Requests\AnalysisReport\AnalysisReportRequest;

class AnalysisReportController extends Controller
{
    public function show(AnalysisReportRequest $request)
    {
        $optimizationId = $request->input('optimizationId');
        $reportConfiguration = $request->input('reportConfiguration');
        $reportData = $request->input('reportData');

        try {
            $response = (new AnalysisReportService())->get($optimizationId, $reportConfiguration, $reportData);
            return response($response, Response::HTTP_OK)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'attachment');
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
