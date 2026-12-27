<?php

namespace App\Http\Controllers;

use App\Models\Vendor;
use App\Models\VendorCategory;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Render the public landing page with live approved vendor counts per specialty.
     */
    public function index(): View
    {
        $categoryCounts = array_fill_keys(VendorCategory::allSlugs(), 0);

        if (Schema::hasTable('vendors')) {
            $rawCounts = Vendor::query()
                ->approved()
                ->selectRaw('category, COUNT(*) as total')
                ->groupBy('category')
                ->pluck('total', 'category');

            foreach ($rawCounts as $rawSlug => $count) {
                $canonical = Vendor::normalizeCategory((string) $rawSlug);
                if ($canonical !== null) {
                    $categoryCounts[$canonical] += (int) $count;
                }
            }
        }

        return view('home', [
            'categoryCounts' => $categoryCounts,
        ]);
    }
}
