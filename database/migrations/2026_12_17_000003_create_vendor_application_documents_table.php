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
        Schema::create('vendor_application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_application_id')->constrained()->cascadeOnDelete();

            $table->string('document_type', 40)->default('verification_document')->index();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('supersedes_id')
                ->nullable()
                ->constrained('vendor_application_documents')
                ->nullOnDelete();

            $table->string('disk', 32)->default('public');
            $table->string('path', 2048);
            $table->string('original_name')->nullable();
            $table->string('mime', 80)->nullable();
            $table->unsignedBigInteger('size')->default(0);

            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_status', 24)->default('submitted')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->timestamps();

            $table->unique(
                ['vendor_application_id', 'document_type', 'version'],
                'vendor_app_docs_version_unique'
            );
            $table->index(
                ['vendor_application_id', 'document_type', 'review_status'],
                'vendor_app_docs_type_status_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_application_documents');
    }
};
