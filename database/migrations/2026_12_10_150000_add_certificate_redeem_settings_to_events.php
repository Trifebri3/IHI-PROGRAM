<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'is_certificate_open')) {
                $table->boolean('is_certificate_open')->default(false)->after('is_attendance_open');
            }
            if (!Schema::hasColumn('events', 'certificate_redeem_mode')) {
                $table->string('certificate_redeem_mode', 20)->default('both')->after('is_certificate_open');
            }
            if (!Schema::hasColumn('events', 'certificate_redeem_token')) {
                $table->string('certificate_redeem_token', 64)->nullable()->after('certificate_redeem_mode');
            }
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('event_registrations', 'certificate_redeemed_at')) {
                $table->timestamp('certificate_redeemed_at')->nullable()->after('certificate_shared_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            foreach (['certificate_redeem_token', 'certificate_redeem_mode', 'is_certificate_open'] as $col) {
                if (Schema::hasColumn('events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            if (Schema::hasColumn('event_registrations', 'certificate_redeemed_at')) {
                $table->dropColumn('certificate_redeemed_at');
            }
        });
    }
};
