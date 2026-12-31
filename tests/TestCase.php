<?php

namespace Tests;

use App\Models\VendorCategory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        VendorCategory::clearCache();
    }

    protected function tearDown(): void
    {
        VendorCategory::clearCache();

        parent::tearDown();
    }
}
