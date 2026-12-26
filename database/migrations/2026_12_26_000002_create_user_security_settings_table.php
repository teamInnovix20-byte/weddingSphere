<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user security preferences, two-factor state and session controls.
     */
    public function up(): void
    {
        Schema::create('user_security_settings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->json('recovery_codes')->nullable();
            $table->unsignedSmallInteger('idle_timeout_minutes')->default(30);
            $table->boolean('require_password_for_payments')->default(true);
            $table->boolean('login_alerts_email')->default(true);
            $table->boolean('login_alerts_whatsapp')->default(false);
            $table->boolean('login_alerts_failed')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_security_settings');
    }
};
