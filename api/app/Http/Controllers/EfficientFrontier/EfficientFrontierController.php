<?php

namespace App\Http\Controllers\EfficientFrontier;

use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Optimize\EfficientFrontierService;
use App\Http\Requests\EfficientFrontier\ViewEfficientFrontierRequest;

class EfficientFrontierController extends Controller
{
    public function show(ViewEfficientFrontierRequest $request)
    {
        $optimizationId = $request->input('optimization_id');
        $period = (int) $request->input('period');
        $dateRange = $request->input('date_range');
        $fromDate = null;
        $toDate = null;

        if ($dateRange) {
            $fromDate = (int) $dateRange['from'] == 0 ? null : (int) $dateRange['from'];
            $toDate = (int) $dateRange['to'] == 0 ? null : (int) $dateRange['to'];
        }

        try {
            $response = (new EfficientFrontierService())->get($optimizationId, $fromDate, $toDate, $period);
            return response()->json($response);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
