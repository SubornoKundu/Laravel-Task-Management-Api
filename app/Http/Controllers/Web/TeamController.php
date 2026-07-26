<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Team\AddTeamMemberRequest;
use App\Http\Requests\Team\StoreTeamRequest;
use App\Http\Resources\ProjectResource;
use App\Http\Resources\TeamResource;
use App\Http\Resources\UserResource;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $teams = ($user->isAdmin() ? Team::query() : $user->teams())
            ->withCount(['members', 'projects'])
            ->orderBy('teams.name')
            ->get();

        return Inertia::render('Teams/Index', [
            'teams' => TeamResource::collection($teams),
        ]);
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $this->authorize('create', Team::class);

        $team = Team::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        $team->members()->attach($request->user()->id, ['role' => 'owner']);

        return redirect()->route('teams.show', $team)
            ->with('success', "Team \"{$team->name}\" created.");
    }

    public function show(Request $request, Team $team): Response
    {
        $this->authorize('view', $team);

        $team->load(['creator', 'members'])->loadCount('projects');

        return Inertia::render('Teams/Show', [
            'team' => (new TeamResource($team))->resolve($request),
            'projects' => ProjectResource::collection(
                $team->projects()->withCount('tasks')->latest()->get()
            ),
            'canManage' => $request->user()->isAdmin() || $request->user()->isOwnerOfTeam($team),
            // Simple approach for a demo-scale user directory; a searchable
            // picker would replace this if the user list ever grows large.
            'allUsers' => UserResource::collection(User::orderBy('name')->get()),
        ]);
    }

    public function addMember(AddTeamMemberRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('manageMembers', $team);

        $team->members()->attach($request->validated('user_id'), [
            'role' => $request->validated('role') ?? 'member',
        ]);

        return back()->with('success', 'Member added.');
    }

    public function removeMember(Team $team, User $user): RedirectResponse
    {
        $this->authorize('manageMembers', $team);

        if ($team->created_by === $user->id) {
            return back()->with('error', 'The team creator can\'t be removed - delete the team instead.');
        }

        $team->members()->detach($user->id);

        return back()->with('success', 'Member removed.');
    }
}
