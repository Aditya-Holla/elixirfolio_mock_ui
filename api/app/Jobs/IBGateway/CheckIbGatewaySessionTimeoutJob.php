<?php

namespace App\Jobs\IBGateway;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\IBGateway\IBConnection;
use App\Services\IBGateway\FargateManagerService;

class CheckIbGatewaySessionTimeoutJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(FargateManagerService $fargateManager): void
    {
        $timeoutMinutes = config('ibgateway.connection.session_timeout_minutes');

        $activeConnections = IBConnection::active()
            ->whereNotNull('connected_at')
            ->get(['id', 'instance_id', 'connected_at']);

        if ($activeConnections->isEmpty()) {
            return;
        }

        $allTerminatedIds = [];

        $activeConnections->chunk(config('ibgateway.connection.session_timeout_chunk_size'))
            ->each(function ($chunk) use ($fargateManager, $timeoutMinutes, &$allTerminatedIds) {
                $sessions = $chunk->map(fn($connection) => [
                    'connection_id' => $connection->id,
                    'instance_id' => $connection->instance_id,
                    'connected_at' => $connection->connected_at->toIso8601String(),
                ])->values()->all();

                Log::info('IB Gateway session timeout check: sending batch to ib-ecs-manager.', [
                    'session_count' => count($sessions),
                    'timeout_minutes' => $timeoutMinutes,
                ]);

                try {
                    $result = $fargateManager->checkAndTerminateExpiredSessions($sessions, $timeoutMinutes);
                    $allTerminatedIds = array_merge($allTerminatedIds, $result['terminated_instance_ids'] ?? []);
                } catch (\Exception $e) {
                    Log::error('IB Gateway session timeout batch check failed.', ['error' => $e->getMessage()]);
                }
            });

        if (empty($allTerminatedIds)) {
            return;
        }

        IBConnection::whereIn('instance_id', $allTerminatedIds)
            ->active()
            ->each(function (IBConnection $connection) {
                try {
                    $connection->markAsTerminated('session_timeout');

                    Log::info('IB Gateway session terminated due to timeout.', [
                        'connection_id' => $connection->id,
                        'user_id' => $connection->user_id,
                        'instance_id' => $connection->instance_id,
                        'connected_at' => $connection->connected_at,
                    ]);
                } catch (\Exception $e) {
                    Log::error('IB Gateway session termination failed for connection.', [
                        'connection_id' => $connection->id,
                        'instance_id' => $connection->instance_id,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
    }
}
