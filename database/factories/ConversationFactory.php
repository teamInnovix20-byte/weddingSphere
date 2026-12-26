<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'couple_id' => User::factory()->state(['role' => 'couple']),
            'vendor_id' => Vendor::factory()->state([
                'verification_status' => 'approved',
                'activation_status' => 'active',
            ]),
            'couple_last_read_message_id' => null,
            'vendor_last_read_message_id' => null,
            'last_message_at' => null,
        ];
    }
}
