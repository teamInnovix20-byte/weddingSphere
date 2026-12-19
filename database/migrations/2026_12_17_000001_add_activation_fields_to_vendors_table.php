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
        Schema::table('vendors', function (Blueprint $table) {
            $table->string('activation_status', 20)
                ->default('not_ready')
                ->after('verification_status')
                ->index();

            $table->timestamp('activated_at')
                ->nullable()
                ->after('activation_status');

            $table->foreignId('activated_by')
                ->nullable()
                ->after('activated_at')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vendors', function (Blueprint $table) {
            $table->dropConstrainedForeignId('activated_by');
            $table->dropIndex(['activation_status']);
            $table->dropColumn(['activation_status', 'activated_at']);
        });
    }
};
