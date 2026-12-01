<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Locks a suspended account out of the whole system.
 *
 * The account stays signed in, but every page sends it to the suspension
 * page, where the only thing it can do is appeal to the administrator or
 * log out. Nothing else is reachable: no reporting, no claiming, no admin.
 *
 * Registered in bootstrap/app.php as part of the "web" middleware group.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->suspended_at) {
            return $next($request);
        }

        // The suspension page itself, the appeal form and logging out stay
        // reachable, otherwise the redirect below would loop forever.
        if ($request->routeIs('suspended.*') || $request->routeIs('logout')) {
            return $next($request);
        }

        return redirect()->route('suspended.show');
    }
}