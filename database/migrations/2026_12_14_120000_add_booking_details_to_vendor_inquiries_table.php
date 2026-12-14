<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_inquiries', function (Blueprint $table) {
            $table->string('reference_code', 32)->nullable()->unique()->after('id');
            $table->string('package_name', 160)->nullable()->after('package_tier');
            $table->decimal('package_price', 14, 2)->default(0)->after('package_name');
            $table->decimal('deposit_amount', 14, 2)->default(0)->after('package_price');
            $table->timestamp('responded_at')->nullable()->after('status');
        });

        // Backfill reference codes for any existing inquiries
        $existing = DB::table('vendor_inquiries')->whereNull('reference_code')->get(['id', 'created_at']);
        foreach ($existing as $row) {
            $year = $row->created_at ? date('Y', strtotime((string) $row->created_at)) : date('Y');
            DB::table('vendor_inquiries')
                ->where('id', $row->id)
                ->update([
                    'reference_code' => sprintf('WS-INQ-%s-%04d', $year, $row->id),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendor_inquiries', function (Blueprint $table) {
            $table->dropColumn([
                'reference_code',
                'package_name',
                'package_price',
                'deposit_amount',
                'responded_at',
            ]);
        });
    }
};
