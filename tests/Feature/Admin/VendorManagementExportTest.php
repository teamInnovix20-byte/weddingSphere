<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPackage;
use App\Models\VendorReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VendorManagementExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_export_streams_vendor_only_csv_with_headers_metadata_account_scoped_rows_and_ordering(): void
    {
        $admin = $this->admin();

        $newer = User::factory()->unverified()->create([
            'role' => 'vendor',
            'name' => 'Newer Vendor',
            'email' => 'newer.vendor@example.lk',
            'phone' => '+94 77 111 2222',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-03-15 10:45:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $newer->getKey(),
            'business_name' => 'Newer Primary Gallery',
            'category' => 'decorations',
            'vendor_type' => 'portfolio',
            'verification_status' => 'pending',
            'created_at' => Carbon::parse('2026-03-15 10:50:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $newer->getKey(),
            'business_name' => 'Newer Approved Cinema',
            'category' => 'videography',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
            'created_at' => Carbon::parse('2026-03-15 10:55:00'),
        ]);

        $older = User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Older Vendor',
            'email' => 'older.vendor@example.lk',
            'phone' => null,
            'created_at' => Carbon::parse('2026-02-10 09:30:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $older->getKey(),
            'business_name' => 'Older Pending Studio',
            'category' => 'photography',
            'vendor_type' => 'service',
            'verification_status' => 'pending',
            'created_at' => Carbon::parse('2026-02-10 09:35:00'),
        ]);

        $bare = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Bare Active Vendor',
            'email' => 'bare.active@example.lk',
            'phone' => '+94 71 222 3333',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-01 08:00:00'),
        ]);

        User::factory()->create([
            'role' => 'couple',
            'name' => 'Excluded Couple',
            'email' => 'excluded.couple@example.lk',
            'created_at' => Carbon::parse('2026-04-01 10:00:00'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.vendors.export'))->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression(
            '/attachment; filename="?weddingsphere-vendors-20261222-100000\.csv"?/',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $rawCsv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $rawCsv);

        $rows = $this->parseCsv($rawCsv);

        $this->assertSame([
            'Vendor ID',
            'Vendor Name',
            'Email',
            'Business Name',
            'Category',
            'Subcategory',
            'Verification Status',
            'Account Status',
            'Registration Date',
        ], $rows[0]);
        $this->assertCount(4, $rows);
        $this->assertStringNotContainsString('excluded.couple@example.lk', $rawCsv);

        $this->assertSame([
            'Vendor #'.$newer->getKey(),
            'Newer Vendor',
            'newer.vendor@example.lk',
            'Newer Primary Gallery',
            'Decorations',
            'Portfolio-Based',
            'Verified',
            'Active',
            $newer->created_at->toIso8601String(),
        ], $rows[1]);

        $this->assertSame([
            'Vendor #'.$older->getKey(),
            'Older Vendor',
            'older.vendor@example.lk',
            'Older Pending Studio',
            'Photography',
            'Performance & Service',
            'Pending Verification',
            'Suspended',
            $older->created_at->toIso8601String(),
        ], $rows[2]);

        $this->assertSame([
            'Vendor #'.$bare->getKey(),
            'Bare Active Vendor',
            'bare.active@example.lk',
            '',
            '',
            '',
            'No Business Profile',
            'Active',
            $bare->created_at->toIso8601String(),
        ], $rows[3]);

        foreach (array_slice($rows, 1) as $row) {
            $this->assertCount(9, $row);
        }
    }

    public function test_export_respects_search_tabs_filters_and_dates_and_ignores_pagination(): void
    {
        $admin = $this->admin();

        $january = User::factory()->create([
            'role' => 'vendor',
            'name' => 'January Perera Vendor',
            'email' => 'january.vendor@example.lk',
            'phone' => '+94 77 123 4567',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $january->getKey(),
            'business_name' => 'January Bridal House',
            'category' => 'bridal-dressing',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
        ]);

        $june = User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'June Perera Vendor',
            'email' => 'june.vendor@example.lk',
            'phone' => '+94 71 000 0000',
            'created_at' => Carbon::parse('2026-06-20 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $june->getKey(),
            'business_name' => 'June Music Collective',
            'category' => 'music-bands',
            'vendor_type' => 'service',
            'verification_status' => 'pending',
        ]);

        $march = User::factory()->deactivated()->create([
            'role' => 'vendor',
            'name' => 'March Vendor',
            'email' => 'march.vendor@example.lk',
            'created_at' => Carbon::parse('2026-03-05 10:00:00'),
        ]);

        $mixed = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Mixed Listing Vendor',
            'email' => 'mixed.vendor@example.lk',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-05-05 10:00:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $mixed->getKey(),
            'business_name' => 'Mixed Primary Rental',
            'category' => 'tent-rental',
            'vendor_type' => 'rental',
            'verification_status' => 'pending',
            'created_at' => Carbon::parse('2026-05-05 10:05:00'),
        ]);
        Vendor::factory()->create([
            'user_id' => $mixed->getKey(),
            'business_name' => 'Mixed Approved Studio',
            'category' => 'photography',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
            'created_at' => Carbon::parse('2026-05-05 10:10:00'),
        ]);

        User::factory()->create([
            'role' => 'couple',
            'name' => 'January Perera Couple',
            'email' => 'january.couple@example.lk',
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);

        $allVendorEmails = [
            $january->email,
            $june->email,
            $march->email,
            $mixed->email,
        ];

        $cases = [
            [['q' => 'perera'], [$january->email, $june->email]],
            [['q' => 'bridal'], [$january->email]],
            [['q' => '123 4567'], [$january->email]],
            [['q' => 'Vendor #'.$march->getKey()], [$march->email]],
            [['q' => 'mixed approved'], [$mixed->email]],
            [['status' => 'suspended'], [$june->email]],
            [['status' => 'active'], [$january->email, $mixed->email]],
            [['category' => 'music-bands'], [$june->email]],
            [['category' => 'tent-rental'], [$mixed->email]],
            [['subcategory' => 'rental'], [$mixed->email]],
            [['subcategory' => 'service'], [$june->email]],
            [['verification' => 'approved'], [$january->email, $mixed->email]],
            [['verification' => 'pending'], [$june->email]],
            [['verification' => 'none'], [$march->email]],
            [['from' => '2026-02-01', 'to' => '2026-04-30'], [$march->email]],
            [['q' => 'perera', 'status' => 'active'], [$january->email]],
            [['verification' => 'approved', 'subcategory' => 'portfolio'], [$january->email, $mixed->email]],
            [['page' => 2], $allVendorEmails],
            [['status' => 'invalid', 'category' => 'not-a-category', 'subcategory' => 'invalid', 'verification' => 'invalid', 'from' => 'bad-date'], $allVendorEmails],
        ];

        foreach ($cases as [$query, $expectedEmails]) {
            $rows = $this->parseCsv(
                $this->actingAs($admin)->get(route('admin.vendors.export', $query))
                    ->assertOk()
                    ->streamedContent(),
            );

            $this->assertCount(9, $rows[0]);
            $this->assertEqualsCanonicalizing(
                $expectedEmails,
                collect(array_slice($rows, 1))->pluck(2)->all(),
                'Unexpected export rows for filters: '.json_encode($query),
            );
        }

        $emptyRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.vendors.export', ['q' => 'no-such-vendor']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertCount(1, $emptyRows);
        $this->assertCount(9, $emptyRows[0]);
    }

    public function test_export_neutralises_formulas_and_excludes_sensitive_vendor_and_customer_data(): void
    {
        $admin = $this->admin();
        $couple = User::factory()->create(['role' => 'couple', 'name' => 'Private Inquiry Couple']);

        $formula = User::factory()->create([
            'role' => 'vendor',
            'name' => '=HYPERLINK("http://evil.example","click")',
            'email' => 'formula.vendor@example.lk',
            'phone' => '@SUM(1+1)',
            'password' => bcrypt('KNOWN_SECRET_PASSWORD_123'),
            'remember_token' => 'REMEMBER_TOKEN_VENDOR_SECRET',
            'profile_photo_path' => 'profile-photos/private-vendor.jpg',
            'notification_preferences' => ['channels' => ['secret-vendor-preference']],
            'security_settings' => ['two_factor_secret' => 'VENDOR_TWO_FACTOR_SECRET'],
        ]);

        $formulaListing = Vendor::factory()->create([
            'user_id' => $formula->getKey(),
            'business_name' => '@SUM(1+1)',
            'category' => 'photography',
            'vendor_type' => 'portfolio',
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'verification_doc_path' => 'vendor-documents/PRIVATE_VERIFICATION_DOCUMENT.pdf',
            'business_registration_no' => 'BR-PRIVATE-123',
            'contact_email' => 'private.contact@example.lk',
            'description' => 'PRIVATE_BUSINESS_DESCRIPTION_123',
        ]);

        VendorInquiry::create([
            'reference_code' => 'WS-INQ-EXPORT-0001',
            'vendor_id' => $formulaListing->getKey(),
            'user_id' => $couple->getKey(),
            'couple_name' => 'PRIVATE_COUPLE_NAME',
            'email' => 'private.inquiry.email@example.lk',
            'phone' => '+94 70 123 4567',
            'wedding_date' => '2027-03-01',
            'package_tier' => 'gold',
            'package_name' => 'PRIVATE_PACKAGE_NAME',
            'package_price' => 987654,
            'deposit_amount' => 50000,
            'message' => 'PRIVATE_INQUIRY_MESSAGE_123',
            'status' => 'new',
        ]);

        VendorReview::create([
            'vendor_id' => $formulaListing->getKey(),
            'user_id' => $couple->getKey(),
            'couple_name' => 'PRIVATE_REVIEWER_NAME',
            'title' => 'PRIVATE_REVIEW_TITLE',
            'body' => 'PRIVATE_REVIEW_BODY_123',
            'rating' => 5,
            'is_verified' => true,
        ]);

        VendorPackage::create([
            'vendor_id' => $formulaListing->getKey(),
            'name' => 'PRIVATE_VENDOR_PACKAGE_NAME',
            'price' => 150000,
            'short_summary' => 'PRIVATE_VENDOR_PACKAGE_SUMMARY',
            'pricing_unit' => 'per_event',
            'advance_amount' => 25000,
            'deliverables' => ['PRIVATE_DELIVERABLE'],
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $ordinary = User::factory()->create([
            'role' => 'vendor',
            'name' => 'Ordinary Vendor',
            'email' => 'ordinary.vendor@example.lk',
            'phone' => '+94 77 000 1111',
        ]);
        Vendor::factory()->create([
            'user_id' => $ordinary->getKey(),
            'business_name' => 'Ordinary Business',
            'category' => 'catering',
            'vendor_type' => 'service',
            'verification_status' => 'pending',
        ]);

        $rawCsv = $this->actingAs($admin)->get(route('admin.vendors.export'))->assertOk()->streamedContent();
        $rows = $this->parseCsv($rawCsv);
        $byEmail = collect(array_slice($rows, 1))->keyBy(fn (array $row): string => $row[2]);

        $this->assertCount(3, $rows);

        $this->assertSame('Vendor #'.$formula->getKey(), $byEmail[$formula->email][0]);
        $this->assertSame('\'=HYPERLINK("http://evil.example","click")', $byEmail[$formula->email][1]);
        $this->assertSame("'@SUM(1+1)", $byEmail[$formula->email][3]);
        $this->assertSame('Photography', $byEmail[$formula->email][4]);
        $this->assertSame('Portfolio-Based', $byEmail[$formula->email][5]);
        $this->assertSame('Verified', $byEmail[$formula->email][6]);
        $this->assertSame('Active', $byEmail[$formula->email][7]);

        $this->assertSame('Ordinary Vendor', $byEmail[$ordinary->email][1]);
        $this->assertSame('Ordinary Business', $byEmail[$ordinary->email][3]);
        $this->assertSame('Catering', $byEmail[$ordinary->email][4]);
        $this->assertSame('Performance & Service', $byEmail[$ordinary->email][5]);
        $this->assertSame('Pending Verification', $byEmail[$ordinary->email][6]);
        $this->assertSame('Active', $byEmail[$ordinary->email][7]);

        foreach ([
            'KNOWN_SECRET_PASSWORD_123',
            (string) $formula->password,
            'REMEMBER_TOKEN_VENDOR_SECRET',
            'profile-photos/private-vendor.jpg',
            'secret-vendor-preference',
            'VENDOR_TWO_FACTOR_SECRET',
            'vendor-documents/',
            'PRIVATE_VERIFICATION_DOCUMENT.pdf',
            'BR-PRIVATE-123',
            'private.contact@example.lk',
            'PRIVATE_BUSINESS_DESCRIPTION_123',
            'PRIVATE_COUPLE_NAME',
            'private.inquiry.email@example.lk',
            '+94 70 123 4567',
            'PRIVATE_PACKAGE_NAME',
            'PRIVATE_INQUIRY_MESSAGE_123',
            'PRIVATE_REVIEWER_NAME',
            'PRIVATE_REVIEW_TITLE',
            'PRIVATE_REVIEW_BODY_123',
            'PRIVATE_VENDOR_PACKAGE_NAME',
            'PRIVATE_VENDOR_PACKAGE_SUMMARY',
            'PRIVATE_DELIVERABLE',
            '+94 77 000 1111',
            'Password',
            'Remember Token',
            'Security Settings',
            'Notification Preferences',
            'Verification Document',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawCsv);
        }
    }

    private function admin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Vendor Export Admin',
            'email' => 'vendor.export.admin@example.lk',
            'phone' => '+94 11 000 0000',
            'role' => 'admin',
        ], $overrides));
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
            $rows[] = array_map(fn (?string $value): string => (string) $value, $row);
        }

        fclose($stream);

        return $rows;
    }
}
