<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create separate Admin oversight tables without altering teammate-owned
     * booking lifecycle tables (`bookings`, `booking_payments`,
     * `booking_status_histories`).
     */
    public function up(): void
    {
        Schema::create('booking_oversights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained('bookings')->cascadeOnDelete();
            $table->boolean('is_flagged')->default(false)->index();
            $table->string('flag_category', 40)->nullable()->index();
            $table->string('flag_reason', 500)->nullable();
            $table->foreignId('flagged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('flagged_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution_note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('booking_oversight_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 24)->default('note');
            $table->string('flag_category', 40)->nullable();
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_oversight_notes');
        Schema::dropIfExists('booking_oversights');
    }
};
