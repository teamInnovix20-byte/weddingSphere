<?php

namespace Database\Seeders;

use App\Models\BillingPlan;
use Illuminate\Database\Seeder;

class BillingPlanSeeder extends Seeder
{
    public function run(): void
    {
        BillingPlan::query()->updateOrCreate(
            ['slug' => 'premier-couple-suite'],
            [
                'name' => 'Premier Couple Suite',
                'amount' => '45000.00',
                'currency' => 'LKR',
                'interval' => 'event',
                'features' => [
                    'Unlimited digital invitations',
                    'Guest list & RSVP tracking',
                    'Seating table planner',
                    'Account security & 2FA protection',
                    'Local invoice & VAT records',
                ],
                'is_active' => true,
            ],
        );
    }
}
