<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks suspended and deactivated accounts from protected application routes
 * even when they already hold an authenticated session.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        // Only enforce account status on routes that require authentication.
        $middleware = $request->route()?->gatherMiddleware() ?? [];

        if (! in_array('auth', $middleware, true)
            && ! in_array(Authenticate::class, $middleware, true)) {
            return $next($request);
        }

        // Read the live database value so a status change takes effect on the
        // very next request even if this guard instance has a cached user.
        $currentStatus = User::query()
            ->whereKey($user->getKey())
            ->value('account_status');

        if ($currentStatus === null) {
            return $next($request);
        }

        if ($currentStatus === User::ACCOUNT_STATUS_ACTIVE) {
            return $next($request);
        }

        $message = match ($currentStatus) {
            User::ACCOUNT_STATUS_SUSPENDED => 'Your account has been suspended. Please contact support.',
            User::ACCOUNT_STATUS_DEACTIVATED => 'Your account has been deactivated. Please contact support.',
            default => 'Your account is not active. Please contact support.',
        };

        Auth::guard()->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        return redirect()
            ->route('login')
            ->withErrors(['email' => $message]);
    }
}
