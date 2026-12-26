<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\TestCase;

class AuditLogControllerTest extends TestCase
{
    use RefreshDatabase;

    private AuditLogger $logger;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = app(AuditLogger::class);
        $this->admin = User::factory()->create([
            'name' => 'Audit Test Admin',
            'role' => 'admin',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-14 09:00:00', 'UTC'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_audit_page_renders_successfully(): void
    {
        $this->actingAs($this->admin)->get(route('admin.audit'))
            ->assertOk()
            ->assertViewIs('admin.audit');
    }

    public function test_page_receives_persisted_audit_records(): void
    {
        $first = $this->record(['title' => 'Escrow settlement approved']);
        $second = $this->record(['title' => 'Vendor payout scheduled']);

        $logs = $this->actingAs($this->admin)->get(route('admin.audit'))->assertOk()->viewData('logs');

        $this->assertSame(2, $logs->total());
        $this->assertEqualsCanonicalizing(
            [$first->event_id, $second->event_id],
            collect($logs->items())->pluck('event_id')->all(),
        );
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_search_filter_matches_audit_records(): void
    {
        $match = $this->record([
            'title' => 'Escrow release approved',
            'action' => 'escrow.release.approved',
        ]);
        $this->record([
            'title' => 'Vendor catalogue updated',
            'action' => 'vendor.catalogue.updated',
        ]);

        $logs = $this->actingAs($this->admin)->get(route('admin.audit', ['q' => '  escrow release  ']))
            ->assertOk()
            ->viewData('logs');

        $this->assertSame(1, $logs->total());
        $this->assertSame($match->event_id, $logs->items()[0]->event_id);
    }

    public function test_domain_filter_limits_results_to_one_category(): void
    {
        $this->record(['domain' => 'esc', 'title' => 'Escrow event']);
        $this->record(['domain' => 'sec', 'title' => 'Security event']);

        $logs = $this->actingAs($this->admin)->get(route('admin.audit', ['domain' => 'esc']))
            ->assertOk()
            ->viewData('logs');

        $this->assertSame(1, $logs->total());
        $this->assertSame('esc', $logs->items()[0]->domain);
    }

    public function test_severity_filter_limits_results_to_one_level(): void
    {
        $this->record(['severity' => 'critical', 'title' => 'Critical event']);
        $this->record(['severity' => 'info', 'title' => 'Informational event']);

        $logs = $this->actingAs($this->admin)->get(route('admin.audit', ['severity' => 'critical']))
            ->assertOk()
            ->viewData('logs');

        $this->assertSame(1, $logs->total());
        $this->assertSame('critical', $logs->items()[0]->severity);
    }

    public function test_actor_type_filter_separates_humans_from_services(): void
    {
        $admin = User::factory()->create([
            'name' => 'Nirmani Jayawardena',
            'role' => 'admin',
        ]);

        $human = $this->logger->record($this->attributes(['title' => 'Human action']), $admin);
        $this->record(['title' => 'Automated action']);

        $logs = $this->actingAs($this->admin)->get(route('admin.audit', ['actor_type' => 'human']))
            ->assertOk()
            ->viewData('logs');

        $this->assertSame(1, $logs->total());
        $this->assertSame($human->event_id, $logs->items()[0]->event_id);
        $this->assertSame($admin->id, $logs->items()[0]->actor_id);
    }

    public function test_date_range_filters_limit_the_ledger_window(): void
    {
        foreach ([2, 50, 120, 400, 1000] as $hoursAgo) {
            $this->record([
                'occurred_at' => now()->subHours($hoursAgo),
                'title' => "Event {$hoursAgo}h ago",
            ]);
        }

        $this->assertSame(1, $this->auditTotal(['range' => '24h']));
        $this->assertSame(2, $this->auditTotal(['range' => '3d']));
        $this->assertSame(3, $this->auditTotal(['range' => '7d']));
        $this->assertSame(4, $this->auditTotal(['range' => '30d']));
        $this->assertSame(5, $this->auditTotal(['range' => 'all']));

        // No range in the query string falls back to the 30 day default.
        $this->assertSame(4, $this->auditTotal([]));
    }

    public function test_invalid_filter_values_are_normalised_instead_of_rejected(): void
    {
        $this->record(['domain' => 'sec', 'severity' => 'info']);

        $response = $this->actingAs($this->admin)->get(route('admin.audit', [
            'domain' => 'not-a-domain',
            'severity' => 'not-a-severity',
            'actor_type' => 'robot',
            'range' => 'forever',
        ]))->assertOk();

        $filters = $response->viewData('filters');

        $this->assertNull($filters['domain']);
        $this->assertNull($filters['severity']);
        $this->assertNull($filters['actor_type']);
        $this->assertSame('30d', $filters['range']);
        $this->assertSame(1, $response->viewData('logs')->total());

        // Array query parameters must be ignored instead of raising an
        // array-to-string warning and an HTTP 500.
        $response = $this->actingAs($this->admin)->get(route('admin.audit', [
            'q' => ['x'],
            'range' => ['24h'],
            'domain' => ['finance'],
            'severity' => ['critical'],
            'actor_type' => ['human'],
        ]))->assertOk();

        $filters = $response->viewData('filters');

        $this->assertSame('', $filters['q']);
        $this->assertSame('30d', $filters['range']);
        $this->assertNull($filters['domain']);
        $this->assertNull($filters['severity']);
        $this->assertNull($filters['actor_type']);
        $this->assertSame(1, $response->viewData('logs')->total());
    }

    public function test_search_term_is_trimmed_and_length_limited(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.audit', ['q' => '  '.str_repeat('a', 300).'  ']))
            ->assertOk();

        $this->assertSame(
            str_repeat('a', 120),
            $response->viewData('filters')['q'],
        );
    }

    public function test_pagination_limits_pages_and_preserves_query_parameters(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->record(['severity' => 'info', 'title' => "Event {$i}"]);
        }

        $firstPage = $this->actingAs($this->admin)->get(route('admin.audit', ['severity' => 'info']))
            ->assertOk()
            ->viewData('logs');

        $this->assertSame(30, $firstPage->total());
        $this->assertCount(25, $firstPage->items());

        $secondPage = $this->actingAs($this->admin)->get(route('admin.audit', ['severity' => 'info', 'page' => 2]))
            ->assertOk()
            ->viewData('logs');

        $this->assertCount(5, $secondPage->items());
        $this->assertStringContainsString('severity=info', $secondPage->url(1));
        $this->assertStringContainsString('page=1', $secondPage->url(1));
    }

    public function test_audit_page_renders_with_an_empty_ledger(): void
    {
        $logs = $this->actingAs($this->admin)->get(route('admin.audit'))->assertOk()->viewData('logs');

        $this->assertSame(0, $logs->total());
        $this->assertCount(0, $logs->items());
    }

    public function test_verification_reports_a_valid_chain(): void
    {
        $this->record();
        $this->record(['title' => 'Second audit event']);
        $this->record(['title' => 'Third audit event']);

        $response = $this->actingAs($this->admin)->get(route('admin.audit.verify'))
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'checked' => 3,
                'first_broken_id' => null,
                'reason' => null,
            ]);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->json('verified_at'));
        $this->assertStringContainsString('verified', strtolower((string) $response->json('message')));
    }

    public function test_verification_reports_a_tampered_chain(): void
    {
        $this->record();
        $second = $this->record(['title' => 'Second audit event']);
        $this->record(['title' => 'Third audit event']);

        // Model guards block updates, so tamper through the query builder.
        DB::table('audit_logs')->where('id', $second->id)->update(['title' => 'Tampered title']);

        $this->actingAs($this->admin)->get(route('admin.audit.verify'))
            ->assertOk()
            ->assertJson([
                'valid' => false,
                'checked' => 2,
                'first_broken_id' => $second->id,
                'reason' => 'hash_mismatch',
            ]);
    }

    public function test_verification_handles_an_empty_ledger(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.audit.verify'))
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'checked' => 0,
                'first_broken_id' => null,
                'reason' => null,
            ]);

        $message = (string) $response->json('message');

        $this->assertStringContainsString('nothing to verify', $message);
        $this->assertStringNotContainsString('100%', $message);
    }

    public function test_verification_failures_return_a_safe_error_response(): void
    {
        Exceptions::fake();

        $this->app->instance(AuditLogger::class, new class
        {
            /**
             * @return array{valid: bool, checked: int, first_broken_id: int|null, reason: string|null}
             */
            public function verifyChain(): array
            {
                throw new RuntimeException('SQLSTATE[08006] connection refused to audit-db.internal');
            }
        });

        $response = $this->actingAs($this->admin)->get(route('admin.audit.verify'))->assertStatus(500);

        $response->assertJson([
            'valid' => false,
            'checked' => 0,
            'first_broken_id' => null,
            'reason' => 'verification_error',
        ]);

        $body = (string) $response->getContent();

        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('audit-db.internal', $body);
        $this->assertStringContainsString('could not be verified', (string) $response->json('message'));

        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_csv_export_returns_a_downloadable_file(): void
    {
        $this->record(['title' => 'Escrow settlement approved']);

        $response = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertMatchesRegularExpression(
            '/attachment; filename="?weddingsphere-audit-logs-20261214-090000\.csv"?/',
            (string) $response->headers->get('Content-Disposition'),
        );

        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('event_id', $csv);
        $this->assertStringContainsString('Escrow settlement approved', $csv);
    }

    public function test_csv_export_respects_active_filters(): void
    {
        $keep = $this->record(['domain' => 'esc', 'title' => 'Escrow retained']);
        $skip = $this->record(['domain' => 'sec', 'title' => 'Security excluded']);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export', ['domain' => 'esc']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString($keep->event_id, $csv);
        $this->assertStringNotContainsString($skip->event_id, $csv);
    }

    public function test_csv_export_is_capped_at_500_records(): void
    {
        for ($i = 1; $i <= 501; $i++) {
            $this->record(['title' => "Bulk event {$i}"]);
        }

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        // Header row plus at most 500 data rows.
        $this->assertCount(501, $this->csvRows($csv));
        $this->assertStringContainsString('"Bulk event 1"', $csv);
        $this->assertStringNotContainsString('"Bulk event 501"', $csv);
    }

    public function test_csv_export_neutralises_spreadsheet_formula_injection(): void
    {
        $this->record([
            'title' => '=HYPERLINK("http://evil.example","click")',
            'actor_name' => '@SUM(1+1)',
            'summary' => '   -2+3+cmd',
        ]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRows($csv);
        $columns = array_flip($rows[0]);
        $row = $rows[1];

        $this->assertSame(
            '\'=HYPERLINK("http://evil.example","click")',
            $row[$columns['title']],
        );
        $this->assertSame("'@SUM(1+1)", $row[$columns['actor_name']]);
        $this->assertSame("'   -2+3+cmd", $row[$columns['summary']]);
    }

    public function test_csv_export_neutralises_formula_prefixes_after_whitespace_or_control_characters(): void
    {
        $this->record(['title' => '+1+1|cmd']);
        $this->record(['summary' => "\t=1+1"]);
        $this->record(['summary' => "\x0C=1+1"]);
        $this->record(['summary' => "\u{00A0}=1+1"]);
        $this->record(['title' => 'Ordinary plain text']);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRows($csv);
        $columns = array_flip($rows[0]);

        $this->assertSame("'+1+1|cmd", $rows[1][$columns['title']]);
        $this->assertSame("'\t=1+1", $rows[2][$columns['summary']]);
        $this->assertSame("'\x0C=1+1", $rows[3][$columns['summary']]);
        $this->assertSame("'\u{00A0}=1+1", $rows[4][$columns['summary']]);
        $this->assertSame('Ordinary plain text', $rows[5][$columns['title']]);
    }

    public function test_csv_export_leaves_actor_id_blank_for_system_events(): void
    {
        $event = $this->record([
            'domain' => 'sec',
            'title' => 'Automated security rule triggered',
        ]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRowsFromStream($csv);
        $columns = array_flip($rows[0]);
        $row = $rows[1];

        // The column is part of the export, even though services have no user row.
        $this->assertArrayHasKey('actor_id', $columns);
        $this->assertSame('', $row[$columns['actor_id']]);

        // The non-id columns still identify which service acted.
        $this->assertSame('system', $row[$columns['actor_type']]);
        $this->assertSame('SRV-TEST', $row[$columns['actor_ref']]);

        // Guard against the rows shifting if the column list changes.
        $this->assertSame($event->event_id, $row[$columns['event_id']]);
    }

    public function test_csv_export_uses_raw_domain_and_severity_codes(): void
    {
        $this->record([
            'domain' => 'esc',
            'severity' => 'high',
            'action' => 'escrow.payment.released',
            'title' => 'Escrow payment released',
        ]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRowsFromStream($csv);
        $columns = array_flip($rows[0]);
        $row = $rows[1];

        $this->assertArrayHasKey('domain', $columns);
        $this->assertArrayHasKey('severity', $columns);

        // The export is machine-readable: keys, not the UI labels.
        $this->assertSame('esc', $row[$columns['domain']]);
        $this->assertSame('high', $row[$columns['severity']]);

        $this->assertArrayHasKey($row[$columns['domain']], AuditLog::DOMAINS);
        $this->assertArrayHasKey($row[$columns['severity']], AuditLog::SEVERITIES);

        // The human label from the audit page must not leak into the CSV.
        $this->assertStringNotContainsString(AuditLog::DOMAINS['esc'], $csv);
    }

    public function test_csv_export_preserves_commas_and_quotation_marks(): void
    {
        $description = 'Approved the payout, then "re-opened" the file, twice.';

        $this->record(['description' => $description]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRowsFromStream($csv);
        $columns = array_flip($rows[0]);

        $this->assertSame($description, $rows[1][$columns['description']]);

        // Proves the field was quoted and inner quotes were doubled.
        $this->assertStringContainsString('""re-opened""', $csv);
    }

    public function test_csv_export_preserves_embedded_newlines(): void
    {
        $lineFeed = "First line of the note.\nSecond line after the break.";
        $carriageReturnLineFeed = "Windows first line.\r\nWindows second line.";

        $this->record(['description' => $lineFeed]);
        $this->record(['description' => $carriageReturnLineFeed]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRowsFromStream($csv);
        $columns = array_flip($rows[0]);

        // Two records with embedded breaks still produce exactly one row each.
        $this->assertCount(3, $rows);
        $this->assertSame($lineFeed, $rows[1][$columns['description']]);
        $this->assertSame($carriageReturnLineFeed, $rows[2][$columns['description']]);
    }

    public function test_csv_export_preserves_leading_and_trailing_whitespace(): void
    {
        $summary = '  padded summary with spaces  ';

        $this->record(['summary' => $summary]);

        $csv = $this->actingAs($this->admin)->get(route('admin.audit.export'))->assertOk()->streamedContent();

        $rows = $this->csvRowsFromStream($csv);
        $columns = array_flip($rows[0]);

        $this->assertSame($summary, $rows[1][$columns['summary']]);
        $this->assertStringContainsString('"  padded summary with spaces  "', $csv);
    }

    /**
     * Total rows the index page reports for the given query string.
     *
     * @param  array<string, mixed>  $query
     */
    private function auditTotal(array $query): int
    {
        return $this->actingAs($this->admin)->get(route('admin.audit', $query))
            ->assertOk()
            ->viewData('logs')
            ->total();
    }

    /**
     * Parse a CSV body (with or without a UTF-8 BOM) into rows of cells.
     *
     * @return list<list<string>>
     */
    private function csvRows(string $csv): array
    {
        $csv = ltrim($csv, "\xEF\xBB\xBF");

        $rows = [];

        foreach (preg_split('/\r\n|\n/', trim($csv)) as $line) {
            if ($line === '') {
                continue;
            }

            $rows[] = str_getcsv($line, ',', '"', '');
        }

        return $rows;
    }

    /**
     * Parse a CSV body with a real CSV reader, so quoted newlines survive.
     *
     * @return list<list<string>>
     */
    private function csvRowsFromStream(string $csv): array
    {
        $handle = fopen('php://temp', 'r+');

        $this->assertNotFalse($handle, 'Unable to open a temporary stream for CSV parsing.');

        fwrite($handle, ltrim($csv, "\xEF\xBB\xBF"));
        rewind($handle);

        $rows = [];

        while (($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }

            $rows[] = array_map(static fn (?string $cell): string => (string) $cell, $row);
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(array $overrides = []): array
    {
        return array_merge([
            'domain' => 'sec',
            'severity' => 'info',
            'action' => 'auth.login.succeeded',
            'title' => 'Administrator signed in',
            'summary' => 'Signed in from a recognised device.',
            'description' => 'The administrator completed two-step verification.',
            'subject_type' => 'admin',
            'subject_id' => 'ADM-001',
            'subject_label' => 'Admin #ADM-001',
            'context' => 'Colombo node',
            'metadata' => ['b' => 2, 'a' => ['d' => 4, 'c' => 3]],
            'ip_address' => '192.168.10.5',
        ], $overrides);
    }

    private function record(array $overrides = [], ?User $actor = null): AuditLog
    {
        if ($actor === null && ! array_key_exists('actor_name', $overrides)) {
            $overrides['actor_name'] = 'Automated Test Service';
            $overrides['actor_ref'] = 'SRV-TEST';
        }

        return $this->logger->record($this->attributes($overrides), $actor);
    }
}
