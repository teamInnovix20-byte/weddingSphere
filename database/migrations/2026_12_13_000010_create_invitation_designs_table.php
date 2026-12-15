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
        Schema::create('invitation_designs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('draft')->index();
            $table->string('preset_key', 40)->nullable();
            $table->json('schema');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            // One editable draft and one live published snapshot per wedding.
            $table->unique(['wedding_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invitation_designs');
    }
};
