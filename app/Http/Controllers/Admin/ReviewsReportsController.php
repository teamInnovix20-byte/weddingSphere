<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ModerationReport;
use App\Models\Vendor;
use App\Models\VendorReview;
use App\Services\AdminFinanceService;
use App\Services\AdminModerationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Reviews Moderation & Compliance Reports Console (/admin/reviews-reports).
 */
class ReviewsReportsController extends Controller
{
    public function __construct(
        private readonly AdminModerationService $moderation,
    ) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'reviews');
        if (! in_array($tab, ['reviews', 'reports'], true)) {
            $tab = 'reviews';
        }

        $search = trim((string) $request->query('q', ''));
        $reviewStatus = (string) $request->query('status', 'all');
        $verified = (string) $request->query('verified', 'all');
        $ratingBand = (string) $request->query('rating', 'all');
        $reportStatus = (string) $request->query('report_status', 'all');
        $severity = (string) $request->query('severity', 'all');
        $category = (string) $request->query('category', 'all');

        // Global metrics across both tabs
        $reviewTotalCount = VendorReview::query()->count();
        $publishedAvgRating = (float) (VendorReview::query()->published()->avg('rating') ?? 0);
        $verifiedCount = VendorReview::query()->where('is_verified', true)->count();
        $flaggedCount = VendorReview::query()->where('moderation_status', VendorReview::STATUS_FLAGGED)->count();
        $hiddenCount = VendorReview::query()->where('moderation_status', VendorReview::STATUS_HIDDEN)->count();

        $reportTotalCount = ModerationReport::query()->count();
        $openReportsCount = ModerationReport::query()
            ->whereIn('status', [ModerationReport::STATUS_OPEN, ModerationReport::STATUS_INVESTIGATING])
            ->count();
        $highSeverityOpenCount = ModerationReport::query()
            ->whereIn('status', [ModerationReport::STATUS_OPEN, ModerationReport::STATUS_INVESTIGATING])
            ->where('severity', ModerationReport::SEVERITY_HIGH)
            ->count();
        $resolvedReportsCount = ModerationReport::query()
            ->where('status', ModerationReport::STATUS_RESOLVED)
            ->count();
        $dismissedReportsCount = ModerationReport::query()
            ->where('status', ModerationReport::STATUS_DISMISSED)
            ->count();

        $reviews = null;
        $reports = null;

        if ($tab === 'reviews') {
            $query = VendorReview::query()->with(['vendor:id,business_name,slug,category', 'user:id,name,email', 'moderatedBy:id,name']);

            if ($search !== '') {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($q) use ($needle): void {
                    $q->whereRaw('LOWER(couple_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(body) LIKE ?', [$needle])
                        ->orWhereHas('vendor', fn ($v) => $v->whereRaw('LOWER(business_name) LIKE ?', [$needle]));
                });
            }

            if (array_key_exists($reviewStatus, VendorReview::MODERATION_STATUSES)) {
                if ($reviewStatus === VendorReview::STATUS_PUBLISHED) {
                    $query->where(function ($q): void {
                        $q->whereNull('moderation_status')->orWhere('moderation_status', VendorReview::STATUS_PUBLISHED);
                    });
                } else {
                    $query->where('moderation_status', $reviewStatus);
                }
            }

            if ($verified === 'verified') {
                $query->where('is_verified', true);
            } elseif ($verified === 'unverified') {
                $query->where('is_verified', false);
            }

            if ($ratingBand === 'low') {
                $query->where('rating', '<=', 2.5);
            } elseif ($ratingBand === 'mid') {
                $query->whereBetween('rating', [2.51, 3.99]);
            } elseif ($ratingBand === 'high') {
                $query->where('rating', '>=', 4.0);
            }

            $reviews = $query
                ->orderByRaw("CASE moderation_status WHEN 'flagged' THEN 1 WHEN 'published' THEN 2 ELSE 3 END ASC")
                ->latest('created_at')
                ->latest('id')
                ->paginate(12)
                ->appends($request->query());
        } else {
            $query = ModerationReport::query()->with(['vendor:id,business_name,slug', 'review:id,title,couple_name,rating', 'reporter:id,name,email', 'resolvedBy:id,name']);

            if ($search !== '') {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($q) use ($needle): void {
                    $q->whereRaw('LOWER(reference_code) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(title) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$needle])
                        ->orWhereHas('vendor', fn ($v) => $v->whereRaw('LOWER(business_name) LIKE ?', [$needle]));
                });
            }

            if (array_key_exists($reportStatus, ModerationReport::STATUSES)) {
                $query->where('status', $reportStatus);
            }

            if (array_key_exists($severity, ModerationReport::SEVERITIES)) {
                $query->where('severity', $severity);
            }

            if (array_key_exists($category, ModerationReport::CATEGORIES)) {
                $query->where('category', $category);
            }

            $reports = $query
                ->orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'investigating' THEN 2 WHEN 'resolved' THEN 3 ELSE 4 END ASC")
                ->orderByRaw("CASE severity WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END ASC")
                ->latest('id')
                ->paginate(12)
                ->appends($request->query());
        }

        $vendorsList = Vendor::query()->orderBy('business_name')->get(['id', 'business_name', 'category']);
        $recentReviewsList = VendorReview::query()->with('vendor:id,business_name')->latest()->limit(50)->get(['id', 'vendor_id', 'couple_name', 'title', 'rating']);

        return view('admin.reviews-reports.index', [
            'activeTab' => $tab,
            'reviews' => $reviews,
            'reports' => $reports,
            'vendorsList' => $vendorsList,
            'recentReviewsList' => $recentReviewsList,
            'kpis' => [
                'review_total' => $reviewTotalCount,
                'avg_rating' => round($publishedAvgRating, 2),
                'verified_count' => $verifiedCount,
                'flagged_hidden_count' => $flaggedCount + $hiddenCount,
                'flagged_count' => $flaggedCount,
                'hidden_count' => $hiddenCount,
                'report_total' => $reportTotalCount,
                'open_reports' => $openReportsCount,
                'high_severity_open' => $highSeverityOpenCount,
                'resolved_reports' => $resolvedReportsCount,
                'dismissed_reports' => $dismissedReportsCount,
            ],
            'filters' => [
                'q' => $search,
                'status' => $reviewStatus,
                'verified' => $verified,
                'rating' => $ratingBand,
                'report_status' => $reportStatus,
                'severity' => $severity,
                'category' => $category,
            ],
        ]);
    }

    public function moderateReview(Request $request, VendorReview $review): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['verify', 'unverify', 'flag', 'hide', 'restore'])],
            'moderation_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->moderation->moderateReview(
            $review,
            $validated['action'],
            $validated['moderation_note'] ?? null,
            $request->user(),
        );

        $flash = match ($validated['action']) {
            'verify' => 'Review #'.$review->id.' marked as Verified Couple.',
            'unverify' => 'Verification badge removed from Review #'.$review->id.'.',
            'flag' => 'Review #'.$review->id.' flagged for compliance follow-up.',
            'hide' => 'Review #'.$review->id.' hidden from storefront & rating metrics updated.',
            'restore' => 'Review #'.$review->id.' restored to public storefront.',
            default => 'Review updated.',
        };

        return redirect()
            ->route('admin.reviews-reports', ['tab' => 'reviews'])
            ->with('status', $flash);
    }

    public function storeReport(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_type' => ['required', 'string', Rule::in(array_keys(ModerationReport::TARGET_TYPES))],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'vendor_review_id' => ['nullable', 'integer', 'exists:vendor_reviews,id'],
            'category' => ['required', 'string', Rule::in(array_keys(ModerationReport::CATEGORIES))],
            'severity' => ['required', 'string', Rule::in(array_keys(ModerationReport::SEVERITIES))],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'max:2000'],
        ]);

        $report = $this->moderation->createReport($validated, $request->user());

        return redirect()
            ->route('admin.reviews-reports', ['tab' => 'reports'])
            ->with('status', 'Compliance report '.$report->reference_code.' logged to moderation queue.');
    }

    public function updateReport(Request $request, ModerationReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(ModerationReport::STATUSES))],
            'resolution_action' => ['nullable', 'string', Rule::in(array_keys(ModerationReport::RESOLUTION_ACTIONS))],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->moderation->updateReportStatus(
            $report,
            $validated['status'],
            $validated['resolution_action'] ?? null,
            $validated['resolution_note'] ?? null,
            $request->user(),
        );

        return redirect()
            ->route('admin.reviews-reports', ['tab' => 'reports'])
            ->with('status', 'Report '.$updated->reference_code.' updated to '.$updated->statusLabel().'.');
    }

    public function exportReviews(): StreamedResponse
    {
        $rows = VendorReview::query()->with('vendor:id,business_name')->latest()->get();
        $filename = 'admin-reviews-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Review ID', 'Vendor', 'Couple', 'Rating', 'Verified', 'Status', 'Title', 'Moderation Note', 'Created At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id,
                    AdminFinanceService::csvSafe($row->vendor?->business_name ?? 'Vendor #'.$row->vendor_id),
                    AdminFinanceService::csvSafe($row->couple_name),
                    number_format((float) $row->rating, 2, '.', ''),
                    $row->is_verified ? 'Yes' : 'No',
                    $row->moderationStatusLabel(),
                    AdminFinanceService::csvSafe($row->title),
                    AdminFinanceService::csvSafe($row->moderation_note ?? ''),
                    $row->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportReports(): StreamedResponse
    {
        $rows = ModerationReport::query()->with(['vendor:id,business_name', 'reporter:id,name', 'resolvedBy:id,name'])->latest()->get();
        $filename = 'admin-compliance-reports-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Reference', 'Severity', 'Status', 'Target Type', 'Category', 'Vendor', 'Title', 'Resolution Action', 'Resolved By', 'Created At']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->reference_code,
                    $row->severityLabel(),
                    $row->statusLabel(),
                    $row->targetTypeLabel(),
                    $row->categoryLabel(),
                    AdminFinanceService::csvSafe($row->vendor?->business_name ?? ''),
                    AdminFinanceService::csvSafe($row->title),
                    $row->resolutionActionLabel() ?? '',
                    AdminFinanceService::csvSafe($row->resolvedBy?->name ?? ''),
                    $row->created_at?->toDateTimeString() ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
