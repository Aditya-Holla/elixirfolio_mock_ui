<?php

namespace App\Services\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AnalysisReportService
{
    public function get($optimizationId, $reportConfiguration, $reportData)
    {
        $optimized_data = Cache::get($optimizationId);

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.report_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/player-analysis-report', [
                'optimization_id' => $optimizationId,
                'darwin_state' => $optimized_data['darwin_state'],
                'report_configuration' => $reportConfiguration,
                'report_data' => $reportData,

            ]);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response;
    }
}
