<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add global platform fee settings, per-category commission override column,
     * vendor review moderation columns, and the moderation/dispute reports queue.
     */
    public function up(): void
    {
        if (! Schema::hasTable('platform_settings')) {
            Schema::create('platform_settings', function (Blueprint $table): void {
                $table->id();
                $table->decimal('default_commission_rate', 5, 2)->default(5.00);
                $table->decimal('deposit_percentage', 5, 2)->default(20.00);
                $table->decimal('vat_rate', 5, 2)->default(0.00);
                $table->decimal('min_payout_amount', 12, 2)->default(5000.00);
                $table->string('escrow_release_schedule', 220)->default('50% advance on booking confirmation, 50% balance 48h post-ceremony');
                $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('vendor_categories') && ! Schema::hasColumn('vendor_categories', 'commission_rate')) {
            Schema::table('vendor_categories', function (Blueprint $table): void {
                $table->decimal('commission_rate', 5, 2)->nullable()->after('sort_order');
            });
        }

        if (Schema::hasTable('vendor_reviews')) {
            Schema::table('vendor_reviews', function (Blueprint $table): void {
                if (! Schema::hasColumn('vendor_reviews', 'moderation_status')) {
                    $table->string('moderation_status', 24)->default('published')->after('is_verified')->index();
                }
                if (! Schema::hasColumn('vendor_reviews', 'moderation_note')) {
                    $table->string('moderation_note', 500)->nullable()->after('moderation_status');
                }
                if (! Schema::hasColumn('vendor_reviews', 'moderated_by_id')) {
                    $table->foreignId('moderated_by_id')->nullable()->after('moderation_note')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('vendor_reviews', 'moderated_at')) {
                    $table->timestamp('moderated_at')->nullable()->after('moderated_by_id');
                }
            });
        }

        if (! Schema::hasTable('moderation_reports')) {
            Schema::create('moderation_reports', function (Blueprint $table): void {
                $table->id();
                $table->string('reference_code', 32)->unique();
                $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('target_type', 32)->index();
                $table->unsignedBigInteger('target_id')->nullable()->index();
                $table->foreignId('vendor_id')->nullable()->constrained('vendors')->nullOnDelete();
                $table->foreignId('vendor_review_id')->nullable()->constrained('vendor_reviews')->nullOnDelete();
                $table->string('category', 48)->index();
                $table->string('severity', 16)->default('medium')->index();
                $table->string('status', 24)->default('open')->index();
                $table->string('title', 180);
                $table->text('description');
                $table->string('resolution_action', 48)->nullable();
                $table->text('resolution_note')->nullable();
                $table->foreignId('resolved_by_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'severity', 'created_at'], 'moderation_reports_queue_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moderation_reports');

        if (Schema::hasTable('vendor_reviews')) {
            Schema::table('vendor_reviews', function (Blueprint $table): void {
                if (Schema::hasColumn('vendor_reviews', 'moderated_by_id')) {
                    $table->dropConstrainedForeignId('moderated_by_id');
                }
                foreach (['moderated_at', 'moderation_note', 'moderation_status'] as $col) {
                    if (Schema::hasColumn('vendor_reviews', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('vendor_categories') && Schema::hasColumn('vendor_categories', 'commission_rate')) {
            Schema::table('vendor_categories', function (Blueprint $table): void {
                $table->dropColumn('commission_rate');
            });
        }

        Schema::dropIfExists('platform_settings');
    }
};
