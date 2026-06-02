<?php

namespace App\Services\IBGateway;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FargateManagerService
{
    /**
     * Python Fargate Manager API base URL
     */
    protected string $baseUrl;

    /**
     * API key for authentication
     */
    protected string $apiKey;

    /**
     * Create a new service instance.
     */
    public function __construct()
    {
        $this->baseUrl = rtrim(config('ibgateway.fargate_manager_url'), '/');
        $this->apiKey = config('ibgateway.fargate_manager_api_key');
    }

    /**
     * Start a new Fargate task with IB Gateway
     *
     * @param int $userId
     * @param string $ibUsername
     * @param string $ibPassword
     * @param string $sessionToken
     * @param string $connectionId
     * @param array $reverbConfig
     * @param array $tags
     * @return array
     * @throws \Exception
     */
    public function startTask(
        int $userId,
        string $ibUsername,
        string $ibPassword,
        string $sessionToken,
        string $connectionId,
        array $reverbConfig = [],
        array $tags = [],
        bool $isLive = true,
        int $periodicSyncInterval = 300,
    ): array {
        try {
            // Encrypt credentials (never send plain text)
            $credentialsEncrypted = base64_encode("$ibUsername:$ibPassword");

            $payload = [
                'user_id' => $userId,
                'ib_credentials_encrypted' => $credentialsEncrypted,
                'session_token' => $sessionToken,
                'connection_id' => $connectionId,
                'reverb_config' => $reverbConfig,
                'tags' => $tags,
                'is_live' => $isLive,
                'periodic_sync_interval' => $periodicSyncInterval,
            ];

            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/api/v1/fargate/tasks/start", $payload);

            if (!$response->successful()) {
                throw new \Exception(
                    "Failed to start Fargate task: {$response->body()}"
                );
            }

            $data = $response->json();

            Log::info('Fargate task started', [
                'user_id' => $userId,
                'task_id' => $data['task_id'] ?? null,
                'public_ip' => $data['public_ip'] ?? null,
            ]);

            return $data;

        } catch (\Exception $e) {
            Log::error('Failed to start Fargate task', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Stop/terminate a Fargate task
     *
     * @param string $taskId
     * @param string $reason
     * @return array
     * @throws \Exception
     */
    public function stopTask(string $taskId, string $reason = 'manual'): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/api/v1/fargate/tasks/{$taskId}/stop", [
                        'reason' => $reason,
                    ]);

            if (!$response->successful()) {
                throw new \Exception(
                    "Failed to stop Fargate task: {$response->body()}"
                );
            }

            $data = $response->json();

            Log::info('Fargate task stopped', [
                'task_id' => $taskId,
                'reason' => $reason,
            ]);

            return $data;

        } catch (\Exception $e) {
            Log::error('Failed to stop Fargate task', [
                'task_id' => $taskId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * List all running Fargate tasks
     *
     * @param int|null $userId
     * @return array
     */
    public function listTasks(?int $userId = null): array
    {
        try {
            $url = "{$this->baseUrl}/api/v1/fargate/tasks";

            if ($userId) {
                $url .= "?user_id={$userId}";
            }

            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->get($url);

            if (!$response->successful()) {
                throw new \Exception(
                    "Failed to list Fargate tasks: {$response->body()}"
                );
            }

            return $response->json();

        } catch (\Exception $e) {
            Log::error('Failed to list Fargate tasks', [
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get Fargate task status
     *
     * @param string $taskId
     * @return array|null
     */
    public function getTaskStatus(string $taskId): ?array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->get("{$this->baseUrl}/api/v1/fargate/tasks/{$taskId}/status");

            if (!$response->successful()) {
                return null;
            }

            return $response->json();

        } catch (\Exception $e) {
            Log::error('Failed to get Fargate task status', [
                'task_id' => $taskId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Update task activity timestamp
     *
     * @param string $taskId
     * @return bool
     */
    public function updateActivity(string $taskId): bool
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/api/v1/fargate/tasks/{$taskId}/activity");

            return $response->successful();

        } catch (\Exception $e) {
            Log::error('Failed to update Fargate task activity', [
                'task_id' => $taskId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Cleanup tasks by tags
     *
     * @param array $tags
     * @return array
     * @throws \Exception
     */
    public function cleanupByTags(array $tags): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/api/v1/fargate/tasks/cleanup", [
                        'tags' => $tags,
                    ]);

            if (!$response->successful()) {
                throw new \Exception(
                    "Failed to cleanup Fargate tasks: {$response->body()}"
                );
            }

            $data = $response->json();

            Log::warning('Fargate tasks cleaned up', [
                'tags' => $tags,
                'count' => $data['count'] ?? 0,
            ]);

            return $data;

        } catch (\Exception $e) {
            Log::error('Failed to cleanup Fargate tasks', [
                'tags' => $tags,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Send a batch of active connections to ib-ecs-manager for timeout checking.
     * The manager stops expired Fargate tasks and returns the terminated instance IDs.
     *
     * @param array $sessions  Each entry: ['connection_id', 'instance_id', 'connected_at' (ISO8601 string)]
     * @param int   $timeoutMinutes
     * @return array  ['terminated_instance_ids' => string[], 'count' => int]
     * @throws \Exception
     */
    public function checkAndTerminateExpiredSessions(array $sessions, int $timeoutMinutes): array
    {
        try {
            $response = Http::withHeaders([
                'X-API-Key' => $this->apiKey,
                'Accept' => 'application/json',
            ])->post("{$this->baseUrl}/api/v1/fargate/sessions/check-timeout", [
                'timeout_minutes' => $timeoutMinutes,
                'sessions' => $sessions,
            ]);

            if (!$response->successful()) {
                throw new \Exception(
                    "Session timeout check failed: {$response->body()}"
                );
            }

            return $response->json();

        } catch (\Exception $e) {
            Log::error('Session timeout check request failed', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Check Fargate Manager health
     *
     * @return array|null
     */
    public function healthCheck(): ?array
    {
        try {
            $response = Http::withHeaders([
                'Accept' => 'application/json',
            ])->timeout(5)->get("{$this->baseUrl}/api/v1/fargate/health");

            if (!$response->successful()) {
                return null;
            }

            return $response->json();

        } catch (\Exception $e) {
            Log::error('Fargate Manager health check failed', [
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
