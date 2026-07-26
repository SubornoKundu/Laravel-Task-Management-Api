<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Named alias so routes/api.php can do ->middleware('admin')
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);

        // AppServiceProvider defines a 60-req/min 'api' rate limit rule,
        // but a named limiter alone does nothing until it's actually
        // attached to the group - this is what turns it on.
        $middleware->throttleApi();

        // API requests never redirect (they get a 401 JSON instead - see
        // the AuthenticationException handling below). Web requests now
        // have a real login page, so guests get sent there.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));

        // Already-logged-in users hitting /login or /register get bounced
        // to the dashboard instead of seeing the auth forms again.
        $middleware->redirectUsersTo(fn () => route('dashboard'));

        // Uncomment if a first-party SPA on another subdomain ever needs
        // cookie-based auth alongside the Bearer-token auth used here:
        // $middleware->api(prepend: [
        //     \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Every request under /api/* gets a JSON error body, even if the
        // client forgot to send an "Accept: application/json" header.
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Being logged out mid-session (e.g. it simply expired) needs to
        // be handled differently depending on how the request arrived:
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            if ($request->header('X-Inertia')) {
                // A request from inside the already-loaded SPA (a form
                // submit, a <Link> click, ...). A normal redirect response
                // isn't valid Inertia output, and Inertia's XHR client
                // rejects it - Inertia::location() instead tells the
                // client to do a full browser visit to /login.
                return Inertia::location(route('login'));
            }

            // A plain, non-Inertia page load (e.g. the URL was typed
            // directly, or opened from a bookmark) - a normal redirect.
            return redirect()->guest(route('login'));
        });

        // Don't leak internal model class names in 404 payloads.
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'The requested resource was not found.',
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'The requested endpoint does not exist.',
                ], 404);
            }
        });

        // Safety net for the same "no login route" situation handled by
        // redirectGuestsTo() above - if anything else ever tries to
        // resolve a route('login') on an API request, turn that crash
        // into the 401 it should have been instead of a 500.
        $exceptions->render(function (RouteNotFoundException $e, Request $request) {
            if ($request->is('api/*') && str_contains($e->getMessage(), 'login')) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
        });

        // Web-side 403/404/419/500/503 render through the Vue Error page
        // instead of a plain Laravel response. Always on for requests
        // coming from inside the already-loaded SPA (an Inertia XHR
        // request can't render anything else without crashing client-side)
        // and additionally on for everyone once out of local/testing, so
        // the detailed debug page still shows for a fresh page load while
        // developing.
        $exceptions->respond(function (SymfonyResponse $response, Throwable $e, Request $request) {
            $isInertiaRequest = (bool) $request->header('X-Inertia');
            $showFriendlyErrorPage = $isInertiaRequest || ! app()->environment(['local', 'testing']);

            if (
                ! $request->is('api/*')
                && $showFriendlyErrorPage
                && in_array($response->getStatusCode(), [403, 404, 419, 500, 503])
            ) {
                return Inertia::render('Error', ['status' => $response->getStatusCode()])
                    ->toResponse($request)
                    ->setStatusCode($response->getStatusCode());
            }

            return $response;
        });
    })->create();
