<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();

            // Public, unguessable reference shown as the event ID on the audit page.
            $table->ulid('event_id')->unique();

            $table->timestamp('occurred_at')->index();

            // Actor snapshot: kept on the record so the ledger stays readable
            // after the account is renamed or deleted. actor_id deliberately has
            // no foreign key: an ON DELETE SET NULL would rewrite a hashed field.
            $table->string('actor_type', 16)->default('system')->index();
            $table->foreignId('actor_id')->nullable()->index();
            $table->string('actor_name', 120);
            $table->string('actor_role', 80)->nullable();
            $table->string('actor_ref', 40)->nullable();
            $table->string('ip_address', 45)->nullable();

            // Classification used by the audit page filters.
            $table->string('domain', 16)->index();
            $table->string('severity', 16)->default('info')->index();
            $table->string('action', 100)->index();

            // Human-readable event copy.
            $table->string('title', 160);
            $table->string('summary', 255)->nullable();
            $table->text('description')->nullable();

            // The record this event acted upon (booking, vendor, review, ...).
            $table->string('subject_type', 60)->nullable();
            $table->string('subject_id', 60)->nullable();
            $table->string('subject_label', 160)->nullable();
            $table->string('context', 200)->nullable();

            $table->json('metadata')->nullable();

            // Append-only integrity chain (filled by App\Services\AuditLogger).
            $table->string('previous_hash', 64)->nullable();
            $table->string('hash', 64);

            $table->timestamp('created_at')->nullable();

            $table->index(['domain', 'occurred_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
