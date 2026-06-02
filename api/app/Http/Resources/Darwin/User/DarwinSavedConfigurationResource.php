<?php

namespace App\Http\Resources\Darwin\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DarwinSavedConfigurationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'darwin_configuration' => $this->darwin_configuration,
            'latest_optimization' => DarwinSavedOptimizationResource::make($this->whenLoaded('latestDarwinSavedOptimization')),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
