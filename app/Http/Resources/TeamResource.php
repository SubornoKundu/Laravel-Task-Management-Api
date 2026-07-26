<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,

            // Only present when this Team was loaded through
            // $user->teams() (i.e. a membership pivot row exists).
            'my_role' => $this->whenPivotLoaded('team_user', fn () => $this->pivot->role),

            'creator' => $this->whenLoaded('creator', fn ($creator) => (new UserResource($creator))->resolve($request)),
            'members' => $this->whenLoaded('members', fn ($members) => UserResource::collection($members)->resolve($request)),
            'members_count' => $this->whenCounted('members'),
            'projects_count' => $this->whenCounted('projects'),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
