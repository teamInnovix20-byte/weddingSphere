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
        Schema::create('saved_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'vendor_id']);
        });

        Schema::create('vendor_unavailable_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->string('reason', 120)->nullable();
            $table->timestamps();

            $table->unique(['vendor_id', 'date']);
        });

        Schema::create('vendor_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('couple_name', 140);
            $table->string('email');
            $table->string('phone', 30);
            $table->date('wedding_date')->nullable();
            $table->string('package_tier', 60)->nullable();
            $table->text('message');
            $table->string('status', 32)->default('new')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_inquiries');
        Schema::dropIfExists('vendor_unavailable_dates');
        Schema::dropIfExists('saved_vendors');
    }
};
