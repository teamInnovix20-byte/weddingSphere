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
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_party_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_table_id')->nullable()->constrained('guest_tables')->nullOnDelete();

            $table->string('name', 140);
            $table->string('role', 32)->default('primary');
            $table->string('age_group', 16)->default('adult');
            $table->boolean('is_primary_contact')->default(false);
            $table->boolean('is_plus_one')->default(false);

            $table->string('rsvp_status', 16)->default('pending')->index();
            $table->timestamp('responded_at')->nullable();

            $table->json('dietary_requirements')->nullable();
            $table->string('dietary_notes', 255)->nullable();
            $table->string('accessibility_needs', 255)->nullable();
            $table->string('transport_preference', 32)->nullable();
            $table->text('wishes')->nullable();

            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['wedding_id', 'rsvp_status']);
            $table->index(['guest_party_id', 'sort_order']);
            $table->index('guest_table_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guests');
    }
};
