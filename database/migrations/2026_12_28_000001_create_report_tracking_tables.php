<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vendor_views')) {
            Schema::create('vendor_views', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('view_count')->default(1);
                $table->timestamp('first_viewed_at')->nullable();
                $table->timestamp('last_viewed_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'vendor_id']);
                $table->index(['vendor_id', 'last_viewed_at']);
            });
        }

        if (! Schema::hasTable('vendor_searches')) {
            Schema::create('vendor_searches', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('wedding_id')->nullable()->constrained()->nullOnDelete();
                $table->string('query', 255)->nullable();
                $table->json('filters')->nullable();
                $table->unsignedInteger('results_count')->default(0);
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }

        if (! Schema::hasTable('vendor_compares')) {
            Schema::create('vendor_compares', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->json('vendor_ids');
                $table->timestamps();

                $table->index(['user_id', 'created_at']);
            });
        }

        if (Schema::hasTable('vendor_inquiries') && ! Schema::hasColumn('vendor_inquiries', 'wedding_id')) {
            Schema::table('vendor_inquiries', function (Blueprint $table): void {
                $table->foreignId('wedding_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
                $table->index(['wedding_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('vendor_inquiries', 'wedding_id')) {
            Schema::table('vendor_inquiries', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('wedding_id');
            });
        }

        Schema::dropIfExists('vendor_compares');
        Schema::dropIfExists('vendor_searches');
        Schema::dropIfExists('vendor_views');
    }
};
