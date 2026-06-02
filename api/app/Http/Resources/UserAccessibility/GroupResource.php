<?php

namespace App\Http\Resources\UserAccessibility;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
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
            'code' => $this->code,
            'type' => $this->type,
            'description' => $this->description,
            'group_entities' => $this->when(
                $this->group_entities ?? $this->whenLoaded('groupEntities'),
                function () {
                    if ($this->group_entities) {
                        return $this->group_entities;
                    }
                    return GroupEntitiesResource::collection($this->groupEntities);
                }
            ),
            'users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
