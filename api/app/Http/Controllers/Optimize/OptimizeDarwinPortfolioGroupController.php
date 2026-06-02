<?php

namespace App\Http\Controllers\Optimize;

use App\Http\Controllers\Controller;
use App\Services\Allocation\V2\AllocationManager;
use App\Services\Optimize\OptimizeEntityService;
use App\Http\Requests\Optimize\OptimizeDarwinPortfolioGroupRequest;

class OptimizeDarwinPortfolioGroupController extends Controller
{
    public function show(OptimizeDarwinPortfolioGroupRequest $request)
    {
        $entityId = $request->input('entity_id');
        $entityType = $request->input('entity_type');

        $optimized = (new OptimizeEntityService())->get([
            'id' => $entityId,
            'type' => $entityType,
            'secret' => config('my-stock-dna.platform_secret'),
        ]);

        // Cache optimization result
        (new AllocationManager())->cacheDarwinOptimization($optimized, $entityId);

        unset($optimized['returns_url']);

        return response()->json([
            'data' => $optimized
        ], 200);
    }
}
