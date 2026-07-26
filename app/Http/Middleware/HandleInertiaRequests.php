<?php

namespace App\Http\Middleware;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root Blade template loaded on the first (non-XHR) page visit.
     */
    protected $rootView = 'app';

    /**
     * Bump this (e.g. to a build hash) if you want Inertia to force a full
     * page reload whenever deployed assets change. Left at the framework
     * default here since Vite's manifest hashing already busts caches.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props shared with every single page component, so every Vue page
     * can read the current user or a flash message without each
     * controller having to pass it explicitly.
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()
                    ? (new UserResource($request->user()))->resolve($request)
                    : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
