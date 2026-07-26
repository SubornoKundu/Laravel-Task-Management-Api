<?php

namespace App\Policies;

use App\Models\Team;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Team $team): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($team);
    }

    public function create(User $user): bool
    {
        // Any authenticated user may create a team; they become its owner.
        return true;
    }

    public function update(User $user, Team $team): bool
    {
        return $user->isAdmin() || $user->isOwnerOfTeam($team);
    }

    public function delete(User $user, Team $team): bool
    {
        return $user->isAdmin() || $user->isOwnerOfTeam($team);
    }

    public function manageMembers(User $user, Team $team): bool
    {
        return $user->isAdmin() || $user->isOwnerOfTeam($team);
    }
}
