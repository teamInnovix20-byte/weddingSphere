<?php

namespace Database\Seeders;

use App\Http\Middleware\EnsureAuthorizedServiceVendor;
use App\Models\ServiceAudioChannel;
use App\Models\ServiceEventAssignment;
use App\Models\ServiceEventPerformer;
use App\Models\ServicePerformanceSchedule;
use App\Models\ServiceRosterMember;
use App\Models\ServiceTechnicalRequirement;
use App\Models\User;
use App\Models\VendorPackage;
use Illuminate\Database\Seeder;

class ServiceRosterDemoSeeder extends Seeder
{
    /**
     * Optional, idempotent demonstration seeder for service.vendor@weddingsphere.lk.
     * Safe to run repeatedly on PostgreSQL without duplicating records or overwriting real entries.
     */
    public function run(): void
    {
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [EnsureAuthorizedServiceVendor::AUTHORIZED_VENDOR_EMAIL])
            ->first();

        $vendor = $user?->vendor;
        if (! $vendor) {
            return;
        }

        // 1. Performance Packages (integrated with vendor_packages)
        $packagesSpec = [
            [
                'name' => 'Royal Kandyan Magul Bera & Jayamangala Troupe',
                'service_category' => 'traditional_kandyan',
                'package_status' => 'active',
                'short_summary' => 'Full ceremonial entry processional with acoustic conch-blowing (Hakgediya), Magul Bera sacred drumming, Jayamangala Gatha blessings, and traditional Ves dancing for Poruwa ascension.',
                'artistes_count' => 12,
                'crew_count' => 1,
                'duration_hours' => 4.0,
                'duration_label' => '4.0 Hours Continuous',
                'repertoire_type' => 'Poruwa Nekath Ceremonial',
                'price' => 145000,
                'overtime_rate' => 35000,
                'included_equipment' => [
                    '12x Regal Red & Gold Mul Anduma Costumes',
                    'Handcrafted Geta Bera & Davul Drums',
                    '4x Sennheiser EW-D Wireless Lapels',
                    '1x Brass Conch Shell (Hakgediya)',
                ],
                'setlist' => [
                    ['cue_time' => 'T-15m', 'title' => 'Costume & Conch Shell Priming', 'duration' => '15 min', 'notes' => 'Lineup at Poruwa portal'],
                    ['cue_time' => 'T-02m', 'title' => 'First Hakgediya Call & Drum Crescendo', 'duration' => '5 min', 'notes' => 'Magul Bera entrance'],
                    ['cue_time' => '00:00', 'title' => 'Couple Ascends Poruwa & Jayamangala Gatha', 'duration' => '20 min', 'notes' => 'Blessing choir chant'],
                ],
            ],
            [
                'name' => 'Pulse Sunset Acoustic & Saxophone Quintet',
                'service_category' => 'jazz_contemporary',
                'package_status' => 'active',
                'short_summary' => 'Curated romantic ambience for post-ceremony champagne hours. Features upright acoustic bass, cajon percussions, tenor sax, jazz guitar, and bilingual vocal classics.',
                'artistes_count' => 5,
                'crew_count' => 1,
                'duration_hours' => 2.5,
                'duration_label' => '2.5 Hours (Cocktails)',
                'repertoire_type' => 'Bossa, Pop & Soul Covers',
                'price' => 180000,
                'overtime_rate' => 40000,
                'included_equipment' => [
                    '5x Shure Wireless In-Ear Monitors',
                    'Radial Stage D.I. Boxes',
                    'Champagne Black Velvet Stage Attire',
                    'Compact Line-Array Column PA',
                ],
                'setlist' => [
                    ['cue_time' => '17:30', 'title' => 'Sunset Cocktail Bossa Set', 'duration' => '45 min', 'notes' => 'Instrumental sax & guitar'],
                    ['cue_time' => '18:30', 'title' => 'Acoustic Soul & Bilingual Classics', 'duration' => '60 min', 'notes' => 'With lead vocals'],
                ],
            ],
            [
                'name' => 'Grand 7-Piece Gala Dance Band',
                'service_category' => 'live_band_acoustic',
                'package_status' => 'active',
                'short_summary' => 'Full ballroom dance experience featuring dual vocalists, brass section (trumpet + sax), keyboard, electric bass, guitar, and live drums transitioning from dinner jazz to high-energy Baila.',
                'artistes_count' => 7,
                'crew_count' => 2,
                'duration_hours' => 5.0,
                'duration_label' => '5.0 Hours (Dinner & Baila)',
                'repertoire_type' => 'Pop, Retro & Baila Medley',
                'price' => 320000,
                'overtime_rate' => 55000,
                'included_equipment' => [
                    'Digital 24-Ch Console + Wi-Fi Mixing',
                    '4x Shure Beta 58A Wireless Mics',
                    'Formal Black-Tie & Burgundy Accents',
                    'Full Percussion Kit & Octapad Rig',
                ],
                'setlist' => [
                    ['cue_time' => '19:30', 'title' => 'Grand Entrance & First Dance Ballad', 'duration' => '20 min', 'notes' => 'Live arrangement'],
                    ['cue_time' => '20:30', 'title' => 'Dinner Jazz & Classic Pop Set', 'duration' => '60 min', 'notes' => 'Moderate SPL'],
                    ['cue_time' => '22:00', 'title' => 'Midnight Baila & Party Anthem Medley', 'duration' => '90 min', 'notes' => 'Full dance floor'],
                ],
            ],
            [
                'name' => 'Master of Ceremonies & Toastmaster Protocol',
                'service_category' => 'mc_toastmaster',
                'package_status' => 'waitlist',
                'short_summary' => 'Bilingual English & Sinhala coordination of speeches, cake cutting, first dance, and bridal party grand entrance in close alignment with catering and DJ timings.',
                'artistes_count' => 1,
                'crew_count' => 1,
                'duration_hours' => 6.0,
                'duration_label' => 'Entire Reception (6 hrs)',
                'repertoire_type' => 'English & Sinhala Bilingual',
                'price' => 95000,
                'overtime_rate' => 20000,
                'included_equipment' => [
                    '1x Shure Digital Wireless Handheld Mic',
                    'Printed Leather Run-of-Show Dossier',
                    'Midnight Burgundy Evening Tailcoat',
                ],
                'setlist' => [
                    ['cue_time' => '18:45', 'title' => 'Guest Seating & Welcome Protocol', 'duration' => '15 min', 'notes' => 'Bilingual announcement'],
                    ['cue_time' => '19:15', 'title' => 'Bridal Retinue Grand Entrance', 'duration' => '20 min', 'notes' => 'Coordinate with FOH'],
                    ['cue_time' => '20:15', 'title' => 'Champagne Toast & Speeches', 'duration' => '30 min', 'notes' => 'Mic handover protocol'],
                ],
            ],
        ];

        $createdPackages = [];
        foreach ($packagesSpec as $idx => $spec) {
            $pkg = VendorPackage::firstOrCreate(
                ['vendor_id' => $vendor->id, 'name' => $spec['name']],
                [
                    'service_category' => $spec['service_category'],
                    'package_status' => $spec['package_status'],
                    'is_active' => $spec['package_status'] === 'active',
                    'short_summary' => $spec['short_summary'],
                    'artistes_count' => $spec['artistes_count'],
                    'crew_count' => $spec['crew_count'],
                    'duration_hours' => $spec['duration_hours'],
                    'duration_label' => $spec['duration_label'],
                    'repertoire_type' => $spec['repertoire_type'],
                    'price' => $spec['price'],
                    'overtime_rate' => $spec['overtime_rate'],
                    'pricing_unit' => 'per_event',
                    'advance_amount' => round($spec['price'] * 0.2, 2),
                    'deliverables' => $spec['included_equipment'],
                    'included_equipment' => $spec['included_equipment'],
                    'setlist' => $spec['setlist'],
                    'sort_order' => $idx + 1,
                ]
            );
            $createdPackages[$spec['service_category']] = $pkg;
        }

        // 2. Roster Members (Lead Artistes, Crew & Standby Backups)
        $backupKavinda = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Kavinda Ranasinghe'],
            [
                'primary_discipline' => 'Magul Bera Drummer & Ves Dancer',
                'member_type' => 'artiste',
                'experience_years' => 11,
                'credentials' => 'National Youth Traditional Troupe Alumni',
                'availability_status' => 'on_standby',
            ]
        );

        $backupSachini = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Sachini Jayawardena'],
            [
                'primary_discipline' => 'Soprano Vocalist & Jayamangala Gatha',
                'member_type' => 'artiste',
                'experience_years' => 8,
                'credentials' => 'UVPA Vocal Distinction',
                'availability_status' => 'on_standby',
            ]
        );

        $chinthaka = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Master Chinthaka Wickramasinghe'],
            [
                'primary_discipline' => 'Lead Magul Bera Master & Choreographer',
                'member_type' => 'artiste',
                'experience_years' => 18,
                'credentials' => 'Kalabhavana Gold Medalist',
                'availability_status' => 'confirmed',
                'default_backup_member_id' => $backupKavinda->id,
            ]
        );

        $niluka = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Niluka Perera'],
            [
                'primary_discipline' => 'Lead Soprano / Jayamangala Gatha Lead',
                'member_type' => 'artiste',
                'experience_years' => 12,
                'credentials' => 'University of Visual & Performing Arts (UVPA)',
                'availability_status' => 'confirmed',
                'default_backup_member_id' => $backupSachini->id,
            ]
        );

        $dinesh = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Dinesh Silva'],
            [
                'primary_discipline' => 'Head of Acoustic & FOH Mixing',
                'member_type' => 'crew',
                'experience_years' => 14,
                'credentials' => 'Live Sound & RF Coordination Specialist',
                'availability_status' => 'assigned',
            ]
        );

        $sean = ServiceRosterMember::firstOrCreate(
            ['vendor_id' => $vendor->id, 'name' => 'Sean De Mel'],
            [
                'primary_discipline' => 'Bilingual MC & Tenor Saxophone Soloist',
                'member_type' => 'artiste',
                'experience_years' => 10,
                'credentials' => 'Toastmasters International DTM',
                'availability_status' => 'available',
            ]
        );

        if (isset($createdPackages['traditional_kandyan'])) {
            $createdPackages['traditional_kandyan']->rosterMembers()->syncWithoutDetaching([$chinthaka->id, $niluka->id]);
        }
        if (isset($createdPackages['live_band_acoustic'])) {
            $createdPackages['live_band_acoustic']->rosterMembers()->syncWithoutDetaching([$niluka->id, $dinesh->id, $sean->id]);
        }

        // 3. Demo Event Assignment
        $kandyanPkg = $createdPackages['traditional_kandyan'] ?? null;
        if ($kandyanPkg) {
            $event = ServiceEventAssignment::firstOrCreate(
                ['vendor_id' => $vendor->id, 'booking_reference' => 'WS-SV-4101'],
                [
                    'vendor_package_id' => $kandyanPkg->id,
                    'event_name' => 'Heritance Nuwara Eliya Poruwa Ceremony',
                    'client_name' => 'Dilini & Shehan',
                    'venue' => 'Heritance Tea Factory, Nuwara Eliya',
                    'event_date' => now()->addDays(12)->toDateString(),
                    'start_time' => '08:30',
                    'end_time' => '12:30',
                    'status' => 'confirmed',
                    'booked_package_name' => $kandyanPkg->name,
                    'booked_package_price' => $kandyanPkg->price,
                    'booked_overtime_rate' => $kandyanPkg->overtime_rate ?? 0,
                    'overtime_hours' => 0,
                    'overtime_total' => 0,
                    'total_price' => $kandyanPkg->price,
                ]
            );

            ServiceEventPerformer::firstOrCreate(
                ['service_event_assignment_id' => $event->id, 'service_roster_member_id' => $chinthaka->id],
                ['backup_member_id' => $backupKavinda->id, 'assignment_role' => 'Lead Magul Bera Master', 'status' => 'confirmed']
            );
            ServiceEventPerformer::firstOrCreate(
                ['service_event_assignment_id' => $event->id, 'service_roster_member_id' => $niluka->id],
                ['backup_member_id' => $backupSachini->id, 'assignment_role' => 'Jayamangala Gatha Lead', 'status' => 'confirmed']
            );
        }

        // 4. Default Stage & Green Room Requirements
        ServiceTechnicalRequirement::firstOrCreate(
            ['vendor_id' => $vendor->id, 'vendor_package_id' => null, 'service_event_assignment_id' => null],
            [
                'title' => 'Standard Stage & Green Room Specifications',
                'stage_dimensions' => 'Minimum 16ft wide x 12ft depth, 1.5ft elevation with secure black skirting',
                'power_requirements' => '3x isolated 13A outlets (phase-isolated from kitchen/chillers)',
                'dressing_room_requirements' => 'Lockable private dressing space with full-length mirrors & wardrobe hanging rails',
                'green_room_facilities' => 'Air-conditioned private holding room with seating for ensemble members',
                'hospitality_requirements' => 'Bottled water (room temp & chilled), fresh Ceylon tea, and light refreshments',
                'venue_approval_status' => 'sent',
            ]
        );

        // 5. Default Audio Patch & RF Channels
        $channels = [
            [1, 'Geta Bera (Lead Acoustic)', 'Shure Beta 98A Clip', 'Wired XLR', 'Aux 1 Stereo IEM'],
            [2, 'Davul Drum (Low Frequency)', 'AKG D112 Dynamic', 'Wired XLR', 'Aux 1 Stereo IEM'],
            [3, 'Jayamangala Gatha Vocals', '4x Sennheiser EW-D Lapels', '520–560 MHz Band', 'Aux 2 Vocal Monitor'],
            [4, 'Bilingual MC & Saxophone', 'Shure GLX-D Handheld + Clip', '2.4 GHz Digital RF', 'Aux 3 Stage Wedge'],
        ];
        foreach ($channels as [$num, $src, $mic, $rf, $mon]) {
            ServiceAudioChannel::firstOrCreate(
                ['vendor_id' => $vendor->id, 'vendor_package_id' => null, 'service_event_assignment_id' => null, 'channel_number' => $num],
                ['instrument_source' => $src, 'microphone_requirement' => $mic, 'wireless_rf_details' => $rf, 'monitor_mix' => $mon]
            );
        }

        // 6. Default Poruwa & Nekath Schedule Cues
        $cues = [
            [1, 'T-15m', 'preparation', 'Costume & Conch Shell Priming', 'Artistes in line at Poruwa portal entrance; final mic & tuning check.'],
            [2, 'T-02m', 'processional', 'First Hakgediya Call & Drum Crescendo', 'Magul Bera drums ignite atmosphere prior to auspicious Nekath entry.'],
            [3, '00:00', 'poruwa_ceremony', 'Couple Ascends Auspicious Poruwa', 'Jayamangala Gatha vocalists perform blessing chants in unison.'],
        ];
        foreach ($cues as [$seq, $timing, $cat, $title, $instr]) {
            ServicePerformanceSchedule::firstOrCreate(
                ['vendor_id' => $vendor->id, 'vendor_package_id' => null, 'service_event_assignment_id' => null, 'cue_title' => $title],
                ['sequence_order' => $seq, 'timing_label' => $timing, 'cue_category' => $cat, 'instructions' => $instr]
            );
        }
    }
}
