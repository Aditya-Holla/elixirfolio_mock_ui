<?php

namespace App\Http\Resources\Darwin\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DarwinSavedOptimizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'darwin_saved_configuration_id' => $this->darwin_saved_configuration_id,
            'darwin_result' => $this->darwin_result,
            'is_manual' => $this->is_manual,
            'optimization_id' => $this->optimization_id,
            'meta' => $this->meta,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
