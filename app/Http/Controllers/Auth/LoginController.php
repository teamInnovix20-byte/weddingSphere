<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Notifications\LoginAlert;
use App\Services\AccountActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Show login page 1 (Unified Sign-In).
     */
    public function show(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user and route them to their role-specific workspace.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Please enter your account email.',
            'email.email' => 'Please enter a valid email address.',
            'password.required' => 'Please enter your master password.',
        ]);

        $credentials = [
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
        ];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $matchedUser = User::query()->where('email', $credentials['email'])->first();

            $this->activity->log(
                $matchedUser,
                AccountActivity::EVENT_LOGIN_FAILED,
                ['reason' => 'credentials'],
                status: AccountActivity::STATUS_FAILED,
                email: $credentials['email'],
                request: $request,
            );

            if ($matchedUser instanceof User) {
                $recentFailures = AccountActivity::query()
                    ->where('user_id', $matchedUser->getKey())
                    ->where('event', AccountActivity::EVENT_LOGIN_FAILED)
                    ->where('created_at', '>=', now()->subMinutes(15))
                    ->count();

                $setting = UserSecuritySetting::query()->find($matchedUser->getKey());
                $alertsOn = $setting ? (bool) $setting->login_alerts_failed : true;

                if ($alertsOn && $recentFailures >= 3 && $recentFailures % 3 === 0) {
                    $matchedUser->notify(LoginAlert::failedAttempts(
                        $recentFailures,
                        AccountActivityLogger::deviceLabel($request->userAgent()) ?? 'Unknown device',
                        (string) ($request->ip() ?? 'IP unavailable'),
                    ));
                }
            }

            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user instanceof User || ! $user->isActive()) {
            $status = $user instanceof User ? $user->account_status : null;

            $this->activity->log(
                $user instanceof User ? $user : null,
                AccountActivity::EVENT_LOGIN_FAILED,
                ['reason' => $status ?? 'inactive'],
                status: AccountActivity::STATUS_BLOCKED,
                email: $credentials['email'],
                request: $request,
            );

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = match ($status) {
                User::ACCOUNT_STATUS_SUSPENDED => 'This account is suspended. Please contact support.',
                User::ACCOUNT_STATUS_DEACTIVATED => 'This account is deactivated. Please contact support.',
                default => 'This account is not active. Please contact support.',
            };

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        $security = UserSecuritySetting::query()->find($user->getKey());

        if ($security && $security->hasTwoFactorEnabled()) {
            $remember = $request->boolean('remember');
            $intended = $request->session()->get('url.intended');

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pending = [
                TwoFactorChallengeController::SESSION_USER_ID => $user->getKey(),
                TwoFactorChallengeController::SESSION_REMEMBER => $remember,
                TwoFactorChallengeController::SESSION_STARTED_AT => now()->getTimestamp(),
            ];

            if (is_string($intended) && $intended !== '') {
                $pending['url.intended'] = $intended;
            }

            $request->session()->put($pending);

            return redirect()->route('two-factor.challenge');
        }

        $deviceLabel = AccountActivityLogger::deviceLabel($request->userAgent()) ?? 'Unknown device';
        $hasPriorLogin = AccountActivity::query()
            ->where('user_id', $user->getKey())
            ->where('event', AccountActivity::EVENT_LOGIN_SUCCESS)
            ->exists();
        $knownDevice = $hasPriorLogin && AccountActivity::query()
            ->where('user_id', $user->getKey())
            ->where('event', AccountActivity::EVENT_LOGIN_SUCCESS)
            ->where('device_label', $deviceLabel)
            ->exists();

        $request->session()->regenerate();
        $request->session()->put(EnforceIdleTimeout::SESSION_KEY, now()->getTimestamp());

        $this->activity->log(
            $user,
            AccountActivity::EVENT_LOGIN_SUCCESS,
            ['method' => 'password'],
            request: $request,
        );

        if ($hasPriorLogin && ! $knownDevice) {
            $user->notify(LoginAlert::newDevice(
                $deviceLabel,
                (string) ($request->ip() ?? 'IP unavailable'),
            ));
        }

        $target = match ($user->role) {
            'admin' => route('admin.overview'),
            'vendor' => route('vendor.dashboard'),
            default => route('workspace.overview'),
        };

        return redirect()->intended($target);
    }

    /**
     * Log the authenticated user out and invalidate their session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $this->activity->log(
                $user,
                AccountActivity::EVENT_LOGOUT,
                ['reason' => 'manual'],
                request: $request,
            );
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
