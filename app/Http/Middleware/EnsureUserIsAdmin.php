<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Reject the request unless the authenticated user has the 'admin'
     * system role. Registered as the 'admin' middleware alias in
     * bootstrap/app.php.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            return response()->json([
                'message' => 'This action is restricted to administrators.',
            ], 403);
        }

        return $next($request);
    }
}
