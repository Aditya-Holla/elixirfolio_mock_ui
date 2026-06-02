<?php

namespace App\Services\Darwin\V5\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class StrategyOptimizeV5Service
{
    public function optimize($configuration)
    {
        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(600)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/optimize', $configuration);

        if (!$response->ok()) {
            throw new Exception($response->body());
        }

        return $response->json('data');
    }

    public function get($optimizationId)
    {
        return Cache::get($optimizationId);
    }
}
