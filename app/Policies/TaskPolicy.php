<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Task $task): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($task->project->team);
    }

    /**
     * $project is the project the new task would belong to (resolved by
     * the controller from the validated project_id before this runs).
     */
    public function create(User $user, Project $project): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($project->team);
    }

    public function update(User $user, Task $task): bool
    {
        return $user->isAdmin() || $user->belongsToTeam($task->project->team);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->isAdmin()
            || $user->isOwnerOfTeam($task->project->team)
            || $user->id === $task->created_by;
    }
}
