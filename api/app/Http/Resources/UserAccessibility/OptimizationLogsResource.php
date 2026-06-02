<?php

namespace App\Http\Resources\UserAccessibility;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptimizationLogsResource extends JsonResource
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
            'configuration' => $this->configuration,
            'executed_at' => $this->executed_at,
            'completed_at' => $this->completed_at,
            'is_successful' => $this->is_successful,
            'run_time' => $this->run_time,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
