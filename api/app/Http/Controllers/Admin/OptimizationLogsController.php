<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use App\Models\Optimization\OptimizationLog;
use App\Http\Requests\OptimizationLog\FetchOptimizationLogRequest;
use App\Http\Resources\UserAccessibility\OptimizationLogsResource;
use App\Http\Requests\OptimizationLog\FetchOptimizationLogsRequest;

class OptimizationLogsController extends Controller
{
    public function index(FetchOptimizationLogsRequest $request)
    {
        $optimizationLogs = QueryBuilder::for(OptimizationLog::class)
            ->allowedFilters([
                AllowedFilter::exact('user_id', 'user.id')
            ])
            ->select([
                'id',
                'user_id',
                'executed_at',
                'completed_at',
                'is_successful',
                'run_time',
                'metadata',
                'created_at',
                'updated_at'
            ])
            ->paginate(request()->input('per_page', 20));

        return OptimizationLogsResource::collection($optimizationLogs);
    }

    public function show(OptimizationLog $optimizationLog, FetchOptimizationLogRequest $request)
    {
        return OptimizationLogsResource::make($optimizationLog);
    }
}
