<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExploreVendorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_explore_vendors_page_renders_curated_directory(): void
    {
        $response = $this->get(route('vendors.explore'));

        $response->assertOk();
        $response->assertSee('Find Wedding Vendors');
        $response->assertSee('Browse by Category');
        $response->assertSee('Show all 22 categories');
        $response->assertSee('Golden Moments Photography & Films');
        $response->assertSee('Compare Vendors Side-by-Side');
    }

    public function test_explore_vendors_page_accepts_query_filters(): void
    {
        $response = $this->get(route('vendors.explore', [
            'q' => 'Kandyan',
            'location' => 'kandy',
            'date' => '2027-02-14',
        ]));

        $response->assertOk();
        $response->assertSee('value="Kandyan"', false);
        $response->assertSee('value="2027-02-14"', false);
    }
}
