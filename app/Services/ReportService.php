<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BudgetExpense;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\GuestTable;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorCompare;
use App\Models\VendorInquiry;
use App\Models\VendorReview;
use App\Models\VendorSearch;
use App\Models\VendorView;
use App\Models\Wedding;
use Carbon\Carbon;

/**
 * Core (local, database-only) aggregator behind the seven Reports pages.
 *
 * Every figure is derived from rows owned by the signed-in user. When the
 * user has no wedding / expenses / bookings / guests yet, the methods return
 * honest zeros and empty lists — never demo/sample numbers.
 */
class ReportService
{
    public const TYPES = ['overview', 'wedding-summary', 'bookings', 'budget', 'vendors', 'venues', 'guests'];

    public function activeWedding(User $user): ?Wedding
    {
        return $user->weddings()->latest('wedding_date')->first();
    }

    /** @param  class-string  $userClass */
    public function coupleLabel(object $user, ?Wedding $wedding): string
    {
        $bride = trim((string) ($wedding?->bride_name ?? ''));
        $groom = trim((string) ($wedding?->groom_name ?? ''));

        if ($bride !== '' && $groom !== '') {
            return $bride.' & '.$groom;
        }

        if ($bride !== '') {
            return $bride;
        }

        if ($groom !== '') {
            return $groom;
        }

        return (string) ($user->name ?? 'My Wedding');
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(\App\Models\User $user): array
    {
        $budget = $this->budgetData($user);

        return array_merge($budget, [
            'payments' => $budget['payment_rows'],
            'range_label' => $budget['range_label'],
            'booked_venue' => $this->bookedVenueCard($user, $budget['wedding']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function budget(\App\Models\User $user): array
    {
        $budget = $this->budgetData($user);

        return [
            'wedding' => $budget['wedding'],
            'couple_label' => $budget['couple_label'],
            'currency' => $budget['currency'],
            'stats' => $budget['stats'],
            'categories' => $budget['categories'],
            'months' => $budget['months'],
            'expenses' => $budget['recent_expenses'],
            'peak_month_label' => $budget['peak_month_label'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function weddingSummary(\App\Models\User $user): array
    {
        $weddings = $user->weddings()
            ->orderBy('wedding_date')
            ->orderBy('id')
            ->get();

        $events = $weddings->map(function (Wedding $wedding) use ($user): array {
            $guestCount = $wedding->guests()->count();
            $attendingCount = $wedding->guests()->where('rsvp_status', 'attending')->count();

            $bookedCount = Booking::query()
                ->where('user_id', $user->id)
                ->where('wedding_id', $wedding->id)
                ->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
                ->count();
            $bookingTotal = Booking::query()
                ->where('user_id', $user->id)
                ->where('wedding_id', $wedding->id)
                ->count();

            $taskTotal = $wedding->tasks()->count();
            $taskDone = $wedding->tasks()->where('is_completed', true)->count();
            $progress = $taskTotal > 0 ? (int) round($taskDone / $taskTotal * 100) : 0;

            [$tone, $label] = match (strtolower((string) $wedding->status)) {
                'confirmed', 'active', 'completed' => ['green', 'Confirmed'],
                'draft' => ['gray', 'Draft'],
                default => ['gold', 'In planning'],
            };

            $placeParts = array_values(array_filter([
                trim((string) ($wedding->venue_name ?? '')),
                trim((string) ($wedding->location ?? '')),
            ]));

            return [
                'id' => $wedding->id,
                'title' => $wedding->title,
                'place' => $placeParts !== [] ? implode(', ', $placeParts) : 'Venue to be confirmed',
                'date' => $wedding->wedding_date?->format('M d, Y') ?? 'Date to be confirmed',
                'guests' => number_format($guestCount),
                'guests_attending' => number_format($attendingCount),
                'vendors_booked' => $bookedCount,
                'vendors_total' => $bookingTotal,
                'vendors' => $bookedCount.' total',
                'budget' => $this->moneyShort((float) $wedding->total_budget, (string) ($wedding->currency ?: 'LKR')),
                'budget_amount' => (float) $wedding->total_budget,
                'progress' => $progress,
                'tasks_done' => $taskDone,
                'tasks_total' => $taskTotal,
                'status' => [$tone, $label],
                'tone' => 'rose',
            ];
        })->values()->all();

        $active = $this->activeWedding($user);
        $confirmedEvents = collect($events)->filter(fn (array $e): bool => $e['status'][1] === 'Confirmed')->count();
        $invited = $active ? $active->guests()->count() : 0;
        $attending = $active ? $active->guests()->where('rsvp_status', 'attending')->count() : 0;
        $vendorsBooked = (int) collect($events)->sum('vendors_booked');
        $vendorsTotal = (int) collect($events)->sum('vendors_total');
        $daysToGo = $active?->wedding_date ? max(0, (int) now()->startOfDay()->diffInDays($active->wedding_date, false)) : 0;
        if ($active?->wedding_date && $active->wedding_date->isPast()) {
            $daysToGo = 0;
        }

        $details = [];
        if ($active) {
            $details = array_values(array_filter([
                ['Theme', trim((string) ($active->theme ?? '')) !== '' ? $active->theme : null],
                ['Ceremony time', $active->nekath_time ? $active->nekath_time.' (auspicious time)' : null],
                ['Ceremony type', $active->ceremony_type ? ucfirst(str_replace('_', ' ', (string) $active->ceremony_type)) : null],
                ['Venue', $active->venue_name],
                ['Location', $active->location],
                ['Budget', $active->total_budget > 0 ? ($active->currency ?: 'LKR').' '.number_format((float) $active->total_budget) : null],
                ['Notes', $active->notes],
            ], fn (array $row): bool => ($row[1] ?? null) !== null && ($row[1] ?? '') !== ''));
        }

        $link = fn (string $name): string => \Illuminate\Support\Facades\Route::has($name) ? route($name) : '#';
        $bookingCount = Booking::query()->where('user_id', $user->id)->count();
        $paymentCount = \App\Models\BookingPayment::query()->where('user_id', $user->id)->count();
        $guestTotal = $active ? $active->guests()->count() : 0;
        $taskTotal = $active ? $active->tasks()->count() : 0;
        $taskDone = $active ? $active->tasks()->where('is_completed', true)->count() : 0;

        $documents = [
            ['Bookings', $bookingCount === 1 ? '1 booking request' : $bookingCount.' booking requests', 'file-text', $link('workspace.bookings.index')],
            ['Booking payments', $paymentCount === 1 ? '1 payment recorded' : $paymentCount.' payments recorded', 'receipt', $link('workspace.bookings.invoices')],
            ['Guest list', $guestTotal === 1 ? '1 guest' : number_format($guestTotal).' guests', 'users', $link('workspace.guests')],
            ['Checklist', $taskTotal > 0 ? $taskDone.' of '.$taskTotal.' done' : 'No tasks yet', 'list-checks', $link('workspace.checklist')],
        ];

        return [
            'wedding' => $active,
            'weddings' => $weddings,
            'couple_label' => $this->coupleLabel($user, $active),
            'events' => $events,
            'details' => $details,
            'documents' => $documents,
            'stats' => [
                'events' => count($events),
                'confirmed_events' => $confirmedEvents,
                'invited' => $invited,
                'attending' => $attending,
                'vendors_booked' => $vendorsBooked,
                'vendors_total' => $vendorsTotal,
                'days_to_go' => $daysToGo,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bookings(\App\Models\User $user): array
    {
        $data = $this->bookingData($user);

        return [
            'wedding' => $data['wedding'],
            'couple_label' => $data['couple_label'],
            'currency' => $data['currency'],
            'bookings' => $data['rows'],
            'booking_models' => $data['models'],
            'stats' => $data['stats'],
            'payments' => $data['payments_position'],
            'attention' => $data['attention'],
            'attention_count' => $data['attention_count'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function vendorPerformance(\App\Models\User $user): array
    {
        $bookings = Booking::query()
            ->where('user_id', $user->id)
            ->with('vendor')
            ->orderBy('event_date')
            ->orderBy('id')
            ->get();

        $inquiries = VendorInquiry::query()
            ->where('user_id', $user->id)
            ->with('vendor')
            ->get();

        $vendorIds = $bookings->pluck('vendor_id')
            ->merge($inquiries->pluck('vendor_id'))
            ->filter()
            ->unique()
            ->values();

        $vendorsById = Vendor::query()->whereIn('id', $vendorIds)->get()->keyBy('id');

        $replySecondsByVendor = [];
        $collectReply = function ($createdAt, $respondedAt, int $vendorId) use (&$replySecondsByVendor): void {
            if ($createdAt !== null && $respondedAt !== null) {
                $replySecondsByVendor[$vendorId][] = abs((int) Carbon::parse($respondedAt)->diffInSeconds(Carbon::parse($createdAt)));
            }
        };
        foreach ($bookings as $booking) {
            $collectReply($booking->created_at, $booking->responded_at, (int) $booking->vendor_id);
        }
        foreach ($inquiries as $inquiry) {
            $collectReply($inquiry->created_at, $inquiry->responded_at, (int) $inquiry->vendor_id);
        }

        $allReplySeconds = collect($replySecondsByVendor)->flatten()->all();
        $avgReplySeconds = $allReplySeconds !== [] ? (int) round(array_sum($allReplySeconds) / count($allReplySeconds)) : null;

        $rows = [];
        foreach ($vendorIds as $vendorId) {
            $vendor = $vendorsById->get($vendorId);
            if ($vendor === null) {
                continue;
            }

            $vendorBookings = $bookings->where('vendor_id', $vendorId);
            $lastDate = $vendorBookings
                ->map(fn (Booking $b) => $b->responded_at ?? $b->confirmed_at ?? $b->created_at)
                ->filter()
                ->sort()
                ->last();

            $rating = (float) $vendor->rating;
            [$tone, $label] = $rating <= 0
                ? ['gray', 'Not rated']
                : ($rating >= 4.7 ? ['green', 'Excellent'] : ($rating >= 4.6 ? ['green', 'Good'] : ['gold', 'Watch']));

            $secondsList = $replySecondsByVendor[(int) $vendorId] ?? [];
            $avgSeconds = $secondsList !== [] ? (int) round(array_sum($secondsList) / count($secondsList)) : null;

            $rows[] = [
                'name' => $vendor->business_name,
                'service' => $vendor->category_label,
                'rating' => $rating > 0 ? number_format($rating, 1) : '—',
                'rating_value' => $rating,
                'reviews_count' => (int) $vendor->reviews_count,
                'on_time' => null,
                'reply' => $avgSeconds !== null ? $this->formatDuration($avgSeconds) : '—',
                'reply_seconds' => $avgSeconds,
                'last' => $lastDate ? Carbon::parse($lastDate)->format('M d, Y') : '—',
                'status' => [$tone, $label],
                'img' => $vendor->cover_image_url,
                'code' => $vendor->slug,
            ];
        }

        usort($rows, fn (array $a, array $b): int => $b['rating_value'] <=> $a['rating_value']);

        $rated = array_values(array_filter($rows, fn (array $r): bool => $r['rating_value'] > 0));
        $avgRating = $rated !== [] ? round(array_sum(array_column($rated, 'rating_value')) / count($rated), 1) : 0.0;
        $reviewTotal = (int) array_sum(array_column($rows, 'reviews_count'));

        $reviewedVendorIds = VendorReview::query()
            ->where('user_id', $user->id)
            ->pluck('vendor_id')
            ->all();

        $reviewsToWrite = [];
        foreach ($bookings as $booking) {
            if (! in_array($booking->status, [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED], true)) {
                continue;
            }
            if (in_array((int) $booking->vendor_id, $reviewedVendorIds, true)) {
                continue;
            }
            $vendor = $vendorsById->get($booking->vendor_id);
            $reviewsToWrite[] = [
                'name' => $booking->vendor_name_snapshot,
                'service' => $vendor?->category_label ?? $booking->vendor_category_snapshot,
                'date' => ($booking->confirmed_at ?? $booking->event_date)?->format('M d, Y') ?? '—',
                'url' => \Illuminate\Support\Facades\Route::has('workspace.bookings.review') ? route('workspace.bookings.review', ['ref' => $booking->reference_code]) : '#',
            ];
        }
        $reviewsToWrite = array_values(array_unique($reviewsToWrite, SORT_REGULAR));

        $pendingOld = $bookings
            ->where('status', Booking::STATUS_PENDING_APPROVAL)
            ->filter(fn (Booking $b): bool => $b->created_at !== null && $b->created_at->lt(now()->subHours(48)));

        $attention = null;
        $oldestPending = $bookings->where('status', Booking::STATUS_PENDING_APPROVAL)->sortBy('created_at')->first();
        $awaitingDeposit = $bookings->where('status', Booking::STATUS_ACCEPTED)->sortBy('created_at')->first();
        $candidate = $oldestPending ?? $awaitingDeposit;
        if ($candidate !== null) {
            $waiting = $candidate->created_at ? $candidate->created_at->diffForHumans() : '';
            $attention = [
                'name' => $candidate->vendor_name_snapshot,
                'message' => $candidate->status === Booking::STATUS_ACCEPTED
                    ? 'This vendor accepted your booking. Pay the deposit to confirm your date.'
                    : 'Still waiting for a reply'.($waiting !== '' ? ' ('.$waiting.')' : '').'. Follow up to confirm your booking.',
                'url' => \Illuminate\Support\Facades\Route::has('workspace.bookings.index') ? route('workspace.bookings.index') : '#',
            ];
        }

        return [
            'wedding' => $this->activeWedding($user),
            'couple_label' => $this->coupleLabel($user, $this->activeWedding($user)),
            'vendors' => $rows,
            'reviews_to_write' => $reviewsToWrite,
            'attention' => $attention,
            'stats' => [
                'avg_rating' => $avgRating > 0 ? number_format($avgRating, 1) : '—',
                'reviews_total' => $reviewTotal,
                'avg_reply' => $avgReplySeconds !== null ? $this->formatDuration($avgReplySeconds) : '—',
                'open_issues' => $pendingOld->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function venueSearch(\App\Models\User $user): array
    {
        $venueIds = $this->venueVendorIds();
        $venuesById = Vendor::query()->whereIn('id', $venueIds)->get()->keyBy('id');

        $views = VendorView::query()
            ->where('user_id', $user->id)
            ->whereIn('vendor_id', $venueIds)
            ->with('vendor')
            ->orderByDesc('last_viewed_at')
            ->orderByDesc('view_count')
            ->get();

        $savedIds = $user->savedVendors()->pluck('vendors.id')->all();
        $shortlistedIds = array_values(array_intersect($savedIds, $venueIds));

        $bookedIds = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->pluck('vendor_id')
            ->merge(VendorInquiry::query()->where('user_id', $user->id)->where('status', 'confirmed')->pluck('vendor_id'))
            ->all();

        $comparedCount = VendorCompare::query()
            ->where('user_id', $user->id)
            ->get()
            ->filter(function (VendorCompare $compare) use ($venueIds): bool {
                return array_intersect((array) ($compare->vendor_ids ?? []), $venueIds) !== [];
            })
            ->count();

        $viewByVendor = $views->keyBy('vendor_id');
        $rowVendorIds = array_values(array_unique(array_merge(
            $views->pluck('vendor_id')->all(),
            $shortlistedIds,
            array_values(array_intersect($bookedIds, $venueIds)),
        )));

        $rows = [];
        foreach ($rowVendorIds as $vendorId) {
            $vendor = $venuesById->get($vendorId);
            if ($vendor === null) {
                continue;
            }
            $isBooked = in_array($vendorId, $bookedIds, true);
            $isShortlisted = in_array($vendorId, $shortlistedIds, true);
            $rows[] = [
                'name' => $vendor->business_name,
                'place' => $vendor->location_label,
                'location' => $vendor->location_label,
                'price' => (float) $vendor->starting_price,
                'rating' => (float) $vendor->rating > 0 ? number_format((float) $vendor->rating, 1) : '—',
                'views' => (int) ($viewByVendor->get($vendorId)?->view_count ?? 0),
                'status' => $isBooked ? ['green', 'Booked'] : ($isShortlisted ? ['gold', 'Shortlisted'] : ['gray', 'Viewed']),
                'img' => $vendor->cover_image_url,
                'url' => route('vendors.show', $vendor),
            ];
        }
        usort($rows, fn (array $a, array $b): int => $b['views'] <=> $a['views']);

        $priced = array_values(array_filter(array_column($rows, 'price'), fn ($p): bool => (float) $p > 0));
        $avgPrice = $priced !== [] ? array_sum($priced) / count($priced) : 0.0;

        $viewedLast30 = $views
            ->filter(fn (VendorView $v): bool => $v->last_viewed_at !== null && $v->last_viewed_at->gte(now()->subDays(30)))
            ->count();

        $searches = VendorSearch::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(function (VendorSearch $search): array {
                $filters = is_array($search->filters) ? $search->filters : [];
                $label = trim((string) ($search->query ?? ''));
                if ($label === '') {
                    $parts = [];
                    if (! empty($filters['category'])) {
                        $parts[] = VendorCategory::labelFor((string) $filters['category']);
                    }
                    if (! empty($filters['location']) && $filters['location'] !== 'all') {
                        $parts[] = Vendor::LOCATIONS[$filters['location']] ?? $filters['location'];
                    }
                    if (! empty($filters['specialty'])) {
                        $parts[] = $filters['specialty'];
                    }
                    $label = $parts !== [] ? implode(' · ', $parts) : 'All venues';
                }
                $params = array_filter($filters, fn ($v): bool => $v !== null && $v !== '');
                if (trim((string) ($search->query ?? '')) !== '') {
                    $params['q'] = $search->query;
                }

                return [
                    'label' => $label,
                    'url' => route('vendors.explore', $params),
                    'results_count' => (int) $search->results_count,
                ];
            })
            ->values()
            ->all();

        $allSearches = VendorSearch::query()->where('user_id', $user->id)->get();
        $filterCounts = [];
        $totalSearches = $allSearches->count();
        foreach ($allSearches as $search) {
            $filters = is_array($search->filters) ? $search->filters : [];
            if (! empty($filters['category'])) {
                $key = 'Category: '.VendorCategory::labelFor((string) $filters['category']);
                $filterCounts[$key] = ($filterCounts[$key] ?? 0) + 1;
            }
            if (! empty($filters['location']) && $filters['location'] !== 'all') {
                $key = 'Location: '.(Vendor::LOCATIONS[$filters['location']] ?? $filters['location']);
                $filterCounts[$key] = ($filterCounts[$key] ?? 0) + 1;
            }
            if (! empty($filters['specialty'])) {
                $key = 'Specialty: '.$filters['specialty'];
                $filterCounts[$key] = ($filterCounts[$key] ?? 0) + 1;
            }
            if (isset($filters['max_budget']) && (float) $filters['max_budget'] < 1000000) {
                $key = 'Under LKR '.number_format((float) $filters['max_budget']);
                $filterCounts[$key] = ($filterCounts[$key] ?? 0) + 1;
            }
            if (! empty($filters['top_rated'])) {
                $filterCounts['Top rated'] = ($filterCounts['Top rated'] ?? 0) + 1;
            }
            if (! empty($filters['date'])) {
                $filterCounts['Available on date'] = ($filterCounts['Available on date'] ?? 0) + 1;
            }
        }
        arsort($filterCounts);
        $topFilters = [];
        foreach (array_slice($filterCounts, 0, 4, true) as $label => $count) {
            $topFilters[] = [
                'label' => $label,
                'pct' => $totalSearches > 0 ? (int) round($count / $totalSearches * 100) : 0,
            ];
        }

        $bookedVenue = null;
        $bookedVenueId = collect($rowVendorIds)->first(fn ($id): bool => in_array($id, $bookedIds, true));
        if ($bookedVenueId && $venuesById->has($bookedVenueId)) {
            $vendor = $venuesById->get($bookedVenueId);
            $bookedVenue = [
                'name' => $vendor->business_name,
                'place' => $vendor->location_label,
                'img' => $vendor->cover_image_url,
                'url' => \Illuminate\Support\Facades\Route::has('workspace.bookings.index') ? route('workspace.bookings.index') : '#',
            ];
        }

        return [
            'wedding' => $this->activeWedding($user),
            'couple_label' => $this->coupleLabel($user, $this->activeWedding($user)),
            'currency' => 'LKR',
            'venues' => $rows,
            'searches' => $searches,
            'top_filters' => $topFilters,
            'booked_venue' => $bookedVenue,
            'stats' => [
                'viewed_30d' => $viewedLast30,
                'viewed_total' => $views->count(),
                'shortlisted' => count($shortlistedIds),
                'compared' => $comparedCount,
                'avg_price' => $avgPrice,
                'searches_total' => $totalSearches,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function guests(\App\Models\User $user): array
    {
        $wedding = $this->activeWedding($user);

        if ($wedding === null) {
            return [
                'wedding' => null,
                'couple_label' => $this->coupleLabel($user, null),
                'stats' => ['invited' => 0, 'attending' => 0, 'attending_pct' => 0, 'declined' => 0, 'declined_pct' => 0, 'pending' => 0, 'pending_pct' => 0],
                'replies' => [
                    ['label' => 'Attending', 'count' => 0, 'pct' => 0, 'tone' => 'green'],
                    ['label' => 'Awaiting reply', 'count' => 0, 'pct' => 0, 'tone' => 'gold'],
                    ['label' => 'Declined', 'count' => 0, 'pct' => 0, 'tone' => 'red'],
                ],
                'diet' => [],
                'groups' => [],
                'latest' => [],
                'tiles' => [
                    ['label' => 'Seats needed', 'value' => '0'],
                    ['label' => 'Children coming', 'value' => '0'],
                    ['label' => 'Parties invited', 'value' => '0'],
                    ['label' => 'Tables planned', 'value' => '0'],
                ],
            ];
        }

        $allGuests = $wedding->guests()->with('guestParty')->get();
        $invited = $allGuests->count();
        $attending = $allGuests->where('rsvp_status', 'attending');
        $declinedCount = $allGuests->where('rsvp_status', 'declined')->count();
        $pendingCount = $allGuests->where('rsvp_status', 'pending')->count();
        $attendingCount = $attending->count();
        $pct = fn (int $n): int => $invited > 0 ? (int) round($n / $invited * 100) : 0;

        $replies = [
            ['label' => 'Attending', 'count' => $attendingCount, 'pct' => $pct($attendingCount), 'tone' => 'green'],
            ['label' => 'Awaiting reply', 'count' => $pendingCount, 'pct' => $pct($pendingCount), 'tone' => 'gold'],
            ['label' => 'Declined', 'count' => $declinedCount, 'pct' => $pct($declinedCount), 'tone' => 'red'],
        ];

        $dietCounts = [];
        foreach ($attending as $guest) {
            foreach ((array) ($guest->dietary_requirements ?? []) as $tag) {
                $dietCounts[(string) $tag] = ($dietCounts[(string) $tag] ?? 0) + 1;
            }
            if (trim((string) ($guest->dietary_notes ?? '')) !== '') {
                $dietCounts['__notes__'] = ($dietCounts['__notes__'] ?? 0) + 1;
            }
        }
        arsort($dietCounts);
        $dietTones = ['green', 'gray', 'gold', 'red', 'wine'];
        $diet = [];
        $dietIndex = 0;
        foreach (array_slice($dietCounts, 0, 6, true) as $tag => $count) {
            $diet[] = [
                'label' => $tag === '__notes__' ? 'Other dietary notes' : (Guest::DIETARY_OPTIONS[$tag] ?? ucfirst(str_replace('_', ' ', $tag))),
                'count' => $count,
                'pct' => $attendingCount > 0 ? (int) round($count / $attendingCount * 100) : 0,
                'tone' => $dietTones[$dietIndex % count($dietTones)],
            ];
            $dietIndex++;
        }

        $parties = GuestParty::query()->where('wedding_id', $wedding->id)->with('guests')->get();
        $groups = [];
        foreach (['bride' => "Bride's side", 'groom' => "Groom's side"] as $side => $label) {
            $sideGuests = $parties->where('side', $side)->flatMap(fn (GuestParty $p) => $p->guests);
            if ($sideGuests->isEmpty()) {
                continue;
            }
            $groups[] = [
                'label' => $label,
                'invited' => $sideGuests->count(),
                'coming' => $sideGuests->where('rsvp_status', 'attending')->count(),
            ];
        }

        $latest = $allGuests
            ->whereNotNull('responded_at')
            ->sortByDesc(fn (Guest $g) => $g->responded_at)
            ->take(5)
            ->map(function (Guest $guest): array {
                $party = $guest->guestParty;
                [$tone, $label] = match ($guest->rsvp_status) {
                    'attending' => ['green', 'Attending'],
                    'declined' => ['red', 'Declined'],
                    default => ['gold', 'Awaiting reply'],
                };
                $partySize = $party ? $party->guests()->count() : 1;

                return [
                    'name' => $party?->display_name ?? $guest->name,
                    'group' => $party ? ucfirst((string) $party->side) : 'Guest',
                    'status' => $label,
                    'tone' => $tone,
                    'count' => $guest->rsvp_status === 'attending' ? $partySize.($partySize === 1 ? ' guest' : ' guests') : '—',
                    'when' => $guest->responded_at?->diffForHumans() ?? '—',
                ];
            })
            ->values()
            ->all();

        $tiles = [
            ['label' => 'Seats needed', 'value' => number_format($attendingCount)],
            ['label' => 'Children coming', 'value' => number_format($attending->where('age_group', 'child')->count())],
            ['label' => 'Parties invited', 'value' => number_format($parties->count())],
            ['label' => 'Tables planned', 'value' => number_format(GuestTable::query()->where('wedding_id', $wedding->id)->count())],
        ];

        return [
            'wedding' => $wedding,
            'couple_label' => $this->coupleLabel($user, $wedding),
            'stats' => [
                'invited' => $invited,
                'attending' => $attendingCount,
                'attending_pct' => $pct($attendingCount),
                'declined' => $declinedCount,
                'declined_pct' => $pct($declinedCount),
                'pending' => $pendingCount,
                'pending_pct' => $pct($pendingCount),
            ],
            'replies' => $replies,
            'diet' => $diet,
            'groups' => $groups,
            'latest' => $latest,
            'tiles' => $tiles,
        ];
    }

    /**
     * Rows for the CSV export endpoint.
     *
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    public function exportData(string $type, \App\Models\User $user): array
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $filename = 'weddingsphere-report-'.$type.'-'.$user->id.'.csv';

        return match ($type) {
            'overview' => $this->exportOverview($user, $filename),
            'wedding-summary' => $this->exportWeddingSummary($user, $filename),
            'bookings' => $this->exportBookings($user, $filename),
            'budget' => $this->exportBudget($user, $filename),
            'vendors' => $this->exportVendors($user, $filename),
            'venues' => $this->exportVenues($user, $filename),
            'guests' => $this->exportGuests($user, $filename),
            default => abort(404),
        };
    }

    // ------------------------------------------------------------------
    // Private builders
    // ------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    private function budgetData(\App\Models\User $user): array
    {
        $wedding = $this->activeWedding($user);
        $currency = (string) ($wedding?->currency ?: 'LKR');

        if ($wedding === null) {
            return [
                'wedding' => null,
                'couple_label' => $this->coupleLabel($user, null),
                'currency' => $currency,
                'stats' => [
                    'total_budget' => 0.0,
                    'committed' => 0.0,
                    'paid' => 0.0,
                    'escrow' => 0.0,
                    'pending' => 0.0,
                    'remaining_budget' => 0.0,
                    'remaining_unallocated' => 0.0,
                    'committed_pct' => 0,
                    'paid_pct' => 0,
                    'remaining_pct' => 0,
                    'under_amount' => 0.0,
                    'is_under' => false,
                ],
                'categories' => [],
                'months' => [],
                'payment_rows' => [],
                'recent_expenses' => [],
                'range_label' => 'No wedding yet',
                'peak_month_label' => null,
                'expenses_model' => collect(),
            ];
        }

        $categories = $wedding->budgetCategories()
            ->withSum('expenses as spent_amount', 'amount')
            ->withCount('expenses')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $expenses = $wedding->budgetExpenses()
            ->with(['category', 'vendor'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('created_at')
            ->get();

        $totalBudget = (float) $wedding->total_budget;
        $committed = (float) $expenses->sum('amount');
        $paid = (float) $expenses->where('status', BudgetExpense::STATUS_PAID)->sum('amount');
        $escrow = (float) $expenses->where('status', BudgetExpense::STATUS_ESCROW)->sum('amount');
        $pending = (float) $expenses->where('status', BudgetExpense::STATUS_PENDING)->sum('amount');
        $allocated = (float) $categories->sum('allocated_amount');

        $categoryRows = $categories->map(function ($category): array {
            $planned = (float) $category->allocated_amount;
            $actual = (float) ($category->spent_amount ?? 0);
            $diff = $planned - $actual;

            return [
                'name' => $category->name,
                'planned' => $planned,
                'actual' => $actual,
                'diff' => $diff,
                'bar' => $planned > 0 ? min(100, (int) round($actual / $planned * 100)) : 0,
                'note' => $diff > 0 ? 'under' : 'on_budget',
            ];
        })->values()->all();

        $uncategorized = (float) $expenses->whereNull('budget_category_id')->sum('amount');
        if ($uncategorized > 0) {
            $categoryRows[] = [
                'name' => 'Uncategorized',
                'planned' => $uncategorized,
                'actual' => $uncategorized,
                'diff' => 0.0,
                'bar' => 100,
                'note' => 'on_budget',
            ];
        }

        $byMonth = [];
        foreach ($expenses as $expense) {
            $date = $expense->due_date ?? $expense->paid_at ?? $expense->created_at;
            if ($date === null) {
                continue;
            }
            $key = Carbon::parse($date)->format('Y-m');
            $byMonth[$key]['label'] = Carbon::parse($date)->format('M Y');
            $byMonth[$key]['amount'] = ($byMonth[$key]['amount'] ?? 0.0) + (float) $expense->amount;
            $byMonth[$key]['paid'] = ($byMonth[$key]['paid'] ?? 0.0) + ($expense->status === BudgetExpense::STATUS_PAID ? (float) $expense->amount : 0.0);
            $byMonth[$key]['escrow'] = ($byMonth[$key]['escrow'] ?? 0.0) + ($expense->status === BudgetExpense::STATUS_ESCROW ? (float) $expense->amount : 0.0);
            $byMonth[$key]['pending'] = ($byMonth[$key]['pending'] ?? 0.0) + ($expense->status === BudgetExpense::STATUS_PENDING ? (float) $expense->amount : 0.0);
            $byMonth[$key]['has_due'] = ($byMonth[$key]['has_due'] ?? false) || $expense->due_date !== null;
        }
        ksort($byMonth);
        $maxMonth = $byMonth === [] ? 0.0 : max(array_column($byMonth, 'amount'));
        $months = [];
        $peakLabel = null;
        $peakAmount = -1.0;
        foreach ($byMonth as $key => $month) {
            if (($month['amount'] ?? 0) > $peakAmount) {
                $peakAmount = (float) $month['amount'];
                $peakLabel = $month['label'];
            }
            [$state, $tone, $bar] = $this->budgetMonthState($month);
            $months[] = [
                'key' => $key,
                'label' => $month['label'],
                'amount' => $this->moneyShort((float) $month['amount'], $currency),
                'amount_value' => (float) $month['amount'],
                'state' => $state,
                'tone' => $tone,
                'bar' => $bar,
                'height' => $maxMonth > 0 ? max(6, (int) round((float) $month['amount'] / $maxMonth * 100)) : 0,
            ];
        }

        $paymentRows = $expenses->map(function (BudgetExpense $expense) use ($currency): array {
            [$label, $tone] = $this->budgetStatusBadge($expense);

            return [
                'name' => $expense->description,
                'vendor' => $expense->vendor_name ?: ($expense->vendor?->business_name ?? '—'),
                'due' => ($expense->due_date ?? $expense->paid_at)?->format('M d, Y') ?? '—',
                'date' => ($expense->paid_at ?? $expense->due_date ?? $expense->created_at)?->format('M d, Y') ?? '—',
                'amount' => (float) $expense->amount,
                'method' => '—',
                'reference' => $expense->reference ?: 'Pending',
                'status' => $label,
                'tone' => $tone,
                'currency' => $currency,
            ];
        })->values()->all();

        $recentExpenses = collect($paymentRows)
            ->sortByDesc(fn (array $row, int $i): string => (string) ($expenses[$i]?->paid_at ?? $expenses[$i]?->due_date ?? $expenses[$i]?->created_at ?? ''))
            ->take(8)
            ->values()
            ->all();

        $dates = $expenses->map(fn (BudgetExpense $e) => $e->due_date ?? $e->paid_at ?? $e->created_at)->filter();
        $rangeLabel = 'No payments yet';
        if ($dates->isNotEmpty()) {
            $rangeLabel = Carbon::parse($dates->min())->format('M Y').' – '.Carbon::parse($dates->max())->format('M Y');
        } elseif ($wedding->wedding_date) {
            $rangeLabel = $wedding->wedding_date->format('M Y');
        }

        $remaining = $totalBudget - $committed;

        return [
            'wedding' => $wedding,
            'couple_label' => $this->coupleLabel($user, $wedding),
            'currency' => $currency,
            'stats' => [
                'total_budget' => $totalBudget,
                'allocated' => $allocated,
                'committed' => $committed,
                'paid' => $paid,
                'escrow' => $escrow,
                'pending' => $pending,
                'remaining_budget' => $remaining,
                'remaining_unallocated' => max(0.0, $totalBudget - $allocated),
                'committed_pct' => $totalBudget > 0 ? min(100, (int) round($committed / $totalBudget * 100)) : 0,
                'paid_pct' => $committed > 0 ? min(100, (int) round($paid / $committed * 100)) : 0,
                'remaining_pct' => $totalBudget > 0 ? (int) round(abs($remaining) / $totalBudget * 100) : 0,
                'under_amount' => $remaining,
                'is_under' => $remaining >= 0,
            ],
            'categories' => $categoryRows,
            'months' => $months,
            'payment_rows' => $paymentRows,
            'recent_expenses' => $recentExpenses,
            'range_label' => $rangeLabel,
            'peak_month_label' => $peakLabel,
            'expenses_model' => $expenses,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bookingData(\App\Models\User $user): array
    {
        $wedding = $this->activeWedding($user);
        $currency = (string) ($wedding?->currency ?: 'LKR');

        $bookings = Booking::query()
            ->where('user_id', $user->id)
            ->with('vendor:id,slug,business_name,category,location,cover_image_path')
            ->orderBy('event_date')
            ->orderBy('created_at')
            ->get();

        $active = $bookings->whereNotIn('status', [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED]);
        $committedBookings = $bookings->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED]);
        $committedTotal = (float) $committedBookings->sum('total_amount');
        $paidDeposits = (float) $bookings->where('payment_status', Booking::PAYMENT_DEPOSIT_PAID)->sum('deposit_amount');
        $todayPending = $bookings->whereIn('status', [Booking::STATUS_PENDING_APPROVAL, Booking::STATUS_ACCEPTED]);

        $rows = $bookings->map(function (Booking $booking) use ($currency): array {
            $meta = $booking->statusMeta();
            $depositPaid = $booking->payment_status === Booking::PAYMENT_DEPOSIT_PAID;

            return [
                'reference' => $booking->reference_code,
                'vendor' => $booking->vendor_name_snapshot,
                'service' => $booking->vendor?->category_label ?? $booking->vendor_category_snapshot,
                'category' => $booking->vendor_category_snapshot,
                'package' => $booking->package_name_snapshot,
                'date' => $booking->event_date?->format('M d, Y') ?? '—',
                'event_date' => $booking->event_date?->toDateString() ?? '',
                'total' => (float) $booking->total_amount,
                'deposit_paid_amount' => $depositPaid ? (float) $booking->deposit_amount : 0.0,
                'deposit_paid' => $depositPaid ? $currency.' '.number_format((float) $booking->deposit_amount) : 'Not paid',
                'balance' => (float) $booking->balance_amount,
                'status' => $meta['label'],
                'tone' => $meta['tone'],
                'payment_status' => $booking->payment_status,
                'currency' => $currency,
            ];
        })->values()->all();

        $waitingCount = $bookings
            ->whereIn('status', [Booking::STATUS_PENDING_APPROVAL, Booking::STATUS_ACCEPTED])
            ->count();
        $confirmedCount = $bookings
            ->whereIn('status', [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->count();

        $stillToPay = max(0.0, $committedTotal - $paidDeposits);
        $paymentsPosition = [
            ['label' => 'Deposit paid', 'amount' => $paidDeposits, 'percent' => $committedTotal > 0 ? (int) round($paidDeposits / $committedTotal * 100) : 0, 'tone' => 'wine'],
            ['label' => 'Still to pay', 'amount' => $stillToPay, 'percent' => $committedTotal > 0 ? (int) round($stillToPay / $committedTotal * 100) : 0, 'tone' => 'sand'],
        ];
        if ($waitingCount > 0) {
            $waitingTotal = (float) $todayPending->sum('total_amount');
            $paymentsPosition[] = ['label' => 'Waiting for vendor', 'amount' => $waitingTotal, 'percent' => $committedTotal > 0 ? (int) round($waitingTotal / $committedTotal * 100) : 0, 'tone' => 'gold'];
        }

        $attentionModel = $bookings
            ->whereIn('status', [Booking::STATUS_PENDING_APPROVAL, Booking::STATUS_ACCEPTED])
            ->sortBy('created_at')
            ->first();
        $attention = null;
        if ($attentionModel !== null) {
            $attention = [
                'name' => $attentionModel->vendor_name_snapshot,
                'reference' => $attentionModel->reference_code,
                'message' => $attentionModel->status === Booking::STATUS_ACCEPTED
                    ? 'Accepted — pay the deposit to confirm your date.'
                    : 'Waiting for the vendor to respond'.($attentionModel->created_at ? ' ('.$attentionModel->created_at->diffForHumans().')' : '').'.',
                'url' => \Illuminate\Support\Facades\Route::has('workspace.bookings.index') ? route('workspace.bookings.index') : '#',
            ];
        }

        return [
            'wedding' => $wedding,
            'couple_label' => $this->coupleLabel($user, $wedding),
            'currency' => $currency,
            'models' => $bookings,
            'rows' => $rows,
            'stats' => [
                'total' => $bookings->count(),
                'active' => $active->count(),
                'confirmed' => $confirmedCount,
                'waiting' => $waitingCount,
                'total_value' => (float) $active->sum('total_amount'),
                'committed' => $committedTotal,
                'paid_deposits' => $paidDeposits,
                'still_to_pay' => $stillToPay,
            ],
            'payments_position' => $paymentsPosition,
            'attention' => $attention,
            'attention_count' => $waitingCount,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function bookedVenueCard(\App\Models\User $user, ?Wedding $wedding): ?array
    {
        $booking = Booking::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [Booking::STATUS_ACCEPTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED])
            ->with('vendor')
            ->orderBy('event_date')
            ->first();

        if ($booking !== null) {
            return [
                'name' => $booking->vendor_name_snapshot,
                'place' => $booking->venue_name ?: ($booking->vendor?->location_label ?? ''),
                'img' => $booking->vendor?->cover_image_url,
            ];
        }

        if ($wedding !== null && trim((string) ($wedding->venue_name ?? '')) !== '') {
            $vendor = Vendor::query()
                ->approved()
                ->where('business_name', $wedding->venue_name)
                ->first();

            return [
                'name' => $wedding->venue_name,
                'place' => (string) ($wedding->location ?? ''),
                'img' => $vendor?->cover_image_url,
            ];
        }

        return null;
    }

    /**
     * @return list<int>
     */
    private function venueVendorIds(): array
    {
        return Vendor::query()
            ->approved()
            ->get(['id', 'category'])
            ->filter(fn (Vendor $v): bool => Vendor::normalizeCategory((string) $v->category) === 'wedding-halls')
            ->pluck('id')
            ->all();
    }

    /**
     * @param  array<string, mixed>  $month
     * @return array{0: string, 1: string, 2: string}
     */
    private function budgetMonthState(array $month): array
    {
        $amount = (float) ($month['amount'] ?? 0);
        $paid = (float) ($month['paid'] ?? 0);
        $escrow = (float) ($month['escrow'] ?? 0);
        $pending = (float) ($month['pending'] ?? 0);

        if ($paid >= $amount && $amount > 0) {
            return ['Paid', 'wine', 'bg-wine'];
        }
        if ($escrow > 0 && $pending <= 0) {
            return ['In escrow', 'gold', 'bg-[#e8c27a]'];
        }
        if ($pending > 0) {
            $isPast = isset($month['label']) && Carbon::createFromFormat('M Y', (string) $month['label']) !== false
                ? Carbon::createFromFormat('M Y', (string) $month['label'])->endOfMonth()->isPast()
                : false;

            return $isPast ? ['Due', 'gold', 'bg-[#c9a24a]'] : ['Planned', 'gray', 'bg-[#e7d7d3]'];
        }

        return ['Planned', 'gray', 'bg-[#e7d7d3]'];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function budgetStatusBadge(BudgetExpense $expense): array
    {
        return match ($expense->status) {
            BudgetExpense::STATUS_PAID => ['Paid', 'green'],
            BudgetExpense::STATUS_ESCROW => ['In escrow', 'gold'],
            default => ($expense->isOverdue() ? ['Due', 'gold'] : ['Planned', 'gray']),
        };
    }

    private function moneyShort(float $amount, string $currency = 'LKR'): string
    {
        if ($amount >= 1000000) {
            $value = rtrim(rtrim(number_format($amount / 1000000, 2), '0'), '.');

            return $currency.' '.$value.'M';
        }
        if ($amount >= 1000) {
            $value = rtrim(rtrim(number_format($amount / 1000, 0), '0'), '.');

            return $currency.' '.$value.'K';
        }

        return $currency.' '.number_format($amount);
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 3600) {
            return max(1, (int) round($seconds / 60)).' min';
        }
        if ($seconds < 86400) {
            $hours = $seconds / 3600;

            return ($hours >= 10 ? (string) (int) round($hours) : number_format($hours, 1)).' hrs';
        }
        $days = $seconds / 86400;

        return ($days >= 10 ? (string) (int) round($days) : number_format($days, 1)).' days';
    }

    // ------------------------------------------------------------------
    // CSV export builders
    // ------------------------------------------------------------------

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportOverview(\App\Models\User $user, string $filename): array
    {
        $data = $this->overview($user);
        $stats = $data['stats'];
        $currency = $data['currency'];

        $rows = [
            ['Wedding Budget & Spending Report', $data['couple_label']],
            ['Currency', $currency],
            ['Total Budget', $stats['total_budget']],
            ['Committed', $stats['committed']],
            ['Paid Out', $stats['paid']],
            ['In Escrow', $stats['escrow']],
            ['Still to Pay', $stats['pending']],
            ['Left to Allocate', $stats['remaining_budget']],
            [],
            ['Category', 'Planned', 'Actual/Committed', 'Difference'],
        ];
        foreach ($data['categories'] as $category) {
            $rows[] = [$category['name'], $category['planned'], $category['actual'], $category['diff']];
        }
        $rows[] = [];
        $rows[] = ['Payment', 'Vendor', 'Due Date', 'Amount', 'Reference', 'Status'];
        foreach ($data['payments'] as $payment) {
            $rows[] = [$payment['name'], $payment['vendor'], $payment['due'], $payment['amount'], $payment['reference'], $payment['status']];
        }

        return ['filename' => $filename, 'headers' => ['WeddingSphere Report'], 'rows' => $rows];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportBudget(\App\Models\User $user, string $filename): array
    {
        $data = $this->budget($user);
        $stats = $data['stats'];

        $rows = [
            ['Budget & Expense Analytics', $data['couple_label']],
            ['Currency', $data['currency']],
            ['Total Budget', $stats['total_budget']],
            ['Committed', $stats['committed']],
            ['Paid Out', $stats['paid']],
            ['Still Free', $stats['remaining_budget']],
            [],
            ['Category', 'Planned', 'Committed', 'Remaining'],
        ];
        foreach ($data['categories'] as $category) {
            $rows[] = [$category['name'], $category['planned'], $category['actual'], $category['planned'] - $category['actual']];
        }
        $rows[] = [];
        $rows[] = ['Expense', 'Vendor', 'Date', 'Amount', 'Status'];
        foreach ($data['expenses'] as $expense) {
            $rows[] = [$expense['name'], $expense['vendor'], $expense['date'], $expense['amount'], $expense['status']];
        }

        return ['filename' => $filename, 'headers' => ['WeddingSphere Report'], 'rows' => $rows];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportBookings(\App\Models\User $user, string $filename): array
    {
        $data = $this->bookings($user);
        $rows = [];
        foreach ($data['bookings'] as $booking) {
            $rows[] = [
                $booking['reference'],
                $booking['vendor'],
                $booking['service'],
                $booking['package'],
                $booking['event_date'],
                $booking['total'],
                $booking['deposit_paid_amount'],
                $booking['balance'],
                $booking['status'],
                $booking['payment_status'],
            ];
        }

        return [
            'filename' => $filename,
            'headers' => ['Reference', 'Vendor', 'Service', 'Package', 'Event Date', 'Total', 'Deposit Paid', 'Balance', 'Status', 'Payment Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportWeddingSummary(\App\Models\User $user, string $filename): array
    {
        $data = $this->weddingSummary($user);
        $rows = [];
        foreach ($data['events'] as $event) {
            $rows[] = [
                $event['id'],
                $event['title'],
                $event['place'],
                $event['date'],
                $event['guests'],
                $event['guests_attending'],
                $event['vendors_booked'],
                $event['vendors_total'],
                $event['budget_amount'],
                $event['progress'].'%',
                $event['status'][1],
            ];
        }

        return [
            'filename' => $filename,
            'headers' => ['Wedding ID', 'Title', 'Place', 'Date', 'Guests Invited', 'Guests Attending', 'Vendors Booked', 'Bookings Total', 'Budget', 'Task Progress', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportVendors(\App\Models\User $user, string $filename): array
    {
        $data = $this->vendorPerformance($user);
        $rows = [];
        foreach ($data['vendors'] as $vendor) {
            $rows[] = [
                $vendor['name'],
                $vendor['service'],
                $vendor['rating_value'],
                $vendor['reviews_count'],
                $vendor['on_time'] === null ? 'Not tracked' : $vendor['on_time'],
                $vendor['reply'],
                $vendor['last'],
                $vendor['status'][1],
            ];
        }

        return [
            'filename' => $filename,
            'headers' => ['Vendor', 'Service', 'Rating', 'Reviews', 'On-Time Delivery', 'Average Reply', 'Last Activity', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportVenues(\App\Models\User $user, string $filename): array
    {
        $data = $this->venueSearch($user);
        $rows = [];
        foreach ($data['venues'] as $venue) {
            $rows[] = [
                $venue['name'],
                $venue['place'],
                $venue['price'],
                $venue['rating'],
                $venue['views'],
                $venue['status'][1],
            ];
        }

        return [
            'filename' => $filename,
            'headers' => ['Venue', 'Location', 'Starting Price', 'Rating', 'Your Views', 'Status'],
            'rows' => $rows,
        ];
    }

    /**
     * @return array{filename: string, headers: list<string>, rows: list<list<mixed>>}
     */
    private function exportGuests(\App\Models\User $user, string $filename): array
    {
        $data = $this->guests($user);
        $stats = $data['stats'];
        $rows = [
            ['Guest & RSVP Report', $data['couple_label']],
            ['Invited', $stats['invited']],
            ['Attending', $stats['attending']],
            ['Declined', $stats['declined']],
            ['Awaiting Reply', $stats['pending']],
            [],
            ['Dietary Requirement', 'Guests', '% of Attending'],
        ];
        foreach ($data['diet'] as $diet) {
            $rows[] = [$diet['label'], $diet['count'], $diet['pct'].'%'];
        }
        $rows[] = [];
        $rows[] = ['Guest / Party', 'Group', 'Reply', 'Guests', 'When'];
        foreach ($data['latest'] as $latest) {
            $rows[] = [$latest['name'], $latest['group'], $latest['status'], $latest['count'], $latest['when']];
        }

        return ['filename' => $filename, 'headers' => ['WeddingSphere Report'], 'rows' => $rows];
    }
}
