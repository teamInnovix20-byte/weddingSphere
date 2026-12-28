<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend existing vendor_packages safely with performance-service metadata
        if (Schema::hasTable('vendor_packages')) {
            Schema::table('vendor_packages', function (Blueprint $table): void {
                if (! Schema::hasColumn('vendor_packages', 'service_category')) {
                    $table->string('service_category', 80)->nullable()->after('name')->index();
                }
                if (! Schema::hasColumn('vendor_packages', 'package_status')) {
                    $table->string('package_status', 32)->default('active')->after('is_active')->index();
                }
                if (! Schema::hasColumn('vendor_packages', 'image_path')) {
                    $table->string('image_path', 255)->nullable()->after('short_summary');
                }
                if (! Schema::hasColumn('vendor_packages', 'artistes_count')) {
                    $table->unsignedInteger('artistes_count')->default(1)->after('image_path');
                }
                if (! Schema::hasColumn('vendor_packages', 'crew_count')) {
                    $table->unsignedInteger('crew_count')->default(0)->after('artistes_count');
                }
                if (! Schema::hasColumn('vendor_packages', 'duration_hours')) {
                    $table->decimal('duration_hours', 5, 2)->nullable()->after('crew_count');
                }
                if (! Schema::hasColumn('vendor_packages', 'duration_label')) {
                    $table->string('duration_label', 100)->nullable()->after('duration_hours');
                }
                if (! Schema::hasColumn('vendor_packages', 'repertoire_type')) {
                    $table->string('repertoire_type', 160)->nullable()->after('duration_label');
                }
                if (! Schema::hasColumn('vendor_packages', 'overtime_rate')) {
                    $table->decimal('overtime_rate', 12, 2)->nullable()->after('price');
                }
                if (! Schema::hasColumn('vendor_packages', 'included_equipment')) {
                    $table->json('included_equipment')->nullable()->after('deliverables');
                }
                if (! Schema::hasColumn('vendor_packages', 'setlist')) {
                    $table->json('setlist')->nullable()->after('included_equipment');
                }
                if (! Schema::hasColumn('vendor_packages', 'is_archived')) {
                    $table->boolean('is_archived')->default(false)->after('sort_order')->index();
                }
                if (! Schema::hasColumn('vendor_packages', 'archived_at')) {
                    $table->timestamp('archived_at')->nullable()->after('is_archived');
                }
            });
        }

        // 2. Vendor-scoped custom service categories
        if (! Schema::hasTable('service_categories')) {
            Schema::create('service_categories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('slug', 80);
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['vendor_id', 'slug'], 'service_categories_vendor_slug_unique');
            });
        }

        // 3. Artistes & Technical Crew Roster
        if (! Schema::hasTable('service_roster_members')) {
            Schema::create('service_roster_members', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 140);
                $table->string('primary_discipline', 160);
                $table->string('member_type', 24)->default('artiste')->index(); // artiste | crew
                $table->unsignedSmallInteger('experience_years')->default(0);
                $table->string('credentials', 255)->nullable();
                $table->string('email', 160)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('photo_path', 255)->nullable();
                $table->string('availability_status', 32)->default('available')->index(); // available|assigned|confirmed|on_standby|unavailable
                $table->foreignId('default_backup_member_id')->nullable()->constrained('service_roster_members')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->boolean('is_archived')->default(false)->index();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'is_archived', 'availability_status'], 'service_roster_vendor_status_idx');
            });
        }

        // 4. Package <-> Roster Member Pivot
        if (! Schema::hasTable('service_package_roster_member')) {
            Schema::create('service_package_roster_member', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_package_id')->constrained('vendor_packages')->cascadeOnDelete();
                $table->foreignId('service_roster_member_id')->constrained('service_roster_members')->cascadeOnDelete();
                $table->string('role_in_package', 120)->nullable();
                $table->boolean('is_lead')->default(false);
                $table->timestamps();

                $table->unique(['vendor_package_id', 'service_roster_member_id'], 'svc_pkg_roster_unique');
            });
        }

        // 5. Event Performance Assignments (Integrated with vendor_inquiries, vendor_packages & calendar)
        if (! Schema::hasTable('service_event_assignments')) {
            Schema::create('service_event_assignments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_inquiry_id')->nullable()->constrained('vendor_inquiries')->nullOnDelete();
                $table->foreignId('vendor_package_id')->nullable()->constrained('vendor_packages')->nullOnDelete();
                $table->string('booking_reference', 40)->index();
                $table->string('event_name', 160);
                $table->string('client_name', 140)->nullable();
                $table->string('venue', 180)->nullable();
                $table->date('event_date')->index();
                $table->string('start_time', 10)->default('08:00');
                $table->string('end_time', 10)->default('12:00');
                $table->string('status', 32)->default('assigned')->index(); // assigned|confirmed|on_standby|cancelled|completed
                $table->string('booked_package_name', 160)->nullable();
                $table->decimal('booked_package_price', 12, 2)->default(0);
                $table->decimal('booked_overtime_rate', 12, 2)->default(0);
                $table->decimal('overtime_hours', 5, 2)->default(0);
                $table->decimal('overtime_total', 12, 2)->default(0);
                $table->decimal('total_price', 12, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'event_date', 'status'], 'svc_event_vendor_date_status_idx');
            });
        }

        // 6. Performer & Backup Assignments per Event (with replacement history)
        if (! Schema::hasTable('service_event_performers')) {
            Schema::create('service_event_performers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('service_event_assignment_id')->constrained('service_event_assignments')->cascadeOnDelete();
                $table->foreignId('service_roster_member_id')->constrained('service_roster_members')->cascadeOnDelete();
                $table->foreignId('backup_member_id')->nullable()->constrained('service_roster_members')->nullOnDelete();
                $table->foreignId('replaced_member_id')->nullable()->constrained('service_roster_members')->nullOnDelete();
                $table->string('assignment_role', 120)->nullable();
                $table->string('status', 32)->default('assigned')->index(); // assigned|confirmed|on_standby|unavailable|replaced
                $table->string('replacement_reason', 255)->nullable();
                $table->timestamp('replaced_at')->nullable();
                $table->timestamps();

                $table->unique(['service_event_assignment_id', 'service_roster_member_id'], 'svc_event_perf_unique');
            });
        }

        // 7. Stage & Green Room Requirements (vendor default, package-specific, or event-specific)
        if (! Schema::hasTable('service_technical_requirements')) {
            Schema::create('service_technical_requirements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_package_id')->nullable()->constrained('vendor_packages')->nullOnDelete();
                $table->foreignId('service_event_assignment_id')->nullable()->constrained('service_event_assignments')->nullOnDelete();
                $table->string('title', 140)->default('Stage & Green Room Specifications');
                $table->string('stage_dimensions', 255)->nullable();
                $table->string('power_requirements', 255)->nullable();
                $table->string('dressing_room_requirements', 255)->nullable();
                $table->string('green_room_facilities', 255)->nullable();
                $table->string('hospitality_requirements', 255)->nullable();
                $table->string('venue_approval_status', 32)->default('pending')->index(); // pending|sent|approved|revision_requested
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'vendor_package_id', 'service_event_assignment_id'], 'svc_tech_req_scope_idx');
            });
        }

        // 8. Audio Patch & RF Channel List
        if (! Schema::hasTable('service_audio_channels')) {
            Schema::create('service_audio_channels', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_package_id')->nullable()->constrained('vendor_packages')->nullOnDelete();
                $table->foreignId('service_event_assignment_id')->nullable()->constrained('service_event_assignments')->nullOnDelete();
                $table->unsignedSmallInteger('channel_number')->default(1);
                $table->string('instrument_source', 140);
                $table->string('microphone_requirement', 160);
                $table->string('wireless_rf_details', 160)->nullable();
                $table->string('monitor_mix', 140)->nullable();
                $table->string('technical_notes', 255)->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'channel_number'], 'svc_audio_vendor_ch_idx');
            });
        }

        // 9. Poruwa & Nekath Performance Schedule
        if (! Schema::hasTable('service_performance_schedules')) {
            Schema::create('service_performance_schedules', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_package_id')->nullable()->constrained('vendor_packages')->nullOnDelete();
                $table->foreignId('service_event_assignment_id')->nullable()->constrained('service_event_assignments')->nullOnDelete();
                $table->unsignedSmallInteger('sequence_order')->default(1);
                $table->string('timing_label', 60);
                $table->string('cue_title', 160);
                $table->string('cue_category', 40)->default('poruwa_ceremony'); // preparation|processional|jayamangala_gatha|poruwa_ceremony|reception|general
                $table->text('instructions')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'sequence_order'], 'svc_sched_vendor_seq_idx');
            });
        }

        // PostgreSQL non-negative monetary & count integrity constraints
        if (DB::getDriverName() === 'pgsql') {
            $constraints = [
                ['vendor_packages', 'vp_overtime_rate_non_neg', 'overtime_rate IS NULL OR overtime_rate >= 0'],
                ['vendor_packages', 'vp_duration_hours_non_neg', 'duration_hours IS NULL OR duration_hours >= 0'],
                ['service_event_assignments', 'sea_booked_price_non_neg', 'booked_package_price >= 0'],
                ['service_event_assignments', 'sea_overtime_hours_non_neg', 'overtime_hours >= 0'],
                ['service_event_assignments', 'sea_total_price_non_neg', 'total_price >= 0'],
            ];

            foreach ($constraints as [$tableName, $name, $expr]) {
                DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$name}') THEN ALTER TABLE {$tableName} ADD CONSTRAINT {$name} CHECK ({$expr}); END IF; END $$;");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ([
                ['service_event_assignments', 'sea_total_price_non_neg'],
                ['service_event_assignments', 'sea_overtime_hours_non_neg'],
                ['service_event_assignments', 'sea_booked_price_non_neg'],
                ['vendor_packages', 'vp_duration_hours_non_neg'],
                ['vendor_packages', 'vp_overtime_rate_non_neg'],
            ] as [$tableName, $name]) {
                if (Schema::hasTable($tableName)) {
                    DB::statement("ALTER TABLE {$tableName} DROP CONSTRAINT IF EXISTS {$name}");
                }
            }
        }

        Schema::dropIfExists('service_performance_schedules');
        Schema::dropIfExists('service_audio_channels');
        Schema::dropIfExists('service_technical_requirements');
        Schema::dropIfExists('service_event_performers');
        Schema::dropIfExists('service_event_assignments');
        Schema::dropIfExists('service_package_roster_member');
        Schema::dropIfExists('service_roster_members');
        Schema::dropIfExists('service_categories');

        if (Schema::hasTable('vendor_packages')) {
            Schema::table('vendor_packages', function (Blueprint $table): void {
                $dropCols = array_values(array_filter([
                    'service_category',
                    'package_status',
                    'image_path',
                    'artistes_count',
                    'crew_count',
                    'duration_hours',
                    'duration_label',
                    'repertoire_type',
                    'overtime_rate',
                    'included_equipment',
                    'setlist',
                    'is_archived',
                    'archived_at',
                ], fn (string $col) => Schema::hasColumn('vendor_packages', $col)));

                if ($dropCols !== []) {
                    $table->dropColumn($dropCols);
                }
            });
        }
    }
};
