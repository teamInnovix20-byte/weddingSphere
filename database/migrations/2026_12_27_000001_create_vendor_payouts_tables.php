<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add vendor payout accounts, bank transfer payout ledger, and inquiry escrow tracking.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('vendor_inquiries', 'escrow_status')) {
            Schema::table('vendor_inquiries', function (Blueprint $table) {
                $table->string('escrow_status', 32)->nullable()->after('status')->index();
            });
        }

        if (! Schema::hasTable('vendor_payout_accounts')) {
            Schema::create('vendor_payout_accounts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('bank_name', 120);
                $table->string('branch_name', 120)->nullable();
                $table->string('account_holder_name', 160);
                $table->string('account_number', 64);
                $table->decimal('commission_rate', 5, 2)->default(5.00);
                $table->string('release_schedule', 220)->default('50% advance on booking confirmation, 50% balance 48h post-ceremony');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('vendor_payouts')) {
            Schema::create('vendor_payouts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
                $table->foreignId('vendor_inquiry_id')->nullable()->constrained()->nullOnDelete();
                $table->string('payout_reference', 40)->unique();
                $table->string('couple_name', 160);
                $table->decimal('gross_amount', 14, 2);
                $table->decimal('platform_fee', 14, 2)->default(0);
                $table->decimal('net_amount', 14, 2);
                $table->string('bank_name', 120);
                $table->string('account_mask', 32);
                $table->string('status', 32)->default('processing')->index();
                $table->timestamp('transferred_at')->nullable()->index();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->index(['vendor_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_payouts');
        Schema::dropIfExists('vendor_payout_accounts');

        if (Schema::hasColumn('vendor_inquiries', 'escrow_status')) {
            Schema::table('vendor_inquiries', function (Blueprint $table) {
                $table->dropIndex(['escrow_status']);
                $table->dropColumn('escrow_status');
            });
        }
    }
};
