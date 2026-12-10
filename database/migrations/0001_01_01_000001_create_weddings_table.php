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
        Schema::create('weddings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('bride_name')->nullable();
            $table->string('groom_name')->nullable();
            $table->date('wedding_date')->nullable()->index();
            $table->string('nekath_time', 64)->nullable();
            $table->string('ceremony_type', 64)->default('poruwa');
            $table->string('venue_name')->nullable();
            $table->string('location', 120)->nullable()->index();
            $table->string('theme')->nullable();
            $table->unsignedInteger('guest_count_target')->default(0);
            $table->decimal('total_budget', 14, 2)->default(0);
            $table->string('currency', 3)->default('LKR');
            $table->string('status', 32)->default('planning')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('weddings');
    }
};
