<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create dedicated Admin Document Vault tables alongside existing
     * `vendor_application_documents` without altering or duplicating them.
     */
    public function up(): void
    {
        Schema::create('vault_documents', function (Blueprint $table) {
            $table->id();

            // Hybrid source identity: standalone `vault_managed` or external
            // overlay (e.g. `vendor_application_document`).
            $table->string('source_type', 48)->index();
            $table->unsignedBigInteger('source_id')->nullable();

            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('vendors')
                ->nullOnDelete();

            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('category', 48)->index();
            $table->string('regulatory_authority', 120)->nullable();
            $table->string('province', 40)->nullable()->index();
            $table->string('district', 40)->nullable()->index();
            $table->string('classification', 32)->default('internal')->index();
            $table->string('compliance_status', 32)->default('active')->index();
            $table->text('compliance_note')->nullable();
            $table->date('expiry_date')->nullable()->index();

            // Private standalone file metadata (NULL for external overlays).
            $table->string('disk', 32)->nullable();
            $table->string('path', 2048)->nullable();
            $table->string('original_name', 255)->nullable();
            $table->string('mime', 80)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->char('checksum_sha256', 64)->nullable()->index();

            $table->unsignedInteger('version')->default(1);
            $table->foreignId('supersedes_id')
                ->nullable()
                ->constrained('vault_documents')
                ->nullOnDelete();
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('archived_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'vault_documents_source_unique');
            $table->index(['source_type', 'archived_at', 'compliance_status'], 'vault_documents_lookup_index');
            $table->index(['category', 'compliance_status'], 'vault_documents_category_status_index');
        });

        Schema::create('vault_document_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_document_id')
                ->constrained('vault_documents')
                ->restrictOnDelete();
            $table->string('event_type', 48)->index();
            $table->foreignId('actor_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('actor_name', 120);
            $table->string('actor_role', 40)->nullable();
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['vault_document_id', 'created_at'], 'vault_doc_events_timeline_index');
        });

        Schema::create('vault_reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vault_document_id')
                ->constrained('vault_documents')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('interval_days');
            $table->date('expiry_date_snapshot');
            $table->unsignedInteger('recipient_count')->default(0);
            $table->timestamp('sent_at')->useCurrent();

            $table->unique(
                ['vault_document_id', 'interval_days', 'expiry_date_snapshot'],
                'vault_reminder_logs_idempotency_unique'
            );
            $table->index(['sent_at'], 'vault_reminder_logs_sent_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vault_reminder_logs');
        Schema::dropIfExists('vault_document_events');
        Schema::dropIfExists('vault_documents');
    }
};
