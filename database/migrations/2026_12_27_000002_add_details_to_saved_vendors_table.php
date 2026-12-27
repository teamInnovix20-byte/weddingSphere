<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend the existing saved_vendors table with optional package & private note fields.
     */
    public function up(): void
    {
        Schema::table('saved_vendors', function (Blueprint $table) {
            if (! Schema::hasColumn('saved_vendors', 'vendor_package_id')) {
                $table->foreignId('vendor_package_id')
                    ->nullable()
                    ->after('vendor_id')
                    ->constrained('vendor_packages')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('saved_vendors', 'notes')) {
                $table->text('notes')->nullable()->after('vendor_package_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saved_vendors', function (Blueprint $table) {
            if (Schema::hasColumn('saved_vendors', 'vendor_package_id')) {
                $table->dropConstrainedForeignId('vendor_package_id');
            }

            if (Schema::hasColumn('saved_vendors', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};
