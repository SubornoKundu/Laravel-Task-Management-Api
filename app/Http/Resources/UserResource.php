<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            // Only present when this User came from $team->members() -
            // the person's role (owner/member) within that specific team.
            'team_role' => $this->whenPivotLoaded('team_user', fn () => $this->pivot->role),
            'created_at' => $this->created_at,
        ];
    }
}
