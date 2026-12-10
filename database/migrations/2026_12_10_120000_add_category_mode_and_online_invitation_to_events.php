<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'event_category')) {
                $table->string('event_category', 50)->default('event')->after('title');
            }
            if (!Schema::hasColumn('events', 'event_mode')) {
                $table->string('event_mode', 20)->default('offline')->after('event_category');
            }
            if (!Schema::hasColumn('events', 'online_meeting_link')) {
                $table->string('online_meeting_link', 500)->nullable()->after('location');
            }
            if (!Schema::hasColumn('events', 'invitation_subject')) {
                $table->string('invitation_subject', 255)->nullable()->after('payment_instructions');
            }
            if (!Schema::hasColumn('events', 'invitation_body')) {
                $table->text('invitation_body')->nullable()->after('invitation_subject');
            }
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            foreach (['event_category', 'event_mode', 'online_meeting_link', 'invitation_subject', 'invitation_body'] as $col) {
                if (Schema::hasColumn('events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
