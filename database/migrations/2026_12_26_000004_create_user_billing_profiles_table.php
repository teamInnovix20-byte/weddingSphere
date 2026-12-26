<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-user local billing and VAT details (without external gateway fields).
     */
    public function up(): void
    {
        Schema::create('user_billing_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('billing_name', 160)->nullable();
            $table->string('vat_number', 64)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 120)->nullable();
            $table->string('invoice_email')->nullable();
            $table->text('invoice_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_billing_profiles');
    }
};
