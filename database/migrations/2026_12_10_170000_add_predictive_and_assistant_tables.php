<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_analytics_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('user_analytics_profiles', 'dropout_risk_prob')) {
                $table->decimal('dropout_risk_prob', 5, 4)->default(0)->after('sentiment_avg')->index();
            }
            if (!Schema::hasColumn('user_analytics_profiles', 'explainable_factors')) {
                $table->json('explainable_factors')->nullable()->after('dropout_risk_prob');
            }
        });

        Schema::create('ai_decision_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_user_id')->nullable()->index();
            $table->unsignedBigInteger('snapshot_id')->nullable()->index();
            $table->text('question');
            $table->text('answer');
            $table->json('evidence_json')->nullable();
            $table->string('engine_mode', 50)->default('local_grounded');
            $table->unsignedInteger('latency_ms')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_decision_audit_logs');

        Schema::table('user_analytics_profiles', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('user_analytics_profiles', 'dropout_risk_prob')) {
                $cols[] = 'dropout_risk_prob';
            }
            if (Schema::hasColumn('user_analytics_profiles', 'explainable_factors')) {
                $cols[] = 'explainable_factors';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
