<?php

namespace App\Http\Controllers\Darwin\V5\Optimize;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\Optimization\OptimizationLog;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Darwin\V5\Optimize\StrategyOptimizeV5Service;
use App\Http\Requests\Darwin\V5\Optimize\ViewOptimizeV5Request;
use App\Http\Requests\Darwin\V5\Optimize\CreateOptimizeV5Request;
use function PHPUnit\Framework\isEmpty;

class OptimizeV5Controller extends Controller
{
    public function __invoke(CreateOptimizeV5Request $request)
    {
        $darwinState = [
            'configuration' => $request->input('configuration'),
            'players' => $request->input('players'),
        ];

        $executedAt = Carbon::now();

        $optimization = OptimizationLog::create([
            'user_id' => Auth::id() ?? null,
            'configuration' => $darwinState,
            'executed_at' => $executedAt,
            'is_successful' => false,
        ]);

        try {
            $response = (new StrategyOptimizeV5Service())->optimize($darwinState);

            $data = [
                'result_url' => $response['result_url'],
                'analytics_result_url' => $response['analytics_result_url'],
                'darwin_state' => $darwinState,
                'warnings' => $response['warnings'],
                "portfolio_metrics" => $response['portfolio_metrics'],
                "execution_date" => $response['execution_date'],
                "allocation_date" => $response['allocation_date'],
                'current_allocation' => $response['current_allocation'] ?? null,
                'engine' => '5'
            ];

            $authUser = auth()->user();
            if (
                !$authUser ||
                is_null($authUser->settings) ||
                !isset($authUser->settings['view_custom_allocations']) ||
                $authUser->settings['view_custom_allocations'] === false
            ) {
                unset($response['current_allocation']);
            }

            if ($request->input('request_originated_from') === 'elixirfolio') {
                return response()->json(['data' => $data], 201);
            }

            unset($response['result_url']);
            unset($response['analytics_result_url']);

            $key = Str::random(64);

            Cache::put($key, $data, 24 * 60 * 60);

            $response['optimization_id'] = $key;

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

    public function show(ViewOptimizeV5Request $request)
    {
        $optimizationId = $request->input('optimization_id');

        try {
            $response = Cache::get($optimizationId);


            $playwright_secret = config('my-stock-dna.optimize.playwright_secret');

            $secret_from_request = $request->input('reporting_key');

            if ($playwright_secret === $secret_from_request) {
                return $response;
            }
            $authUser = auth()->user();
            if (
                !$authUser ||
                is_null($authUser->settings) ||
                !isset($authUser->settings['view_custom_allocations']) ||
                $authUser->settings['view_custom_allocations'] === false
            ) {
                unset($response['current_allocation']);
                return $response;
            }

            return $response;
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
