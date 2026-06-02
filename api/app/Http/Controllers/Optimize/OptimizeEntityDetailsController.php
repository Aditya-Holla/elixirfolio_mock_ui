<?php

namespace App\Http\Controllers\Optimize;

use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;
use App\Enums\EngineVersionCode;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Optimize\StrategyOptimizeService;
use App\Http\Requests\Optimize\OptimizeEntityDetailsRequest;

class OptimizeEntityDetailsController extends Controller
{
    public function __invoke(OptimizeEntityDetailsRequest $request)
    {
        $type = $request->input('type');
        $from_date = $request->input('from_date');
        $to_date = $request->input('to_date');
        $date = $request->input('date');
        $optimizationId = $request->input('optimization_id');
        $entities = [
            'monthly_close_price' => 'monthly_close_price_url',
            'allocation' => 'weights_url',
            'performance' => 'performances_url',
            'returns' => 'returns_url'
        ];

        try {
            $optimizeDetails = Cache::get($optimizationId);
            $params = [];
            if (!array_key_exists($type, $entities)) {
                return response()->json([
                    'message' => "Invalid type. Allowed types: " . implode(', ', array_keys($entities))
                ], Response::HTTP_BAD_REQUEST);
            }

            if ($optimizeDetails['engine'] === EngineVersionCode::VERSION_4->value) {
                $params = [
                    'type' => $type,
                    'url' => $optimizeDetails[$entities[$type]],
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'date' => $date,
                ];
            }

            if ($optimizeDetails['engine'] === EngineVersionCode::VERSION_5->value) {
                $params = [
                    'type' => $type,
                    'url' => $optimizeDetails['result_url'],
                    'from_date' => $from_date,
                    'to_date' => $to_date,
                    'date' => $date,
                ];
            }

            return (new StrategyOptimizeService($optimizeDetails['engine']))
                ->fetchFilterData($params);

        } catch (Exception $e) {
            response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
