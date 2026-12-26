<?php

namespace Tests\Feature\Admin;

use App\Models\AccountActivity;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CoupleManagementExportTest extends TestCase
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

    public function test_export_streams_couple_only_csv_with_headers_metadata_and_ordering(): void
    {
        $admin = $this->admin();
        $olderCouple = User::factory()->suspended()->create([
            'role' => 'couple',
            'name' => 'Older Couple',
            'email' => 'older.couple@example.lk',
            'phone' => '+94 77 111 2222',
            'created_at' => Carbon::parse('2026-02-10 09:30:00'),
        ]);
        $newerCouple = User::factory()->unverified()->create([
            'role' => 'couple',
            'name' => 'Newer Couple',
            'email' => 'newer.couple@example.lk',
            'phone' => null,
            'created_at' => Carbon::parse('2026-03-15 10:45:00'),
        ]);
        User::factory()->suspended()->create([
            'role' => 'vendor',
            'name' => 'Excluded Vendor',
            'email' => 'excluded.vendor@example.lk',
            'created_at' => Carbon::parse('2026-04-01 10:00:00'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.couples.export'))->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression(
            '/attachment; filename="?weddingsphere-couples-20261222-100000\.csv"?/',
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
        $this->assertCount(3, $rows);

        $this->assertSame([
            $newerCouple->name,
            $newerCouple->email,
            '',
            'Couple',
            'Active',
            'Unverified',
            $newerCouple->created_at->toIso8601String(),
        ], $rows[1]);

        $this->assertSame([
            $olderCouple->name,
            $olderCouple->email,
            "'".$olderCouple->phone,
            'Couple',
            'Suspended',
            'Verified',
            $olderCouple->created_at->toIso8601String(),
        ], $rows[2]);
    }

    public function test_export_respects_couple_filters_search_dates_and_pagination_is_ignored(): void
    {
        $admin = $this->admin();
        $januaryWithWedding = User::factory()->create([
            'role' => 'couple',
            'name' => 'January Perera',
            'email' => 'january@example.lk',
            'account_status' => User::ACCOUNT_STATUS_ACTIVE,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);
        $juneSuspended = User::factory()->suspended()->create([
            'role' => 'couple',
            'name' => 'June Perera',
            'email' => 'june@example.lk',
            'created_at' => Carbon::parse('2026-06-20 10:00:00'),
        ]);
        $marchWithoutWedding = User::factory()->deactivated()->create([
            'role' => 'couple',
            'name' => 'March Other',
            'email' => 'march@example.lk',
            'created_at' => Carbon::parse('2026-03-05 10:00:00'),
        ]);
        User::factory()->create(['role' => 'vendor', 'name' => 'January Vendor', 'email' => 'vendor@example.lk']);

        Wedding::factory()->create(['user_id' => $januaryWithWedding->getKey()]);
        Wedding::factory()->create(['user_id' => $juneSuspended->getKey()]);

        $cases = [
            [['q' => 'perera'], [$januaryWithWedding->email, $juneSuspended->email]],
            [['status' => 'suspended'], [$juneSuspended->email]],
            [['wedding_profile' => 'with'], [$januaryWithWedding->email, $juneSuspended->email]],
            [['wedding_profile' => 'without'], [$marchWithoutWedding->email]],
            [['from' => '2026-02-01', 'to' => '2026-04-30'], [$marchWithoutWedding->email]],
            [['wedding_profile' => 'with', 'status' => 'active', 'q' => 'perera'], [$januaryWithWedding->email]],
            [['page' => 2], [$marchWithoutWedding->email, $juneSuspended->email, $januaryWithWedding->email]],
            [['wedding_profile' => 'invalid', 'status' => 'invalid', 'from' => 'bad-date'], [
                $marchWithoutWedding->email,
                $juneSuspended->email,
                $januaryWithWedding->email,
            ]],
        ];

        foreach ($cases as [$query, $expectedEmails]) {
            $rows = $this->parseCsv(
                $this->actingAs($admin)->get(route('admin.couples.export', $query))
                    ->assertOk()
                    ->streamedContent(),
            );

            $this->assertEqualsCanonicalizing(
                $expectedEmails,
                collect(array_slice($rows, 1))->pluck(1)->all(),
                'Unexpected export rows for filters: '.json_encode($query),
            );
        }

        $emptyRows = $this->parseCsv(
            $this->actingAs($admin)->get(route('admin.couples.export', ['q' => 'no-such-couple']))
                ->assertOk()
                ->streamedContent(),
        );
        $this->assertCount(1, $emptyRows);
        $this->assertCount(7, $emptyRows[0]);
    }

    public function test_export_neutralises_formulas_and_excludes_sensitive_fields(): void
    {
        $admin = $this->admin();
        $formula = User::factory()->create([
            'role' => 'couple',
            'name' => '=HYPERLINK("http://evil.example","click")',
            'email' => 'formula@example.lk',
            'phone' => '@SUM(1+1)',
            'password' => bcrypt('KNOWN_SECRET_PASSWORD_123'),
            'remember_token' => 'REMEMBER_TOKEN_SECRET_123',
            'profile_photo_path' => 'profile-photos/private-selfie.jpg',
            'notification_preferences' => ['channels' => ['secret-preference-value']],
            'security_settings' => ['two_factor_secret' => 'SECRET_TWO_FACTOR_VALUE'],
        ]);
        $ordinary = User::factory()->create([
            'role' => 'couple',
            'name' => 'Ordinary Couple',
            'email' => 'ordinary@example.lk',
            'phone' => '+94 77 000 0000',
        ]);

        $rawCsv = $this->actingAs($admin)->get(route('admin.couples.export'))->assertOk()->streamedContent();
        $rows = $this->parseCsv($rawCsv);
        $byEmail = collect(array_slice($rows, 1))->keyBy(fn (array $row): string => $row[1]);

        $this->assertSame('\'=HYPERLINK("http://evil.example","click")', $byEmail[$formula->email][0]);
        $this->assertSame("'@SUM(1+1)", $byEmail[$formula->email][2]);
        $this->assertSame('Ordinary Couple', $byEmail[$ordinary->email][0]);
        $this->assertSame("'+94 77 000 0000", $byEmail[$ordinary->email][2]);

        foreach ([
            'KNOWN_SECRET_PASSWORD_123',
            (string) $formula->password,
            'REMEMBER_TOKEN_SECRET_123',
            'profile-photos/private-selfie.jpg',
            'secret-preference-value',
            'SECRET_TWO_FACTOR_VALUE',
            'Password',
            'Remember Token',
            'Session',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawCsv);
        }
    }

    public function test_export_never_includes_merged_security_activity_or_wedding_member_details(): void
    {
        $admin = $this->admin();
        $couple = User::factory()->create([
            'role' => 'couple',
            'name' => 'Privacy Export Couple',
            'email' => 'privacy.export.couple@example.lk',
            'phone' => '+94 77 444 5555',
        ]);
        $wedding = Wedding::factory()->create([
            'user_id' => $couple->getKey(),
            'title' => 'Privacy Export Wedding',
        ]);

        $couple->securitySetting()->create([
            'two_factor_secret' => 'EXPORT_TOTP_SECRET_VALUE_123',
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => ['EXPORT_RECOVERY_CODE_HASH_A', 'EXPORT_RECOVERY_CODE_HASH_B'],
            'idle_timeout_minutes' => 15,
        ]);

        $couple->accountActivities()->create([
            'email' => $couple->email,
            'event' => AccountActivity::EVENT_LOGIN_SUCCESS,
            'status' => AccountActivity::STATUS_SUCCESS,
            'ip_address' => '203.0.113.77',
            'user_agent' => 'PRIVATE_EXPORT_USER_AGENT_123',
            'device_label' => 'PRIVATE_EXPORT_DEVICE_123',
            'meta' => ['detail' => 'PRIVATE_EXPORT_ACTIVITY_META_123'],
        ]);

        $wedding->members()->create([
            'role' => WeddingMember::ROLE_GROOM,
            'full_name' => 'Privacy Groom',
            'nic_number' => 'EXPORT_NIC_199012345678',
            'address' => 'PRIVATE_EXPORT_ADDRESS_42',
            'dietary_preferences' => ['PRIVATE_EXPORT_DIETARY_REQUIREMENT'],
            'payment_authority' => WeddingMember::AUTHORITY_JOINT,
        ]);

        $rawCsv = $this->actingAs($admin)
            ->get(route('admin.couples.export'))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString($couple->email, $rawCsv);

        foreach ([
            'EXPORT_TOTP_SECRET_VALUE_123',
            'EXPORT_RECOVERY_CODE_HASH_A',
            'EXPORT_RECOVERY_CODE_HASH_B',
            '203.0.113.77',
            'PRIVATE_EXPORT_USER_AGENT_123',
            'PRIVATE_EXPORT_DEVICE_123',
            'PRIVATE_EXPORT_ACTIVITY_META_123',
            'EXPORT_NIC_199012345678',
            'PRIVATE_EXPORT_ADDRESS_42',
            'PRIVATE_EXPORT_DIETARY_REQUIREMENT',
            'Joint Approver',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $rawCsv);
        }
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
