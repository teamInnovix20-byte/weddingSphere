<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('vendor_inquiries', function (Blueprint $table): void {
            $table->longText('message')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('vendor_inquiries')
            ->whereNull('message')
            ->update(['message' => '']);

        Schema::table('vendor_inquiries', function (Blueprint $table): void {
            $table->text('message')->nullable(false)->change();
        });
    }
};
