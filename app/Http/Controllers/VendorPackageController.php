<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VendorPackageController extends Controller
{
    /**
     * Display the Vendor Packages & Pricing management page.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $vendor = $user?->vendor;

        if (! $vendor) {
            return redirect()->route('vendor.register');
        }

        $ownedVendorIds = Vendor::query()
            ->where('user_id', $user->id)
            ->pluck('id');

        $inquiryStats = [
            'new' => VendorInquiry::query()->whereIn('vendor_id', $ownedVendorIds)->where('status', 'new')->count(),
        ];

        $packages = $vendor->packages()->get();
        $activePackages = $packages->where('is_active', true);

        $lowestPrice = $packages->isNotEmpty()
            ? (float) $packages->min('price')
            : (float) $vendor->starting_price;

        $avgDepositPct = $packages->filter(fn (VendorPackage $pkg): bool => (float) $pkg->price > 0)
            ->avg(fn (VendorPackage $pkg): float => ((float) $pkg->advance_amount / (float) $pkg->price) * 100);

        $editingPackage = null;
        if ($request->filled('edit')) {
            $editingPackage = $packages->firstWhere('id', (int) $request->integer('edit'));
        }

        return view('vendor.packages', [
            'user' => $user,
            'vendor' => $vendor,
            'packages' => $packages,
            'pricingUnits' => VendorPackage::PRICING_UNITS,
            'editingPackage' => $editingPackage,
            'inquiryStats' => $inquiryStats,
            'isPubliclyVisible' => $vendor->isPubliclyVisible(),
            'categoryLabel' => Vendor::allCategoryLabels()[$vendor->category] ?? ucfirst(str_replace('-', ' ', $vendor->category)),
            'stats' => [
                'total' => $packages->count(),
                'active' => $activePackages->count(),
                'lowest_price' => $lowestPrice,
                'avg_advance_pct' => $avgDepositPct !== null ? (int) round($avgDepositPct) : 0,
            ],
        ]);
    }

    /**
     * Store a newly created vendor package.
     */
    public function store(Request $request): RedirectResponse
    {
        $vendor = $this->requireAuthenticatedVendor($request);
        $data = $this->validatePackagePayload($request);

        $nextOrder = ((int) $vendor->packages()->max('sort_order')) + 1;

        $package = $vendor->packages()->create([
            ...$data,
            'is_active' => true,
            'sort_order' => $nextOrder,
        ]);

        return redirect()
            ->route('vendor.packages')
            ->with('status', "Package \"{$package->name}\" has been created and published to your pricing catalog.");
    }

    /**
     * Update an existing vendor package owned by the signed-in vendor.
     */
    public function update(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->requireAuthenticatedVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $data = $this->validatePackagePayload($request);
        $package->update($data);

        return redirect()
            ->route('vendor.packages')
            ->with('status', "Updated package \"{$package->name}\".");
    }

    /**
     * Pause or activate a package listing.
     */
    public function toggle(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->requireAuthenticatedVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $package->is_active = ! $package->is_active;
        $package->save();

        $label = $package->is_active ? 'activated' : 'paused';

        return redirect()
            ->route('vendor.packages')
            ->with('status', "Package \"{$package->name}\" {$label}.");
    }

    /**
     * Delete a vendor package permanently.
     */
    public function destroy(Request $request, VendorPackage $package): RedirectResponse
    {
        $vendor = $this->requireAuthenticatedVendor($request);
        abort_unless((int) $package->vendor_id === (int) $vendor->id, 403);

        $name = $package->name;
        $package->delete();

        return redirect()
            ->route('vendor.packages')
            ->with('status', "Removed package \"{$name}\" from your catalog.");
    }

    private function requireAuthenticatedVendor(Request $request): Vendor
    {
        $vendor = $request->user()?->vendor;
        abort_unless($vendor !== null, 403);

        return $vendor;
    }

    /**
     * Validate create/update inputs including the dynamic deliverables list.
     *
     * @return array{
     *     name: string,
     *     price: float,
     *     short_summary: string,
     *     pricing_unit: string,
     *     advance_amount: float,
     *     deliverables: list<string>
     * }
     */
    private function validatePackagePayload(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'short_summary' => ['required', 'string', 'max:280'],
            'pricing_unit' => ['required', 'string', Rule::in(array_keys(VendorPackage::PRICING_UNITS))],
            'advance_amount' => ['required', 'numeric', 'min:0', 'lte:price'],
            'deliverables' => ['required', 'array', 'min:1', 'max:20'],
            'deliverables.*' => ['nullable', 'string', 'max:180'],
        ], [
            'name.required' => 'Please enter a package name.',
            'price.required' => 'Please enter a package price in LKR.',
            'short_summary.required' => 'Please provide a short summary for couples.',
            'pricing_unit.required' => 'Please choose a pricing unit.',
            'pricing_unit.in' => 'Pricing unit must be Per Day, Per Event, Per Person, or Per Hour.',
            'advance_amount.required' => 'Please enter an advance booking amount.',
            'advance_amount.lte' => 'Advance amount cannot exceed the total package price.',
            'deliverables.required' => 'Please add at least one included service or deliverable.',
        ]);

        $deliverables = array_values(array_filter(
            array_map(fn ($item): string => trim((string) $item), $validated['deliverables']),
            fn (string $item): bool => $item !== ''
        ));

        if ($deliverables === []) {
            throw ValidationException::withMessages([
                'deliverables' => 'Please include at least one non-empty service or deliverable item.',
            ]);
        }

        return [
            'name' => trim($validated['name']),
            'price' => round((float) $validated['price'], 2),
            'short_summary' => trim($validated['short_summary']),
            'pricing_unit' => $validated['pricing_unit'],
            'advance_amount' => round((float) $validated['advance_amount'], 2),
            'deliverables' => $deliverables,
        ];
    }
}
