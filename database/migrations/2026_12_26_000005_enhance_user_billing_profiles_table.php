<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add manual VAT verification metadata and currency to user_billing_profiles.
     */
    public function up(): void
    {
        Schema::table('user_billing_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('user_billing_profiles', 'vat_verified_at')) {
                $table->timestamp('vat_verified_at')->nullable()->after('vat_number');
            }

            if (! Schema::hasColumn('user_billing_profiles', 'vat_certificate_path')) {
                $table->string('vat_certificate_path')->nullable()->after('vat_verified_at');
            }

            if (! Schema::hasColumn('user_billing_profiles', 'currency')) {
                $table->char('currency', 3)->default('LKR')->after('invoice_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('user_billing_profiles', function (Blueprint $table) {
            $columns = array_filter(
                ['vat_verified_at', 'vat_certificate_path', 'currency'],
                fn (string $column): bool => Schema::hasColumn('user_billing_profiles', $column),
            );

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
