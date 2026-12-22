<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Services\UserAccountStatusService;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin User Management directory, read-only profiles and account status actions.
 *
 * Directory and profile pages follow the local Admin preview conventions, while
 * status-changing POST endpoints require an authenticated Admin account.
 */
class UserManagementController extends Controller
{
    private const PER_PAGE = 15;

    private const MAX_SEARCH_LENGTH = 120;

    /**
     * @var list<string>
     */
    private const TYPES = ['all', 'couple', 'vendor', 'admin'];

    /**
     * @var list<string>
     */
    private const STATUS_FILTERS = ['all', 'active', 'suspended', 'deactivated'];

    /**
     * Browse all accounts with live counts, search, filters and pagination.
     */
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);
        $base = User::query();

        $users = $this->filteredQuery(clone $base, $filters)
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'account_status',
                'email_verified_at',
                'profile_photo_path',
                'created_at',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_ACTIVE)->count(),
            'suspended' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_SUSPENDED)->count(),
            'deactivated' => (clone $base)->where('account_status', User::ACCOUNT_STATUS_DEACTIVATED)->count(),
            'couple' => (clone $base)->where('role', 'couple')->count(),
            'vendor' => (clone $base)->where('role', 'vendor')->count(),
            'admin' => (clone $base)->where('role', 'admin')->count(),
        ];

        return view('admin.users', [
            'users' => $users,
            'filters' => $filters,
            'counts' => $counts,
        ]);
    }

    /**
     * Show a monitoring-only profile with linked records, status history and
     * relevant audit activity.
     */
    public function show(mixed $user): View
    {
        $account = $this->findUser($user);

        $weddings = $account->role === 'couple'
            ? Wedding::query()
                ->where('user_id', $account->getKey())
                ->orderByDesc('wedding_date')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'user_id',
                    'title',
                    'bride_name',
                    'groom_name',
                    'wedding_date',
                    'ceremony_type',
                    'venue_name',
                    'location',
                    'guest_count_target',
                    'status',
                    'created_at',
                ])
            : collect();

        $vendors = $account->role === 'vendor'
            ? Vendor::query()
                ->where('user_id', $account->getKey())
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get([
                    'id',
                    'user_id',
                    'business_name',
                    'slug',
                    'vendor_type',
                    'category',
                    'location',
                    'island_wide',
                    'verification_status',
                    'activation_status',
                    'created_at',
                ])
            : collect();

        $statusHistory = $account->accountStatusHistories()
            ->with('changedBy:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $activityLogs = AuditLog::query()
            ->where(function (Builder $query) use ($account): void {
                $query->where(function (Builder $subject) use ($account): void {
                    $subject->where('subject_type', 'user')
                        ->where('subject_id', (string) $account->getKey());
                })->orWhere('actor_id', $account->getKey());
            })
            ->newestFirst()
            ->limit(25)
            ->get();

        return view('admin.user-show', [
            'account' => $account,
            'weddings' => $weddings,
            'vendors' => $vendors,
            'statusHistory' => $statusHistory,
            'activityLogs' => $activityLogs,
        ]);
    }

    /**
     * Change a non-admin account's status. Requires an authenticated Admin.
     */
    public function updateStatus(
        Request $request,
        UserAccountStatusService $statusService,
        mixed $user,
    ): RedirectResponse {
        $actor = $request->user();

        abort_unless($actor instanceof User && $actor->role === 'admin', 403);

        $account = $this->findUser($user);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(User::ACCOUNT_STATUSES))],
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'status.required' => 'Please choose a new account status.',
            'status.in' => 'The selected account status is not valid.',
            'reason.required' => 'A reason is required when changing an account status.',
            'reason.max' => 'The reason may not be longer than 1000 characters.',
        ]);

        $statusService->transition(
            $account,
            $actor,
            (string) $validated['status'],
            (string) $validated['reason'],
        );

        return redirect()
            ->route('admin.users.show', $account->getKey())
            ->with('status', sprintf(
                '%s is now %s.',
                $account->name,
                $account->fresh()->accountStatusLabel(),
            ));
    }

    /**
     * Resolve a user by numeric primary key, returning 404 otherwise.
     */
    private function findUser(mixed $user): User
    {
        $id = filter_var($user, FILTER_VALIDATE_INT);

        abort_if($id === false || $id < 1, 404);

        return User::query()
            ->select([
                'id',
                'name',
                'email',
                'phone',
                'role',
                'account_status',
                'email_verified_at',
                'profile_photo_path',
                'created_at',
                'updated_at',
            ])
            ->findOrFail($id);
    }

    /**
     * Normalise query parameters instead of rejecting ordinary browsing.
     *
     * @return array{q: string, type: string, status: string, from: string|null, to: string|null}
     */
    private function filtersFrom(Request $request): array
    {
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';

        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $rawType = $request->query('type', $request->query('role'));
        $type = is_string($rawType) ? strtolower(trim($rawType)) : 'all';
        $type = in_array($type, self::TYPES, true) ? $type : 'all';

        $rawStatus = $request->query('status');
        $status = is_string($rawStatus) ? strtolower(trim($rawStatus)) : 'all';
        $status = in_array($status, self::STATUS_FILTERS, true) ? $status : 'all';

        $rawFrom = $request->query('from', $request->query('date_from'));
        $rawTo = $request->query('to', $request->query('date_to'));
        $from = $this->normaliseDate($rawFrom);
        $to = $this->normaliseDate($rawTo);

        if ($from !== null && $to !== null && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [
            'q' => $q,
            'type' => $type,
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ];
    }

    private function normaliseDate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    /**
     * Apply directory filters to the user query.
     *
     * @param  array{q: string, type: string, status: string, from: string|null, to: string|null}  $filters
     */
    private function filteredQuery(Builder $query, array $filters): Builder
    {
        if ($filters['type'] !== 'all') {
            $query->where('role', $filters['type']);
        }

        if ($filters['status'] !== 'all') {
            $query->where('account_status', $filters['status']);
        }

        if ($filters['q'] !== '') {
            $like = '%'.$filters['q'].'%';

            $query->where(function (Builder $sub) use ($like): void {
                $sub->orWhereLike('name', $like, caseSensitive: false)
                    ->orWhereLike('email', $like, caseSensitive: false)
                    ->orWhereLike('phone', $like, caseSensitive: false);
            });
        }

        if ($filters['from'] !== null) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }

        if ($filters['to'] !== null) {
            $query->where('created_at', '<=', Carbon::parse($filters['to'])->endOfDay());
        }

        return $query;
    }
}
