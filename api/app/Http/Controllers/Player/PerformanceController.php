<?php

namespace App\Http\Controllers\Player;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use App\Http\Requests\Player\ViewPerformanceRequest;

class PerformanceController extends Controller
{
    public function __invoke(ViewPerformanceRequest $request)
    {
        $params = [
            'id' => $request->input('id'),
            'type' => $request->input('type'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
            'sampling' => $request->input('sampling'),
        ];

        $response = Http::timeout(600)
            ->baseUrl(config('my-stock-dna.optimize.darwin_5_base_url'))
            ->connectTimeout(600)
            ->withHeader('REFERER', config('my-stock-dna.optimize.optimize_referer'))
            ->acceptJson()
            ->post('/player-performance', $params);

        if (!$response->ok()) {
            throw new Exception($response->body());
        }

        return $response->json();
    }
}
