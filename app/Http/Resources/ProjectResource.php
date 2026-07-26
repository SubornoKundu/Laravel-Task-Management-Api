<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'team_id' => $this->team_id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status,
            'deadline' => $this->deadline?->toDateString(),

            'team' => $this->whenLoaded('team', fn ($team) => (new TeamResource($team))->resolve($request)),
            'creator' => $this->whenLoaded('creator', fn ($creator) => (new UserResource($creator))->resolve($request)),
            'tasks_count' => $this->whenCounted('tasks'),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
