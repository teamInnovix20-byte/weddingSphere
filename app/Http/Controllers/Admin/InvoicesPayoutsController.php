<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookingPayment;
use App\Models\Invoice;
use App\Models\User;
use App\Models\UserBillingProfile;
use App\Models\VendorPayout;
use App\Services\AdminFinanceService;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Separate Admin module for:
 *   1. Account Tax Invoices (`invoices`, `invoice_items`, `user_billing_profiles`)
 *   2. Vendor Payout / Settlement Records (`vendor_payouts`, `vendor_payout_accounts`)
 *
 * Keeps both financial sources distinct from PR #61 `booking_payments`.
 * Never discloses plaintext bank account numbers.
 */
class InvoicesPayoutsController extends Controller
{
    private const MAX_SEARCH_LENGTH = 120;

    private const EXPORT_CHUNK_SIZE = 200;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    /**
     * @var list<string>
     */
    private const INVOICE_STATUSES = [
        Invoice::STATUS_DRAFT,
        Invoice::STATUS_DUE,
        Invoice::STATUS_PAID,
        Invoice::STATUS_VOID,
    ];

    /**
     * @var array<string, string>
     */
    private const INVOICE_SORTS = [
        'newest' => 'Newest issued',
        'oldest' => 'Oldest issued',
        'total_desc' => 'Total (high to low)',
        'total_asc' => 'Total (low to high)',
        'due_asc' => 'Due date (soonest)',
    ];

    /**
     * @var array<string, string>
     */
    private const PAYOUT_SORTS = [
        'newest' => 'Newest recorded',
        'oldest' => 'Oldest recorded',
        'net_desc' => 'Net payout (high to low)',
        'net_asc' => 'Net payout (low to high)',
    ];

    /**
     * @var list<string>
     */
    private const INVOICE_CSV_HEADERS = [
        'Invoice Number',
        'Issued Date',
        'Due Date',
        'Paid Date',
        'Account Name',
        'Billing Name',
        'VAT Number',
        'VAT Verification',
        'Description',
        'Currency',
        'Subtotal',
        'VAT Rate (%)',
        'VAT Amount',
        'Total',
        'Status',
        'Source',
    ];

    /**
     * @var list<string>
     */
    private const PAYOUT_CSV_HEADERS = [
        'Payout Reference',
        'Recorded Date',
        'Settled / Transferred Date',
        'Vendor',
        'Linked Inquiry Ref',
        'Couple Name',
        'Gross Amount',
        'Platform Fee',
        'Net Payout',
        'Bank Name',
        'Masked Account',
        'Status',
    ];

    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'payouts' ? 'payouts' : 'invoices';
        $filters = $this->filtersFrom($request, $tab);
        $dateRangeError = null;

        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $dateRangeError = 'The "From" date cannot be after the "To" date. Showing results without date filtering.';
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        // Real counts for both tabs (always computed cleanly from DB)
        $invoiceTotalCount = Invoice::query()->count();
        $payoutTotalCount = VendorPayout::query()->count();
        $bookingReceiptsCount = BookingPayment::query()->count();

        // Tab 1 KPIs (invoices)
        $invoiceKpis = [
            'total_count' => $invoiceTotalCount,
            'paid_count' => Invoice::query()->where('status', Invoice::STATUS_PAID)->count(),
            'total_value' => (float) Invoice::query()->sum('total'),
            'vat_total' => (float) Invoice::query()->sum('vat_amount'),
            'vat_paid' => (float) Invoice::query()->where('status', Invoice::STATUS_PAID)->sum('vat_amount'),
            'due_count' => Invoice::query()->where('status', Invoice::STATUS_DUE)->count(),
            'due_total' => (float) Invoice::query()->where('status', Invoice::STATUS_DUE)->sum('total'),
        ];

        // Tab 2 KPIs (vendor_payouts — stored historical snapshots only)
        $payoutKpis = [
            'total_count' => $payoutTotalCount,
            'gross_total' => (float) VendorPayout::query()->sum('gross_amount'),
            'settled_net' => (float) VendorPayout::query()->where('status', VendorPayout::STATUS_SETTLED)->sum('net_amount'),
            'settled_count' => VendorPayout::query()->where('status', VendorPayout::STATUS_SETTLED)->count(),
            'processing_count' => VendorPayout::query()->where('status', VendorPayout::STATUS_PROCESSING)->count(),
            'processing_net' => (float) VendorPayout::query()->where('status', VendorPayout::STATUS_PROCESSING)->sum('net_amount'),
            'platform_fees' => (float) VendorPayout::query()->sum('platform_fee'),
        ];

        $invoices = null;
        $payouts = null;
        $billingProfiles = collect();

        if ($tab === 'invoices') {
            $invoices = $this->filteredInvoicesQuery($filters)
                ->with(['user:id,name,email', 'user.billingProfile:user_id,billing_name,vat_number,vat_verified_at'])
                ->paginate($filters['per_page'])
                ->withPath($request->url())
                ->appends($this->paginationQuery($tab, $filters));
        } else {
            $payouts = $this->filteredPayoutsQuery($filters)
                ->with([
                    'vendor:id,business_name,slug,category,location',
                    'inquiry:id,reference_code,couple_name,status,escrow_status',
                ])
                ->paginate($filters['per_page'])
                ->withPath($request->url())
                ->appends($this->paginationQuery($tab, $filters));
        }

        return view('admin.invoices-payouts.index', [
            'activeTab' => $tab,
            'filters' => $filters,
            'dateRangeError' => $dateRangeError,
            'invoiceKpis' => $invoiceKpis,
            'payoutKpis' => $payoutKpis,
            'invoiceTotalCount' => $invoiceTotalCount,
            'payoutTotalCount' => $payoutTotalCount,
            'bookingReceiptsCount' => $bookingReceiptsCount,
            'invoices' => $invoices,
            'payouts' => $payouts,
            'invoiceStatusOptions' => [
                'all' => 'All Statuses',
                Invoice::STATUS_DRAFT => 'Draft',
                Invoice::STATUS_DUE => 'Due',
                Invoice::STATUS_PAID => 'Paid',
                Invoice::STATUS_VOID => 'Void',
            ],
            'payoutStatusOptions' => [
                'all' => 'All Statuses',
                VendorPayout::STATUS_PROCESSING => 'Processing',
                VendorPayout::STATUS_SETTLED => 'Settled',
            ],
            'sortOptions' => $tab === 'invoices' ? self::INVOICE_SORTS : self::PAYOUT_SORTS,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'invoiceExportQuery' => $this->exportQuery($tab === 'invoices' ? $filters : $this->defaultFilters('invoices')),
            'payoutExportQuery' => $this->exportQuery($tab === 'payouts' ? $filters : $this->defaultFilters('payouts')),
            'hasActiveFilters' => $this->hasActiveFilters($filters),
        ]);
    }

    public function showInvoice(Invoice $invoice): View
    {
        $invoice->load(['items', 'user:id,name,email,phone', 'subscription.plan:id,name,slug,interval']);
        $profile = UserBillingProfile::query()->where('user_id', $invoice->user_id)->first();

        return view('admin.invoices-payouts.invoice-show', [
            'invoice' => $invoice,
            'account' => $invoice->user,
            'profile' => $profile,
        ]);
    }

    /**
     * Reuse the existing HTML invoice template safely for authorized Admins.
     */
    public function downloadInvoice(Invoice $invoice): Response
    {
        $invoice->loadMissing(['items', 'user']);
        $user = $invoice->user;
        abort_if($user === null, 404);

        $profile = UserBillingProfile::query()->firstOrNew(['user_id' => $user->getKey()]);

        $html = view('settings.invoice-download', [
            'invoice' => $invoice,
            'profile' => $profile,
            'user' => $user,
        ])->render();

        $safeNumber = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $invoice->number) ?: 'invoice';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$safeNumber.'.html"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Manually verify or clear a user's saved VAT number (internal review only).
     */
    public function updateVatVerification(
        Request $request,
        User $user,
        AdminFinanceService $financeService,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:verify,clear'],
        ]);

        $verify = $validated['action'] === 'verify';
        $financeService->setVatVerification($user, $verify, $actor);

        return redirect()
            ->back(fallback: route('admin.invoices-payouts', ['tab' => 'invoices']))
            ->with('status', $verify
                ? 'VAT number marked as internally verified.'
                : 'Internal VAT verification cleared. Status returned to pending.');
    }

    public function showPayout(VendorPayout $payout): View
    {
        $payout->load([
            'vendor:id,business_name,slug,category,location,user_id',
            'inquiry:id,reference_code,couple_name,wedding_date,event_venue,status,escrow_status,package_name,package_price',
        ]);

        return view('admin.invoices-payouts.payout-show', [
            'payout' => $payout,
            'vendor' => $payout->vendor,
            'inquiry' => $payout->inquiry,
        ]);
    }

    /**
     * Record an already completed external bank transfer settlement for an
     * existing `processing` VendorPayout row.
     */
    public function recordSettlement(
        Request $request,
        VendorPayout $payout,
        AdminFinanceService $financeService,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $validated = $request->validate([
            'settled_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:120'],
        ], [
            'settled_date.required' => 'Please enter the date the external transfer was completed.',
            'settled_date.before_or_equal' => 'The settlement date cannot be in the future.',
        ]);

        $settledAt = Carbon::parse($validated['settled_date'])->startOfDay();
        $financeService->recordSettlement($payout, $settledAt, $actor, $validated['note'] ?? null);

        return redirect()
            ->route('admin.invoices-payouts.payouts.show', $payout->payout_reference)
            ->with('status', sprintf('External settlement recorded for payout %s. No bank transfer was executed by WeddingSphere.', $payout->payout_reference));
    }

    public function exportInvoices(Request $request, AuditLogger $auditLogger): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $filters = $this->filtersFrom($request, 'invoices');
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $matchedCount = $this->filteredInvoicesQuery($filters, applySort: false)->count();

        $auditLogger->record([
            'domain' => 'esc',
            'severity' => 'info',
            'action' => 'invoice.exported',
            'title' => 'Tax invoices CSV exported',
            'summary' => sprintf('Exported %d account VAT invoice row(s) as CSV.', $matchedCount),
            'subject_type' => Invoice::class,
            'subject_id' => null,
            'subject_label' => 'Tax Invoices Export',
            'metadata' => [
                'row_count' => $matchedCount,
                'status' => $filters['status'],
                'has_search' => $filters['q'] !== '',
                'has_date_range' => $filters['date_from'] !== '' || $filters['date_to'] !== '',
            ],
        ], $actor);

        $filename = 'weddingsphere-invoices-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::INVOICE_CSV_HEADERS, ',', '"', '');

            $this->filteredInvoicesQuery($filters, applySort: false)
                ->with(['user:id,name,email', 'user.billingProfile:user_id,billing_name,vat_number,vat_verified_at'])
                ->chunkById(self::EXPORT_CHUNK_SIZE, function (Collection $chunk) use ($handle): void {
                    foreach ($chunk as $invoice) {
                        $profile = $invoice->user?->billingProfile;
                        $vatStatus = match (true) {
                            $profile === null || ! $profile->hasVatNumber() => 'Not Provided',
                            $profile->hasVerifiedVat() => 'Internally Verified',
                            default => 'Pending Verification',
                        };

                        fputcsv($handle, array_map([AdminFinanceService::class, 'csvSafe'], [
                            $invoice->number,
                            $invoice->issued_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                            $invoice->due_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                            $invoice->paid_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                            $invoice->user?->name ?? '',
                            $profile?->billing_name ?? '',
                            $profile?->vat_number ?? '',
                            $vatStatus,
                            $invoice->description,
                            $invoice->currency,
                            number_format((float) $invoice->subtotal, 2, '.', ''),
                            number_format((float) $invoice->vat_rate, 2, '.', ''),
                            number_format((float) $invoice->vat_amount, 2, '.', ''),
                            number_format((float) $invoice->total, 2, '.', ''),
                            $invoice->statusLabel(),
                            $invoice->source,
                        ]), ',', '"', '');
                    }
                }, 'invoices.id', 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportPayouts(Request $request, AuditLogger $auditLogger): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);

        $filters = $this->filtersFrom($request, 'payouts');
        if ($filters['date_from'] !== '' && $filters['date_to'] !== '' && $filters['date_from'] > $filters['date_to']) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $matchedCount = $this->filteredPayoutsQuery($filters, applySort: false)->count();

        $auditLogger->record([
            'domain' => 'esc',
            'severity' => 'info',
            'action' => 'payout.exported',
            'title' => 'Vendor payouts CSV exported',
            'summary' => sprintf('Exported %d vendor payout record(s) as CSV (masked bank info only).', $matchedCount),
            'subject_type' => VendorPayout::class,
            'subject_id' => null,
            'subject_label' => 'Vendor Payouts Export',
            'metadata' => [
                'row_count' => $matchedCount,
                'status' => $filters['status'],
                'has_search' => $filters['q'] !== '',
                'has_date_range' => $filters['date_from'] !== '' || $filters['date_to'] !== '',
            ],
        ], $actor);

        $filename = 'weddingsphere-vendor-payouts-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::PAYOUT_CSV_HEADERS, ',', '"', '');

            $this->filteredPayoutsQuery($filters, applySort: false)
                ->with(['vendor:id,business_name', 'inquiry:id,reference_code'])
                ->chunkById(self::EXPORT_CHUNK_SIZE, function (Collection $chunk) use ($handle): void {
                    foreach ($chunk as $payout) {
                        fputcsv($handle, array_map([AdminFinanceService::class, 'csvSafe'], [
                            $payout->payout_reference,
                            $payout->created_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                            $payout->transferred_at?->timezone('Asia/Colombo')->format('Y-m-d') ?? '',
                            $payout->vendor?->business_name ?? '',
                            $payout->inquiry?->reference_code ?? '',
                            $payout->couple_name,
                            number_format((float) $payout->gross_amount, 2, '.', ''),
                            number_format((float) $payout->platform_fee, 2, '.', ''),
                            number_format((float) $payout->net_amount, 2, '.', ''),
                            $payout->bank_name,
                            $payout->account_mask,
                            $payout->statusLabel(),
                        ]), ',', '"', '');
                    }
                }, 'vendor_payouts.id', 'id');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredInvoicesQuery(array $filters, bool $applySort = true): Builder
    {
        $query = Invoice::query();

        if ($filters['status'] !== 'all' && in_array($filters['status'], self::INVOICE_STATUSES, true)) {
            $query->where('invoices.status', $filters['status']);
        }

        if ($filters['date_from'] !== '') {
            $query->where('invoices.issued_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if ($filters['date_to'] !== '') {
            $query->where('invoices.issued_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        $q = (string) $filters['q'];
        if ($q !== '') {
            $needle = '%'.mb_strtolower($q).'%';
            $query->where(function (Builder $sub) use ($needle): void {
                $sub->whereRaw('LOWER(invoices.number) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(invoices.description) LIKE ?', [$needle])
                    ->orWhereHas('user', function (Builder $uq) use ($needle): void {
                        $uq->whereRaw('LOWER(users.name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(users.email) LIKE ?', [$needle])
                            ->orWhereHas('billingProfile', function (Builder $bp) use ($needle): void {
                                $bp->whereRaw("LOWER(COALESCE(user_billing_profiles.billing_name, '')) LIKE ?", [$needle])
                                    ->orWhereRaw("LOWER(COALESCE(user_billing_profiles.vat_number, '')) LIKE ?", [$needle]);
                            });
                    });
            });
        }

        if ($applySort) {
            match ($filters['sort']) {
                'oldest' => $query->orderBy('invoices.issued_at')->orderBy('invoices.id'),
                'total_desc' => $query->orderByDesc('invoices.total')->orderByDesc('invoices.id'),
                'total_asc' => $query->orderBy('invoices.total')->orderByDesc('invoices.id'),
                'due_asc' => $query->orderByRaw('CASE WHEN invoices.due_at IS NULL THEN 1 ELSE 0 END ASC')
                    ->orderBy('invoices.due_at')
                    ->orderByDesc('invoices.id'),
                default => $query->orderByDesc('invoices.issued_at')->orderByDesc('invoices.id'),
            };
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredPayoutsQuery(array $filters, bool $applySort = true): Builder
    {
        $query = VendorPayout::query();

        if ($filters['status'] !== 'all' && array_key_exists($filters['status'], VendorPayout::STATUSES)) {
            $query->where('vendor_payouts.status', $filters['status']);
        }

        if ($filters['date_from'] !== '') {
            $query->where('vendor_payouts.created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }

        if ($filters['date_to'] !== '') {
            $query->where('vendor_payouts.created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }

        $q = (string) $filters['q'];
        if ($q !== '') {
            $needle = '%'.mb_strtolower($q).'%';
            $query->where(function (Builder $sub) use ($needle): void {
                $sub->whereRaw('LOWER(vendor_payouts.payout_reference) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(vendor_payouts.couple_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(vendor_payouts.bank_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(vendor_payouts.account_mask) LIKE ?', [$needle])
                    ->orWhereHas('vendor', fn (Builder $vq) => $vq->whereRaw('LOWER(vendors.business_name) LIKE ?', [$needle]))
                    ->orWhereHas('inquiry', fn (Builder $iq) => $iq->whereRaw("LOWER(COALESCE(vendor_inquiries.reference_code, '')) LIKE ?", [$needle]));
            });
        }

        if ($applySort) {
            match ($filters['sort']) {
                'oldest' => $query->orderBy('vendor_payouts.created_at')->orderBy('vendor_payouts.id'),
                'net_desc' => $query->orderByDesc('vendor_payouts.net_amount')->orderByDesc('vendor_payouts.id'),
                'net_asc' => $query->orderBy('vendor_payouts.net_amount')->orderByDesc('vendor_payouts.id'),
                default => $query->orderByDesc('vendor_payouts.transferred_at')
                    ->orderByDesc('vendor_payouts.created_at')
                    ->orderByDesc('vendor_payouts.id'),
            };
        }

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultFilters(string $tab): array
    {
        return [
            'q' => '',
            'status' => 'all',
            'date_from' => '',
            'date_to' => '',
            'sort' => 'newest',
            'per_page' => 15,
            '_tab' => $tab,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filtersFrom(Request $request, string $tab): array
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) > self::MAX_SEARCH_LENGTH) {
            $q = mb_substr($q, 0, self::MAX_SEARCH_LENGTH);
        }

        $status = (string) $request->query('status', 'all');
        $allowedStatuses = $tab === 'invoices' ? self::INVOICE_STATUSES : array_keys(VendorPayout::STATUSES);
        if ($status !== 'all' && ! in_array($status, $allowedStatuses, true)) {
            $status = 'all';
        }

        $sortMap = $tab === 'invoices' ? self::INVOICE_SORTS : self::PAYOUT_SORTS;
        $sort = (string) $request->query('sort', 'newest');
        if (! array_key_exists($sort, $sortMap)) {
            $sort = 'newest';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 15;
        }

        return [
            'q' => $q,
            'status' => $status,
            'date_from' => $this->validDate($request->query('date_from')),
            'date_to' => $this->validDate($request->query('date_to')),
            'sort' => $sort,
            'per_page' => $perPage,
        ];
    }

    private function validDate(mixed $raw): string
    {
        if (! is_string($raw)) {
            return '';
        }

        $trimmed = trim($raw);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            return '';
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', $trimmed);

            return $parsed !== false && $parsed->format('Y-m-d') === $trimmed ? $trimmed : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function exportQuery(array $filters): array
    {
        return array_filter([
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
            'date_from' => $filters['date_from'] !== '' ? $filters['date_from'] : null,
            'date_to' => $filters['date_to'] !== '' ? $filters['date_to'] : null,
            'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
        ], static fn ($value): bool => $value !== null && $value !== '');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function paginationQuery(string $tab, array $filters): array
    {
        $params = $this->exportQuery($filters);
        if ($tab === 'payouts') {
            $params = array_merge(['tab' => 'payouts'], $params);
        }
        if ($filters['per_page'] !== 15) {
            $params['per_page'] = $filters['per_page'];
        }

        return $params;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function hasActiveFilters(array $filters): bool
    {
        return $filters['q'] !== ''
            || $filters['status'] !== 'all'
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    }
}
