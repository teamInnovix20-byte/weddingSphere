<?php

namespace App\Http\Middleware;

use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Services\AccountActivityLogger;
use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs an authenticated user out once their session stays idle past their
 * configured timeout in user_security_settings.
 */
class EnforceIdleTimeout
{
    public const SESSION_KEY = 'account_last_activity_at';

    public function __construct(
        private readonly AccountActivityLogger $activity,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        $middleware = $request->route()?->gatherMiddleware() ?? [];

        if (! in_array('auth', $middleware, true)
            && ! in_array(Authenticate::class, $middleware, true)) {
            return $next($request);
        }

        $timeoutMinutes = (int) (UserSecuritySetting::query()
            ->where('user_id', $user->getKey())
            ->value('idle_timeout_minutes') ?? UserSecuritySetting::DEFAULT_IDLE_TIMEOUT_MINUTES);

        if ($timeoutMinutes <= 0) {
            $request->session()->put(self::SESSION_KEY, now()->getTimestamp());

            return $next($request);
        }

        $now = now()->getTimestamp();
        $lastActivity = $request->session()->get(self::SESSION_KEY);

        if (is_numeric($lastActivity) && ($now - (int) $lastActivity) >= ($timeoutMinutes * 60)) {
            $this->activity->log(
                $user,
                AccountActivity::EVENT_LOGOUT,
                ['reason' => 'idle_timeout', 'idle_timeout_minutes' => $timeoutMinutes],
                request: $request,
            );

            Auth::guard()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'You were signed out after '.$timeoutMinutes.' minutes of inactivity.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 401);
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => $message]);
        }

        $request->session()->put(self::SESSION_KEY, $now);

        return $next($request);
    }
}
