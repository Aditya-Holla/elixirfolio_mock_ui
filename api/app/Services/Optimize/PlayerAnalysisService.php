<?php

namespace App\Services\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class PlayerAnalysisService
{
    public function get($optimizationId, $analysisType, $chartType = null, $samplingFrequency = null, $period = null)
    {
        $optimized_data = Cache::get($optimizationId);

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.optimize_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/player-analysis', [
                'period' => $period,
                'chart_type' => $chartType,
                'analysis_type' => $analysisType,
                'sampling_frequency' => $samplingFrequency,
                'returns_url' => $optimized_data['returns_url'],
                'weights_url' => $optimized_data['weights_url'],
                'performances_url' => $optimized_data['performances_url'],
                'monthly_close_price_url' => $optimized_data['monthly_close_price_url'],
            ]);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
