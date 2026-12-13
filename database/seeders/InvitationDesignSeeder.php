<?php

namespace Database\Seeders;

use App\Invitations\InvitationDesignService;
use App\Invitations\PresetRegistry;
use App\Models\Wedding;
use Illuminate\Database\Seeder;

class InvitationDesignSeeder extends Seeder
{
    /**
     * Give the demo couple a personalised, already-published invitation so
     * guest links render a finished design straight after seeding.
     */
    public function run(): void
    {
        $wedding = Wedding::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'couple@weddingsphere.lk'))
            ->first()
            ?? Wedding::query()->first();

        if (! $wedding) {
            $this->command?->warn('InvitationDesignSeeder skipped: no wedding found.');

            return;
        }

        if ($wedding->invitationDesigns()->published()->exists()) {
            $this->command?->info('InvitationDesignSeeder skipped: a published invitation already exists.');

            return;
        }

        $designs = app(InvitationDesignService::class);

        $schema = $designs->personalize(PresetRegistry::schema('kandyan'), $wedding);

        $designs->saveDraft($wedding, $schema, 'kandyan');
        $designs->publish($wedding);

        $this->command?->info('Seeded and published the demo couple\'s digital invitation.');
    }
}
