<?php

namespace App\Http\Resources\IBGateway;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IBConnectionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ],
            'connection_id' => $this->connection_id,
            'instance_id' => $this->instance_id,
            'connection_type' => $this->connection_type,
            'ib_username' => $this->ib_username,
            'status' => $this->status,
            'public_ip' => $this->public_ip,
            'private_ip' => $this->private_ip,
            'connected_at' => $this->connected_at?->format('Y-m-d H:i:s'),
            'last_activity_at' => $this->last_activity_at?->format('Y-m-d H:i:s'),
            'terminated_at' => $this->terminated_at?->format('Y-m-d H:i:s'),
            'termination_reason' => $this->termination_reason,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
