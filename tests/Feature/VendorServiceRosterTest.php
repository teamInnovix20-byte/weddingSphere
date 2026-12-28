<?php

namespace Tests\Feature;

use App\Models\ServiceAudioChannel;
use App\Models\ServiceEventAssignment;
use App\Models\ServiceEventPerformer;
use App\Models\ServicePerformanceSchedule;
use App\Models\ServiceRosterMember;
use App\Models\ServiceTechnicalRequirement;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorServiceRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_are_redirected_to_login_on_service_routes(): void
    {
        $this->get('/vendor/services')->assertRedirect(route('login'));
        $this->get('/vendor/services/export-rider')->assertRedirect(route('login'));
        $this->post('/vendor/services/packages', [])->assertRedirect(route('login'));
        $this->post('/vendor/services/roster', [])->assertRedirect(route('login'));
        $this->post('/vendor/services/assignments', [])->assertRedirect(route('login'));
        $this->put('/vendor/services/technical-requirements', [])->assertRedirect(route('login'));
    }

    public function test_unauthorized_vendors_couples_and_admins_receive_403_and_sidebar_item_is_hidden(): void
    {
        [$rentalUser] = $this->makeVendor('rental.vendor@weddingsphere.lk', 'rental', 'Royal Marquee Hire');
        [$otherServiceUser] = $this->makeVendor('other.service@weddingsphere.lk', 'service', 'Other Band');
        [$portfolioUser] = $this->makeVendor('portfolio.vendor@weddingsphere.lk', 'portfolio', 'Serendib Studio');
        $coupleUser = User::factory()->create(['role' => 'couple', 'email' => 'couple.svc@weddingsphere.lk']);
        $adminUser = User::factory()->create(['role' => 'admin', 'email' => 'admin.svc@weddingsphere.lk']);

        foreach ([$rentalUser, $otherServiceUser, $portfolioUser, $coupleUser, $adminUser] as $unauth) {
            $this->actingAs($unauth)->get('/vendor/services')->assertForbidden();
            $this->actingAs($unauth)->get('/vendor/services/export-rider')->assertForbidden();
            $this->actingAs($unauth)->post('/vendor/services/packages', ['name' => 'Hack'])->assertForbidden();
            $this->actingAs($unauth)->post('/vendor/services/roster', ['name' => 'Hack'])->assertForbidden();
            $this->actingAs($unauth)->post('/vendor/services/assignments', ['event_name' => 'Hack'])->assertForbidden();
            $this->actingAs($unauth)->put('/vendor/services/technical-requirements', [])->assertForbidden();
        }

        // Sidebar link to /vendor/services must be hidden for all unauthorized vendor accounts
        foreach ([$rentalUser, $otherServiceUser, $portfolioUser] as $vendorUser) {
            $this->actingAs($vendorUser)
                ->get(route('vendor.dashboard'))
                ->assertOk()
                ->assertDontSee('Services &amp; Roster', false)
                ->assertDontSee(route('vendor.services'), false);
        }
    }

    public function test_authorized_service_vendor_sees_route_based_active_sidebar_and_real_empty_kpis(): void
    {
        [$user] = $this->makeVendor('service.vendor@weddingsphere.lk', 'service', 'Ceylon Brass & Harmony Ensemble');

        // Dashboard shows sidebar item
        $this->actingAs($user)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('Services &amp; Roster', false)
            ->assertSee(route('vendor.services'), false);

        // /vendor/services highlights sidebar item via Laravel route detection and shows real DB counts (00)
        $this->actingAs($user)
            ->get(route('vendor.services'))
            ->assertOk()
            ->assertSee('Performance Packages &amp; Ensemble Roster', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Active Ensembles')
            ->assertSee('Artistes &amp; Crew', false)
            ->assertSee('Average Performance Duration')
            ->assertSee('Technical Assets')
            ->assertSee('No performance packages configured yet');
    }

    public function test_service_package_crud_image_upload_setlist_filtering_and_archive_restore(): void
    {
        Storage::fake('public');
        [$user, $vendor] = $this->makeVendor('service.vendor@weddingsphere.lk', 'service', 'Ceylon Brass & Harmony Ensemble');

        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $photo = UploadedFile::fake()->createWithContent('kandyan.png', $tinyPng);

        // Create package integrated with vendor_packages
        $this->actingAs($user)
            ->post(route('vendor.services.packages.store'), [
                'name' => 'Royal Kandyan Magul Bera Troupe',
                'service_category' => 'traditional_kandyan',
                'package_status' => 'active',
                'short_summary' => 'Ceremonial processional with Hakgediya conch, Magul Bera drums, and Ves dancers.',
                'artistes_count' => 12,
                'crew_count' => 1,
                'duration_hours' => 4.0,
                'duration_label' => '4.0 Hours Continuous',
                'repertoire_type' => 'Poruwa Nekath Processional',
                'price' => 145000,
                'overtime_rate' => 35000,
                'included_equipment_text' => "12x Regal Mul Anduma Costumes\nHandcrafted Geta Bera Drums\n4x Wireless Lapel Mics",
                'image' => $photo,
            ])
            ->assertRedirect(route('vendor.services'));

        $pkg = VendorPackage::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('Royal Kandyan Magul Bera Troupe', $pkg->name);
        $this->assertSame('traditional_kandyan', $pkg->service_category);
        $this->assertSame(12, $pkg->artistes_count);
        $this->assertSame('145000.00', number_format((float) $pkg->price, 2, '.', ''));
        $this->assertSame('35000.00', number_format((float) $pkg->overtime_rate, 2, '.', ''));
        $this->assertCount(3, $pkg->included_equipment);
        $this->assertNotNull($pkg->image_path);
        Storage::disk('public')->assertExists($pkg->image_path);

        // Configure setlist / run of show
        $this->actingAs($user)
            ->patch(route('vendor.services.packages.setlist', $pkg), [
                'items' => [
                    ['cue_time' => '08:45', 'title' => 'First Hakgediya Conch Call', 'duration' => '5 min'],
                    ['cue_time' => '09:00', 'title' => 'Jayamangala Gatha Blessing', 'duration' => '15 min'],
                ],
            ])
            ->assertRedirect(route('vendor.services'));

        $this->assertCount(2, $pkg->fresh()->setlist);

        // Toggle package status to waitlist
        $this->actingAs($user)
            ->patch(route('vendor.services.packages.status', $pkg), ['package_status' => 'waitlist'])
            ->assertRedirect(route('vendor.services'));

        $this->assertSame('waitlist', $pkg->fresh()->package_status);
        $this->assertFalse((bool) $pkg->fresh()->is_active);

        // Category & search filtering works
        $this->actingAs($user)
            ->get(route('vendor.services', ['pkg_category' => 'traditional_kandyan', 'pkg_q' => 'Magul Bera']))
            ->assertOk()
            ->assertSee('Royal Kandyan Magul Bera Troupe');

        $this->actingAs($user)
            ->get(route('vendor.services', ['pkg_category' => 'mc_toastmaster']))
            ->assertOk()
            ->assertSee('No performance packages match your filters')
            ->assertViewHas('packages', fn ($pkgs) => $pkgs->isEmpty());

        // Archive & restore package
        $this->actingAs($user)
            ->delete(route('vendor.services.packages.destroy', $pkg), ['mode' => 'archive'])
            ->assertRedirect(route('vendor.services'));
        $this->assertTrue((bool) $pkg->fresh()->is_archived);

        $this->actingAs($user)
            ->patch(route('vendor.services.packages.restore', $pkg))
            ->assertRedirect(route('vendor.services'));
        $this->assertFalse((bool) $pkg->fresh()->is_archived);
    }

    public function test_roster_crud_event_assignments_overlap_prevention_backup_replacement_and_historical_pricing(): void
    {
        Storage::fake('public');
        [$user, $vendor] = $this->makeVendor('service.vendor@weddingsphere.lk', 'service', 'Ceylon Brass & Harmony Ensemble');

        $package = VendorPackage::create([
            'vendor_id' => $vendor->id,
            'name' => 'Grand 7-Piece Gala Dance Band',
            'service_category' => 'live_band_acoustic',
            'price' => 320000,
            'overtime_rate' => 55000,
            'short_summary' => 'Full ballroom dance band with brass section and bilingual vocalists.',
            'pricing_unit' => 'per_event',
            'deliverables' => ['7 Lead Artistes', 'Digital 24-Ch Console'],
            'included_equipment' => ['Digital 24-Ch Console', '4x Shure Wireless Mics'],
            'artistes_count' => 7,
            'crew_count' => 2,
            'duration_hours' => 5.0,
            'is_active' => true,
            'package_status' => 'active',
        ]);

        $inquiry = VendorInquiry::create([
            'vendor_id' => $vendor->id,
            'reference_code' => 'WS-INQ-SVC-01',
            'couple_name' => 'Amaya & Kavinda',
            'email' => 'amaya@example.lk',
            'phone' => '+94 77 555 0101',
            'wedding_date' => now()->addDays(14)->toDateString(),
            'event_venue' => 'Cinnamon Grand Colombo',
            'message' => 'Booking gala dance band.',
            'status' => 'confirmed',
        ]);

        // Add lead performer with profile photo upload
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->actingAs($user)
            ->post(route('vendor.services.roster.store'), [
                'name' => 'Master Chinthaka Wickramasinghe',
                'primary_discipline' => 'Lead Magul Bera Master',
                'member_type' => 'artiste',
                'experience_years' => 18,
                'credentials' => 'Kalabhavana Gold Medalist',
                'availability_status' => 'available',
                'package_ids' => [$package->id],
                'photo' => UploadedFile::fake()->createWithContent('chinthaka.png', $tinyPng),
            ])
            ->assertRedirect(route('vendor.services'));

        $lead = ServiceRosterMember::query()->where('vendor_id', $vendor->id)->where('name', 'Master Chinthaka Wickramasinghe')->firstOrFail();
        $this->assertNotNull($lead->photo_path);
        Storage::disk('public')->assertExists($lead->photo_path);
        $this->assertCount(1, $lead->packages);

        // Add standby backup performer + unavailable performer
        $backup = ServiceRosterMember::create([
            'vendor_id' => $vendor->id,
            'name' => 'Kavinda Ranasinghe',
            'primary_discipline' => 'Magul Bera Master',
            'member_type' => 'artiste',
            'experience_years' => 10,
            'availability_status' => 'on_standby',
        ]);

        $unavailable = ServiceRosterMember::create([
            'vendor_id' => $vendor->id,
            'name' => 'Nimal Perera',
            'primary_discipline' => 'Percussionist',
            'member_type' => 'artiste',
            'experience_years' => 6,
            'availability_status' => 'unavailable',
        ]);

        $eventDate = now()->addDays(14)->toDateString();

        // 1. Schedule confirmed event with 2 hours overtime:
        // Base 320,000 + (2 * 55,000 = 110,000) = 430,000 + blocks calendar date
        $this->actingAs($user)
            ->post(route('vendor.services.assignments.store'), [
                'event_name' => 'Amaya & Kavinda Gala Reception',
                'client_name' => 'Amaya & Kavinda',
                'venue' => 'Cinnamon Grand Colombo',
                'vendor_inquiry_id' => $inquiry->id,
                'vendor_package_id' => $package->id,
                'event_date' => $eventDate,
                'start_time' => '18:00',
                'end_time' => '23:00',
                'status' => 'confirmed',
                'overtime_hours' => 2,
                'sync_calendar' => 1,
                'performers' => [
                    ['member_id' => $lead->id, 'backup_member_id' => $backup->id, 'role' => 'Lead Drummer'],
                ],
            ])
            ->assertRedirect(route('vendor.services'));

        $assignment = ServiceEventAssignment::query()->where('vendor_id', $vendor->id)->firstOrFail();
        $this->assertSame('320000.00', number_format((float) $assignment->booked_package_price, 2, '.', ''));
        $this->assertSame('110000.00', number_format((float) $assignment->overtime_total, 2, '.', ''));
        $this->assertSame('430000.00', number_format((float) $assignment->total_price, 2, '.', ''));
        $this->assertDatabaseHas('vendor_unavailable_dates', [
            'vendor_id' => $vendor->id,
            'reason' => "Performance booking ({$assignment->booking_reference})",
        ]);

        // 2. Historical price preservation: changing package catalog price does NOT change existing booking
        $package->update(['price' => 450000, 'overtime_rate' => 80000]);
        $this->assertSame('320000.00', number_format((float) $assignment->fresh()->booked_package_price, 2, '.', ''));
        $this->assertSame('430000.00', number_format((float) $assignment->fresh()->total_price, 2, '.', ''));

        // 3. Overlapping assignment for the same lead performer is rejected
        $this->actingAs($user)
            ->post(route('vendor.services.assignments.store'), [
                'event_name' => 'Conflicting Evening Gala',
                'event_date' => $eventDate,
                'start_time' => '20:00',
                'end_time' => '22:30',
                'status' => 'confirmed',
                'performers' => [
                    ['member_id' => $lead->id],
                ],
            ])
            ->assertSessionHasErrors('performers');

        // 4. Non-overlapping morning slot on the same date succeeds
        $this->actingAs($user)
            ->post(route('vendor.services.assignments.store'), [
                'event_name' => 'Morning Poruwa Ceremony',
                'event_date' => $eventDate,
                'start_time' => '08:00',
                'end_time' => '11:30',
                'status' => 'confirmed',
                'performers' => [
                    ['member_id' => $lead->id],
                ],
            ])
            ->assertRedirect(route('vendor.services'));

        // 5. Replacing lead performer with UNAVAILABLE member is rejected
        $eventPerformer = ServiceEventPerformer::query()
            ->where('service_event_assignment_id', $assignment->id)
            ->where('service_roster_member_id', $lead->id)
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('vendor.services.performers.replace', $eventPerformer), [
                'replacement_member_id' => $unavailable->id,
                'replacement_reason' => 'Sudden fever',
            ])
            ->assertSessionHasErrors('replacement_member_id');

        // 6. Replacing lead performer with available standby backup succeeds & preserves replacement history
        $this->actingAs($user)
            ->post(route('vendor.services.performers.replace', $eventPerformer), [
                'replacement_member_id' => $backup->id,
                'replacement_reason' => 'Sudden fever — standby confirmed',
            ])
            ->assertRedirect(route('vendor.services'));

        $this->assertSame('replaced', $eventPerformer->fresh()->status);
        $this->assertNotNull($eventPerformer->fresh()->replaced_at);
        $this->assertDatabaseHas('service_event_performers', [
            'service_event_assignment_id' => $assignment->id,
            'service_roster_member_id' => $backup->id,
            'replaced_member_id' => $lead->id,
            'status' => 'confirmed',
        ]);
    }

    public function test_technical_requirements_audio_channels_schedule_export_and_cross_vendor_isolation(): void
    {
        [$user, $vendor] = $this->makeVendor('service.vendor@weddingsphere.lk', 'service', 'Ceylon Brass & Harmony Ensemble');
        [, $otherVendor] = $this->makeVendor('other.isolation@weddingsphere.lk', 'service', 'Foreign Ensemble');

        $foreignPackage = VendorPackage::create([
            'vendor_id' => $otherVendor->id,
            'name' => 'Foreign Band Package',
            'price' => 100000,
            'short_summary' => 'Foreign summary',
            'pricing_unit' => 'per_event',
            'deliverables' => ['Music'],
            'is_active' => true,
        ]);

        // Cross-vendor isolation: cannot edit/delete foreign package
        $this->actingAs($user)
            ->delete(route('vendor.services.packages.destroy', $foreignPackage))
            ->assertForbidden();

        // Save Stage & Green Room Requirements
        $this->actingAs($user)
            ->put(route('vendor.services.technical.save'), [
                'tech_scope' => 'default',
                'stage_dimensions' => 'Minimum 16ft x 12ft elevated riser',
                'power_requirements' => '3x isolated 13A outlets',
                'dressing_room_requirements' => 'Lockable mirror room for 12 artistes',
                'green_room_facilities' => 'Air-conditioned private lounge',
                'hospitality_requirements' => 'Bottled water & Ceylon tea',
                'venue_approval_status' => 'approved',
            ])
            ->assertRedirect(route('vendor.services', ['tech_scope' => 'default']));

        $this->assertDatabaseHas('service_technical_requirements', [
            'vendor_id' => $vendor->id,
            'venue_approval_status' => 'approved',
        ]);

        // Add Audio Patch Channel
        $this->actingAs($user)
            ->post(route('vendor.services.audio.store'), [
                'tech_scope' => 'default',
                'channel_number' => 1,
                'instrument_source' => 'Geta Bera (Lead Acoustic)',
                'microphone_requirement' => 'Shure Beta 98A Clip',
                'wireless_rf_details' => 'Sennheiser EW-D 520MHz',
                'monitor_mix' => 'Aux 1 Stereo IEM',
            ])
            ->assertRedirect(route('vendor.services', ['tech_scope' => 'default']));

        $channel = ServiceAudioChannel::query()->where('vendor_id', $vendor->id)->firstOrFail();

        // Add Poruwa & Nekath Schedule Cue
        $this->actingAs($user)
            ->post(route('vendor.services.schedules.store'), [
                'tech_scope' => 'default',
                'timing_label' => 'T-15m',
                'cue_title' => 'Costume & Conch Shell Priming',
                'cue_category' => 'preparation',
                'instructions' => 'Artistes lined up at Poruwa portal entrance.',
            ])
            ->assertRedirect(route('vendor.services', ['tech_scope' => 'default']));

        $cue = ServicePerformanceSchedule::query()->where('vendor_id', $vendor->id)->firstOrFail();

        // Technical Rider Export (HTML printable rider + CSV)
        $htmlExport = $this->actingAs($user)
            ->get(route('vendor.services.export-rider', ['format' => 'html']))
            ->assertOk();
        $htmlContent = $htmlExport->getContent();
        $this->assertStringContainsString('Minimum 16ft x 12ft elevated riser', $htmlContent);
        $this->assertStringContainsString('Geta Bera (Lead Acoustic)', $htmlContent);
        $this->assertStringContainsString('Costume &amp; Conch Shell Priming', $htmlContent);

        $csvExport = $this->actingAs($user)
            ->get(route('vendor.services.export-rider', ['format' => 'csv']))
            ->assertOk();
        $this->assertStringContainsString('Geta Bera (Lead Acoustic)', $csvExport->streamedContent());

        // Delete channel & cue cleanly
        $this->actingAs($user)->delete(route('vendor.services.audio.destroy', $channel))->assertRedirect();
        $this->actingAs($user)->delete(route('vendor.services.schedules.destroy', $cue))->assertRedirect();
        $this->assertDatabaseMissing('service_audio_channels', ['id' => $channel->id]);
        $this->assertDatabaseMissing('service_performance_schedules', ['id' => $cue->id]);
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(string $email, string $type, string $businessName): array
    {
        $user = User::factory()->create([
            'email' => $email,
            'role' => 'vendor',
            'name' => 'Ruwan Wijesinghe',
        ]);

        $vendor = Vendor::create([
            'user_id' => $user->id,
            'business_name' => $businessName,
            'slug' => Str::slug($businessName).'-'.Str::lower(Str::random(6)),
            'vendor_type' => $type,
            'category' => $type === 'service' ? 'music-bands' : ($type === 'rental' ? 'tent-rental' : 'photography'),
            'location' => 'kandy',
            'island_wide' => true,
            'description' => 'Vendor profile for service & roster tests.',
            'starting_price' => 145000,
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);

        return [$user, $vendor];
    }
}
