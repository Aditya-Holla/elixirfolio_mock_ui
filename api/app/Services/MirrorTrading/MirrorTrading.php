<?php

namespace App\Services\MirrorTrading;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class MirrorTrading
{
    protected PendingRequest $http;

    public function __construct()
    {
        $this->http = Http::timeout(30)
            ->baseUrl(config('mirror-trading.base_url'));
    }

    public function get($url, $query = [], $optional = [])
    {
        $response = $this->http->get($url, [
            ...$query,
        ]);

        if (200 !== $response->status()) {
            Log::error($response->body());
            throw new Exception("Mirror trading request failed.", $response->status());
        }

        return $response->json();
    }

    public function post($url, $query = [], $optional = [])
    {
        $response = $this->http->post($url, [
            ...$query,
        ]);

        if (200 !== $response->status()) {
            Log::error($response->body());
            throw new Exception("Mirror trading request failed.", $response->status());
        }

        if ($optional && $optional['is_raw_response']) {
            return $response;
        }

        return $response->json();
    }
}
