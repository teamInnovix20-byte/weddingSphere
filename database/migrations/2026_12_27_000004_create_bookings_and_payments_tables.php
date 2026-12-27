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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 32)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wedding_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_package_id')->nullable()->constrained('vendor_packages')->nullOnDelete();

            // Snapshots protect historical bookings & invoices from future edits/repricing
            $table->string('vendor_name_snapshot', 160);
            $table->string('vendor_category_snapshot', 120);
            $table->string('package_name_snapshot', 180);
            $table->decimal('package_price_snapshot', 14, 2)->default(0);
            $table->json('addons')->nullable();

            // Event & customer details
            $table->date('event_date');
            $table->string('event_name', 160);
            $table->string('event_time', 64)->nullable();
            $table->string('venue_name', 180);
            $table->unsignedInteger('guest_count')->nullable();
            $table->string('customer_name', 160);
            $table->string('customer_email', 190);
            $table->string('customer_phone', 40);
            $table->text('notes')->nullable();

            // Server-computed money breakdown
            $table->decimal('addons_total', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('deposit_amount', 14, 2)->default(0);
            $table->decimal('balance_amount', 14, 2)->default(0);
            $table->string('currency', 3)->default('LKR');

            // Workflow state machine
            $table->string('status', 32)->default('pending_approval');
            $table->string('payment_status', 32)->default('unpaid');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('customer_notice_read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['vendor_id', 'status']);
            $table->index(['vendor_id', 'event_date']);
        });

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('transaction_reference', 40)->unique();
            $table->string('invoice_number', 40)->unique();
            $table->string('payment_type', 24)->default('deposit');
            $table->string('method', 32);
            $table->decimal('amount', 14, 2);
            $table->string('currency', 3)->default('LKR');
            $table->string('payer_name', 160);
            $table->string('payer_email', 190);
            $table->string('payer_phone', 40);
            $table->string('payer_city', 120)->nullable();
            $table->string('payer_reference', 120)->nullable();
            $table->string('status', 24)->default('recorded');
            $table->timestamp('terms_accepted_at');
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->unique(['booking_id', 'payment_type']);
            $table->index(['user_id', 'paid_at']);
        });

        Schema::create('booking_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 24)->default('system');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['booking_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_status_histories');
        Schema::dropIfExists('booking_payments');
        Schema::dropIfExists('bookings');
    }
};
