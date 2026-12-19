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
        Schema::create('vendor_application_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_application_id')->constrained()->cascadeOnDelete();

            $table->string('type', 32)->index();
            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24)->nullable();

            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 120)->nullable();
            $table->string('actor_role', 80)->nullable();

            $table->text('note')->nullable();
            $table->json('metadata')->nullable();

            // Append-only event history: no updated_at column.
            $table->timestamp('created_at')->nullable();

            $table->index(
                ['vendor_application_id', 'created_at'],
                'vendor_app_events_application_created_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_application_events');
    }
};
