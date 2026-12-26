<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rental_equipment')) {
            Schema::create('rental_equipment', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('sku', 60);
                $table->string('category', 60)->index();
                $table->string('brand', 100)->nullable();
                $table->string('model', 100)->nullable();
                $table->string('unit_label', 32)->default('units');
                $table->unsignedInteger('total_quantity')->default(0);
                $table->unsignedInteger('maintenance_quantity')->default(0);
                $table->unsignedInteger('low_stock_threshold')->default(2);
                $table->decimal('daily_rate', 12, 2)->default(0);
                $table->string('power_spec', 120)->nullable();
                $table->text('technical_specs')->nullable();
                $table->string('image_path', 255)->nullable();
                $table->boolean('is_archived')->default(false)->index();
                $table->timestamps();

                $table->unique(['vendor_id', 'sku']);
                $table->index(['vendor_id', 'is_archived', 'category']);
            });
        }

        if (! Schema::hasTable('rental_maintenance_logs')) {
            Schema::create('rental_maintenance_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('rental_equipment_id')->constrained('rental_equipment')->cascadeOnDelete();
                $table->unsignedInteger('quantity');
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 32)->default('in_progress');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['rental_equipment_id', 'start_date', 'end_date', 'status'], 'rental_maint_lookup_idx');
            });
        }

        if (! Schema::hasTable('rental_reservations')) {
            Schema::create('rental_reservations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->foreignId('vendor_inquiry_id')->nullable()->constrained('vendor_inquiries')->nullOnDelete();
                $table->string('booking_reference', 40);
                $table->string('event_name', 160);
                $table->string('client_name', 140)->nullable();
                $table->string('venue', 180)->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('status', 32)->default('pending')->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['vendor_id', 'booking_reference']);
                $table->index(['vendor_id', 'start_date', 'end_date', 'status'], 'rental_res_range_idx');
            });
        }

        if (! Schema::hasTable('rental_reservation_items')) {
            Schema::create('rental_reservation_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('rental_reservation_id')->constrained('rental_reservations')->cascadeOnDelete();
                $table->foreignId('rental_equipment_id')->constrained('rental_equipment')->cascadeOnDelete();
                $table->unsignedInteger('quantity');
                $table->string('preparation_status', 40)->default('not_started')->index();
                $table->json('checklist')->nullable();
                $table->string('inspection_status', 40)->default('pending');
                $table->text('dispatch_notes')->nullable();
                $table->timestamps();

                $table->unique(['rental_reservation_id', 'rental_equipment_id'], 'rental_res_item_unique');
            });
        }

        if (! Schema::hasTable('rental_packages')) {
            Schema::create('rental_packages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 160);
                $table->text('description')->nullable();
                $table->decimal('package_rate', 12, 2)->default(0);
                $table->json('items')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['vendor_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('rental_delivery_zones')) {
            Schema::create('rental_delivery_zones', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('service_area', 140);
                $table->decimal('base_rate', 12, 2)->default(0);
                $table->string('included_service', 255);
                $table->boolean('is_active')->default(true)->index();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('rental_delivery_settings')) {
            Schema::create('rental_delivery_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->unique()->constrained('vendors')->cascadeOnDelete();
                $table->decimal('fuel_surcharge', 12, 2)->nullable();
                $table->decimal('extra_distance_rate', 12, 2)->nullable();
                $table->decimal('additional_trip_fee', 12, 2)->nullable();
                $table->decimal('crew_charge', 12, 2)->nullable();
                $table->string('crew_requirement', 80)->default('technical_crew_selected');
                $table->text('crew_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_delivery_settings');
        Schema::dropIfExists('rental_delivery_zones');
        Schema::dropIfExists('rental_packages');
        Schema::dropIfExists('rental_reservation_items');
        Schema::dropIfExists('rental_reservations');
        Schema::dropIfExists('rental_maintenance_logs');
        Schema::dropIfExists('rental_equipment');
    }
};
