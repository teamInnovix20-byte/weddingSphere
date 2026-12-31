<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use App\Services\AdminFinanceService;
use App\Services\PlatformSettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin Platform Settings & Fee Rules module (/admin/platform-settings).
 */
class PlatformSettingsController extends Controller
{
    public function __construct(
        private readonly PlatformSettingsService $platformSettings,
    ) {}

    public function index(Request $request): View
    {
        $setting = PlatformSetting::current()->load('updatedBy:id,name,email');
        $defaultRate = (float) $setting->default_commission_rate;

        $search = trim((string) $request->query('q', ''));
        $overrideFilter = (string) $request->query('override', 'all');
        if (! in_array($overrideFilter, ['all', 'custom', 'default'], true)) {
            $overrideFilter = 'all';
        }

        $settledFees = (float) VendorPayout::query()
            ->where('status', VendorPayout::STATUS_SETTLED)
            ->sum('platform_fee');
        $processingFees = (float) VendorPayout::query()
            ->where('status', VendorPayout::STATUS_PROCESSING)
            ->sum('platform_fee');

        $customVendorCount = VendorPayoutAccount::query()
            ->where('commission_rate', '!=', $defaultRate)
            ->count();

        $categoryOverrideCount = VendorCategory::query()
            ->whereNotNull('commission_rate')
            ->count();

        $kpis = [
            'platform_fees_total' => $settledFees + $processingFees,
            'platform_fees_settled' => $settledFees,
            'platform_fees_processing' => $processingFees,
            'default_commission_rate' => $defaultRate,
            'deposit_percentage' => (float) $setting->deposit_percentage,
            'vat_rate' => (float) $setting->vat_rate,
            'custom_vendor_count' => $customVendorCount,
            'category_override_count' => $categoryOverrideCount,
        ];

        $categories = VendorCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $vendorsQuery = Vendor::query()
            ->with(['payoutAccount', 'user:id,name,email'])
            ->withCount('payouts')
            ->withSum('payouts as platform_fees_sum', 'platform_fee');

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $vendorsQuery->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(business_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(category) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(location) LIKE ?', [$needle])
                    ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(name) LIKE ? OR LOWER(email) LIKE ?', [$needle, $needle]));
            });
        }

        if ($overrideFilter === 'custom') {
            $vendorsQuery->whereHas('payoutAccount', fn ($q) => $q->where('commission_rate', '!=', $defaultRate));
        } elseif ($overrideFilter === 'default') {
            $vendorsQuery->where(function ($q) use ($defaultRate): void {
                $q->whereDoesntHave('payoutAccount')
                    ->orWhereHas('payoutAccount', fn ($sub) => $sub->where('commission_rate', $defaultRate));
            });
        }

        $vendors = $vendorsQuery
            ->orderByDesc('platform_fees_sum')
            ->orderBy('business_name')
            ->paginate(12)
            ->appends(array_filter([
                'q' => $search !== '' ? $search : null,
                'override' => $overrideFilter !== 'all' ? $overrideFilter : null,
            ]));

        $recentLogs = AuditLog::query()
            ->where('domain', 'cfg')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.platform-settings.index', [
            'setting' => $setting,
            'kpis' => $kpis,
            'categories' => $categories,
            'vendors' => $vendors,
            'recentLogs' => $recentLogs,
            'filters' => [
                'q' => $search,
                'override' => $overrideFilter,
            ],
        ]);
    }

    public function updateGlobal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'deposit_percentage' => ['required', 'numeric', 'min:5', 'max:100'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:30'],
            'min_payout_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'escrow_release_schedule' => ['required', 'string', 'max:220'],
            'sync_matching_accounts' => ['nullable', 'boolean'],
        ]);

        $this->platformSettings->updateGlobalSettings(
            $validated,
            $request->user(),
            $request->boolean('sync_matching_accounts'),
        );

        return redirect()
            ->route('admin.platform-settings')
            ->with('status', 'Global platform fee & escrow rules saved and logged.');
    }

    public function updateCategory(Request $request, VendorCategory $category): RedirectResponse
    {
        $validated = $request->validate([
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:50'],
        ]);

        $rate = $request->filled('commission_rate') ? (float) $validated['commission_rate'] : null;
        $this->platformSettings->updateCategoryCommission($category, $rate, $request->user());

        return redirect()
            ->route('admin.platform-settings')
            ->with('status', $rate === null
                ? 'Category "'.$category->name.'" reset to inherit global commission.'
                : 'Category "'.$category->name.'" commission override set to '.number_format($rate, 2).'%.');
    }

    public function updateVendor(Request $request, Vendor $vendor): RedirectResponse
    {
        $setting = PlatformSetting::current();
        $action = (string) $request->input('mode', 'custom');

        if ($action === 'reset') {
            $this->platformSettings->updateVendorCommission(
                $vendor,
                (float) $setting->default_commission_rate,
                (string) $setting->escrow_release_schedule,
                $request->user(),
                isReset: true,
            );

            return redirect()
                ->route('admin.platform-settings')
                ->with('status', $vendor->business_name.' reset to platform default ('.number_format((float) $setting->default_commission_rate, 2).'%).');
        }

        $validated = $request->validate([
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:50'],
            'release_schedule' => ['nullable', 'string', 'max:220'],
            'mode' => ['nullable', Rule::in(['custom', 'reset'])],
        ]);

        $this->platformSettings->updateVendorCommission(
            $vendor,
            (float) $validated['commission_rate'],
            $validated['release_schedule'] ?? null,
            $request->user(),
        );

        return redirect()
            ->route('admin.platform-settings')
            ->with('status', 'Updated fee rule for '.$vendor->business_name.' to '.number_format((float) $validated['commission_rate'], 2).'%.');
    }

    public function export(Request $request): StreamedResponse
    {
        $setting = PlatformSetting::current();
        $vendors = Vendor::query()
            ->with(['payoutAccount', 'user:id,name,email'])
            ->withCount('payouts')
            ->withSum('payouts as platform_fees_sum', 'platform_fee')
            ->orderBy('business_name')
            ->get();

        $filename = 'platform-fee-rules-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($vendors, $setting): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Vendor ID',
                'Business Name',
                'Category',
                'Owner Email',
                'Commission Rate (%)',
                'Rate Source',
                'Release Schedule',
                'Payout Transfers Count',
                'Lifetime Platform Fees (LKR)',
            ]);

            foreach ($vendors as $vendor) {
                $effective = PlatformSetting::effectiveCommissionRateForVendor($vendor);
                $isOverride = $vendor->payoutAccount && (float) $vendor->payoutAccount->commission_rate !== (float) $setting->default_commission_rate;
                $source = $vendor->payoutAccount
                    ? ($isOverride ? 'Vendor Custom Override' : 'Vendor Account (Default)')
                    : 'Global / Category Default';

                fputcsv($handle, [
                    $vendor->id,
                    AdminFinanceService::csvSafe($vendor->business_name),
                    AdminFinanceService::csvSafe($vendor->category),
                    AdminFinanceService::csvSafe($vendor->user?->email ?? $vendor->contact_email ?? ''),
                    number_format($effective, 2, '.', ''),
                    $source,
                    AdminFinanceService::csvSafe($vendor->payoutAccount?->release_schedule ?? $setting->escrow_release_schedule),
                    (int) ($vendor->payouts_count ?? 0),
                    number_format((float) ($vendor->platform_fees_sum ?? 0), 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
