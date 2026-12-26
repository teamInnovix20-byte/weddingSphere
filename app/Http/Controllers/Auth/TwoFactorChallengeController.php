<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\AccountActivity;
use App\Models\User;
use App\Models\UserSecuritySetting;
use App\Services\AccountActivityLogger;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public const SESSION_USER_ID = 'two_factor.login.id';

    public const SESSION_REMEMBER = 'two_factor.login.remember';

    public const SESSION_STARTED_AT = 'two_factor.login.started_at';

    private const CHALLENGE_TTL_SECONDS = 600;

    public function __construct(
        private readonly TotpService $totp,
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Show the 2FA challenge form for a user who passed password login.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Your verification session expired. Please sign in again.']);
        }

        return view('auth.two-factor-challenge', [
            'email' => $user->email,
        ]);
    }

    /**
     * Verify a TOTP code or single-use recovery code and complete sign-in.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Your verification session expired. Please sign in again.']);
        }

        $settings = UserSecuritySetting::query()->find($user->getKey());

        if (! $settings || ! $settings->hasTwoFactorEnabled()) {
            $this->clearPending($request);

            return redirect()->route('login');
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $code = trim((string) ($validated['code'] ?? ''));
        $recoveryCode = trim((string) ($validated['recovery_code'] ?? ''));

        if ($code === '' && $recoveryCode === '') {
            return back()->withErrors([
                'code' => 'Enter a 6-digit authenticator code or a recovery code.',
            ]);
        }

        $method = null;

        if ($code !== '' && $this->totp->verify((string) $settings->two_factor_secret, $code)) {
            $method = 'totp';
        } elseif ($recoveryCode !== '' && $this->totp->consumeRecoveryCode($settings, $recoveryCode)) {
            $method = 'recovery_code';
        }

        if ($method === null) {
            $this->activity->log(
                $user,
                AccountActivity::EVENT_LOGIN_FAILED,
                ['reason' => 'two_factor'],
                status: AccountActivity::STATUS_FAILED,
                email: $user->email,
                request: $request,
            );

            $errorKey = $recoveryCode !== '' && $code === '' ? 'recovery_code' : 'code';

            return back()->withErrors([
                $errorKey => $errorKey === 'recovery_code'
                    ? 'That recovery code is invalid or has already been used.'
                    : 'That authentication code is invalid or expired.',
            ]);
        }

        $remember = (bool) $request->session()->get(self::SESSION_REMEMBER, false);
        $this->clearPending($request);

        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->put(EnforceIdleTimeout::SESSION_KEY, now()->getTimestamp());

        $this->activity->log(
            $user,
            AccountActivity::EVENT_LOGIN_SUCCESS,
            ['method' => $method],
            request: $request,
        );

        $target = match ($user->role) {
            'admin' => route('admin.overview'),
            'vendor' => route('vendor.dashboard'),
            default => route('workspace.overview'),
        };

        return redirect()->intended($target);
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::SESSION_USER_ID);
        $startedAt = $request->session()->get(self::SESSION_STARTED_AT);

        if (! $userId || ! is_numeric($startedAt) || (now()->getTimestamp() - (int) $startedAt) > self::CHALLENGE_TTL_SECONDS) {
            $this->clearPending($request);

            return null;
        }

        $user = User::query()->find($userId);

        if (! $user instanceof User || ! $user->isActive()) {
            $this->clearPending($request);

            return null;
        }

        return $user;
    }

    private function clearPending(Request $request): void
    {
        $request->session()->forget([
            self::SESSION_USER_ID,
            self::SESSION_REMEMBER,
            self::SESSION_STARTED_AT,
        ]);
    }
}
