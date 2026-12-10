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
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('vendor_type', 24)->default('portfolio')->after('slug')->index();
            $table->json('specialties')->nullable()->after('highlights');
            $table->text('service_specs')->nullable()->after('specialties');
            $table->json('delivery_setup')->nullable()->after('service_specs');
            $table->json('starter_samples')->nullable()->after('cover_image_path');
            $table->string('verification_doc_path', 2048)->nullable()->after('business_registration_no');
            $table->timestamp('terms_accepted_at')->nullable()->after('is_featured');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropColumn([
                'vendor_type',
                'specialties',
                'service_specs',
                'delivery_setup',
                'starter_samples',
                'verification_doc_path',
                'terms_accepted_at',
            ]);
        });
    }
};
