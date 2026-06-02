<?php

namespace App\Services\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;

class RetirementAnalysisService
{
    public function get($params)
    {
        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/retirement-analysis', $params);

        if (!$response->ok()) {
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
