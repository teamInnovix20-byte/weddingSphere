<?php

namespace Tests\Feature;

use Tests\TestCase;

class AboutPageTest extends TestCase
{
    public function test_about_page_renders_with_expected_sections_and_matching_cta_links(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSee('Where Sacred Tradition Meets Modern');
        $response->assertSee('Harmonizing Milestone Joy with Artisan Prosperity');
        $response->assertSee('Guardians of Sacred Ceremonial Artistry');
        $response->assertSee('Absolute Financial Peace of Mind');
        $response->assertSee('Begin Your Wedding Journey Today');

        $response->assertSee('Explore Vendors');
        $response->assertSee('Start Planning as a Couple');
        $response->assertSee('Are you a Vendor? Join Collective');

        $response->assertSee(route('vendors.explore'));
        $response->assertSee(route('register'));
        $response->assertSee(route('vendor.register'));
        $response->assertSee(route('about'));
    }
}
