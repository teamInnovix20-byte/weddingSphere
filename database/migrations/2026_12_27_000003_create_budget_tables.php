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
        Schema::create('budget_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('slug', 120);
            $table->string('icon', 40)->default('tag');
            $table->string('color', 32)->default('bg-wine');
            $table->decimal('allocated_amount', 14, 2)->default(0);
            $table->string('vendor_note', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['wedding_id', 'slug']);
            $table->index(['wedding_id', 'sort_order']);
        });

        Schema::create('budget_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('budget_category_id')
                ->nullable()
                ->constrained('budget_categories')
                ->nullOnDelete();
            $table->foreignId('vendor_id')
                ->nullable()
                ->constrained('vendors')
                ->nullOnDelete();
            $table->string('description', 255);
            $table->string('reference', 120)->nullable();
            $table->string('vendor_name', 160)->nullable();
            $table->decimal('amount', 14, 2);
            $table->string('status', 24)->default('pending');
            $table->date('due_date')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('receipt_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['wedding_id', 'status']);
            $table->index(['wedding_id', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('budget_expenses');
        Schema::dropIfExists('budget_categories');
    }
};
