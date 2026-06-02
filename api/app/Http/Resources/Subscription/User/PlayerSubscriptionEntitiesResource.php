<?php

namespace App\Http\Resources\Subscription\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerSubscriptionEntitiesResource extends JsonResource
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
            'name' => $this->name,
            'entity_id' => $this->player_id,
            'entity_type' => $this->player_type,
            'description' => $this->description,
            'metrics' => $this->metrics,
            'optimization_id' => $this->optimization_id,
            'darwin_result' => $this->darwin_result,
            'darwin_configuration' => $this->darwin_configuration,
            'current_net_liquidation' => $this->current_net_liquidation,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
