<?php

namespace App\Http\Controllers\Darwin\V5\Optimize;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Darwin\V5\Optimize\ChaosMonkeyAnalysisV5Service;
use App\Http\Requests\Darwin\V5\Optimize\ChaosMonkeyAnalysisV5Request;

class ChaosMonkeyAnalysisV5Controller extends Controller
{
    public function __invoke(ChaosMonkeyAnalysisV5Request $request)
    {
        $chaosConfiguration = [
            'configuration' => $request->input('configuration'),
            'players' => $request->input('players'),
            'riskLevel' => $request->input('riskLevel'),
            'iterations' => $request->input('iterations'),
        ];


        try {
            $response = (new ChaosMonkeyAnalysisV5Service())->get($chaosConfiguration);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
