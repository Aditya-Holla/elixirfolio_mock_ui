<?php

namespace App\Http\Resources\IBGateway\Connection;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConnectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'ib_username' => $this->whenLoaded('ibConnection', fn() => $this->ibConnection?->ib_username),
            'custodian' => $this->whenLoaded('custodian'),
            'accounts' => IbUserAccountResource::collection($this->whenLoaded('accounts')),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
