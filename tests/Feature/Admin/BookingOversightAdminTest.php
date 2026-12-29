<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingOversightNote;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorInquiry;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use App\Notifications\BookingUpdatedNotification;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingOversightAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Oversight Admin',
            'role' => 'admin',
        ]);
    }

    /**
     * @param  array<string, mixed>  $vendorOverrides
     * @param  array<string, mixed>  $bookingOverrides
     * @return array{0: User, 1: User, 2: Vendor, 3: Booking}
     */
    private function createBooking(array $vendorOverrides = [], array $bookingOverrides = []): array
    {
        static $seq = 1;
        $num = $seq++;

        $couple = User::factory()->create([
            'name' => 'Couple '.$num,
            'role' => 'couple',
        ]);

        $wedding = Wedding::create([
            'user_id' => $couple->id,
            'title' => 'Wedding '.$num,
            'bride_name' => 'Bride '.$num,
            'groom_name' => 'Groom '.$num,
            'wedding_date' => now()->addDays(60)->toDateString(),
            'venue_name' => 'Cinnamon Grand Colombo',
            'total_budget' => 2500000,
            'currency' => 'LKR',
        ]);

        $vendorOwner = User::factory()->create([
            'name' => 'Vendor Owner '.$num,
            'role' => 'vendor',
        ]);

        $vendor = Vendor::create(array_merge([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Artisan Studio '.$num,
            'slug' => 'artisan-studio-'.$num.'-'.uniqid(),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => true,
            'description' => 'Wedding photography and cinematography.',
            'starting_price' => 150000,
            'price_note' => 'Full day',
            'contact_phone' => '+94 77 000 0000',
            'contact_email' => 'vendor'.$num.'@example.lk',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ], $vendorOverrides));

        $total = (float) ($bookingOverrides['total_amount'] ?? 200000);
        $deposit = (float) ($bookingOverrides['deposit_amount'] ?? round($total * 0.20, 2));
        $balance = (float) ($bookingOverrides['balance_amount'] ?? round($total - $deposit, 2));

        $booking = Booking::create(array_merge([
            'reference_code' => sprintf('WS-BK-2026-%04d', $num),
            'user_id' => $couple->id,
            'wedding_id' => $wedding->id,
            'vendor_id' => $vendor->id,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => 'Photography',
            'package_name_snapshot' => 'Signature Package '.$num,
            'package_price_snapshot' => $total,
            'addons' => [],
            'event_date' => now()->addDays(45)->toDateString(),
            'event_name' => 'Poruwa Ceremony',
            'event_time' => '09:15 AM',
            'venue_name' => 'Galle Face Hotel',
            'guest_count' => 200,
            'customer_name' => 'Couple Customer '.$num,
            'customer_email' => $couple->email,
            'customer_phone' => '+94 77 123 4567',
            'notes' => 'Morning ceremony setup.',
            'addons_total' => 0,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'balance_amount' => $balance,
            'currency' => 'LKR',
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ], $bookingOverrides));

        return [$couple, $vendorOwner, $vendor, $booking];
    }

    private function recordDeposit(Booking $booking, User $couple, string $method = 'bank_transfer'): BookingPayment
    {
        static $pSeq = 1;
        $num = $pSeq++;

        $payment = BookingPayment::create([
            'booking_id' => $booking->id,
            'user_id' => $couple->id,
            'transaction_reference' => sprintf('WS-TXN-2026-%04d', $num),
            'invoice_number' => sprintf('WS-INV-2026-%04d', $num),
            'payment_type' => BookingPayment::TYPE_DEPOSIT,
            'method' => $method,
            'amount' => $booking->deposit_amount,
            'currency' => $booking->currency ?: 'LKR',
            'payer_name' => $booking->customer_name,
            'payer_email' => $booking->customer_email,
            'payer_phone' => $booking->customer_phone,
            'payer_reference' => 'CEFT-'.$num,
            'status' => BookingPayment::STATUS_RECORDED,
            'terms_accepted_at' => now(),
            'paid_at' => now(),
        ]);

        $booking->update([
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
        ]);

        return $payment;
    }

    public function test_admin_booking_routes_require_authenticated_admin(): void
    {
        [, , , $booking] = $this->createBooking();
        $couple = User::factory()->create(['role' => 'couple']);
        $vendor = User::factory()->create(['role' => 'vendor']);

        $this->get(route('admin.bookings'))->assertRedirect(route('login'));
        $this->actingAs($couple)->get(route('admin.bookings'))->assertForbidden();
        $this->actingAs($vendor)->get(route('admin.bookings'))->assertForbidden();
        $this->actingAs($couple)->get(route('admin.bookings.show', $booking))->assertForbidden();
        $this->actingAs($vendor)->get(route('admin.bookings.export'))->assertForbidden();
    }

    public function test_empty_directory_renders_honest_zero_state_and_excludes_legacy_inquiries(): void
    {
        $admin = $this->createAdmin();
        $vendor = Vendor::factory()->create(['business_name' => 'Legacy Inquiry Vendor']);

        VendorInquiry::create([
            'reference_code' => 'WS-INQ-2026-LEGACY',
            'vendor_id' => $vendor->id,
            'couple_name' => 'Legacy Couple Should Not Appear',
            'email' => 'legacy@example.lk',
            'phone' => '+94 77 999 0000',
            'wedding_date' => now()->addDays(20)->toDateString(),
            'event_venue' => 'Legacy Hall',
            'package_price' => 300000,
            'deposit_amount' => 60000,
            'status' => 'confirmed',
            'message' => 'Old inquiry record.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings'))
            ->assertOk()
            ->assertViewMissing('legacyInquiriesCount')
            ->assertViewMissing('legacyPayoutsCount')
            ->assertSee('No bookings submitted yet')
            ->assertDontSee('Oversight Boundaries')
            ->assertDontSee('legacy inquiry')
            ->assertDontSee('legacy payout')
            ->assertDontSee('WS-INQ-2026-LEGACY')
            ->assertDontSee('Legacy Couple Should Not Appear')
            ->assertDontSee('SafeHaven')
            ->assertDontSee('1,240');
    }

    public function test_directory_kpis_tabs_filters_district_category_sort_and_pagination(): void
    {
        $admin = $this->createAdmin();

        VendorCategory::query()->firstOrCreate(
            ['slug' => 'photography'],
            ['name' => 'Photography', 'classification' => 'portfolio', 'icon' => 'camera', 'is_active' => true, 'sort_order' => 10],
        );
        VendorCategory::query()->firstOrCreate(
            ['slug' => 'catering'],
            ['name' => 'Catering', 'classification' => 'service', 'icon' => 'utensils', 'is_active' => true, 'sort_order' => 20],
        );

        [$couple1, , , $pending] = $this->createBooking(
            ['category' => 'photography', 'location' => 'colombo', 'business_name' => 'Colombo Lens'],
            ['total_amount' => 100000, 'event_date' => now()->addDays(15)->toDateString(), 'status' => Booking::STATUS_PENDING_APPROVAL],
        );

        [, , , $accepted] = $this->createBooking(
            ['category' => 'catering', 'location' => 'kalutara', 'business_name' => 'Kalutara Feast'],
            ['vendor_category_snapshot' => 'Catering', 'total_amount' => 300000, 'event_date' => now()->addDays(75)->toDateString(), 'status' => Booking::STATUS_ACCEPTED],
        );

        [$couple3, , $vendor3, $confirmed] = $this->createBooking(
            ['category' => 'photography', 'location' => 'kandy', 'business_name' => 'Kandy Classics'],
            ['total_amount' => 500000, 'event_date' => now()->subDays(10)->toDateString(), 'status' => Booking::STATUS_CONFIRMED],
        );
        $this->recordDeposit($confirmed, $couple3);
        VendorUnavailableDate::create([
            'vendor_id' => $vendor3->id,
            'date' => $confirmed->event_date->toDateString(),
            'reason' => 'Confirmed booking ('.$confirmed->reference_code.')',
        ]);

        BookingOversight::create([
            'booking_id' => $accepted->id,
            'is_flagged' => true,
            'flag_category' => 'dispute',
            'flag_reason' => 'Checking menu surcharge.',
            'flagged_by' => $admin->id,
            'flagged_at' => now(),
        ]);

        // Rejected booking excluded from active value KPI; non-LKR booking triggers mixed-currency notice
        $this->createBooking(
            ['category' => 'photography', 'location' => 'colombo'],
            ['total_amount' => 999000, 'status' => Booking::STATUS_REJECTED],
        );
        $this->createBooking(
            ['category' => 'photography', 'location' => 'colombo'],
            ['total_amount' => 500, 'currency' => 'USD', 'status' => Booking::STATUS_PENDING_APPROVAL],
        );

        // Unfiltered view verifies live KPI sums, 2-decimal formatting, and Kalutara canonical district label
        $response = $this->actingAs($admin)->get(route('admin.bookings'))->assertOk();
        $response->assertSee($pending->reference_code)
            ->assertSee($accepted->reference_code)
            ->assertSee($confirmed->reference_code)
            ->assertSee('LKR 900,000.00 active value') // 100k + 300k + 500k (excludes 999k rejected & USD booking)
            ->assertSee('100,000.00') // 20% deposit of 500k with aligned 2-decimal precision
            ->assertSee('Totals include LKR records only')
            ->assertSee('Date Locked')
            ->assertSee('Kalutara')
            ->assertDontSee('Kalutara &amp; Bentota', false);

        // Reversed date range displays clear validation alert
        $this->actingAs($admin)->get(route('admin.bookings', [
            'date_from' => now()->addDays(90)->toDateString(),
            'date_to' => now()->addDays(10)->toDateString(),
        ]))->assertOk()
            ->assertSee('cannot be later than the &quot;To&quot; date.', false);

        // Status tabs
        $this->actingAs($admin)->get(route('admin.bookings', ['tab' => 'pending_approval']))
            ->assertOk()->assertSee($pending->reference_code)->assertDontSee($accepted->reference_code)->assertDontSee($confirmed->reference_code);
        $this->actingAs($admin)->get(route('admin.bookings', ['tab' => 'accepted']))
            ->assertOk()->assertSee($accepted->reference_code)->assertDontSee($pending->reference_code);
        $this->actingAs($admin)->get(route('admin.bookings', ['tab' => 'flagged']))
            ->assertOk()->assertSee($accepted->reference_code)->assertDontSee($pending->reference_code)->assertDontSee($confirmed->reference_code);

        // Category + canonical district + payment + ceremony window + search filters
        $this->actingAs($admin)->get(route('admin.bookings', ['category' => 'catering', 'district' => 'kalutara']))
            ->assertOk()->assertSee($accepted->reference_code)->assertDontSee($pending->reference_code);

        $this->actingAs($admin)->get(route('admin.bookings', ['payment' => 'deposit_paid']))
            ->assertOk()->assertSee($confirmed->reference_code)->assertDontSee($pending->reference_code);

        $this->actingAs($admin)->get(route('admin.bookings', ['window' => 'upcoming_30d']))
            ->assertOk()->assertSee($pending->reference_code)->assertDontSee($accepted->reference_code)->assertDontSee($confirmed->reference_code);

        $this->actingAs($admin)->get(route('admin.bookings', ['window' => 'past']))
            ->assertOk()->assertSee($confirmed->reference_code)->assertDontSee($pending->reference_code);

        $this->actingAs($admin)->get(route('admin.bookings', [
            'date_from' => now()->addDays(60)->toDateString(),
            'date_to' => now()->addDays(90)->toDateString(),
        ]))->assertOk()->assertSee($accepted->reference_code)->assertDontSee($pending->reference_code);

        $this->actingAs($admin)->get(route('admin.bookings', ['q' => 'Kandy Classics']))
            ->assertOk()->assertSee($confirmed->reference_code)->assertDontSee($pending->reference_code);

        // Sort by amount ascending
        $this->actingAs($admin)->get(route('admin.bookings', ['sort' => 'amount_asc', 'per_page' => 10]))
            ->assertOk()
            ->assertSeeInOrder([$pending->reference_code, $accepted->reference_code, $confirmed->reference_code]);

        // Unpaid booking has no invoice link; paid booking has one
        $this->assertStringContainsString(
            route('admin.bookings.invoice', $confirmed),
            $response->getContent(),
        );
        $this->assertStringNotContainsString(
            route('admin.bookings.invoice', $pending),
            $response->getContent(),
        );

        // Sidebar link is live
        $response->assertSee('href="'.route('admin.bookings').'"', false);
    }

    public function test_detail_dossier_relationships_calendar_lock_and_invoice_access(): void
    {
        $admin = $this->createAdmin();
        [$couple, $vendorOwner, $vendor, $booking] = $this->createBooking([], [
            'addons' => [
                ['key' => 'extra-hour', 'name' => 'Extra service hour', 'price' => 25000],
            ],
            'package_price_snapshot' => 200000,
            'addons_total' => 25000,
            'total_amount' => 225000,
            'deposit_amount' => 45000,
            'balance_amount' => 180000,
            'status' => Booking::STATUS_DEPOSIT_PAID,
        ]);

        // Invoice returns 404 before deposit payment exists
        $this->actingAs($admin)->get(route('admin.bookings.invoice', $booking))->assertNotFound();

        $payment = $this->recordDeposit($booking, $couple);
        VendorUnavailableDate::create([
            'vendor_id' => $vendor->id,
            'date' => $booking->event_date->toDateString(),
            'reason' => 'Confirmed booking ('.$booking->reference_code.')',
        ]);

        $booking->statusHistories()->create([
            'actor_id' => $couple->id,
            'actor_role' => 'couple',
            'from_status' => null,
            'to_status' => Booking::STATUS_PENDING_APPROVAL,
            'note' => 'Initial request submitted.',
            'created_at' => now()->subHours(2),
        ]);
        $booking->statusHistories()->create([
            'actor_id' => $vendorOwner->id,
            'actor_role' => 'vendor',
            'from_status' => Booking::STATUS_PENDING_APPROVAL,
            'to_status' => Booking::STATUS_ACCEPTED,
            'note' => 'Vendor accepted booking.',
            'created_at' => now()->subHour(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee($booking->reference_code)
            ->assertSee(route('admin.couples.show', $couple->id), false)
            ->assertSee(route('admin.vendors.show', $vendorOwner->id), false)
            ->assertSee('Extra service hour')
            ->assertSee('225,000.00')
            ->assertSee('45,000.00')
            ->assertSee('180,000.00')
            ->assertSee($payment->invoice_number)
            ->assertSee($payment->transaction_reference)
            ->assertSee('Date Locked')
            ->assertSeeInOrder(['Initial request submitted.', 'Vendor accepted booking.'])
            ->assertSee('Core workflow record');

        $this->actingAs($admin)
            ->get(route('admin.bookings.invoice', $booking))
            ->assertOk()
            ->assertSee($payment->invoice_number)
            ->assertSee('Admin Oversight Copy')
            ->assertSee('Core workflow record')
            ->assertSee('not</strong> a verified payment gateway charge', false);
    }

    public function test_flag_resolve_and_private_notes_stay_separate_and_write_safe_audit_logs(): void
    {
        $admin = $this->createAdmin();
        [$couple, $vendorOwner, , $booking] = $this->createBooking([], [
            'status' => Booking::STATUS_CONFIRMED,
        ]);

        $flagReason = 'SUPER_SECRET_FLAG_REASON_12345';
        $resolveNote = 'SUPER_SECRET_RESOLUTION_67890';
        $privateNote = 'PRIVATE_ADMIN_NOTE_XYZ999';

        // Flag does not change authoritative booking status
        $this->actingAs($admin)
            ->post(route('admin.bookings.flag', $booking), [
                'flag_category' => 'payment_issue',
                'flag_reason' => $flagReason,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $booking->refresh();
        $this->assertSame(Booking::STATUS_CONFIRMED, $booking->status);
        $this->assertDatabaseHas('booking_oversights', [
            'booking_id' => $booking->id,
            'is_flagged' => true,
            'flag_category' => 'payment_issue',
        ]);

        // Direct re-flagging while an active flag exists must fail without overwriting original flag details
        $this->actingAs($admin)
            ->post(route('admin.bookings.flag', $booking), [
                'flag_category' => 'other',
                'flag_reason' => 'Attempted overwrite of active flag.',
            ])
            ->assertSessionHasErrors('flag');

        $this->assertDatabaseHas('booking_oversights', [
            'booking_id' => $booking->id,
            'is_flagged' => true,
            'flag_category' => 'payment_issue',
            'flag_reason' => $flagReason,
        ]);
        $this->assertDatabaseCount('booking_oversight_notes', 1);

        // Add private internal note
        $this->actingAs($admin)
            ->post(route('admin.bookings.notes.store', $booking), [
                'body' => $privateNote,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        // Resolve flag while keeping history
        $this->actingAs($admin)
            ->post(route('admin.bookings.flag.resolve', $booking), [
                'resolution_note' => $resolveNote,
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertDatabaseHas('booking_oversights', [
            'booking_id' => $booking->id,
            'is_flagged' => false,
            'flag_category' => 'payment_issue',
            'flag_reason' => $flagReason,
            'resolution_note' => $resolveNote,
        ]);
        $this->assertDatabaseCount('booking_oversight_notes', 3);

        // Private notes & flag reasons NEVER leak to couple JSON/view, vendor dashboard, or booking_status_histories
        $this->actingAs($couple)->getJson(route('workspace.bookings.show', $booking))
            ->assertOk()
            ->assertDontSee($flagReason)
            ->assertDontSee($resolveNote)
            ->assertDontSee($privateNote);

        $this->actingAs($vendorOwner)->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertDontSee($flagReason)
            ->assertDontSee($resolveNote)
            ->assertDontSee($privateNote);

        $this->assertDatabaseCount('booking_status_histories', 0);

        // Audit logs recorded under 'esc' domain with NO free-text leak
        $logs = AuditLog::query()->whereIn('action', [
            'booking.flagged',
            'booking.oversight_note_added',
            'booking.flag_resolved',
        ])->get();
        $this->assertCount(3, $logs);
        foreach ($logs as $log) {
            $this->assertSame('esc', $log->domain);
            $encoded = json_encode($log->metadata);
            $this->assertStringNotContainsString($flagReason, (string) $encoded);
            $this->assertStringNotContainsString($resolveNote, (string) $encoded);
            $this->assertStringNotContainsString($privateNote, (string) $encoded);
        }
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_admin_cancel_allows_only_unpaid_pending_or_accepted_and_blocks_ineligible_states(): void
    {
        Notification::fake();
        $admin = $this->createAdmin();

        [$couple, $vendorOwner, , $pending] = $this->createBooking([], [
            'status' => Booking::STATUS_PENDING_APPROVAL,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);

        // Short reason rejected
        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $pending), ['reason' => 'No'])
            ->assertSessionHasErrors('reason');
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $pending->fresh()->status);

        // Valid cancellation succeeds
        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $pending), [
                'reason' => 'Duplicate request submitted in error by the couple.',
            ])
            ->assertRedirect(route('admin.bookings.show', $pending));

        $pending->refresh();
        $this->assertSame(Booking::STATUS_CANCELLED, $pending->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $pending->id,
            'actor_id' => $admin->id,
            'actor_role' => 'admin',
            'from_status' => Booking::STATUS_PENDING_APPROVAL,
            'to_status' => Booking::STATUS_CANCELLED,
        ]);
        Notification::assertSentTo($couple, BookingUpdatedNotification::class);
        Notification::assertSentTo($vendorOwner, BookingUpdatedNotification::class);

        $audit = AuditLog::query()->where('action', 'booking.admin_cancelled')->firstOrFail();
        $this->assertSame('esc', $audit->domain);
        $this->assertStringNotContainsString('Duplicate request', (string) json_encode($audit->metadata));

        // Accepted unpaid can also be cancelled
        [, , , $accepted] = $this->createBooking([], [
            'status' => Booking::STATUS_ACCEPTED,
            'payment_status' => Booking::PAYMENT_UNPAID,
        ]);
        $this->actingAs($admin)
            ->post(route('admin.bookings.cancel', $accepted), [
                'reason' => 'Vendor and couple agreed to withdraw request.',
            ])
            ->assertRedirect(route('admin.bookings.show', $accepted));
        $this->assertSame(Booking::STATUS_CANCELLED, $accepted->fresh()->status);

        // Ineligible states are blocked
        [$dpCouple, , , $depositPaid] = $this->createBooking([], [
            'status' => Booking::STATUS_DEPOSIT_PAID,
        ]);
        $this->recordDeposit($depositPaid, $dpCouple);

        [, , , $confirmed] = $this->createBooking([], [
            'status' => Booking::STATUS_CONFIRMED,
        ]);
        [, , , $rejected] = $this->createBooking([], [
            'status' => Booking::STATUS_REJECTED,
        ]);

        foreach ([$depositPaid, $confirmed, $rejected, $pending] as $ineligible) {
            $originalStatus = $ineligible->status;
            $this->actingAs($admin)
                ->post(route('admin.bookings.cancel', $ineligible), [
                    'reason' => 'Attempting invalid administrative cancellation.',
                ])
                ->assertSessionHasErrors('cancellation');
            $this->assertSame($originalStatus, $ineligible->fresh()->status);
        }
    }

    public function test_csv_export_applies_filters_writes_bom_neutralizes_formulas_excludes_notes_and_audits(): void
    {
        $admin = $this->createAdmin();

        [$couple, , , $matched] = $this->createBooking(
            ['category' => 'photography', 'location' => 'colombo'],
            [
                'customer_name' => '=SUM(1+1) Evil Couple',
                'venue_name' => '  @Formula Venue',
                'status' => Booking::STATUS_DEPOSIT_PAID,
            ],
        );
        $payment = $this->recordDeposit($matched, $couple);

        BookingOversightNote::create([
            'booking_id' => $matched->id,
            'admin_id' => $admin->id,
            'type' => BookingOversightNote::TYPE_NOTE,
            'body' => 'NEVER_EXPORT_THIS_PRIVATE_NOTE',
            'created_at' => now(),
        ]);

        // Unmatched booking (different district)
        $this->createBooking(
            ['category' => 'catering', 'location' => 'galle'],
            ['vendor_category_snapshot' => 'Catering', 'customer_name' => 'Excluded Galle Couple'],
        );

        $response = $this->actingAs($admin)
            ->get(route('admin.bookings.export', ['district' => 'colombo', 'per_page' => 1]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);

        $csv = $response->streamedContent();

        // UTF-8 BOM present
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        // Formula prefixes neutralized
        $this->assertStringContainsString("'=SUM(1+1) Evil Couple", $csv);
        $this->assertStringContainsString("'  @Formula Venue", $csv);
        // Includes matched row + invoice ref; excludes unmatched row and private note
        $this->assertStringContainsString($matched->reference_code, $csv);
        $this->assertStringContainsString($payment->invoice_number, $csv);
        $this->assertStringNotContainsString('Excluded Galle Couple', $csv);
        $this->assertStringNotContainsString('NEVER_EXPORT_THIS_PRIVATE_NOTE', $csv);

        // Audit entry logged for export
        $this->assertDatabaseHas('audit_logs', [
            'domain' => 'esc',
            'action' => 'bookings.exported',
        ]);
    }

    public function test_category_snapshot_filter_uses_exact_case_insensitive_matching(): void
    {
        $admin = $this->createAdmin();

        VendorCategory::query()->firstOrCreate(
            ['slug' => 'decorations'],
            ['name' => 'Decorations', 'classification' => 'portfolio', 'icon' => 'sparkles', 'is_active' => true, 'sort_order' => 60],
        );
        VendorCategory::query()->firstOrCreate(
            ['slug' => 'floral-decorations'],
            ['name' => 'Floral Decorations', 'classification' => 'portfolio', 'icon' => 'flower', 'is_active' => true, 'sort_order' => 70],
        );

        [, , , $decorBooking] = $this->createBooking(
            ['category' => 'wedding-halls', 'location' => 'colombo'],
            ['vendor_category_snapshot' => 'decorations'],
        );
        [, , , $floralBooking] = $this->createBooking(
            ['category' => 'wedding-halls', 'location' => 'colombo'],
            ['vendor_category_snapshot' => 'Floral Decorations'],
        );

        $this->actingAs($admin)
            ->get(route('admin.bookings', ['category' => 'decorations']))
            ->assertOk()
            ->assertSee($decorBooking->reference_code)
            ->assertDontSee($floralBooking->reference_code);
    }

    public function test_bookings_actions_and_wine_pagination_render_consistently(): void
    {
        $admin = $this->createAdmin();

        for ($i = 0; $i < 16; $i++) {
            $this->createBooking();
        }

        [$couple, , , $withDeposit] = $this->createBooking([], [
            'status' => Booking::STATUS_DEPOSIT_PAID,
            'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
        ]);
        $this->recordDeposit($withDeposit, $couple);

        $response = $this->actingAs($admin)->get(route('admin.bookings'))->assertOk();
        $html = $response->getContent();

        $response->assertSee('Inspect');
        $response->assertSee('Invoice');
        $response->assertSee(route('admin.bookings.invoice', $withDeposit), false);
        $this->assertStringContainsString('bg-wine-dark', $html);
        $this->assertStringContainsString('aria-label="Pagination"', $html);
        $this->assertStringNotContainsString('dark:bg-gray-800', $html);
    }
}
