<?php

namespace App\Services\Optimize;

use Exception;
use InvalidArgumentException;
use Illuminate\Support\Facades\Http;
use App\MyStockDna\Strategy\StrategyConfiguration;

class StrategyOptimizeService
{
    public $apiClient;
    public $configuration;

    public function __construct($engine)
    {
        $urls = config('my-stock-dna.darwin_engine_urls');
        if (!isset($urls[$engine])) {
            throw new InvalidArgumentException("Engine '{$engine}' not found in configuration");
        }
        $baseUrl = $urls[$engine];

        $this->apiClient = Http::timeout(600)
            ->baseUrl($baseUrl)
            ->connectTimeout(600)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson();
    }
    public function optimize(StrategyConfiguration $configuration)
    {
        $response = $this->apiClient->post('/optimize', $configuration->get());

        $responseStatus = $response->json('data')['allocation_date'] ?? null;

        if (!$responseStatus || !$response->ok()) {
            throw new Exception($response->body());
        }

        return $response->json('data');
    }

    public function fetchFilterData(array $entityParameter)
    {
        $response = $this->apiClient->post('/entity-details', $entityParameter);

        if (!$response->ok()) {
            throw new Exception($response->body());
        }

        return $response->json('data');
    }
}
