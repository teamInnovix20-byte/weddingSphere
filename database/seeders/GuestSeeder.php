<?php

namespace Database\Seeders;

use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\GuestTable;
use App\Models\Wedding;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class GuestSeeder extends Seeder
{
    /**
     * Seed the demo couple's guest list, seating plan and invitation telemetry.
     */
    public function run(): void
    {
        $wedding = Wedding::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'couple@weddingsphere.lk'))
            ->first()
            ?? Wedding::query()->first();

        if (! $wedding) {
            $this->command?->warn('GuestSeeder skipped: no wedding found.');

            return;
        }

        if ($wedding->guestParties()->exists()) {
            $this->command?->info('GuestSeeder skipped: guest data already exists.');

            return;
        }

        fake()->seed(20261213);

        $tables = $this->seedTables($wedding);

        $this->seedSampleHouseholds($wedding, $tables);

        $this->seedGeneratedHouseholds($wedding, $tables);

        $this->command?->info(sprintf(
            'Seeded %d households, %d guests and %d tables.',
            $wedding->guestParties()->count(),
            $wedding->guests()->count(),
            $wedding->guestTables()->count(),
        ));
    }

    /**
     * Venue floor plan.
     *
     * @return Collection<int, GuestTable>
     */
    private function seedTables(Wedding $wedding): Collection
    {
        $blueprint = [
            [1, 'Presidential', 10, 'Grand Heritage Pavilion', 'Poruwa sightline'],
            [2, 'Elders & Dignitaries', 10, 'Grand Heritage Pavilion', 'Poruwa sightline'],
            [3, 'Family Matriarchs', 10, 'Grand Heritage Pavilion', 'Poruwa sightline'],
            [4, 'Tea Planters & Kin', 10, 'Central Ballroom', null],
            [5, 'Kandyan Kin', 10, 'Central Ballroom', null],
            [6, 'Colombo Friends', 10, 'Central Ballroom', null],
            [7, 'Bridal Party', 10, 'Grand Heritage Pavilion', 'Poruwa sightline'],
            [8, 'Traditional Artisans', 8, 'Garden Pavilion', null],
            [9, 'Nuwara Eliya Residents', 10, 'Terrace Overlook', null],
            [10, 'Overseas Guests A', 10, 'Terrace Overlook', null],
            [11, 'Overseas Guests B', 10, 'Terrace Overlook', null],
            [12, 'Corporate Associates', 10, 'Central Ballroom', null],
            [13, 'University Friends', 10, 'Central Ballroom', null],
            [14, 'Neighbours', 10, 'Main Lawn', null],
            [15, 'Nuwara Eliya Club', 10, 'Terrace Overlook', null],
            [16, 'Cousins', 10, 'Grand Heritage Pavilion', null],
            [17, 'Godparents', 8, 'Grand Heritage Pavilion', null],
            [18, 'Groom’s Colleagues', 10, 'Central Ballroom', null],
            [19, 'Bride’s Colleagues', 10, 'Central Ballroom', null],
            [20, 'Wedding Vendors', 8, 'Garden Pavilion', null],
            [21, 'Highland Estate', 10, 'Terrace Overlook', null],
            [22, 'Extended Family', 10, 'Grand Heritage Pavilion', null],
            [23, 'Media & Press', 6, 'Garden Pavilion', null],
            [24, 'Children’s Table', 10, 'Main Lawn', null],
            [25, 'Late Arrivals', 10, 'Main Lawn', null],
            [26, 'Reserve', 10, 'Main Lawn', null],
        ];

        return collect($blueprint)->map(function (array $row) use ($wedding) {
            [$number, $name, $capacity, $zone, $note] = $row;

            return GuestTable::updateOrCreate(
                ['wedding_id' => $wedding->id, 'number' => $number],
                [
                    'name' => $name,
                    'capacity' => $capacity,
                    'zone' => $zone,
                    'sightline_note' => $note,
                    'sort_order' => $number,
                ],
            );
        })->keyBy('number');
    }

    /**
     * The six households featured in the dashboard mock-ups.
     *
     * @param  Collection<int, GuestTable>  $tables
     */
    private function seedSampleHouseholds(Wedding $wedding, Collection $tables): void
    {
        $households = [
            [
                'display_name' => 'The Ratnayake Household',
                'side' => 'bride',
                'is_vip' => true,
                'ceremonies' => 'both',
                'primary_email' => 'ratnayake.justice@appellate.lk',
                'primary_phone' => '+94 77 112 4400',
                'mailing_address' => '08 Queens Avenue, Colombo 07',
                'dispatch_status' => 'opened',
                'opened_count' => 4,
                'sent_at' => now()->subDays(9),
                'delivered_at' => now()->subDays(9)->addMinute(),
                'last_opened_at' => now()->subDays(2),
                'table' => 1,
                'guests' => [
                    ['name' => 'Hon. Justice Mohan Ratnayake', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => ['diabetic'], 'is_primary_contact' => true],
                    ['name' => 'Mrs. Swarna Ratnayake', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => null],
                    ['name' => 'Nimali Ratnayake', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
                    ['name' => 'Ruwan Ratnayake', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
                    ['name' => 'Anushka Ratnayake', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'declined'],
                    ['name' => 'Dilani Ratnayake', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
                    ['name' => 'Kavindu Ratnayake', 'role' => 'child', 'age_group' => 'child', 'rsvp_status' => 'declined', 'dietary_requirements' => ['child_meal']],
                ],
            ],
            [
                'display_name' => 'Dr. Wickramasinghe Family',
                'side' => 'groom',
                'is_vip' => false,
                'ceremonies' => 'both',
                'primary_email' => 'sanjeewa.wickramasinghe@kandycare.lk',
                'primary_phone' => '+94 77 241 8902',
                'mailing_address' => '12 Sangaraja Mawatha, Kandy',
                'dispatch_status' => 'opened',
                'opened_count' => 2,
                'sent_at' => now()->subDays(8),
                'delivered_at' => now()->subDays(8)->addMinute(),
                'last_opened_at' => now()->subDays(3),
                'table' => 4,
                'guests' => [
                    ['name' => 'Dr. Sanjeewa Wickramasinghe', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => ['jain'], 'is_primary_contact' => true],
                    ['name' => 'Dr. Priyanthi Wickramasinghe', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => ['jain', 'child_meal']],
                    ['name' => 'Kaveen Wickramasinghe', 'role' => 'child', 'age_group' => 'child', 'rsvp_status' => 'attending', 'dietary_requirements' => ['child_meal']],
                ],
            ],
            [
                'display_name' => 'Perera Corporate Residence',
                'side' => 'bride',
                'is_vip' => false,
                'ceremonies' => 'gala',
                'primary_email' => 'roshan.perera@ceylonpetro.aero',
                'primary_phone' => '+94 77 330 1188',
                'mailing_address' => '44 Galle Road, Colombo 03',
                'dispatch_status' => 'delivered',
                'opened_count' => 0,
                'sent_at' => now()->subDays(5),
                'delivered_at' => now()->subDays(5)->addMinute(),
                'last_opened_at' => null,
                'table' => null,
                'guests' => [
                    ['name' => 'Roshan Perera', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'pending', 'dietary_requirements' => ['standard_non_veg'], 'is_primary_contact' => true],
                    ['name' => 'Niluka Perera', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
                    ['name' => 'Tharindu Perera', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'pending'],
                    ['name' => 'Senuli Perera', 'role' => 'child', 'age_group' => 'child', 'rsvp_status' => 'pending', 'dietary_requirements' => ['child_meal']],
                ],
            ],
            [
                'display_name' => 'Jayawardena (Melbourne)',
                'side' => 'groom',
                'is_vip' => false,
                'ceremonies' => 'both',
                'primary_email' => 'senaka.jayawardena@bigpond.com',
                'primary_phone' => '+61 4 1234 5678',
                'mailing_address' => '7 St Kilda Road, Melbourne VIC 3004',
                'dispatch_status' => 'opened',
                'opened_count' => 1,
                'sent_at' => now()->subDays(7),
                'delivered_at' => now()->subDays(7)->addMinute(),
                'last_opened_at' => now()->subDays(6),
                'table' => null,
                'guests' => [
                    ['name' => 'Senaka Jayawardena', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'declined', 'is_primary_contact' => true],
                    ['name' => 'Anoma Jayawardena', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'declined'],
                ],
            ],
            [
                'display_name' => 'Fernando Residence',
                'side' => 'bride',
                'is_vip' => false,
                'ceremonies' => 'gala',
                'primary_email' => 'natasha.f@outlook.com.invalid',
                'primary_phone' => null,
                'mailing_address' => '21 Lake Drive, Colombo 05',
                'dispatch_status' => 'bounced',
                'opened_count' => 0,
                'sent_at' => now()->subDays(3),
                'delivered_at' => null,
                'last_opened_at' => null,
                'bounce_type' => 'hard',
                'bounce_reason' => 'Bad domain MX record (outlook.com.invalid)',
                'table' => null,
                'guests' => [
                    ['name' => 'Natasha Fernando', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'pending', 'is_primary_contact' => true],
                    ['name' => 'Guest of Natasha Fernando', 'role' => 'plus_one', 'age_group' => 'adult', 'rsvp_status' => 'pending', 'is_plus_one' => true],
                ],
            ],
            [
                'display_name' => 'De Silva Heritage Estate',
                'side' => 'bride',
                'is_vip' => true,
                'ceremonies' => 'poruwa',
                'primary_email' => 'k.desilva@heritageholding.com',
                'primary_phone' => '+94 77 908 7766',
                'mailing_address' => 'Heritage Estate, Kandapola Road, Nuwara Eliya',
                'dispatch_status' => 'opened',
                'opened_count' => 3,
                'sent_at' => now()->subDays(10),
                'delivered_at' => now()->subDays(10)->addMinute(),
                'last_opened_at' => now()->subDays(1),
                'table' => 2,
                'guests' => [
                    ['name' => 'Deshamanya Kenneth De Silva', 'role' => 'primary', 'age_group' => 'adult', 'rsvp_status' => 'attending', 'dietary_requirements' => ['standard_non_veg'], 'is_primary_contact' => true],
                    ['name' => 'Charmaine De Silva', 'role' => 'companion', 'age_group' => 'adult', 'rsvp_status' => 'attending'],
                ],
            ],
        ];

        foreach ($households as $household) {
            $guests = $household['guests'];
            $tableNumber = $household['table'];
            unset($household['guests'], $household['table']);

            $party = $wedding->guestParties()->create(array_merge($household, [
                'invitation_token' => Str::random(40),
            ]));

            $this->createMembers($party, $guests, $tables->get($tableNumber));
        }
    }

    /**
     * Fill the guest list up to the demo's 140 invitations / ~280 guests.
     *
     * @param  Collection<int, GuestTable>  $tables
     */
    private function seedGeneratedHouseholds(Wedding $wedding, Collection $tables): void
    {
        $usedSeats = $tables->mapWithKeys(fn (GuestTable $table) => [$table->id => $table->guests()->count()])->all();
        $tableList = $tables->values();

        $remainingParties = 140 - $wedding->guestParties()->count();

        for ($i = 0; $i < $remainingParties; $i++) {
            $side = fake()->randomElement(['bride', 'groom']);
            $dispatch = fake()->randomElement(['draft', 'sent', 'delivered', 'delivered', 'opened', 'opened', 'bounced']);
            $partySize = fake()->numberBetween(1, 3);

            $sentAt = $dispatch === 'draft' ? null : now()->subDays(fake()->numberBetween(1, 21));

            $party = $wedding->guestParties()->create([
                'display_name' => fake()->unique()->lastName().' Household',
                'side' => $side,
                'is_vip' => fake()->boolean(12),
                'ceremonies' => fake()->randomElement(['both', 'both', 'both', 'poruwa', 'gala']),
                'invitation_token' => Str::random(40),
                'primary_email' => fake()->safeEmail(),
                'primary_phone' => '+94 7'.fake()->numberBetween(1, 8).' '.fake()->numerify('### ####'),
                'mailing_address' => fake()->city().', Sri Lanka',
                'plus_one_allowed' => fake()->boolean(35),
                'invitation_channel' => fake()->randomElement(['email', 'email', 'email', 'whatsapp']),
                'dispatch_status' => $dispatch,
                'sent_at' => $sentAt,
                'delivered_at' => in_array($dispatch, ['delivered', 'opened', 'bounced'], true)
                    ? $sentAt?->copy()->addMinute()
                    : null,
                'opened_count' => in_array($dispatch, ['opened'], true) ? fake()->numberBetween(1, 5) : 0,
                'last_opened_at' => in_array($dispatch, ['opened'], true) ? now()->subDays(fake()->numberBetween(0, 7)) : null,
                'bounce_type' => $dispatch === 'bounced' ? fake()->randomElement(['hard', 'soft']) : null,
                'bounce_reason' => $dispatch === 'bounced' ? fake()->randomElement([
                    '550 Hard bounce: mailbox unavailable',
                    '451 Greylisting active at recipient gateway',
                ]) : null,
                'rsvp_deadline' => now()->addWeeks(3)->toDateString(),
            ]);

            $members = [];

            for ($m = 0; $m < $partySize; $m++) {
                $dietary = [];

                if (fake()->boolean(35)) {
                    $dietary[] = fake()->randomElement(array_keys(Guest::DIETARY_OPTIONS));
                }

                if (fake()->boolean(10)) {
                    $dietary[] = fake()->randomElement(array_keys(Guest::DIETARY_OPTIONS));
                }

                $members[] = [
                    'name' => $m === 0
                        ? fake()->firstName().' '.Str::before($party->display_name, ' Household')
                        : fake()->name(),
                    'role' => $m === 0 ? 'primary' : 'companion',
                    'age_group' => fake()->boolean(15) ? 'child' : 'adult',
                    'is_primary_contact' => $m === 0,
                    'is_plus_one' => $m > 0 && $party->plus_one_allowed && fake()->boolean(20),
                    'rsvp_status' => fake()->randomElement(['attending', 'attending', 'attending', 'pending', 'declined']),
                    'dietary_requirements' => array_values(array_unique($dietary)) ?: null,
                ];
            }

            $table = null;

            foreach ($tableList as $candidate) {
                $used = $usedSeats[$candidate->id] ?? 0;

                if ($used + $partySize <= $candidate->capacity && fake()->boolean(55)) {
                    $table = $candidate;
                    $usedSeats[$candidate->id] = $used + $partySize;

                    break;
                }
            }

            $this->createMembers($party, $members, $table);
        }
    }

    /**
     * Persist the members of a household.
     *
     * @param  array<int, array<string, mixed>>  $members
     */
    private function createMembers(GuestParty $party, array $members, ?GuestTable $table): void
    {
        foreach (array_values($members) as $index => $member) {
            $party->guests()->create(array_merge([
                'wedding_id' => $party->wedding_id,
                'guest_table_id' => $table?->id,
                'role' => 'primary',
                'age_group' => 'adult',
                'is_primary_contact' => $index === 0,
                'is_plus_one' => false,
                'rsvp_status' => 'pending',
                'responded_at' => in_array($member['rsvp_status'] ?? 'pending', ['attending', 'declined'], true)
                    ? now()->subDays(rand(1, 5))
                    : null,
                'dietary_requirements' => null,
                'dietary_notes' => null,
                'accessibility_needs' => null,
                'transport_preference' => null,
                'wishes' => null,
                'sort_order' => $index,
            ], $member));
        }
    }
}
