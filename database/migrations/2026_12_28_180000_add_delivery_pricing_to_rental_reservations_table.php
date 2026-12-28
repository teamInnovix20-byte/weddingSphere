<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rental_reservations')) {
            return;
        }

        Schema::table('rental_reservations', function (Blueprint $table): void {
            if (! Schema::hasColumn('rental_reservations', 'rental_delivery_zone_id')) {
                $table->foreignId('rental_delivery_zone_id')
                    ->nullable()
                    ->after('venue')
                    ->constrained('rental_delivery_zones')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('rental_reservations', 'delivery_zone_name')) {
                $table->string('delivery_zone_name', 140)->nullable()->after('rental_delivery_zone_id');
            }
            if (! Schema::hasColumn('rental_reservations', 'delivery_configured')) {
                $table->boolean('delivery_configured')->default(false)->after('delivery_zone_name');
            }
            if (! Schema::hasColumn('rental_reservations', 'delivery_base_rate')) {
                $table->decimal('delivery_base_rate', 12, 2)->nullable()->after('delivery_configured');
            }
            if (! Schema::hasColumn('rental_reservations', 'apply_fuel_surcharge')) {
                $table->boolean('apply_fuel_surcharge')->default(false)->after('delivery_base_rate');
            }
            if (! Schema::hasColumn('rental_reservations', 'fuel_surcharge_rate')) {
                $table->decimal('fuel_surcharge_rate', 12, 2)->nullable()->after('apply_fuel_surcharge');
            }
            if (! Schema::hasColumn('rental_reservations', 'applied_fuel_surcharge')) {
                $table->decimal('applied_fuel_surcharge', 12, 2)->default(0)->after('fuel_surcharge_rate');
            }
            if (! Schema::hasColumn('rental_reservations', 'extra_distance_km')) {
                $table->decimal('extra_distance_km', 8, 2)->default(0)->after('applied_fuel_surcharge');
            }
            if (! Schema::hasColumn('rental_reservations', 'extra_distance_rate')) {
                $table->decimal('extra_distance_rate', 12, 2)->nullable()->after('extra_distance_km');
            }
            if (! Schema::hasColumn('rental_reservations', 'applied_extra_distance_cost')) {
                $table->decimal('applied_extra_distance_cost', 12, 2)->default(0)->after('extra_distance_rate');
            }
            if (! Schema::hasColumn('rental_reservations', 'additional_trips')) {
                $table->unsignedInteger('additional_trips')->default(0)->after('applied_extra_distance_cost');
            }
            if (! Schema::hasColumn('rental_reservations', 'additional_trip_rate')) {
                $table->decimal('additional_trip_rate', 12, 2)->nullable()->after('additional_trips');
            }
            if (! Schema::hasColumn('rental_reservations', 'applied_additional_trip_cost')) {
                $table->decimal('applied_additional_trip_cost', 12, 2)->default(0)->after('additional_trip_rate');
            }
            if (! Schema::hasColumn('rental_reservations', 'crew_requirement')) {
                $table->string('crew_requirement', 80)->nullable()->after('applied_additional_trip_cost');
            }
            if (! Schema::hasColumn('rental_reservations', 'crew_quantity')) {
                $table->unsignedInteger('crew_quantity')->default(0)->after('crew_requirement');
            }
            if (! Schema::hasColumn('rental_reservations', 'crew_dispatch_enabled')) {
                $table->boolean('crew_dispatch_enabled')->default(false)->after('crew_quantity');
            }
            if (! Schema::hasColumn('rental_reservations', 'crew_charge_rate')) {
                $table->decimal('crew_charge_rate', 12, 2)->nullable()->after('crew_dispatch_enabled');
            }
            if (! Schema::hasColumn('rental_reservations', 'applied_crew_charge')) {
                $table->decimal('applied_crew_charge', 12, 2)->default(0)->after('crew_charge_rate');
            }
            if (! Schema::hasColumn('rental_reservations', 'crew_notes')) {
                $table->text('crew_notes')->nullable()->after('applied_crew_charge');
            }
            if (! Schema::hasColumn('rental_reservations', 'delivery_total')) {
                $table->decimal('delivery_total', 12, 2)->default(0)->after('crew_notes');
            }
            if (! Schema::hasColumn('rental_reservations', 'grand_total')) {
                $table->decimal('grand_total', 12, 2)->nullable()->after('delivery_total');
            }
            if (! Schema::hasColumn('rental_reservations', 'delivery_saved_at')) {
                $table->timestamp('delivery_saved_at')->nullable()->after('grand_total');
            }
        });

        // PostgreSQL non-negative integrity constraints (safe, additive)
        if (DB::getDriverName() === 'pgsql') {
            $constraints = [
                'rental_res_delivery_base_non_neg' => 'delivery_base_rate IS NULL OR delivery_base_rate >= 0',
                'rental_res_extra_km_non_neg' => 'extra_distance_km >= 0',
                'rental_res_extra_trips_non_neg' => 'additional_trips >= 0',
                'rental_res_crew_qty_non_neg' => 'crew_quantity >= 0',
                'rental_res_delivery_total_non_neg' => 'delivery_total >= 0',
                'rental_res_grand_total_non_neg' => 'grand_total IS NULL OR grand_total >= 0',
            ];

            foreach ($constraints as $name => $expr) {
                DB::statement("DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = '{$name}') THEN ALTER TABLE rental_reservations ADD CONSTRAINT {$name} CHECK ({$expr}); END IF; END $$;");
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('rental_reservations')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            foreach ([
                'rental_res_delivery_base_non_neg',
                'rental_res_extra_km_non_neg',
                'rental_res_extra_trips_non_neg',
                'rental_res_crew_qty_non_neg',
                'rental_res_delivery_total_non_neg',
                'rental_res_grand_total_non_neg',
            ] as $name) {
                DB::statement("ALTER TABLE rental_reservations DROP CONSTRAINT IF EXISTS {$name}");
            }
        }

        Schema::table('rental_reservations', function (Blueprint $table): void {
            if (Schema::hasColumn('rental_reservations', 'rental_delivery_zone_id')) {
                $table->dropConstrainedForeignId('rental_delivery_zone_id');
            }

            $dropCols = array_values(array_filter([
                'delivery_zone_name',
                'delivery_configured',
                'delivery_base_rate',
                'apply_fuel_surcharge',
                'fuel_surcharge_rate',
                'applied_fuel_surcharge',
                'extra_distance_km',
                'extra_distance_rate',
                'applied_extra_distance_cost',
                'additional_trips',
                'additional_trip_rate',
                'applied_additional_trip_cost',
                'crew_requirement',
                'crew_quantity',
                'crew_dispatch_enabled',
                'crew_charge_rate',
                'applied_crew_charge',
                'crew_notes',
                'delivery_total',
                'grand_total',
                'delivery_saved_at',
            ], fn (string $col) => Schema::hasColumn('rental_reservations', $col)));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
