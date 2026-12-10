<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_activity_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('session_id', 80)->nullable()->index();
            $table->string('event_type', 40)->default('page_view')->index();
            $table->string('feature_key', 100)->nullable()->index();
            $table->string('route_name', 120)->nullable()->index();
            $table->string('path', 255);
            $table->unsignedBigInteger('program_id')->nullable()->index();
            $table->unsignedBigInteger('event_id')->nullable()->index();
            $table->string('device_type', 20)->default('desktop');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('analytics_etl_snapshots', function (Blueprint $table) {
            if (!Schema::hasColumn('analytics_etl_snapshots', 'activity_telemetry')) {
                $table->json('activity_telemetry')->nullable()->after('participation_clusters');
            }
        });
    }

    public function down(): void
    {
        Schema::table('analytics_etl_snapshots', function (Blueprint $table) {
            if (Schema::hasColumn('analytics_etl_snapshots', 'activity_telemetry')) {
                $table->dropColumn('activity_telemetry');
            }
        });

        Schema::dropIfExists('user_activity_events');
    }
};
