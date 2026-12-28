<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAuthorizedServiceVendor
{
    /**
     * Authorized vendor email permitted to access the Services & Roster Management module.
     */
    public const AUTHORIZED_VENDOR_EMAIL = 'service.vendor@weddingsphere.lk';

    /**
     * Check whether the given user is the authorized service vendor account.
     */
    public static function isAuthorized(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return strtolower(trim((string) $user->email)) === self::AUTHORIZED_VENDOR_EMAIL
            && $user->role === 'vendor';
    }

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        abort_unless(
            self::isAuthorized($user),
            403,
            'You are not authorized to access the Services & Roster Management module.'
        );

        return $next($request);
    }
}
