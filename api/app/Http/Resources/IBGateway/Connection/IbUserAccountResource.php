<?php

namespace App\Http\Resources\IBGateway\Connection;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IbUserAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'connection_id' => $this->connection_id,
            'name' => $this->name,
            'account_id' => $this->account_id,
            'net_liquidation' => $this->net_liquidation,
            'positions' => $this->positions,
            'cash' => $this->cash,
            'details_reported_at' => $this->details_reported_at,
        ];
    }
}
