<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts Admin routes to authenticated accounts with the Admin role.
 *
 * Runs after the `auth` middleware in the shared Admin route group, so guests
 * are redirected to login before this check runs. Account status is enforced
 * separately by EnsureAccountIsActive.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isAdmin()) {
            abort(403);
        }

        return $next($request);
    }
}
