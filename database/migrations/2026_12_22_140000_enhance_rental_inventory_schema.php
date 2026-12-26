<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Dedicated equipment categories table (vendor-scoped custom + seeded categories)
        if (! Schema::hasTable('rental_categories')) {
            Schema::create('rental_categories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
                $table->string('name', 100);
                $table->string('slug', 60);
                $table->string('description', 255)->nullable();
                $table->string('icon', 40)->default('package');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->unique(['vendor_id', 'slug']);
                $table->index(['vendor_id', 'is_active']);
            });
        }

        // 2. Enhance rental_equipment with category FK, description, and archive timestamp
        Schema::table('rental_equipment', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_equipment', 'rental_category_id')) {
                $table->foreignId('rental_category_id')
                    ->nullable()
                    ->after('vendor_id')
                    ->constrained('rental_categories')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('rental_equipment', 'description')) {
                $table->text('description')->nullable()->after('model');
            }
            if (! Schema::hasColumn('rental_equipment', 'archived_at')) {
                $table->timestamp('archived_at')->nullable()->after('is_archived');
            }
        });

        // 3. Enhance rental_reservations with optional customer user_id and tentative hold expiration
        Schema::table('rental_reservations', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_reservations', 'user_id')) {
                $table->foreignId('user_id')
                    ->nullable()
                    ->after('vendor_inquiry_id')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('rental_reservations', 'hold_expires_at')) {
                $table->timestamp('hold_expires_at')->nullable()->after('status')->index();
            }
        });

        // 4. Enhance rental_reservation_items with booked rate snapshot, line total, and completion/dispatch timestamps
        Schema::table('rental_reservation_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_reservation_items', 'unit_rate')) {
                $table->decimal('unit_rate', 12, 2)->default(0)->after('quantity');
            }
            if (! Schema::hasColumn('rental_reservation_items', 'line_total')) {
                $table->decimal('line_total', 12, 2)->default(0)->after('unit_rate');
            }
            if (! Schema::hasColumn('rental_reservation_items', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('dispatch_notes');
            }
            if (! Schema::hasColumn('rental_reservation_items', 'dispatched_at')) {
                $table->timestamp('dispatched_at')->nullable()->after('completed_at');
            }
        });

        // 5. Enhance rental_maintenance_logs with maintenance type & completion timestamp
        Schema::table('rental_maintenance_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_maintenance_logs', 'maintenance_type')) {
                $table->string('maintenance_type', 60)->default('routine_service')->after('rental_equipment_id');
            }
            if (! Schema::hasColumn('rental_maintenance_logs', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('notes');
            }
        });

        // 6. Normalized rental_package_items pivot table
        if (! Schema::hasTable('rental_package_items')) {
            Schema::create('rental_package_items', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('rental_package_id')->constrained('rental_packages')->cascadeOnDelete();
                $table->foreignId('rental_equipment_id')->constrained('rental_equipment')->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();

                $table->unique(['rental_package_id', 'rental_equipment_id'], 'rental_pkg_item_unique');
            });
        }

        // 7. Enhance rental_delivery_settings with minimum crew quantity & crew active flag
        Schema::table('rental_delivery_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_delivery_settings', 'min_crew_quantity')) {
                $table->unsignedSmallInteger('min_crew_quantity')->default(1)->after('crew_requirement');
            }
            if (! Schema::hasColumn('rental_delivery_settings', 'crew_active')) {
                $table->boolean('crew_active')->default(true)->after('min_crew_quantity');
            }
        });

        // 8. Safe backfill of normalized rental_package_items & reservation item unit_rate/line_total
        $this->backfillExistingData();

        // 9. Add PostgreSQL CHECK constraints safely (skipped on SQLite in-memory tests)
        if (DB::getDriverName() === 'pgsql') {
            $constraints = [
                'rental_equipment' => [
                    'chk_rental_equipment_quantities' => 'total_quantity >= 0 AND maintenance_quantity >= 0 AND daily_rate >= 0',
                ],
                'rental_reservations' => [
                    'chk_rental_reservations_dates' => 'end_date >= start_date',
                ],
                'rental_reservation_items' => [
                    'chk_rental_res_items_qty_rate' => 'quantity > 0 AND unit_rate >= 0 AND line_total >= 0',
                ],
                'rental_maintenance_logs' => [
                    'chk_rental_maint_qty_dates' => 'quantity > 0 AND end_date >= start_date',
                ],
                'rental_package_items' => [
                    'chk_rental_pkg_items_qty' => 'quantity > 0',
                ],
                'rental_delivery_zones' => [
                    'chk_rental_delivery_zones_rate' => 'base_rate >= 0',
                ],
            ];

            foreach ($constraints as $table => $checks) {
                foreach ($checks as $name => $expr) {
                    $exists = DB::selectOne(
                        'SELECT 1 FROM pg_constraint WHERE conname = ?',
                        [$name]
                    );
                    if (! $exists) {
                        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expr})");
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ([
                ['rental_equipment', 'chk_rental_equipment_quantities'],
                ['rental_reservations', 'chk_rental_reservations_dates'],
                ['rental_reservation_items', 'chk_rental_res_items_qty_rate'],
                ['rental_maintenance_logs', 'chk_rental_maint_qty_dates'],
                ['rental_package_items', 'chk_rental_pkg_items_qty'],
                ['rental_delivery_zones', 'chk_rental_delivery_zones_rate'],
            ] as [$table, $name]) {
                DB::statement("ALTER TABLE {$table} DROP CONSTRAINT IF EXISTS {$name}");
            }
        }

        Schema::dropIfExists('rental_package_items');

        Schema::table('rental_delivery_settings', function (Blueprint $table): void {
            foreach (['min_crew_quantity', 'crew_active'] as $col) {
                if (Schema::hasColumn('rental_delivery_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('rental_maintenance_logs', function (Blueprint $table): void {
            foreach (['maintenance_type', 'completed_at'] as $col) {
                if (Schema::hasColumn('rental_maintenance_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('rental_reservation_items', function (Blueprint $table): void {
            foreach (['unit_rate', 'line_total', 'completed_at', 'dispatched_at'] as $col) {
                if (Schema::hasColumn('rental_reservation_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('rental_reservations', function (Blueprint $table): void {
            if (Schema::hasColumn('rental_reservations', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            if (Schema::hasColumn('rental_reservations', 'hold_expires_at')) {
                $table->dropColumn('hold_expires_at');
            }
        });

        Schema::table('rental_equipment', function (Blueprint $table): void {
            if (Schema::hasColumn('rental_equipment', 'rental_category_id')) {
                $table->dropConstrainedForeignId('rental_category_id');
            }
            foreach (['description', 'archived_at'] as $col) {
                if (Schema::hasColumn('rental_equipment', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('rental_categories');
    }

    private function backfillExistingData(): void
    {
        // Backfill normalized rental_package_items from existing JSON items
        $packages = DB::table('rental_packages')->get(['id', 'items']);
        foreach ($packages as $pkg) {
            $decoded = is_string($pkg->items) ? json_decode($pkg->items, true) : null;
            if (! is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $entry) {
                $eqId = (int) ($entry['equipment_id'] ?? 0);
                $qty = max(1, (int) ($entry['quantity'] ?? 1));
                if ($eqId <= 0) {
                    continue;
                }
                if (! DB::table('rental_equipment')->where('id', $eqId)->exists()) {
                    continue;
                }
                DB::table('rental_package_items')->updateOrInsert(
                    ['rental_package_id' => $pkg->id, 'rental_equipment_id' => $eqId],
                    ['quantity' => $qty, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // Backfill booked unit_rate & line_total on existing rental_reservation_items
        $resItems = DB::table('rental_reservation_items')
            ->join('rental_equipment', 'rental_equipment.id', '=', 'rental_reservation_items.rental_equipment_id')
            ->join('rental_reservations', 'rental_reservations.id', '=', 'rental_reservation_items.rental_reservation_id')
            ->where('rental_reservation_items.unit_rate', 0)
            ->get([
                'rental_reservation_items.id',
                'rental_reservation_items.quantity',
                'rental_equipment.daily_rate',
                'rental_reservations.start_date',
                'rental_reservations.end_date',
            ]);

        foreach ($resItems as $row) {
            $days = max(1, (int) ((strtotime($row->end_date) - strtotime($row->start_date)) / 86400) + 1);
            $unitRate = (float) $row->daily_rate;
            $lineTotal = round($unitRate * (int) $row->quantity * $days, 2);

            DB::table('rental_reservation_items')
                ->where('id', $row->id)
                ->update([
                    'unit_rate' => $unitRate,
                    'line_total' => $lineTotal,
                ]);
        }
    }
};
