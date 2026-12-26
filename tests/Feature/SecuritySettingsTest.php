<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecuritySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_page_renders_password_reveal_eye_toggles(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->get(route('settings.show', 'security'))
            ->assertOk()
            ->assertSee('data-reveal="pw_current"', false)
            ->assertSee('data-reveal="pw_new"', false)
            ->assertSee('data-reveal="pw_confirm"', false)
            ->assertSee('st-eye-show')
            ->assertSee('st-eye-hide');
    }
}
