<?php

namespace Tests\Feature\Admin;

use App\Contracts\DocumentVaultSourceAdapter;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\VaultDocument;
use App\Models\VaultDocumentEvent;
use App\Models\VaultReminderLog;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\AuditLogger;
use App\Services\DocumentVaultService;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;
use ZipArchive;

class DocumentVaultTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function createAdmin(string $status = User::ACCOUNT_STATUS_ACTIVE): User
    {
        return User::factory()->create([
            'name' => 'Vault Admin',
            'role' => 'admin',
            'account_status' => $status,
        ]);
    }

    private function createAppDoc(array $appOverrides = [], array $docOverrides = [], ?string $contents = null): array
    {
        $owner = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'business_name' => $appOverrides['business_name'] ?? 'Ceylon Drone Studio',
            'business_registration_no' => $appOverrides['br_number'] ?? 'PV-104200',
            'location' => $appOverrides['location'] ?? 'colombo',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        $application = VendorApplication::factory()->create(array_merge([
            'vendor_id' => $vendor->id,
            'user_id' => $owner->id,
            'record_origin' => 'live',
            'status' => 'pending',
            'business_name' => $vendor->business_name,
            'location' => $vendor->location,
        ], array_diff_key($appOverrides, ['br_number' => true])));

        $fileName = Str::uuid()->toString().'.pdf';
        $path = 'vendor-docs/applications/'.$application->id.'/'.$fileName;
        $payload = $contents ?? '%PDF-1.4 fake verification content '.Str::random(12);
        Storage::disk('local')->put($path, $payload);

        $doc = VendorApplicationDocument::query()->create(array_merge([
            'vendor_application_id' => $application->id,
            'document_type' => 'verification_document',
            'version' => 1,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'certificate.pdf',
            'mime' => 'application/pdf',
            'size' => strlen($payload),
            'uploaded_by' => $owner->id,
            'review_status' => 'submitted',
        ], $docOverrides));

        return [$owner, $vendor, $application, $doc, $payload];
    }

    public function test_guests_and_non_admins_cannot_access_any_document_vault_route(): void
    {
        $this->get(route('admin.document-vault'))->assertRedirect(route('login'));
        $this->get(route('admin.document-vault.export'))->assertRedirect(route('login'));
        $this->post(route('admin.document-vault.export-zip'), ['doc_keys' => ['vault-1']])->assertRedirect(route('login'));
        $this->post(route('admin.document-vault.store'), [])->assertRedirect(route('login'));
        $this->post(route('admin.document-vault.reminders.run'))->assertRedirect(route('login'));
        $this->get(route('admin.document-vault.show', 'vault-1'))->assertRedirect(route('login'));
        $this->get(route('admin.document-vault.preview', 'vault-1'))->assertRedirect(route('login'));
        $this->get(route('admin.document-vault.download', 'vault-1'))->assertRedirect(route('login'));
        $this->put(route('admin.document-vault.metadata.update', 'vault-1'), [])->assertRedirect(route('login'));
        $this->post(route('admin.document-vault.versions.store', 'vault-1'), [])->assertRedirect(route('login'));
        $this->post(route('admin.document-vault.archive', 'vault-1'), [])->assertRedirect(route('login'));

        $couple = User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);
        $vendor = User::factory()->create(['role' => 'vendor', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);

        foreach ([$couple, $vendor] as $user) {
            $this->actingAs($user)->get(route('admin.document-vault'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.document-vault.export'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.document-vault.export-zip'), ['doc_keys' => ['vault-1']])->assertForbidden();
            $this->actingAs($user)->post(route('admin.document-vault.store'), [])->assertForbidden();
            $this->actingAs($user)->post(route('admin.document-vault.reminders.run'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.document-vault.show', 'app-1'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.document-vault.preview', 'app-1'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.document-vault.download', 'app-1'))->assertForbidden();
        }
    }

    public function test_empty_database_renders_honest_zero_kpis_empty_state_and_async_contract(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('admin.document-vault'));
        $response->assertOk();
        $html = $response->getContent();

        $response->assertSee('Artisan Legal & Regulatory Document Vault');
        $response->assertSee('Your Document Vault is currently empty');
        $response->assertSee('Admin Regulatory Documents');
        $response->assertSee('Upload Admin Regulatory Documents');
        $response->assertDontSee('Regulatory Rulings');
        $response->assertDontSee('Upload Regulatory Ruling');
        $response->assertDontSee('Government Gateway Status');
        $response->assertDontSee('DRC Companies Act Portal (e-ROC)');
        $response->assertDontSee('Civil Aviation Authority Drone Registry');
        $response->assertDontSee('Inland Revenue Department (RAMIS)');
        $response->assertDontSee('SLTDA Tourist Board Registry');
        $response->assertDontSee('0 / 4');
        $response->assertDontSee('gateways configured');
        $response->assertDontSee('Bulk Re-submission');
        $response->assertDontSee('Zero-Knowledge Proof');
        $response->assertDontSee('National Cloud Sub-ledger');
        $response->assertDontSee('PCI-DSS');
        $response->assertDontSee('Ping: 34ms');

        // Async contract assertions (Issue #63)
        $this->assertStringContainsString('data-admin-async', $html);
        foreach (['kpis', 'tabs', 'results', 'category-input', 'expiry-panel'] as $region) {
            $this->assertStringContainsString('data-async-region="'.$region.'"', $html);
        }
        $this->assertStringContainsString('data-async-sync="export"', $html);
        $this->assertStringContainsString('data-async-form', $html);
        $this->assertStringContainsString('data-async-debounce="400"', $html);

        // Sidebar links straight to Document Vault route
        $this->assertStringContainsString(route('admin.document-vault'), $html);
    }

    public function test_empty_csv_export_returns_utf8_bom_and_headers_and_empty_zip_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $csv = $this->actingAs($admin)->get(route('admin.document-vault.export'));
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Document Key', $body);
        $this->assertStringContainsString('SHA-256 Checksum', $body);
        $this->assertCount(1, array_filter(explode("\n", trim(substr($body, 3)))));

        $this->actingAs($admin)
            ->from(route('admin.document-vault'))
            ->post(route('admin.document-vault.export-zip'), ['doc_keys' => []])
            ->assertSessionHasErrors('doc_keys');
    }

    public function test_vendor_application_documents_appear_automatically_without_duplication_and_preserve_source(): void
    {
        $admin = $this->createAdmin();
        [, , $application, $doc] = $this->createAppDoc(
            ['business_name' => 'Golden Lotus Films', 'location' => 'kandy', 'br_number' => 'PV-998877'],
            ['original_name' => 'br_cert.pdf', 'review_status' => 'submitted'],
        );

        $filesBefore = Storage::disk('local')->allFiles();

        $response = $this->actingAs($admin)->get(route('admin.document-vault'));
        $response->assertOk()
            ->assertSee('br_cert.pdf')
            ->assertSee('Golden Lotus Films')
            ->assertSee('PV-998877')
            ->assertSee('Central Province')
            ->assertSee('Vendor Verification Docs')
            ->assertSee('Pending Verification');

        // Zero duplication: no overlay row created automatically, no copied files.
        $this->assertSame(0, VaultDocument::count());
        $this->assertSame($filesBefore, Storage::disk('local')->allFiles());

        // Dossier links back to Vendor Applications review and never duplicates approval controls.
        $detail = $this->actingAs($admin)->get(route('admin.document-vault.show', 'app-'.$doc->id));
        $detail->assertOk()
            ->assertSee(route('admin.vendor-applications.show', $application->id), false)
            ->assertDontSee('Approve Application')
            ->assertDontSee('Reject Application');
    }

    public function test_overlay_metadata_update_does_not_modify_source_document_and_keeps_audit_clean(): void
    {
        $admin = $this->createAdmin();
        [, , , $doc] = $this->createAppDoc(
            ['business_name' => 'Serendib Weddings', 'location' => 'galle'],
            ['review_status' => 'accepted'],
        );

        $secretNote = 'CONFIDENTIAL_LEGAL_NOTE_XYZ_987';

        $this->actingAs($admin)->put(route('admin.document-vault.metadata.update', 'app-'.$doc->id), [
            'title' => 'SLTDA Registration Cert',
            'category' => 'sltda_venue_cert',
            'regulatory_authority' => 'Sri Lanka Tourism Development Authority',
            'district' => 'galle',
            'province' => 'southern',
            'classification' => 'restricted',
            'expiry_date' => today()->addDays(20)->toDateString(),
            'compliance_status' => VaultDocument::STATUS_FLAGGED,
            'compliance_note' => $secretNote,
        ])->assertRedirect(route('admin.document-vault.show', 'app-'.$doc->id));

        // Source VendorApplicationDocument remains completely untouched.
        $doc->refresh();
        $this->assertSame('accepted', $doc->review_status);
        $this->assertSame('certificate.pdf', $doc->original_name);

        // Overlay exists without duplicating physical file path.
        $overlay = VaultDocument::query()->where('source_type', 'vendor_application_document')->where('source_id', $doc->id)->firstOrFail();
        $this->assertNull($overlay->path);
        $this->assertNull($overlay->disk);
        $this->assertSame('sltda_venue_cert', $overlay->category);
        $this->assertSame('southern', $overlay->province);
        $this->assertSame('flagged', $overlay->compliance_status);
        $this->assertSame($secretNote, $overlay->compliance_note);

        // Contradictory province/district pair is rejected.
        $this->actingAs($admin)->from(route('admin.document-vault.show', 'app-'.$doc->id))
            ->put(route('admin.document-vault.metadata.update', 'app-'.$doc->id), [
                'title' => 'Mismatch Test',
                'category' => 'sltda_venue_cert',
                'district' => 'galle',
                'province' => 'northern',
                'classification' => 'internal',
                'compliance_status' => VaultDocument::STATUS_ACTIVE,
            ])
            ->assertSessionHasErrors('district');

        // Central AuditLogger records safe metadata only (no private note or storage path) & chain stays valid.
        $audit = AuditLog::query()->where('action', 'document_vault.flagged')->latest('id')->firstOrFail();
        $this->assertSame('int', $audit->domain);
        $encodedMeta = json_encode($audit->metadata);
        $this->assertStringNotContainsString($secretNote, $encodedMeta);
        $this->assertStringNotContainsString('vendor-docs/applications', $encodedMeta);
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_standalone_upload_checksum_versioning_archive_and_append_only_events(): void
    {
        $admin = $this->createAdmin();
        $v1File = UploadedFile::fake()->createWithContent('caa-directive-v1.pdf', "%PDF-1.4\nv1 content");

        $this->actingAs($admin)->post(route('admin.document-vault.store'), [
            'title' => 'CAA Drone Directive 2026',
            'category' => 'caa_drone_permit',
            'regulatory_authority' => 'Civil Aviation Authority (CAA Sri Lanka)',
            'district' => 'colombo',
            'classification' => 'public_ruling',
            'expiry_date' => today()->addDays(45)->toDateString(),
            'file' => $v1File,
        ])->assertRedirect();

        $v1 = VaultDocument::query()->where('source_type', VaultDocument::SOURCE_VAULT_MANAGED)->firstOrFail();
        $this->assertSame('local', $v1->disk);
        $this->assertSame('western', $v1->province);
        $this->assertStringStartsWith('document-vault/items/'.$v1->id.'/', $v1->path);
        $this->assertSame(64, strlen($v1->checksum_sha256));
        $this->assertTrue(Storage::disk('local')->exists($v1->path));

        // Append-only history cannot be modified or deleted.
        $event = VaultDocumentEvent::query()->where('vault_document_id', $v1->id)->firstOrFail();
        $caughtUpdate = false;
        try {
            $event->update(['note' => 'tampered']);
        } catch (LogicException) {
            $caughtUpdate = true;
        }
        $this->assertTrue($caughtUpdate, 'VaultDocumentEvent must reject updates.');

        $caughtDelete = false;
        try {
            $event->delete();
        } catch (LogicException) {
            $caughtDelete = true;
        }
        $this->assertTrue($caughtDelete, 'VaultDocumentEvent must reject deletions.');

        // Upload v2
        $v2File = UploadedFile::fake()->createWithContent('caa-directive-v2.pdf', "%PDF-1.4\nv2 content");
        $this->actingAs($admin)->post(route('admin.document-vault.versions.store', 'vault-'.$v1->id), [
            'file' => $v2File,
            'note' => 'Updated airspace rules',
        ])->assertRedirect();

        $v1->refresh();
        $v2 = VaultDocument::query()->where('supersedes_id', $v1->id)->firstOrFail();
        $this->assertSame('superseded', $v1->compliance_status);
        $this->assertSame(2, $v2->version);
        $this->assertTrue(Storage::disk('local')->exists($v1->path));
        $this->assertTrue(Storage::disk('local')->exists($v2->path));

        // Archive v2 — file and DB record stay intact.
        $this->actingAs($admin)->post(route('admin.document-vault.archive', 'vault-'.$v2->id), [
            'note' => 'Replaced by 2027 edition',
        ])->assertRedirect();

        $v2->refresh();
        $this->assertNotNull($v2->archived_at);
        $this->assertTrue(Storage::disk('local')->exists($v2->path));
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_regulatory_ruling_category_key_renders_as_admin_regulatory_documents_and_uploads_work(): void
    {
        $admin = $this->createAdmin();
        $file = UploadedFile::fake()->createWithContent('circular-2026.pdf', "%PDF-1.4\ncircular body");

        $this->actingAs($admin)->post(route('admin.document-vault.store'), [
            'title' => 'Official Circular 2026',
            'category' => 'regulatory_ruling',
            'classification' => 'internal',
            'file' => $file,
        ])->assertRedirect();

        $doc = VaultDocument::query()->where('category', 'regulatory_ruling')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.document-vault', ['category' => 'regulatory_ruling']))
            ->assertOk()
            ->assertSee('Official Circular 2026')
            ->assertSee('Admin Regulatory Documents')
            ->assertDontSee('Regulatory Rulings');

        $this->actingAs($admin)
            ->get(route('admin.document-vault.show', 'vault-'.$doc->id))
            ->assertOk()
            ->assertSee('Official Circular 2026')
            ->assertSee('Admin Regulatory Documents');
    }

    public function test_vendor_application_documents_cannot_be_archived_or_replaced_via_vault(): void
    {
        $admin = $this->createAdmin();
        [, , , $doc] = $this->createAppDoc();

        $this->actingAs($admin)
            ->post(route('admin.document-vault.archive', 'app-'.$doc->id))
            ->assertNotFound();

        $file = UploadedFile::fake()->createWithContent('replace.pdf', '%PDF-1.4 x');
        $this->actingAs($admin)
            ->post(route('admin.document-vault.versions.store', 'app-'.$doc->id), ['file' => $file])
            ->assertNotFound();
    }

    public function test_secure_preview_download_path_traversal_and_missing_file_handling(): void
    {
        $admin = $this->createAdmin();
        [, , , $doc] = $this->createAppDoc([], ['original_name' => 'safe.pdf']);

        $preview = $this->actingAs($admin)->get(route('admin.document-vault.preview', 'app-'.$doc->id));
        $preview->assertOk();
        $this->assertSame('nosniff', $preview->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('inline', (string) $preview->headers->get('Content-Disposition'));
        $this->assertStringContainsString('sandbox', (string) $preview->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', (string) $preview->headers->get('Cache-Control'));

        $download = $this->actingAs($admin)->get(route('admin.document-vault.download', 'app-'.$doc->id));
        $download->assertOk();
        $this->assertSame('nosniff', $download->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));

        // Traversal attempt in stored DB path is blocked cleanly with 404.
        $doc->path = 'vendor-docs/applications/'.$doc->vendor_application_id.'/../../secret.pdf';
        $doc->save();
        $this->actingAs($admin)->get(route('admin.document-vault.preview', 'app-'.$doc->id))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.document-vault.download', 'app-'.$doc->id))->assertNotFound();

        // Missing file returns safe 404 without path leakage.
        $doc->path = 'vendor-docs/applications/'.$doc->vendor_application_id.'/missing.pdf';
        $doc->save();
        $this->actingAs($admin)->get(route('admin.document-vault.download', 'app-'.$doc->id))->assertNotFound();

        // Invalid MIME rejected on upload.
        $badFile = UploadedFile::fake()->create('script.php', 10, 'application/x-httpd-php');
        $this->actingAs($admin)->post(route('admin.document-vault.store'), [
            'title' => 'Bad File',
            'category' => 'regulatory_ruling',
            'classification' => 'internal',
            'file' => $badFile,
        ])->assertSessionHasErrors('file');
    }

    public function test_search_filters_province_superseded_sorting_and_pagination(): void
    {
        $admin = $this->createAdmin();
        $this->createAppDoc(['business_name' => 'Colombo Film Co', 'location' => 'colombo'], ['original_name' => 'colombo-br.pdf', 'review_status' => 'submitted']);
        $this->createAppDoc(['business_name' => 'Kandy Heritage', 'location' => 'kandy'], ['original_name' => 'kandy-old.pdf', 'review_status' => 'superseded']);
        $this->createAppDoc(['business_name' => 'Kandy Heritage', 'location' => 'kandy'], ['original_name' => 'kandy-live.pdf', 'review_status' => 'accepted', 'version' => 2]);

        // Default excludes superseded version
        $this->actingAs($admin)->get(route('admin.document-vault'))
            ->assertOk()
            ->assertSee('colombo-br.pdf')
            ->assertSee('kandy-live.pdf')
            ->assertDontSee('kandy-old.pdf');

        // Superseded toggle reveals it
        $this->actingAs($admin)->get(route('admin.document-vault', ['show_superseded' => 1]))
            ->assertOk()
            ->assertSee('kandy-old.pdf');

        // Province filter maps district -> official province
        $this->actingAs($admin)->get(route('admin.document-vault', ['province' => 'central']))
            ->assertOk()
            ->assertSee('kandy-live.pdf')
            ->assertDontSee('colombo-br.pdf');

        // Search by business name
        $this->actingAs($admin)->get(route('admin.document-vault', ['q' => 'Colombo Film']))
            ->assertOk()
            ->assertSee('colombo-br.pdf')
            ->assertDontSee('kandy-live.pdf');

        // Sort + per_page=10
        $this->actingAs($admin)->get(route('admin.document-vault', ['sort' => 'title_asc', 'per_page' => 10]))
            ->assertOk();
    }

    public function test_filtered_csv_formula_neutralisation_and_zip_export_with_manifest(): void
    {
        $admin = $this->createAdmin();
        [, , , $doc1] = $this->createAppDoc(
            ['business_name' => '=HYPERLINK("http://evil")', 'location' => 'colombo'],
            ['original_name' => 'doc1.pdf', 'review_status' => 'accepted'],
            '%PDF-1.4 payload one',
        );
        [, , , $doc2] = $this->createAppDoc(
            ['business_name' => 'Galle Events', 'location' => 'galle'],
            ['original_name' => 'doc2.pdf', 'review_status' => 'submitted'],
            '%PDF-1.4 payload two',
        );

        // Filtered CSV neutralises formula injection and respects province filter.
        $csvRes = $this->actingAs($admin)->get(route('admin.document-vault.export', ['province' => 'western']));
        $csvRes->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Galle Events', $csv);
        $this->assertStringNotContainsString('vendor-docs/applications', $csv);

        // ZIP export bundles selected files + formula-safe manifest.csv with checksums.
        $zipRes = $this->actingAs($admin)->post(route('admin.document-vault.export-zip'), [
            'doc_keys' => ['app-'.$doc1->id, 'app-'.$doc2->id],
        ]);
        $zipRes->assertOk();
        $tempZipPath = $zipRes->getFile()->getPathname();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempZipPath) === true);
        $manifest = $zip->getFromName('manifest.csv');
        $this->assertIsString($manifest);
        $this->assertStringContainsString('app-'.$doc1->id, $manifest);
        $this->assertStringContainsString('app-'.$doc2->id, $manifest);
        $this->assertStringContainsString("'=HYPERLINK", $manifest);
        $this->assertStringNotContainsString('vendor-docs/applications', $manifest);
        $zip->close();

        // Exceeding 50-file cap is rejected.
        $tooMany = array_map(fn (int $i): string => 'app-'.$i, range(1, 51));
        $this->actingAs($admin)
            ->from(route('admin.document-vault'))
            ->post(route('admin.document-vault.export-zip'), ['doc_keys' => $tooMany])
            ->assertSessionHasErrors('doc_keys');
    }

    public function test_expiry_reminders_are_idempotent_target_active_admins_only_and_reset_on_date_change(): void
    {
        $activeAdmin = $this->createAdmin(User::ACCOUNT_STATUS_ACTIVE);
        $suspendedAdmin = $this->createAdmin(User::ACCOUNT_STATUS_SUSPENDED);
        $couple = User::factory()->create(['role' => 'couple', 'account_status' => User::ACCOUNT_STATUS_ACTIVE]);

        $vault = app(DocumentVaultService::class);
        $doc = $vault->uploadStandalone([
            'title' => 'Expiring PHI Hygiene Certificate',
            'category' => 'phi_hygiene',
            'classification' => 'internal',
            'expiry_date' => today()->addDays(25)->toDateString(),
        ], UploadedFile::fake()->createWithContent('phi.pdf', '%PDF-1.4 phi'), $activeAdmin);

        // First Artisan run sends 1 notification to active admin only.
        Artisan::call('vault:send-expiry-reminders');
        $this->assertSame(1, $activeAdmin->notifications()->count());
        $this->assertSame(0, $suspendedAdmin->notifications()->count());
        $this->assertSame(0, $couple->notifications()->count());
        $this->assertSame(1, VaultReminderLog::query()->where('vault_document_id', $doc->id)->where('interval_days', 30)->count());

        // Repeat run is completely idempotent (0 new notifications).
        Artisan::call('vault:send-expiry-reminders');
        $this->assertSame(1, $activeAdmin->notifications()->count());

        // Changing expiry date into T-7 cycle enables a valid new reminder.
        $doc->expiry_date = today()->addDays(5)->toDateString();
        $doc->save();

        $this->actingAs($activeAdmin)->post(route('admin.document-vault.reminders.run'))
            ->assertRedirect(route('admin.document-vault'))
            ->assertSessionHas('status');

        $this->assertSame(2, $activeAdmin->notifications()->count());
        $this->assertTrue(app(AuditLogger::class)->verifyChain()['valid']);
    }

    public function test_upload_cleans_up_file_on_database_transaction_failure(): void
    {
        $admin = $this->createAdmin();

        // Trigger a real exception inside the DB transaction after the file has
        // been stored to disk to verify transactional rollback + file cleanup.
        VaultDocumentEvent::creating(function (): void {
            throw new \RuntimeException('Simulated DB/event failure');
        });

        $vault = app(DocumentVaultService::class);
        $file = UploadedFile::fake()->createWithContent('rollback.pdf', '%PDF-1.4 rollback');

        try {
            $vault->uploadStandalone([
                'title' => 'Rollback Test',
                'category' => 'regulatory_ruling',
                'classification' => 'internal',
            ], $file, $admin);
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated DB/event failure', $e->getMessage());
        } finally {
            VaultDocumentEvent::getEventDispatcher()->forget('eloquent.creating: '.VaultDocumentEvent::class);
        }

        $this->assertSame(0, VaultDocument::count());
        $this->assertSame([], Storage::disk('local')->allFiles('document-vault'));
    }

    public function test_future_source_adapter_can_register_without_rewriting_vault_core(): void
    {
        $vault = app(DocumentVaultService::class);
        $customAdapter = new class implements DocumentVaultSourceAdapter
        {
            public function sourceType(): string
            {
                return 'future_insurance_cert';
            }

            public function label(): string
            {
                return 'Future Insurance Certificate';
            }

            public function keyPrefix(): string
            {
                return 'ins';
            }

            public function indexQuery(string $today, string $thirtyDaysAhead): Builder
            {
                return DB::table('vault_documents')->whereRaw('1 = 0')->selectRaw(
                    "'ins-0' AS doc_key, 'future_insurance_cert' AS source_type, 0 AS source_id, NULL AS vault_document_id, '' AS title, '' AS original_name, '' AS mime, 0 AS size, NULL AS checksum_sha256, NULL AS vendor_id, NULL AS vendor_application_id, '' AS organization_name, '' AS br_number, 'vendor_verification' AS category, '' AS regulatory_authority, NULL AS province, NULL AS district, 'internal' AS classification, 'managed' AS source_review_status, 'active' AS overlay_compliance_status, 'verified' AS effective_status, 0 AS is_superseded, 0 AS is_archived, 1 AS version, NULL AS expiry_date, NULL AS ingested_at"
                );
            }

            public function findDetail(int $sourceId): ?array
            {
                return null;
            }

            public function resolvePrivateFile(int $sourceId): ?array
            {
                return null;
            }

            public function isVaultManaged(): bool
            {
                return false;
            }
        };

        $vault->registerAdapter($customAdapter);
        $parsed = $vault->parseDocKey('ins-42');
        $this->assertNotNull($parsed);
        $this->assertSame('future_insurance_cert', $parsed['source_type']);
        $this->assertSame(42, $parsed['source_id']);
        $this->assertSame(0, $vault->baseQuery()->count());
    }
}
