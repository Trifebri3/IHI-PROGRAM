<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'slug')) {
                $table->string('slug')->nullable()->unique()->after('title');
            }
            if (!Schema::hasColumn('events', 'status')) {
                $table->string('status', 30)->default('published')->after('registration_type');
            }
            if (!Schema::hasColumn('events', 'created_by')) {
                $table->foreignId('created_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('events', 'ticket_price')) {
                $table->unsignedInteger('ticket_price')->default(0)->after('quota');
            }
            if (!Schema::hasColumn('events', 'ticket_tiers')) {
                $table->json('ticket_tiers')->nullable()->after('ticket_price');
            }
            if (!Schema::hasColumn('events', 'auto_share_certificate')) {
                $table->boolean('auto_share_certificate')->default(true)->after('certificate_link');
            }
            if (!Schema::hasColumn('events', 'whatsapp_notification_enabled')) {
                $table->boolean('whatsapp_notification_enabled')->default(true)->after('auto_share_certificate');
            }
            if (!Schema::hasColumn('events', 'email_notification_enabled')) {
                $table->boolean('email_notification_enabled')->default(true)->after('whatsapp_notification_enabled');
            }
            if (!Schema::hasColumn('events', 'payment_instructions')) {
                $table->text('payment_instructions')->nullable()->after('email_notification_enabled');
            }
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('event_registrations', 'ticket_tier')) {
                $table->string('ticket_tier', 80)->nullable()->after('ticket_number');
            }
            if (!Schema::hasColumn('event_registrations', 'payment_status')) {
                $table->string('payment_status', 30)->default('free')->after('ticket_tier');
            }
            if (!Schema::hasColumn('event_registrations', 'total_amount')) {
                $table->unsignedInteger('total_amount')->default(0)->after('payment_status');
            }
            if (!Schema::hasColumn('event_registrations', 'payment_reference')) {
                $table->string('payment_reference', 100)->nullable()->after('total_amount');
            }
            if (!Schema::hasColumn('event_registrations', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_reference');
            }
            if (!Schema::hasColumn('event_registrations', 'wa_sent_at')) {
                $table->timestamp('wa_sent_at')->nullable()->after('paid_at');
            }
            if (!Schema::hasColumn('event_registrations', 'email_sent_at')) {
                $table->timestamp('email_sent_at')->nullable()->after('wa_sent_at');
            }
            if (!Schema::hasColumn('event_registrations', 'certificate_token')) {
                $table->string('certificate_token', 64)->nullable()->unique()->after('is_eligible_for_certificate');
            }
            if (!Schema::hasColumn('event_registrations', 'certificate_shared_at')) {
                $table->timestamp('certificate_shared_at')->nullable()->after('certificate_token');
            }
        });

        if (class_exists(\Spatie\Permission\Models\Role::class) && Schema::hasTable('roles')) {
            \Spatie\Permission\Models\Role::firstOrCreate([
                'name' => 'Event Admin',
                'guard_name' => 'web',
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            $cols = [
                'ticket_tier', 'payment_status', 'total_amount', 'payment_reference',
                'paid_at', 'wa_sent_at', 'email_sent_at', 'certificate_token', 'certificate_shared_at'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('event_registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('events', function (Blueprint $table) {
            if (Schema::hasColumn('events', 'created_by')) {
                $table->dropConstrainedForeignId('created_by');
            }
            $cols = [
                'slug', 'status', 'ticket_price', 'ticket_tiers', 'auto_share_certificate',
                'whatsapp_notification_enabled', 'email_notification_enabled', 'payment_instructions'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
