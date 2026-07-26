<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    private const PRIORITY_ORDER = "FIELD(priority, 'low', 'medium', 'high', 'urgent')";

    /**
     * GET /api/tasks
     * Admins see every task; members only see tasks whose project belongs
     * to a team they're on.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'project_id' => ['sometimes', 'integer', 'exists:projects,id'],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'in_review', 'done'])],
            'priority' => ['sometimes', Rule::in(['low', 'medium', 'high', 'urgent'])],
            'assigned_to' => ['sometimes', 'integer', 'exists:users,id'],
            'search' => ['sometimes', 'string', 'max:255'],
            'sort_by' => ['sometimes', Rule::in(['due_date', 'priority', 'created_at', 'title'])],
            'sort_order' => ['sometimes', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $query = Task::query()
            ->with(['project:id,name,team_id', 'assignee:id,name,email', 'creator:id,name,email'])
            ->when(! $user->isAdmin(), fn ($q) => $q->whereHas(
                'project.team.members', fn ($q) => $q->whereKey($user->id)
            ))
            ->when($request->filled('project_id'), fn ($q) => $q->where('project_id', $validated['project_id']))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $validated['status']))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $validated['priority']))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $validated['assigned_to']))
            ->when($request->filled('search'), fn ($q) => $q->where('title', 'like', '%'.$validated['search'].'%'));

        $sortBy = $validated['sort_by'] ?? 'created_at';
        $sortOrder = ($validated['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        // 'low'..'urgent' sorts wrong alphabetically, so rank by actual
        // severity instead of leaving it to string comparison.
        if ($sortBy === 'priority') {
            $query->orderByRaw(self::PRIORITY_ORDER.' '.$sortOrder);
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $tasks = $query->paginate($validated['per_page'] ?? 15)->withQueryString();

        return TaskResource::collection($tasks);
    }

    /**
     * POST /api/tasks
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));

        $this->authorize('create', [Task::class, $project]);

        $task = Task::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $task->load(['project:id,name,team_id', 'assignee:id,name,email', 'creator:id,name,email']);

        return response()->json([
            'message' => 'Task created.',
            'data' => new TaskResource($task),
        ], 201);
    }

    /**
     * GET /api/tasks/{task}
     */
    public function show(Task $task): TaskResource
    {
        $this->authorize('view', $task);

        $task->load(['project:id,name,team_id', 'assignee:id,name,email', 'creator:id,name,email']);

        return new TaskResource($task);
    }

    /**
     * PUT/PATCH /api/tasks/{task}
     */
    public function update(UpdateTaskRequest $request, Task $task): TaskResource
    {
        $this->authorize('update', $task);

        $task->update($request->validated());

        return new TaskResource(
            $task->fresh(['project:id,name,team_id', 'assignee:id,name,email', 'creator:id,name,email'])
        );
    }

    /**
     * DELETE /api/tasks/{task}
     */
    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }
}
