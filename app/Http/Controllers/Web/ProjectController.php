<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TaskResource;
use App\Http\Resources\UserResource;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $teamIds = $user->isAdmin()
            ? Team::query()->pluck('id')
            : $user->teams()->pluck('teams.id');

        $projects = Project::whereIn('team_id', $teamIds)
            ->with('team:id,name')
            ->withCount('tasks')
            ->latest()
            ->get();

        return Inertia::render('Projects/Index', [
            'projects' => ProjectResource::collection($projects),
        ]);
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $team = Team::findOrFail($request->validated('team_id'));

        $this->authorize('create', [Project::class, $team]);

        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('projects.show', $project)
            ->with('success', "Project \"{$project->name}\" created.");
    }

    public function show(Request $request, Project $project): Response
    {
        $this->authorize('view', $project);

        $project->load(['team', 'creator']);

        $tasks = $project->tasks()
            ->with(['assignee:id,name', 'creator:id,name'])
            ->orderBy('created_at')
            ->get();

        return Inertia::render('Projects/Show', [
            'project' => (new ProjectResource($project))->resolve($request),
            'tasks' => TaskResource::collection($tasks),
            'teamMembers' => UserResource::collection($project->team->members),
        ]);
    }
}
