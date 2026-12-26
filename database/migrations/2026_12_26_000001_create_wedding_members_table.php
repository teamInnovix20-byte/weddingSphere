<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Couple members attached to a wedding (bride, groom or partner).
     */
    public function up(): void
    {
        Schema::create('wedding_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('role', 20);
            $table->string('full_name');
            $table->string('preferred_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('nic_number')->nullable();
            $table->timestamp('nic_verified_at')->nullable();
            $table->string('province', 120)->nullable();
            $table->text('address')->nullable();
            $table->json('dress_preferences')->nullable();
            $table->json('dietary_preferences')->nullable();
            $table->string('payment_authority', 20)->default('none');
            $table->timestamps();

            $table->index(['wedding_id', 'role']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_members');
    }
};
