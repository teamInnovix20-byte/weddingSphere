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
        Schema::create('vendor_applications', function (Blueprint $table) {
            $table->id();

            // Live applications belong to a real vendor profile. Demo records
            // deliberately leave both references null until a later stage.
            $table->foreignId('vendor_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // "live" applications are submitted through registration; the
            // separate application demo cohort uses "application_demo".
            $table->string('record_origin', 24)->default('live')->index();
            $table->string('demo_key', 80)->nullable()->unique();

            $table->string('status', 24)->default('pending')->index();

            // Submitted business snapshot used by the review screen.
            $table->string('business_name', 180)->nullable();
            $table->string('owner_name', 120)->nullable();
            $table->string('headline', 160)->nullable();
            $table->string('vendor_type', 24)->nullable();
            $table->string('category', 64)->nullable()->index();
            $table->string('category_label', 100)->nullable();
            $table->string('location', 80)->nullable();
            $table->string('location_label', 120)->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->text('description')->nullable();
            $table->decimal('starting_price', 14, 2)->nullable();
            $table->string('price_note')->nullable();
            $table->json('highlights')->nullable();
            $table->json('specialties')->nullable();
            $table->text('service_specs')->nullable();
            $table->json('delivery_setup')->nullable();

            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['record_origin', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_applications');
    }
};
