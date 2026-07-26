<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Http\Resources\TeamResource;
use App\Models\Project;
use App\Models\Task;
use App\Models\Team;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $teamIds = $user->isAdmin()
            ? Team::query()->pluck('id')
            : $user->teams()->pluck('teams.id');

        $projectIds = Project::whereIn('team_id', $teamIds)->pluck('id');

        return Inertia::render('Dashboard', [
            'stats' => [
                'teams' => $teamIds->count(),
                'projects' => $projectIds->count(),
                'myTasks' => Task::where('assigned_to', $user->id)->count(),
                'openTasks' => Task::whereIn('project_id', $projectIds)
                    ->whereIn('status', ['todo', 'in_progress', 'in_review'])
                    ->count(),
            ],
            'recentTasks' => TaskResource::collection(
                Task::whereIn('project_id', $projectIds)
                    ->with(['project:id,name', 'assignee:id,name'])
                    ->latest()
                    ->limit(8)
                    ->get()
            ),
            'myTeams' => TeamResource::collection(
                ($user->isAdmin() ? Team::query() : $user->teams())
                    ->withCount(['members', 'projects'])
                    ->orderBy('teams.name')
                    ->limit(6)
                    ->get()
            ),
        ]);
    }
}
