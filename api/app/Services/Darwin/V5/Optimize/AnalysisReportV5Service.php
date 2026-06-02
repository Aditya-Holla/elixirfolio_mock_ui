<?php

namespace App\Services\Darwin\V5\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class AnalysisReportV5Service
{
    public function get(array $analysisReportConfiguration)
    {
        $optimized_data = Cache::get($analysisReportConfiguration['optimization_id']);

        $analysisReportConfiguration['result_url'] = $optimized_data['result_url'];
        $analysisReportConfiguration['configuration'] = $optimized_data['darwin_state']['configuration'];

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/analysis-report', $analysisReportConfiguration);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response;
    }
}
