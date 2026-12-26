<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAccountStatusHistory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Applies validated account-status transitions with a history record and a
 * matching central AuditLogger entry inside one transaction.
 */
class UserAccountStatusService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Transition a non-admin account to an allowed status.
     *
     * @throws AuthorizationException when the actor is not an administrator
     * @throws ValidationException when the transition or reason is invalid
     */
    public function transition(
        User $user,
        User $actor,
        string $newStatus,
        string $reason,
    ): UserAccountStatusHistory {
        if ($actor->role !== 'admin') {
            throw new AuthorizationException('Only administrators can change account status.');
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required when changing an account status.',
            ]);
        }

        if (! array_key_exists($newStatus, User::ACCOUNT_STATUSES)) {
            throw ValidationException::withMessages([
                'status' => 'The selected account status is not valid.',
            ]);
        }

        return DB::transaction(function () use ($user, $actor, $newStatus, $reason): UserAccountStatusHistory {
            $locked = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->role === 'admin') {
                throw ValidationException::withMessages([
                    'status' => 'Admin accounts cannot be changed.',
                ]);
            }

            $previousStatus = $locked->account_status ?: User::ACCOUNT_STATUS_ACTIVE;

            if (! array_key_exists($previousStatus, User::ACCOUNT_STATUSES)) {
                throw ValidationException::withMessages([
                    'status' => 'This account has an unrecognised status and cannot be changed.',
                ]);
            }

            if ($previousStatus === $newStatus) {
                throw ValidationException::withMessages([
                    'status' => 'This account already has that status.',
                ]);
            }

            $allowed = User::ACCOUNT_STATUS_TRANSITIONS[$previousStatus] ?? [];

            if (! in_array($newStatus, $allowed, true)) {
                throw ValidationException::withMessages([
                    'status' => 'This status change is not allowed.',
                ]);
            }

            $locked->account_status = $newStatus;

            // Blocked accounts must not be able to resume a remembered session.
            if ($newStatus !== User::ACCOUNT_STATUS_ACTIVE) {
                $locked->remember_token = Str::random(60);
            }

            $locked->save();

            // Terminate any stored server-side sessions for the blocked user.
            // Only the owning user id is touched; session payloads are never read.
            if ($newStatus !== User::ACCOUNT_STATUS_ACTIVE && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $locked->getKey())->delete();
            }

            $history = $locked->accountStatusHistories()->create([
                'previous_status' => $previousStatus,
                'new_status' => $newStatus,
                'changed_by' => $actor->getKey(),
                'reason' => $reason,
            ]);

            $this->auditLogger->record([
                'domain' => 'usr',
                'severity' => 'info',
                'action' => 'user.account_status.'.$newStatus,
                'title' => $this->auditTitle($previousStatus, $newStatus),
                'summary' => sprintf(
                    '%s account for %s moved from %s to %s.',
                    $locked->accountTypeLabel(),
                    $locked->name,
                    User::accountStatusLabelFor($previousStatus),
                    User::accountStatusLabelFor($newStatus),
                ),
                'description' => $this->auditDescription($newStatus),
                'subject_type' => 'user',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->name,
                'context' => $locked->role,
                'metadata' => [
                    'user_id' => $locked->getKey(),
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                    'history_id' => $history->getKey(),
                ],
            ], $actor);

            return $history->fresh(['changedBy']);
        }, attempts: 3);
    }

    private function auditTitle(string $previousStatus, string $newStatus): string
    {
        return match ($newStatus) {
            User::ACCOUNT_STATUS_SUSPENDED => 'User Account Suspended',
            User::ACCOUNT_STATUS_DEACTIVATED => 'User Account Deactivated',
            default => $previousStatus === User::ACCOUNT_STATUS_SUSPENDED
                ? 'User Account Reactivated'
                : 'User Account Activated',
        };
    }

    private function auditDescription(string $newStatus): string
    {
        return match ($newStatus) {
            User::ACCOUNT_STATUS_SUSPENDED => 'An administrator suspended the account. The user is signed out and cannot sign in until an administrator reactivates it.',
            User::ACCOUNT_STATUS_DEACTIVATED => 'An administrator deactivated the account. The user is signed out and cannot sign in until an administrator activates it.',
            default => 'An administrator restored the account to active. The user can sign in again.',
        };
    }
}
