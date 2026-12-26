<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add per-user security settings JSON column and account activity audit log table.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'security_settings')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('security_settings')->nullable()->after('notification_preferences');
            });
        }

        if (! Schema::hasTable('account_activity_logs')) {
            Schema::create('account_activity_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('email')->nullable()->index();
                $table->string('event', 64)->index();
                $table->string('title', 140);
                $table->string('device', 160);
                $table->string('ip_address', 45)->nullable();
                $table->string('status', 32)->default('Success');
                $table->string('tone', 16)->default('green');
                $table->timestamp('occurred_at')->useCurrent()->index();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_activity_logs');

        if (Schema::hasColumn('users', 'security_settings')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('security_settings');
            });
        }
    }
};
