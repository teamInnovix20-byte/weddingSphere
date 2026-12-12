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
        Schema::create('guest_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('display_name', 140);
            $table->string('side', 16)->default('bride')->index();
            $table->boolean('is_vip')->default(false)->index();
            $table->string('ceremonies', 16)->default('both')->index();

            $table->string('invitation_token', 64)->unique();
            $table->string('primary_email')->nullable()->index();
            $table->string('primary_phone', 30)->nullable();
            $table->string('mailing_address', 255)->nullable();
            $table->boolean('plus_one_allowed')->default(false);

            $table->string('invitation_channel', 16)->default('email');
            $table->string('dispatch_status', 24)->default('draft')->index();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->unsignedInteger('opened_count')->default(0);
            $table->timestamp('last_opened_at')->nullable();
            $table->string('bounce_type', 16)->nullable();
            $table->string('bounce_reason', 255)->nullable();

            $table->date('rsvp_deadline')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['wedding_id', 'dispatch_status']);
            $table->index(['wedding_id', 'side']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_parties');
    }
};
