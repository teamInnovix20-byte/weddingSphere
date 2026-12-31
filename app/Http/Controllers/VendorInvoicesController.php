<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorInvoicesController extends Controller
{
    /**
     * Allowed escrow status filter tabs on the Booking Invoices & Escrow Ledger.
     *
     * @var array<string, string>
     */
    private const LEDGER_FILTERS = [
        'all' => 'All',
        VendorInquiry::ESCROW_DEPOSIT_HELD => 'Deposit Held',
        VendorInquiry::ESCROW_RELEASED => 'Released',
        VendorInquiry::ESCROW_AWAITING_DEPOSIT => 'Awaiting Payment',
        VendorInquiry::ESCROW_REFUNDED => 'Refunded',
    ];

    /**
     * Render the dedicated Vendor Invoices & Payouts page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');
        $allInquiries = VendorInquiry::query()
            ->with(['vendor:id,business_name,slug,starting_price', 'payouts'])
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest()
            ->get();

        $payoutAccount = $vendor->payoutAccount;
        $commissionRate = PlatformSetting::effectiveCommissionRateForVendor($vendor);
        $settledPayouts = VendorPayout::query()
            ->with('inquiry:id,reference_code')
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest('transferred_at')
            ->latest('id')
            ->limit(30)
            ->get();

        $kpis = $this->computeKpis($allInquiries, $settledPayouts, $commissionRate);

        $statusFilter = (string) $request->query('status', 'all');
        if (! array_key_exists($statusFilter, self::LEDGER_FILTERS)) {
            $statusFilter = 'all';
        }

        $searchQuery = trim((string) $request->query('q', ''));
        $filteredInquiries = $this->filterInquiries($allInquiries, $statusFilter, $searchQuery);

        $statusCounts = [
            'all' => $allInquiries->count(),
            VendorInquiry::ESCROW_DEPOSIT_HELD => 0,
            VendorInquiry::ESCROW_RELEASED => 0,
            VendorInquiry::ESCROW_AWAITING_DEPOSIT => 0,
            VendorInquiry::ESCROW_REFUNDED => 0,
        ];
        foreach ($allInquiries as $inquiry) {
            $escrowStatus = $inquiry->resolvedEscrowStatus();
            if (array_key_exists($escrowStatus, $statusCounts)) {
                $statusCounts[$escrowStatus]++;
            }
        }

        $type = array_key_exists($vendor->vendor_type, Vendor::CLASSIFICATIONS)
            ? $vendor->vendor_type
            : 'portfolio';

        return view('vendor.invoices', [
            'user' => $user,
            'vendor' => $vendor,
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'inquiryStats' => $this->inquiryStats($allInquiries),
            'kpis' => $kpis,
            'inquiries' => $filteredInquiries,
            'statusFilter' => $statusFilter,
            'searchQuery' => $searchQuery,
            'statusTabs' => self::LEDGER_FILTERS,
            'statusCounts' => $statusCounts,
            'payoutAccount' => $payoutAccount,
            'commissionRate' => $commissionRate,
            'payouts' => $settledPayouts,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
        ]);
    }

    /**
     * Stream the filtered Booking Invoices & Escrow Ledger as a UTF-8 CSV download.
     */
    public function exportLedger(Request $request): StreamedResponse|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');
        $allInquiries = VendorInquiry::query()
            ->with(['vendor:id,business_name,slug,starting_price', 'payouts'])
            ->whereIn('vendor_id', $ownedVendorIds)
            ->latest()
            ->get();

        $statusFilter = (string) $request->query('status', 'all');
        if (! array_key_exists($statusFilter, self::LEDGER_FILTERS)) {
            $statusFilter = 'all';
        }
        $searchQuery = trim((string) $request->query('q', ''));
        $filtered = $this->filterInquiries($allInquiries, $statusFilter, $searchQuery);

        return response()->streamDownload(function () use ($filtered): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Invoice Ref',
                'Booking Ref',
                'Couple',
                'Wedding Date',
                'Venue',
                'Package',
                'Contract Total (LKR)',
                'Advance Paid (LKR)',
                'Escrow Status',
            ]);

            foreach ($filtered as $inq) {
                $contract = $this->resolveContractTotal($inq);
                $advance = $this->resolveAdvancePaid($inq, $contract);

                fputcsv($handle, [
                    $inq->invoiceNumber(),
                    $inq->reference_code ?? ('WS-INQ-'.$inq->id),
                    $inq->couple_name,
                    $inq->wedding_date ? $inq->wedding_date->format('Y-m-d') : 'TBD',
                    $inq->event_venue ?? '',
                    $inq->package_name ?: ($inq->package_tier ?: 'Custom Package'),
                    number_format($contract, 2, '.', ''),
                    number_format($advance, 2, '.', ''),
                    $inq->escrowStatusLabel(),
                ]);
            }

            fclose($handle);
        }, 'weddingsphere-vendor-invoices.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
        ]);
    }

    /**
     * Save or update the vendor's linked settlement bank account.
     */
    public function updateBankAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:120'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'account_holder_name' => ['required', 'string', 'max:160'],
            'account_number' => ['required', 'string', 'min:6', 'max:40'],
        ], [
            'bank_name.required' => 'Please enter your bank name.',
            'account_holder_name.required' => 'Please enter the account holder name.',
            'account_number.required' => 'Please enter your bank account number.',
            'account_number.min' => 'Bank account number must be at least 6 characters.',
        ]);

        VendorPayoutAccount::updateOrCreate(
            ['vendor_id' => $vendor->id],
            [
                'bank_name' => trim($validated['bank_name']),
                'branch_name' => filled($validated['branch_name'] ?? null) ? trim((string) $validated['branch_name']) : null,
                'account_holder_name' => trim($validated['account_holder_name']),
                'account_number' => trim($validated['account_number']),
            ]
        );

        return redirect()
            ->route('vendor.invoices')
            ->with('status', 'Payout bank account updated successfully.');
    }

    /**
     * Render a printable invoice & escrow receipt for a specific vendor booking inquiry.
     */
    public function showInvoice(Request $request, VendorInquiry $inquiry): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()->where('user_id', $user->id)->pluck('id');
        abort_unless($ownedVendorIds->contains($inquiry->vendor_id), 403);

        $inquiry->loadMissing(['vendor', 'payouts']);
        $bookingVendor = $inquiry->vendor ?? $vendor;
        $payoutAccount = $bookingVendor->payoutAccount ?? $vendor->payoutAccount;
        $commissionRate = PlatformSetting::effectiveCommissionRateForVendor($bookingVendor);

        $contractTotal = $this->resolveContractTotal($inquiry);
        $advancePaid = $this->resolveAdvancePaid($inquiry, $contractTotal);
        $platformFee = round($contractTotal * ($commissionRate / 100), 2);
        $netSettlement = max(0.0, round($contractTotal - $platformFee, 2));
        $remainingBalance = max(0.0, round($contractTotal - $advancePaid, 2));

        $ownedInquiries = VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->get(['status']);
        $type = array_key_exists($vendor->vendor_type, Vendor::CLASSIFICATIONS)
            ? $vendor->vendor_type
            : 'portfolio';

        return view('vendor.invoice-show', [
            'user' => $user,
            'vendor' => $vendor,
            'bookingVendor' => $bookingVendor,
            'classification' => Vendor::CLASSIFICATIONS[$type] ?? Vendor::CLASSIFICATIONS['portfolio'],
            'inquiryStats' => $this->inquiryStats($ownedInquiries),
            'inquiry' => $inquiry,
            'payoutAccount' => $payoutAccount,
            'commissionRate' => $commissionRate,
            'contractTotal' => $contractTotal,
            'advancePaid' => $advancePaid,
            'platformFee' => $platformFee,
            'netSettlement' => $netSettlement,
            'remainingBalance' => $remainingBalance,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
        ]);
    }

    /**
     * Filter the vendor's inquiries by resolved escrow milestone status and search term.
     *
     * @param  Collection<int, VendorInquiry>  $inquiries
     * @return Collection<int, VendorInquiry>
     */
    private function filterInquiries(Collection $inquiries, string $statusFilter, string $searchQuery): Collection
    {
        return $inquiries->filter(function (VendorInquiry $inq) use ($statusFilter, $searchQuery): bool {
            if ($statusFilter !== 'all' && $inq->resolvedEscrowStatus() !== $statusFilter) {
                return false;
            }

            if ($searchQuery !== '') {
                $needle = Str::lower($searchQuery);
                $haystack = Str::lower(implode(' ', [
                    $inq->invoiceNumber(),
                    (string) ($inq->reference_code ?? ''),
                    (string) $inq->couple_name,
                    (string) ($inq->package_name ?? ''),
                    (string) ($inq->event_venue ?? ''),
                ]));

                return Str::contains($haystack, $needle);
            }

            return true;
        })->values();
    }

    /**
     * Compute the 4 Financial Summary Strip KPI metrics from real DB bookings & payouts.
     *
     * @param  Collection<int, VendorInquiry>  $inquiries
     * @param  Collection<int, VendorPayout>  $payouts
     * @return array<string, mixed>
     */
    private function computeKpis(Collection $inquiries, Collection $payouts, float $commissionRate): array
    {
        $confirmed = $inquiries->where('status', 'confirmed');

        $totalContractValue = (float) $confirmed->sum(
            fn (VendorInquiry $inq): float => $this->resolveContractTotal($inq)
        );

        $securedInEscrow = (float) $inquiries
            ->filter(fn (VendorInquiry $inq): bool => $inq->resolvedEscrowStatus() === VendorInquiry::ESCROW_DEPOSIT_HELD)
            ->sum(function (VendorInquiry $inq): float {
                $contract = $this->resolveContractTotal($inq);

                return $this->resolveAdvancePaid($inq, $contract);
            });

        $settledTransferSum = (float) $payouts
            ->where('status', VendorPayout::STATUS_SETTLED)
            ->sum('net_amount');

        // Include confirmed bookings marked released that don't have an explicit settled payout row yet
        $releasedWithoutRow = (float) $inquiries
            ->filter(function (VendorInquiry $inq): bool {
                if ($inq->resolvedEscrowStatus() !== VendorInquiry::ESCROW_RELEASED) {
                    return false;
                }

                return ! $inq->payouts->contains('status', VendorPayout::STATUS_SETTLED);
            })
            ->sum(function (VendorInquiry $inq) use ($commissionRate): float {
                $contract = $this->resolveContractTotal($inq);

                return round($contract * max(0, (100 - $commissionRate) / 100), 2);
            });

        $releasedPayouts = round($settledTransferSum + $releasedWithoutRow, 2);

        // Next scheduled milestone release: earliest upcoming confirmed booking still held in escrow
        $upcomingHeld = $confirmed
            ->filter(fn (VendorInquiry $inq): bool => $inq->resolvedEscrowStatus() === VendorInquiry::ESCROW_DEPOSIT_HELD)
            ->sortBy(fn (VendorInquiry $inq): string => $inq->wedding_date ? $inq->wedding_date->format('Y-m-d') : '9999-12-31')
            ->values();

        /** @var VendorInquiry|null $nextRelease */
        $nextRelease = $upcomingHeld->first();
        $nextReleaseAmount = 0.0;
        if ($nextRelease) {
            $contract = $this->resolveContractTotal($nextRelease);
            $netContract = round($contract * max(0, (100 - $commissionRate) / 100), 2);
            $alreadyPaid = (float) $nextRelease->payouts
                ->where('status', VendorPayout::STATUS_SETTLED)
                ->sum('net_amount');
            $nextReleaseAmount = max(0.0, round($netContract - $alreadyPaid, 2));
        }

        return [
            'total_contract_value' => round($totalContractValue, 2),
            'confirmed_count' => $confirmed->count(),
            'secured_in_escrow' => round($securedInEscrow, 2),
            'secured_count' => $upcomingHeld->count(),
            'released_payouts' => $releasedPayouts,
            'settled_transfers_count' => $payouts->where('status', VendorPayout::STATUS_SETTLED)->count(),
            'next_release_amount' => $nextReleaseAmount,
            'next_release_date' => $nextRelease?->wedding_date,
            'next_release_couple' => $nextRelease?->couple_name,
            'pending_release_count' => $upcomingHeld->count(),
        ];
    }

    private function resolveContractTotal(VendorInquiry $inq): float
    {
        if ($inq->package_price !== null && (float) $inq->package_price > 0) {
            return (float) $inq->package_price;
        }

        return $inq->vendor?->starting_price !== null ? (float) $inq->vendor->starting_price : 0.0;
    }

    private function resolveAdvancePaid(VendorInquiry $inq, float $contractTotal): float
    {
        if ($inq->deposit_amount !== null && (float) $inq->deposit_amount > 0) {
            return (float) $inq->deposit_amount;
        }

        return $inq->status === 'confirmed' ? round($contractTotal * 0.20, 2) : 0.0;
    }

    /**
     * @param  Collection<int, VendorInquiry>  $inquiries
     * @return array{total: int, new: int, confirmed: int, declined: int}
     */
    private function inquiryStats(Collection $inquiries): array
    {
        return [
            'total' => $inquiries->count(),
            'new' => $inquiries->where('status', 'new')->count(),
            'confirmed' => $inquiries->where('status', 'confirmed')->count(),
            'declined' => $inquiries->where('status', 'declined')->count(),
        ];
    }
}
