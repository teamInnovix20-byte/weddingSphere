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
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin User Management directory, read-only profiles and account status actions.
 *
 * All endpoints are protected by the shared Admin route group.
 */
class UserManagementController extends Controller
{
    protected const PER_PAGE = 15;

    protected const MAX_SEARCH_LENGTH = 120;

    /**
     * @var list<string>
     */
    private const TYPES = ['all', 'couple', 'vendor', 'admin'];

    /**
     * @var list<string>
     */
    protected const STATUS_FILTERS = ['all', 'active', 'suspended', 'deactivated'];

    /**
     * CSV export column order (labels are also the header row).
     *
     * @var list<string>
     */
    protected const CSV_HEADERS = [
        'Name',
        'Email',
        'Phone',
        'Account Type',
        'Account Status',
        'Email Verification Status',
        'Registration Date',
    ];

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
     * Stream all users matching the active directory filters as a safe CSV
     * download. Pagination is intentionally ignored so the export always
     * contains every matching account, ordered like the directory.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFrom($request);
        $filename = 'weddingsphere-users-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens the file with the correct encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::CSV_HEADERS, ',', '"', '');

            $this->filteredQuery(User::query(), $filters)
                ->select([
                    'id',
                    'name',
                    'email',
                    'phone',
                    'role',
                    'account_status',
                    'email_verified_at',
                    'created_at',
                ])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->cursor()
                ->each(function (User $user) use ($handle): void {
                    fputcsv($handle, $this->csvRow($user), ',', '"', '');
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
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

        $statusHistory = $this->statusHistoryFor($account);
        $activityLogs = $this->auditActivityFor($account);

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

        abort_unless($actor instanceof User, 403);

        $account = $this->findUser($user);

        return $this->transitionAccountStatus(
            $request,
            $statusService,
            $account,
            $actor,
            'admin.users.show',
        );
    }

    /**
     * Validate and apply a status change, then return to the owning profile.
     */
    protected function transitionAccountStatus(
        Request $request,
        UserAccountStatusService $statusService,
        User $account,
        User $actor,
        string $redirectRoute,
    ): RedirectResponse {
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
            ->route($redirectRoute, $account->getKey())
            ->with('status', sprintf(
                '%s is now %s.',
                $account->name,
                $account->fresh()->accountStatusLabel(),
            ));
    }

    /**
     * Recent account-status changes for one account, newest first.
     */
    protected function statusHistoryFor(User $account)
    {
        return $account->accountStatusHistories()
            ->with('changedBy:id,name,role')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Audit entries where the account is either the subject or the actor.
     */
    protected function auditActivityFor(User $account)
    {
        return AuditLog::query()
            ->where(function (Builder $query) use ($account): void {
                $query->where(function (Builder $subject) use ($account): void {
                    $subject->where('subject_type', 'user')
                        ->where('subject_id', (string) $account->getKey());
                })->orWhere('actor_id', $account->getKey());
            })
            ->newestFirst()
            ->limit(25)
            ->get();
    }

    /**
     * Resolve a user by numeric primary key, returning 404 otherwise.
     */
    protected function findUser(mixed $user): User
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
    protected function filtersFrom(Request $request): array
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

    protected function normaliseDate(mixed $value): ?string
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
    protected function filteredQuery(Builder $query, array $filters): Builder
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

    /**
     * Build one safe, formula-neutralised CSV row for a user account.
     *
     * @return list<string>
     */
    protected function csvRow(User $user): array
    {
        $values = [
            $user->name,
            $user->email,
            $user->phone,
            $user->accountTypeLabel(),
            $user->accountStatusLabel(),
            $user->email_verified_at !== null ? 'Verified' : 'Unverified',
            $user->created_at?->toIso8601String(),
        ];

        return array_map(fn (mixed $value): string => $this->csvCell($value), $values);
    }

    /**
     * Escape one CSV cell and neutralise spreadsheet formulas.
     *
     * A cell is prefixed with an apostrophe when its first meaningful
     * character (after leading whitespace, Unicode separators or control
     * characters) is `=`, `+`, `-` or `@`, so Excel/LibreOffice treat it as
     * text. Ordinary cell contents are returned untouched.
     */
    protected function csvCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $value = (string) $value;

        if ($this->startsWithSpreadsheetFormula($value)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Whether the value begins with a formula prefix once leading whitespace
     * (including Unicode separators) and ASCII control characters are ignored.
     */
    protected function startsWithSpreadsheetFormula(string $value): bool
    {
        $trimmed = preg_replace('/^[\s\p{Z}\x00-\x1F]+/u', '', $value);

        if ($trimmed === null) {
            // Invalid UTF-8 payload: fall back to a byte-oriented pass.
            $trimmed = (string) preg_replace('/^[\s\x00-\x1F]+/', '', $value);
        }

        return $trimmed !== '' && str_contains('=+-@', $trimmed[0]);
    }
}
