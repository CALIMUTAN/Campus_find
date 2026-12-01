<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out any logged-in user whose account has been suspended,
 * so a suspension takes effect on their very next request.
 *
 * Registered in bootstrap/app.php as part of the "web" middleware group.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->suspended_at) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // The "suspended" key is what the login page uses to show the
            // Account suspended notice instead of a plain field error.
            return redirect()->route('login')->withErrors([
                'suspended' => 'Your account has been suspended by the administrator, so you have been signed out.',
            ]);
        }

        return $next($request);
    }
}
