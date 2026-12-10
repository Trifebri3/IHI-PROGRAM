<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('payment_instructions');
            }
            if (!Schema::hasColumn('events', 'bank_account_number')) {
                $table->string('bank_account_number', 80)->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('events', 'bank_account_name')) {
                $table->string('bank_account_name', 120)->nullable()->after('bank_account_number');
            }
        });

        Schema::table('event_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('event_registrations', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable()->after('payment_reference');
            }
            if (!Schema::hasColumn('event_registrations', 'payment_submitted_at')) {
                $table->timestamp('payment_submitted_at')->nullable()->after('payment_proof_path');
            }
            if (!Schema::hasColumn('event_registrations', 'payment_rejection_note')) {
                $table->string('payment_rejection_note')->nullable()->after('payment_submitted_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_registrations', function (Blueprint $table) {
            foreach (['payment_proof_path', 'payment_submitted_at', 'payment_rejection_note'] as $col) {
                if (Schema::hasColumn('event_registrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('events', function (Blueprint $table) {
            foreach (['bank_name', 'bank_account_number', 'bank_account_name'] as $col) {
                if (Schema::hasColumn('events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
