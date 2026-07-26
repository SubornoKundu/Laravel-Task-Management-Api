<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Team;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($project->team);
    }

    /**
     * $team is the team the new project would belong to (resolved by the
     * controller from the validated team_id before this check runs).
     */
    public function create(User $user, Team $team): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($team);
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($project->team);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->isAdmin()
            || $user->isOwnerOfTeam($project->team)
            || $user->id === $project->created_by;
    }
}
