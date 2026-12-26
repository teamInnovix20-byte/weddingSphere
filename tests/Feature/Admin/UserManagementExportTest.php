<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class UserManagementExportTest extends TestCase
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

    public function test_export_button_is_rendered_with_current_filters_and_no_unrequested_actions(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Export Users')
            ->assertSee('href="'.e(route('admin.users.export')).'"', false)
            ->assertDontSee('Invite Administrator')
            ->assertDontSee('Add New User')
            ->assertDontSee('Manual Provisioning');

        $expectedHref = route('admin.users.export', [
            'q' => 'Anne',
            'type' => 'couple',
            'status' => 'active',
            'from' => '2026-01-01',
            'to' => '2026-12-31',
        ]);

        $this->actingAs($admin)->get(route('admin.users', [
            'q' => 'Anne',
            'type' => 'couple',
            'status' => 'active',
            'from' => '2026-01-01',
            'to' => '2026-12-31',
        ]))
            ->assertOk()
            ->assertSee('Export Users')
            ->assertSee('href="'.e($expectedHref).'"', false);
    }

    public function test_export_includes_all_account_types_with_headers_and_download_metadata(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin One',
            'email' => 'admin.one@example.lk',
            'phone' => '+94 11 000 0001',
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-05 08:00:00'),
        ]);

        $couple = User::factory()->unverified()->suspended()->create([
            'name' => 'Anne & John',
            'email' => 'anne@example.lk',
            'phone' => '+94 77 111 2222',
            'role' => 'couple',
            'created_at' => Carbon::parse('2026-02-10 09:30:00'),
        ]);

        $vendor = User::factory()->deactivated()->create([
            'name' => 'Vendor Three',
            'email' => 'vendor@example.lk',
            'phone' => null,
            'role' => 'vendor',
            'created_at' => Carbon::parse('2026-03-15 10:45:00'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users.export'))->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression(
            '/attachment; filename="?weddingsphere-users-20261222-100000\.csv"?/',
            (string) $response->headers->get('Content-Disposition'),
        );
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $rawCsv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $rawCsv);

        $rows = $this->parseCsv($rawCsv);

        $this->assertSame([
            'Name',
            'Email',
            'Phone',
            'Account Type',
            'Account Status',
            'Email Verification Status',
            'Registration Date',
        ], $rows[0]);
        $this->assertCount(4, $rows);

        $this->assertSame([
            $vendor->name,
            $vendor->email,
            '',
            'Vendor',
            'Deactivated',
            'Verified',
            $vendor->created_at->toIso8601String(),
        ], $rows[1]);

        $this->assertSame([
            $couple->name,
            $couple->email,
            "'".$couple->phone,
            'Couple',
            'Suspended',
            'Unverified',
            $couple->created_at->toIso8601String(),
        ], $rows[2]);

        $this->assertSame([
            $admin->name,
            $admin->email,
            "'".$admin->phone,
            'Admin',
            'Active',
            'Verified',
            $admin->created_at->toIso8601String(),
        ], $rows[3]);
    }

    public function test_export_includes_every_matching_user_across_pagination(): void
    {
        $admin = $this->admin();
        $createdAt = Carbon::parse('2026-03-10 12:00:00');

        for ($i = 1; $i <= 18; $i++) {
            User::factory()->create([
                'name' => sprintf('Paginated User %02d', $i),
                'email' => sprintf('paginated%02d@example.lk', $i),
                'role' => 'couple',
                'created_at' => $createdAt,
            ]);
        }

        $directory = $this->actingAs($admin)->get(route('admin.users'))->assertOk()->viewData('users');
        $this->assertSame(19, $directory->total());
        $this->assertCount(15, $directory->items());

        foreach ([[], ['page' => 2]] as $pagination) {
            $rows = $this->parseCsv(
                $this->actingAs($admin)->get(route('admin.users.export', $pagination))
                    ->assertOk()
                    ->streamedContent(),
            );

            $this->assertCount(20, $rows);
            $this->assertSame(
                collect(array_merge(
                    [$admin->name],
                    array_map(fn (int $i): string => sprintf('Paginated User %02d', $i), range(1, 18)),
                ))->sort()->values()->all(),
                collect(array_slice($rows, 1))->pluck(0)->sort()->values()->all(),
            );
        }
    }

    public function test_export_respects_search_filters(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create([
            'name' => 'Nimali Perera',
            'email' => 'nimali.perera@example.lk',
            'phone' => '+94 77 123 4567',
        ]);
        User::factory()->create([
            'name' => 'Other Person',
            'email' => 'other@example.lk',
            'phone' => '+94 71 000 0000',
        ]);

        foreach (['nimali', 'NIMALI.PERERA@EXAMPLE.LK', '123 4567', '  nimali  '] as $term) {
            $rows = $this->parseCsv(
                $this->actingAs($admin)->get(route('admin.users.export', ['q' => $term]))
                    ->assertOk()
                    ->streamedContent(),
            );

            $this->assertCount(2, $rows);
            $this->assertSame($target->email, $rows[1][1]);
        }
    }

    public function test_export_respects_account_type_and_status_filters(): void
    {
        $activeCouple = User::factory()->create([
            'name' => 'Active Couple',
            'role' => 'couple',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);
        $suspendedCouple = User::factory()->suspended()->create([
            'name' => 'Suspended Couple',
            'role' => 'couple',
        ]);
        $suspendedVendor = User::factory()->suspended()->create([
            'name' => 'Suspended Vendor',
            'role' => 'vendor',
        ]);
        $admin = User::factory()->create([
            'name' => 'Active Admin',
            'role' => 'admin',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
        ]);

        $vendorRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['type' => 'vendor']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertSame([$suspendedVendor->email], collect(array_slice($vendorRows, 1))->pluck(1)->all());

        $suspendedRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['status' => 'suspended']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertEqualsCanonicalizing(
            [$suspendedCouple->email, $suspendedVendor->email],
            collect(array_slice($suspendedRows, 1))->pluck(1)->all(),
        );

        $combinedRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['type' => 'couple', 'status' => 'suspended']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertSame(
            [$suspendedCouple->email],
            collect(array_slice($combinedRows, 1))->pluck(1)->all(),
        );
        $this->assertNotSame($activeCouple->email, $combinedRows[1][1]);
    }

    public function test_export_respects_registration_date_filters_and_aliases(): void
    {
        $admin = $this->admin(['created_at' => Carbon::parse('2026-12-22 10:00:00')]);
        $januaryEarly = User::factory()->create([
            'name' => 'January Early',
            'created_at' => Carbon::parse('2026-01-10 10:00:00'),
        ]);
        $januaryLate = User::factory()->create([
            'name' => 'January Late',
            'created_at' => Carbon::parse('2026-01-31 23:30:00'),
        ]);
        $february = User::factory()->create([
            'name' => 'February User',
            'created_at' => Carbon::parse('2026-02-01 00:00:00'),
        ]);
        $june = User::factory()->create([
            'name' => 'June User',
            'created_at' => Carbon::parse('2026-06-15 10:00:00'),
        ]);

        $januaryRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', [
                'from' => '2026-01-01',
                'to' => '2026-01-31',
            ]))->assertOk()->streamedContent(),
        );
        $this->assertEqualsCanonicalizing(
            [$januaryEarly->email, $januaryLate->email],
            collect(array_slice($januaryRows, 1))->pluck(1)->all(),
        );

        $aliasRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', [
                'date_from' => '2026-06-30',
                'date_to' => '2026-06-01',
            ]))->assertOk()->streamedContent(),
        );
        $this->assertSame([$june->email], collect(array_slice($aliasRows, 1))->pluck(1)->all());
        $this->assertStringNotContainsString($february->email, implode("\n", array_merge(...$januaryRows)));
    }

    public function test_export_normalises_invalid_filters_safely(): void
    {
        $admin = $this->admin();
        $couple = User::factory()->create(['name' => 'Valid Couple', 'role' => 'couple']);
        User::factory()->create(['name' => 'Other Vendor', 'role' => 'vendor']);

        $rows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', [
                'q' => ['ignored'],
                'type' => 'not-a-role',
                'status' => 'not-a-status',
                'from' => 'not-a-date',
                'to' => '2026-99-99',
            ]))->assertOk()->streamedContent(),
        );

        $this->assertCount(4, $rows);

        $aliasRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['role' => 'couple']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertSame([$couple->email], collect(array_slice($aliasRows, 1))->pluck(1)->all());
    }

    public function test_export_neutralises_spreadsheet_formula_injection(): void
    {
        $admin = $this->admin();
        $formula = User::factory()->create([
            'name' => '=HYPERLINK("http://evil.example","click")',
            'email' => 'formula@example.lk',
            'phone' => '@SUM(1+1)',
        ]);
        $whitespaceFormula = User::factory()->create([
            'name' => '   -2+3+cmd',
            'email' => '+danger@example.lk',
            'phone' => "\t=1+1",
        ]);
        $controlFormula = User::factory()->create([
            'name' => "\x0C=1+1",
            'email' => 'unicode@example.lk',
            'phone' => "\u{00A0}=1+1",
        ]);
        $ordinary = User::factory()->create([
            'name' => 'Ordinary Plain Text',
            'email' => 'ordinary@example.lk',
            'phone' => '+94 77 000 0000',
        ]);

        $rows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent(),
        );
        $byEmail = collect(array_slice($rows, 1))->keyBy(fn (array $row): string => ltrim($row[1], "'"));

        $this->assertSame('\'=HYPERLINK("http://evil.example","click")', $byEmail[$formula->email][0]);
        $this->assertSame("'@SUM(1+1)", $byEmail[$formula->email][2]);
        $this->assertSame("'   -2+3+cmd", $byEmail[$whitespaceFormula->email][0]);
        $this->assertSame("'+danger@example.lk", $byEmail[$whitespaceFormula->email][1]);
        $this->assertSame("'\t=1+1", $byEmail[$whitespaceFormula->email][2]);
        $this->assertSame("'\x0C=1+1", $byEmail[$controlFormula->email][0]);
        $this->assertSame("'\u{00A0}=1+1", $byEmail[$controlFormula->email][2]);
        $this->assertSame('Ordinary Plain Text', $byEmail[$ordinary->email][0]);
        $this->assertSame("'+94 77 000 0000", $byEmail[$ordinary->email][2]);
    }

    public function test_export_quotes_commas_quotation_marks_and_newlines(): void
    {
        $admin = $this->admin();
        $name = "Serendib, \"Live\"\nStudio";
        $user = User::factory()->create([
            'name' => $name,
            'email' => 'serendib@example.lk',
            'phone' => '+94 77 123 4567',
        ]);

        $rawCsv = $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent();
        $rows = $this->parseCsv($rawCsv);

        $this->assertCount(3, $rows);
        $row = collect(array_slice($rows, 1))->firstWhere(1, $user->email);
        $this->assertNotNull($row);
        $this->assertSame($name, $row[0]);
        $this->assertSame($user->email, $row[1]);
        $this->assertStringContainsString('""Live""', $rawCsv);
    }

    public function test_export_excludes_sensitive_fields(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create([
            'name' => 'Sensitive Check',
            'email' => 'sensitive.check@example.lk',
            'password' => bcrypt('KNOWN_SECRET_PASSWORD_123'),
            'remember_token' => 'REMEMBER_TOKEN_SECRET_123',
            'profile_photo_path' => 'profile-photos/private-selfie.jpg',
            'notification_preferences' => ['channels' => ['secret-preference-value']],
        ]);

        $rawCsv = $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent();
        $rows = $this->parseCsv($rawCsv);

        $this->assertCount(3, $rows);
        $this->assertCount(7, $rows[0]);
        $this->assertCount(7, $rows[1]);
        $this->assertCount(7, $rows[2]);

        foreach ([
            'KNOWN_SECRET_PASSWORD_123',
            (string) $user->password,
            'REMEMBER_TOKEN_SECRET_123',
            'profile-photos/private-selfie.jpg',
            'secret-preference-value',
            'Password',
            'Remember Token',
            'Session',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawCsv);
        }
    }

    public function test_export_with_no_matching_users_contains_only_the_header_row(): void
    {
        $admin = $this->admin();

        $unfilteredRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent(),
        );
        $this->assertCount(2, $unfilteredRows);

        $emptyRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['q' => 'no-such-user']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertCount(1, $emptyRows);
        $this->assertCount(7, $emptyRows[0]);

        User::factory()->create(['name' => 'Existing User', 'email' => 'existing@example.lk']);

        $filteredRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.users.export', ['q' => 'no-such-user']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertCount(1, $filteredRows);
        $this->assertSame('Name', $filteredRows[0][0]);
    }

    private function admin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Export Admin',
            'email' => 'export.admin@example.lk',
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
