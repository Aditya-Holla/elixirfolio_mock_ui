<?php

namespace App\Http\Controllers\Optimize;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Enums\EngineVersionCode;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\Optimization\OptimizationLog;
use Symfony\Component\HttpFoundation\Response;
use App\MyStockDna\Strategy\StrategyConfiguration;
use App\Services\Optimize\StrategyOptimizeService;
use App\Http\Requests\Optimize\ViewOptimizeRequest;
use App\Http\Requests\Optimize\CreateOptimizeRequest;

class OptimizeController extends Controller
{
    public function __invoke(CreateOptimizeRequest $request)
    {
        $configuration = new StrategyConfiguration([
            'configuration' => $request->input('configuration'),
            'players' => $request->input('players'),
            'assets' => $request->input('assets'),
            'exchange' => $request->input('exchange'),
        ], EngineVersionCode::VERSION_4->value);

        $executedAt = Carbon::now();

        $optimization = OptimizationLog::create([
            'user_id' => Auth::id() ?? null,
            'configuration' => $configuration->get(),
            'executed_at' => $executedAt,
            'is_successful' => false,
        ]);

        try {
            $response = (new StrategyOptimizeService(EngineVersionCode::VERSION_4->value))
                ->optimize($configuration);

            $data = [
                'monthly_returns' => $response['monthly_returns'],
                'portfolio_metrics' => $response['portfolio_metrics'],
                'execution_date' => $response['execution_date'],
                'allocation_date' => $response['allocation_date'],
                'monthly_close_price_url' => $response['monthly_close_price_url'],
                'weights_url' => $response['weights_url'],
                'performances_url' => $response['performances_url'],
                'returns_url' => $response['returns_url'],
                'current_allocation' => $response['current_allocation'],
                'darwin_state' => [
                    'players' => $request->input('players'),
                    'assets' => $request->input('assets'),
                    'configuration' => $request->input('configuration'),
                ],
                'engine' => '4'
            ];

            $key = Str::random(64);

            Cache::put($key, $data, 24 * 60 * 60);

            $response['optimization_id'] = $key;

            if (!auth()->user()) {
                unset($response['current_allocation']);
                $response['weights_url'] = null;
            }

            $optimization->update([
                'is_successful' => true,
            ]);

            return response()->json(['data' => $response], 201);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        } finally {
            $completedAt = Carbon::now();
            $optimization->update([
                'completed_at' => $completedAt,
                'run_time' => $executedAt->diffInSeconds($completedAt),
            ]);
        }
    }

    public function show(ViewOptimizeRequest $request)
    {
        $optimizationId = $request->input('optimization_id');

        try {
            $response = Cache::get($optimizationId);

            $playwright_secret = config('my-stock-dna.optimize.playwright_secret');

            $secret_from_request = $request->input('reporting_key');

            if ($playwright_secret === $secret_from_request) {
                return $response;
            }

            if (!auth()->user()) {
                unset($response['current_allocation']);
                $response['weights_url'] = null;
            }

            return $response;
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
