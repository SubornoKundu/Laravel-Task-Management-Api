<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Every route in this controller is behind the 'admin' middleware
 * (see routes/api.php), so no per-action policy checks are needed here.
 */
class UserController extends Controller
{
    /**
     * GET /api/users
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['admin', 'member'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $users = User::query()
            ->when($request->filled('search'), fn ($q) => $q->where(
                fn ($q) => $q->where('name', 'like', '%'.$validated['search'].'%')
                    ->orWhere('email', 'like', '%'.$validated['search'].'%')
            ))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $validated['role']))
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 15)
            ->withQueryString();

        return UserResource::collection($users);
    }

    /**
     * PATCH /api/users/{user}/role
     * Promote a member to admin, or demote an admin back to member.
     */
    public function updateRole(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['admin', 'member'])],
        ]);

        if ($user->is($request->user()) && $validated['role'] === 'member') {
            return response()->json([
                'message' => 'You cannot demote yourself.',
            ], 422);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Role updated.',
            'data' => new UserResource($user),
        ]);
    }
}
