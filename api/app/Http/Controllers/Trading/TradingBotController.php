<?php

namespace App\Http\Controllers\Trading;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Models\IBGateway\IBConnection;
use App\Models\IBGateway\Custodian;
use App\Services\IBGateway\FargateManagerService;
use App\Http\Requests\Trading\TradingBotListRequest;
use App\Http\Requests\Trading\TradingBotStopRequest;
use App\Http\Requests\Trading\TradingBotStartRequest;
use App\Http\Requests\Trading\TradingBotStatusRequest;
use App\Http\Requests\Trading\TradingBotListAllRequest;
use App\Http\Resources\IBGateway\IBConnectionResource;
use App\Http\Resources\IBGateway\TradingSessionResource;

class TradingBotController extends Controller
{
    public function __construct(
        protected FargateManagerService $fargateManager
    ) {
    }

    /**
     * Start a new Trading bot with IB Gateway
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function start(TradingBotStartRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();
            $user = auth()->user();

            // Generate session token for WebSocket authentication
            $sessionToken = Str::random(64);

            $custodian = Custodian::where('slug', $request->input('custodian_slug'))->firstOrFail();

            $connection = $user->connections()
                ->updateOrCreate([
                    'name' => $request->input('name')
                ], [
                    'name' => $request->input('name'),
                    'custodian_id' => $custodian->id,
                ]);

            // Check if user already has an active task for this connection or IB username
            $existing = IBConnection::where('user_id', $user->id)
                ->where('connection_type', 'fargate')
                ->where(function ($query) use ($connection, $request) {
                    $query->where('connection_id', $connection->id)
                        ->orWhere('ib_username', $request->input('ib_username'));
                })
                ->active()
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active trading bot for this connection.',
                    'connection' => $existing,
                ], 400);
            }

            $result = $this->fargateManager->startTask(
                userId: $user->id,
                ibUsername: $request->input('ib_username'),
                ibPassword: $request->input('ib_password'),
                sessionToken: $sessionToken,
                connectionId: $connection->id,
                reverbConfig: [
                    'app_id' => config('reverb.apps.apps')[0]["app_id"],
                    'app_key' => config('reverb.apps.apps')[0]["key"],
                    'app_secret' => config('reverb.apps.apps')[0]["secret"],
                    'host' => config('reverb.apps.apps')[0]["options"]['external_host'],
                    'port' => config('reverb.apps.apps')[0]["options"]['external_port'],
                    'scheme' => config('reverb.apps.apps')[0]["options"]['external_scheme'],
                ],
                tags: [
                    'username' => $user->name ?? 'unknown',
                    'environment' => config('app.env'),
                ],
                isLive: $request->input('is_live', true),
                periodicSyncInterval: config('ibgateway.connection.periodic_sync_interval'),
            );

            // Create database record
            IBConnection::create([
                'user_id' => $user->id,
                'instance_id' => $result['task_id'],
                'connection_type' => 'fargate',
                'connection_id' => $connection->id,
                'ib_username' => $request->input('ib_username'),
                'status' => 'connecting',
                'public_ip' => $result['public_ip'] ?? null,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Trading bot started successfully',
                'data' => [
                    'connection_id' => $connection->id,
                    'task_id' => $result['task_id'],
                    'status' => $result['status'],
                    'public_ip' => $result['public_ip'] ?? null,
                    'session_token' => $sessionToken,
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to start Trading bot',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stop/terminate a Trading bot
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function stop(TradingBotStopRequest $request): JsonResponse
    {
        try {
            $user = auth()->user();
            // Find user's active connection
            $connection = IBConnection::where('user_id', $user->id)
                ->where('connection_type', 'fargate')
                ->active()
                ->latest()
                ->first();

            if (!$connection) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active Trading bot found',
                ], 404);
            }

            // Stop Trading bot via Python Manager
            $result = $this->fargateManager->stopTask(
                $connection->instance_id,
                'user_requested'
            );

            // Update database record
            $connection->markAsTerminated('user_requested');

            return response()->json([
                'success' => true,
                'message' => 'Trading bot stopped successfully',
                'data' => [
                    'task_id' => $connection->instance_id,
                    'terminated_at' => $connection->terminated_at,
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to stop Trading bot',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get current Trading bot status
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function status(TradingBotStatusRequest $request): JsonResponse
    {
        $user = auth()->user();
        $connection = IBConnection::where('user_id', $user->id)
            ->where('connection_type', 'fargate')
            ->active()
            ->latest()
            ->first();

        if (!$connection) {
            return response()->json([
                'success' => true,
                'active' => false,
                'message' => 'No active Trading bot',
            ]);
        }

        // Get task status from Python Manager
        $taskStatus = $this->fargateManager->getTaskStatus($connection->instance_id);

        return response()->json([
            'success' => true,
            'active' => true,
            'data' => [
                'connection_id' => $connection->id,
                'task_id' => $connection->instance_id,
                'status' => $connection->status,
                'ib_username' => $connection->ib_username,
                'public_ip' => $connection->public_ip,
                'connected_at' => $connection->connected_at,
                'last_activity_at' => $connection->last_activity_at,
                'idle_seconds' => $connection->getIdleSeconds(),
                'duration_seconds' => $connection->getDurationSeconds(),
                'task_status' => $taskStatus,
            ],
        ]);
    }

    /**
     * List all Trading bots for user
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function list(TradingBotListRequest $request): JsonResponse
    {
        $user = auth()->user();
        $connections = IBConnection::where('user_id', $user->id)
            ->where('connection_type', 'fargate')
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $connections,
        ]);
    }

    /**
     * Admin: List all active Trading bots
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function listAll(TradingBotListAllRequest $request): JsonResponse
    {
        try {
            $fargateResponse = $this->fargateManager->listTasks();
            $tasks = $fargateResponse['tasks'] ?? [];

            $taskIds = array_column($tasks, 'task_id');

            $connections = IBConnection::whereIn('instance_id', $taskIds)
                ->with('user')
                ->get()
                ->keyBy('instance_id');

            $merged = array_map(function (array $task) use ($connections) {
                $task['session_log'] = $connections->get($task['task_id']);
                return $task;
            }, $tasks);

            return response()->json([
                'success' => true,
                'data' => TradingSessionResource::collection(collect($merged)),
                'count' => count($merged),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to list Trading bots',
                'error' => $e->getMessage(),
            ], 500);
        }
    }



    public function bulkStopSessions(Request $request): JsonResponse
    {
        $connections = IBConnection::whereIn('id', $request->input('ids', []))
            ->whereIn('status', ['connecting', 'connected', 'idle'])
            ->get();

        foreach ($connections as $connection) {
            try {
                $this->fargateManager->stopTask($connection->instance_id, 'admin_requested');
            } catch (\Exception $e) {
                Log::warning("Fargate stop failed for session {$connection->id}: {$e->getMessage()}");
            }
            $connection->markAsTerminated('admin_cleanup');
        }

        return response()->json([
            'success' => true,
            'message' => "Stopped {$connections->count()} session(s).",
        ]);
    }

    public function stopSession(int $id): JsonResponse
    {
        $connection = IBConnection::findOrFail($id);

        if ($connection->isActive()) {
            try {
                $this->fargateManager->stopTask($connection->instance_id, 'admin_requested');
            } catch (\Exception $e) {
                Log::warning("Fargate stop failed for session {$id}: {$e->getMessage()}");
            }

            $connection->markAsTerminated('admin_cleanup');
        }

        return response()->json(['success' => true, 'message' => 'Session stopped.']);
    }

    public function stopByTaskId(string $taskId): JsonResponse
    {
        try {
            $this->fargateManager->stopTask($taskId, 'admin_requested');
        } catch (\Exception $e) {
            Log::warning("Fargate stop failed for task {$taskId}: {$e->getMessage()}");
        }

        IBConnection::where('instance_id', $taskId)
            ->whereIn('status', ['connecting', 'connected', 'idle'])
            ->each(fn($c) => $c->markAsTerminated('admin_cleanup'));

        return response()->json(['success' => true, 'message' => 'Task stopped.']);
    }

    public function bulkStopByTaskIds(Request $request): JsonResponse
    {
        $taskIds = $request->input('task_ids', []);

        foreach ($taskIds as $taskId) {
            try {
                $this->fargateManager->stopTask($taskId, 'admin_requested');
            } catch (\Exception $e) {
                Log::warning("Fargate stop failed for task {$taskId}: {$e->getMessage()}");
            }
        }

        IBConnection::whereIn('instance_id', $taskIds)
            ->whereIn('status', ['connecting', 'connected', 'idle'])
            ->each(fn($c) => $c->markAsTerminated('admin_cleanup'));

        return response()->json(['success' => true, 'message' => 'Tasks stopped.']);
    }

    /**
     * Check Fargate Manager health
     *
     * @return JsonResponse
     */
    public function health(): JsonResponse
    {
        try {
            $health = $this->fargateManager->healthCheck();

            if (!$health) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fargate Manager is not responding',
                ], 503);
            }

            return response()->json([
                'success' => true,
                'data' => $health,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Health check failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
