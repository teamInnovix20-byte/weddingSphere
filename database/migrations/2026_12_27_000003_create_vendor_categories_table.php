<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the central database-backed registry for WeddingSphere vendor
     * categories. Existing vendor and vendor application category columns are
     * intentionally preserved as stable slug strings to keep cross-module
     * compatibility intact.
     */
    public function up(): void
    {
        Schema::create('vendor_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 80)->unique();
            $table->string('classification', 24)->index();
            $table->text('description')->nullable();
            $table->string('icon', 40)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->index(['classification', 'is_active', 'sort_order'], 'vendor_categories_cls_active_order_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_categories');
    }
};
