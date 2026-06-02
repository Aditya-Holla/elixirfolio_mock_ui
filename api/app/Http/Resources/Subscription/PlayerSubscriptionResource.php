<?php

namespace App\Http\Resources\Subscription;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\UserAccessibility\UserResource;
use App\Http\Resources\UserAccessibility\GroupResource;

class PlayerSubscriptionResource extends JsonResource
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
            'user' => new UserResource($this->whenLoaded('user')),
            'player_id' => $this->player_id,
            'player_name' => $this->name ?? null,
            'player_type' => $this->player_type,
            'configuration' => $this->configuration,
            'group' => new GroupResource($this->whenLoaded('group')),
            'allocations' => $this->allocations ?? null,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
