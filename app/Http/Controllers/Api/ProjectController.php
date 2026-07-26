<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Models\Team;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /**
     * GET /api/projects
     * Admins see every project; members only see projects that belong to
     * a team they're on.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'team_id' => ['sometimes', 'integer', 'exists:teams,id'],
            'status' => ['sometimes', Rule::in(['active', 'on_hold', 'completed', 'cancelled'])],
            'search' => ['sometimes', 'string', 'max:255'],
            'sort_by' => ['sometimes', Rule::in(['name', 'deadline', 'created_at'])],
            'sort_order' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $sortOrder = ($validated['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $projects = Project::query()
            ->with(['team:id,name', 'creator:id,name,email'])
            ->withCount('tasks')
            ->when(! $user->isAdmin(), fn ($q) => $q->whereHas(
                'team.members', fn ($q) => $q->whereKey($user->id)
            ))
            ->when($request->filled('team_id'), fn ($q) => $q->where('team_id', $validated['team_id']))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $validated['status']))
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$validated['search'].'%'))
            ->orderBy($validated['sort_by'] ?? 'created_at', $sortOrder)
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return ProjectResource::collection($projects);
    }

    /**
     * POST /api/projects
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $team = Team::findOrFail($request->validated('team_id'));

        $this->authorize('create', [Project::class, $team]);

        $project = Project::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $project->load(['team:id,name', 'creator:id,name,email']);

        return response()->json([
            'message' => 'Project created.',
            'data' => new ProjectResource($project),
        ], 201);
    }

    /**
     * GET /api/projects/{project}
     */
    public function show(Project $project): ProjectResource
    {
        $this->authorize('view', $project);

        $project->load(['team:id,name', 'creator:id,name,email'])->loadCount('tasks');

        return new ProjectResource($project);
    }

    /**
     * PUT/PATCH /api/projects/{project}
     */
    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $this->authorize('update', $project);

        $project->update($request->validated());

        return new ProjectResource(
            $project->fresh(['team:id,name', 'creator:id,name,email'])->loadCount('tasks')
        );
    }

    /**
     * DELETE /api/projects/{project}
     * Cascades to the project's tasks (see the foreign key in the tasks
     * migration).
     */
    public function destroy(Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }
}
