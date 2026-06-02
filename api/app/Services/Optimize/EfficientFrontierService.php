<?php

namespace App\Services\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class EfficientFrontierService
{
    public function get($optimizationId, $fromDate = null, $toDate = null, $period = null)
    {
        $optimized_data = Cache::get($optimizationId);

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.optimize_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/efficient-frontier', [
                'monthly_close_price_url' => $optimized_data['monthly_close_price_url'],
                'date_range' => [
                    'from' => $fromDate,
                    'to' => $toDate
                ],
                'period' => $period
            ]);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
