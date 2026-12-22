<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\SystemAlert;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Serves the Admin audit ledger: browsing, hash-chain verification and CSV export.
 *
 * The Blade page is still the Stage 1-3 frontend preview; this controller only
 * supplies real data and endpoints so Stage 5 can bind the page to it.
 */
class AuditLogController extends Controller
{
    /**
     * Audit rows rendered per page.
     */
    private const PER_PAGE = 25;

    /**
     * Hard ceiling for CSV export rows (matches the audit page copy).
     */
    private const MAX_EXPORT_ROWS = 500;

    /**
     * Longest free-text search term accepted from the query string.
     */
    private const MAX_SEARCH_LENGTH = 120;

    /**
     * Range used when the query string has no valid range value.
     */
    private const DEFAULT_RANGE = '30d';

    /**
     * Relative windows accepted by the range filter, in hours.
     *
     * `all` disables the time constraint entirely.
     *
     * @var array<string, int|null>
     */
    private const RANGES = [
        '24h' => 24,
        '3d' => 72,
        '7d' => 168,
        '30d' => 720,
        'all' => null,
    ];

    /**
     * CSV column order (labels are also the header row).
     *
     * @var list<string>
     */
    private const CSV_COLUMNS = [
        'event_id',
        'occurred_at',
        'actor_type',
        'actor_id',
        'actor_name',
        'actor_role',
        'actor_ref',
        'ip_address',
        'domain',
        'severity',
        'action',
        'title',
        'summary',
        'description',
        'subject_type',
        'subject_id',
        'subject_label',
        'context',
        'metadata',
        'previous_hash',
        'hash',
    ];

    /**
     * Browse the ledger with tolerant search/filter handling.
     */
    public function index(Request $request): View
    {
        $filters = $this->filtersFrom($request);

        $logs = $this->filteredQuery($filters)
            ->newestFirst()
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.audit', [
            'logs' => $logs,
            'filters' => $filters,
            'totalRecords' => AuditLog::query()->count(),
            'latestOccurredAt' => AuditLog::query()->max('occurred_at'),
            'availableRanges' => array_keys(self::RANGES),
            'perPage' => self::PER_PAGE,
        ]);
    }

    /**
     * Recompute the whole hash chain and report the result as JSON.
     *
     * A completed verification always returns HTTP 200, even when the chain is
     * invalid: the check succeeded, the ledger failed. Only an inability to
     * verify (database error) returns HTTP 500.
     */
    public function verify(): JsonResponse
    {
        try {
            $result = app(AuditLogger::class)->verifyChain();
        } catch (Throwable $exception) {
            report($exception);
            $this->notifyFailure(SystemAlert::auditVerificationError());

            return response()
                ->json([
                    'valid' => false,
                    'checked' => 0,
                    'first_broken_id' => null,
                    'reason' => 'verification_error',
                    'message' => 'Audit integrity could not be verified right now. Please try again.',
                    'verified_at' => now()->toIso8601String(),
                ], 500)
                ->header('Cache-Control', 'no-store');
        }

        if (! $result['valid']) {
            $this->notifyFailure(SystemAlert::auditChainFailed($result));
        }

        return response()
            ->json([
                'valid' => $result['valid'],
                'checked' => $result['checked'],
                'first_broken_id' => $result['first_broken_id'],
                'reason' => $result['reason'],
                'message' => $this->verificationMessage($result),
                'verified_at' => now()->toIso8601String(),
            ])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Alert every administrator about a failed audit verification, skipping
     * duplicates while an identical alert is still unread.
     */
    private function notifyFailure(SystemAlert $notification): void
    {
        $fingerprint = $notification->fingerprint();

        User::query()
            ->where('role', 'admin')
            ->get()
            ->each(function (User $admin) use ($notification, $fingerprint): void {
                $alreadyUnread = $admin->unreadNotifications()
                    ->where('type', SystemAlert::class)
                    ->get()
                    ->contains(fn ($record) => ($record->data['meta']['fingerprint'] ?? null) === $fingerprint);

                if (! $alreadyUnread) {
                    $admin->notify($notification);
                }
            });
    }

    /**
     * Stream the currently filtered records as a CSV download.
     *
     * The export is capped and streamed row by row so large ledgers never sit
     * in memory, and text cells are neutralised against spreadsheet formulas.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filtersFrom($request);

        $filename = 'weddingsphere-audit-logs-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM so Excel opens the file with the correct encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, self::CSV_COLUMNS, ',', '"', '');

            $this->filteredQuery($filters)
                ->reorder()
                ->orderBy('id')
                ->limit(self::MAX_EXPORT_ROWS)
                ->cursor()
                ->each(function (AuditLog $log) use ($handle): void {
                    fputcsv($handle, $this->csvRow($log), ',', '"', '');
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Normalise query-string filters instead of rejecting ordinary browsing.
     *
     * Unknown values fall back to "no filter"; an unknown range falls back to
     * the default window. Search input is trimmed and length-capped.
     *
     * @return array{q: string, domain: string|null, severity: string|null, actor_type: string|null, range: string}
     */
    private function filtersFrom(Request $request): array
    {
        // Array query parameters (?q[]=...) are ignored rather than cast to
        // "Array", which would raise a warning and surface as an HTTP 500.
        $q = $request->query('q');
        $q = is_string($q) ? trim($q) : '';

        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $range = $request->query('range');
        $range = is_string($range) ? trim($range) : self::DEFAULT_RANGE;

        if (! array_key_exists($range, self::RANGES)) {
            $range = self::DEFAULT_RANGE;
        }

        return [
            'q' => $q,
            'domain' => $this->allowedValue($request->query('domain'), AuditLog::DOMAINS),
            'severity' => $this->allowedValue($request->query('severity'), AuditLog::SEVERITIES),
            'actor_type' => $this->allowedValue($request->query('actor_type'), AuditLog::ACTOR_TYPES),
            'range' => $range,
        ];
    }

    /**
     * Return the value only when it is one of the allowed catalogue keys.
     *
     * @param  array<string, string>  $allowed
     */
    private function allowedValue(mixed $value, array $allowed): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return array_key_exists($value, $allowed) ? $value : null;
    }

    /**
     * Build the filtered ledger query without an ordering (callers choose one).
     *
     * @param  array{q: string, domain: string|null, severity: string|null, actor_type: string|null, range: string}  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->search($filters['q'])
            ->inDomain($filters['domain'])
            ->ofSeverity($filters['severity'])
            ->byActorType($filters['actor_type'])
            ->when($filters['range'] !== 'all', function (Builder $query) use ($filters): void {
                $query->occurredWithin(now()->subHours(self::RANGES[$filters['range']]));
            });
    }

    /**
     * Human-readable summary of a verification result.
     *
     * @param  array{valid: bool, checked: int, first_broken_id: int|null, reason: string|null}  $result
     */
    private function verificationMessage(array $result): string
    {
        if (! $result['valid']) {
            return sprintf(
                'Audit hash chain verification failed at record #%s (%s).',
                $result['first_broken_id'] ?? 'unknown',
                str_replace('_', ' ', (string) ($result['reason'] ?? 'unknown reason')),
            );
        }

        if ($result['checked'] === 0) {
            return 'No audit records are stored yet; there is nothing to verify.';
        }

        return sprintf(
            'Audit hash chain verified across %d %s.',
            $result['checked'],
            Str::plural('record', $result['checked']),
        );
    }

    /**
     * Build one CSV row from an audit record.
     *
     * @return list<string>
     */
    private function csvRow(AuditLog $log): array
    {
        $values = [
            $log->event_id,
            $log->occurred_at?->toIso8601String(),
            $log->actor_type,
            $log->actor_id,
            $log->actor_name,
            $log->actor_role,
            $log->actor_ref,
            $log->ip_address,
            $log->domain,
            $log->severity,
            $log->action,
            $log->title,
            $log->summary,
            $log->description,
            $log->subject_type,
            $log->subject_id,
            $log->subject_label,
            $log->context,
            $log->metadata === null
                ? null
                : json_encode($log->metadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $log->previous_hash,
            $log->hash,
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
    private function csvCell(mixed $value): string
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
    private function startsWithSpreadsheetFormula(string $value): bool
    {
        $trimmed = preg_replace('/^[\s\p{Z}\x00-\x1F]+/u', '', $value);

        if ($trimmed === null) {
            // Invalid UTF-8 payload: fall back to a byte-oriented pass.
            $trimmed = (string) preg_replace('/^[\s\x00-\x1F]+/', '', $value);
        }

        return $trimmed !== '' && str_contains('=+-@', $trimmed[0]);
    }
}
