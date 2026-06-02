<?php

namespace App\Services\Darwin\V5\Optimize;

use Exception;
use Illuminate\Support\Facades\Http;

class ChaosMonkeyAnalysisV5Service
{
    public function get($chaosConfiguration)
    {

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(120)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/chaos-monkey-analysis', [
                'configuration' => $chaosConfiguration['configuration'],
                'players' => $chaosConfiguration['players'],
                'risk_level' => $chaosConfiguration['riskLevel'],
                'iterations' => $chaosConfiguration['iterations']
            ]);

        if (!$response->ok()) {
            ray($response->body());
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
