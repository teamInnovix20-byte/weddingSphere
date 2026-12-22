<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendor_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('vendor_id')->constrained('vendors')->cascadeOnDelete();
            $table->string('name', 120);
            $table->decimal('price', 12, 2);
            $table->string('short_summary', 280);
            $table->string('pricing_unit', 32)->default('per_event');
            $table->decimal('advance_amount', 12, 2)->default(0);
            $table->json('deliverables');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['vendor_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_packages');
    }
};
