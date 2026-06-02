<?php

namespace App\Http\Controllers\Darwin\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\Darwin\User\FetchDarwinSavedOptimizationsRequest;
use App\Http\Resources\Darwin\User\DarwinSavedOptimizationResource;
use App\Models\Darwin\User\DarwinSavedConfiguration;
use Spatie\QueryBuilder\QueryBuilder;

class DarwinSavedOptimizationController extends Controller
{
    public function index(DarwinSavedConfiguration $savedConfiguration, FetchDarwinSavedOptimizationsRequest $request)
    {
        $optimizations = QueryBuilder::for(
            $savedConfiguration->darwinSavedOptimizations()
        )
            ->allowedSorts(['created_at'])
            ->defaultSort('-created_at')
            ->paginate($request->input('per_page', 20));

        return DarwinSavedOptimizationResource::collection($optimizations);
    }
}
