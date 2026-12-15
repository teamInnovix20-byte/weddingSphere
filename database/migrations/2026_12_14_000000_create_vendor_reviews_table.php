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
        Schema::create('vendor_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('couple_name', 140);
            $table->string('event_meta', 180)->nullable();
            $table->string('title', 160);
            $table->text('body');
            $table->decimal('rating', 3, 2)->default(5.00);
            $table->boolean('is_verified')->default(true);
            $table->timestamps();
        });

        if (Schema::hasTable('vendor_inquiries') && ! Schema::hasColumn('vendor_inquiries', 'event_venue')) {
            Schema::table('vendor_inquiries', function (Blueprint $table) {
                $table->string('event_venue', 180)->nullable()->after('wedding_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('vendor_inquiries') && Schema::hasColumn('vendor_inquiries', 'event_venue')) {
            Schema::table('vendor_inquiries', function (Blueprint $table) {
                $table->dropColumn('event_venue');
            });
        }

        Schema::dropIfExists('vendor_reviews');
    }
};
