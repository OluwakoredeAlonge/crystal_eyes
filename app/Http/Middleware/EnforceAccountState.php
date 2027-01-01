<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checked on every request from a signed-in person: a switched-off account is signed out at once, and someone given a temporary
 * password can do nothing but choose their own.
 */
class EnforceAccountState
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if ($user->is_active === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'This account has been switched off.'], 401)
                : redirect()->route('login')->withErrors(['email' => 'This account has been switched off. Ask the clinic owner.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.change', 'password.change.update', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Choose a new password first.'], 403)
                : redirect()->route('password.change');
        }

        return $next($request);
    }
}
