<?php

namespace App\Http\Resources\IBGateway;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TradingSessionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * The resource is a plain array merging Fargate task data with an optional
     * IBConnection model stored under the 'session_log' key.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $task = $this->resource;
        $connection = $task['session_log'] ?? null;

        return [
            'task_id'        => $task['task_id'] ?? null,
            'task_arn'       => $task['task_arn'] ?? null,
            'user_id'        => $task['user_id'] ?? null,
            'user'           => $connection ? [
                'id'    => $connection->user?->id,
                'name'  => $connection->user?->name,
                'email' => $connection->user?->email,
            ] : null,
            'ib_username'    => $connection?->ib_username,
            'status'         => $task['status'] ?? null,
            'desired_status' => $task['desired_status'] ?? null,
            'cpu'            => $task['cpu'] ?? null,
            'memory'         => $task['memory'] ?? null,
            'created_at'     => $task['created_at'] ?? null,
            'last_activity'  => $task['last_activity'] ?? null,
            'tags'           => $task['tags'] ?? [],
            'session_log'    => $connection ? [
                'id'                   => $connection->id,
                'user_id'              => $connection->user_id,
                'connection_id' => $connection->connection_id,
                'instance_id'          => $connection->instance_id,
                'connection_type'      => $connection->connection_type,
                'ib_username'          => $connection->ib_username,
                'status'               => $connection->status,
                'public_ip'            => $connection->public_ip,
                'private_ip'           => $connection->private_ip,
                'connected_at'         => $connection->connected_at?->format('Y-m-d H:i:s'),
                'last_activity_at'     => $connection->last_activity_at?->format('Y-m-d H:i:s'),
                'terminated_at'        => $connection->terminated_at?->format('Y-m-d H:i:s'),
                'termination_reason'   => $connection->termination_reason,
                'error_message'        => $connection->error_message,
                'created_at'           => $connection->created_at->format('Y-m-d H:i:s'),
            ] : null,
        ];
    }
}
