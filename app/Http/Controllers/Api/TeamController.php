<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Team\AddTeamMemberRequest;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Requests\Team\UpdateTeamRequest;
use App\Http\Resources\TeamResource;
use App\Http\Resources\UserResource;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeamController extends Controller
{
    /**
     * GET /api/teams
     * Admins see every team; members see only teams they belong to.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        // Querying through $user->teams() (instead of Team::query()) keeps
        // each result's membership pivot ('role') attached, which
        // TeamResource surfaces as "my_role".
        $teams = ($user->isAdmin() ? Team::query() : $user->teams())
            ->withCount(['members', 'projects'])
            ->when($request->filled('search'), fn ($q) => $q->where('teams.name', 'like', '%'.$validated['search'].'%'))
            ->orderBy('teams.name')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return TeamResource::collection($teams);
    }

    /**
     * POST /api/teams
     * Any authenticated user may create a team; they become its owner.
     */
    public function store(StoreTeamRequest $request): JsonResponse
    {
        $this->authorize('create', Team::class);

        $team = Team::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $team->members()->attach($request->user()->id, ['role' => 'owner']);

        $team->load('creator')->loadCount(['members', 'projects']);

        return response()->json([
            'message' => 'Team created.',
            'data' => new TeamResource($team),
        ], 201);
    }

    /**
     * GET /api/teams/{team}
     */
    public function show(Team $team): TeamResource
    {
        $this->authorize('view', $team);

        $team->load(['creator', 'members'])->loadCount('projects');

        return new TeamResource($team);
    }

    /**
     * PUT/PATCH /api/teams/{team}
     */
    public function update(UpdateTeamRequest $request, Team $team): TeamResource
    {
        $this->authorize('update', $team);

        $team->update($request->validated());

        return new TeamResource($team->fresh(['creator', 'members'])->loadCount('projects'));
    }

    /**
     * DELETE /api/teams/{team}
     * Cascades to the team's projects, tasks and membership rows (see the
     * foreign keys in the migrations).
     */
    public function destroy(Team $team): JsonResponse
    {
        $this->authorize('delete', $team);

        $team->delete();

        return response()->json(['message' => 'Team deleted.']);
    }

    /**
     * POST /api/teams/{team}/members
     */
    public function addMember(AddTeamMemberRequest $request, Team $team): JsonResponse
    {
        $this->authorize('manageMembers', $team);

        $team->members()->attach($request->validated('user_id'), [
            'role' => $request->validated('role') ?? 'member',
        ]);

        return response()->json([
            'message' => 'Member added.',
            'data' => UserResource::collection($team->members()->get()),
        ], 201);
    }

    /**
     * DELETE /api/teams/{team}/members/{user}
     */
    public function removeMember(Team $team, User $user): JsonResponse
    {
        $this->authorize('manageMembers', $team);

        if ($team->created_by === $user->id) {
            return response()->json([
                'message' => 'The team creator cannot be removed. Delete the team instead.',
            ], 422);
        }

        $team->members()->detach($user->id);

        return response()->json(['message' => 'Member removed.']);
    }
}
