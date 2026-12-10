<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_etl_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('pipeline_version', 40)->default('v1.0-nlp-kmeans');
            $table->string('status', 20)->default('completed');
            $table->unsignedBigInteger('triggered_by')->nullable()->index();
            $table->unsignedInteger('execution_time_ms')->default(0);
            $table->json('sources_summary')->nullable();
            $table->json('overview_metrics')->nullable();
            $table->json('sentiment_analysis')->nullable();
            $table->json('trend_classification')->nullable();
            $table->json('participation_clusters')->nullable();
            $table->json('decision_insights')->nullable();
            $table->timestamps();
        });

        Schema::create('user_analytics_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('cluster_label', 40)->index();
            $table->decimal('engagement_score', 8, 2)->default(0)->index();
            $table->decimal('sentiment_avg', 6, 3)->default(0);
            $table->string('primary_topic', 80)->nullable()->index();
            $table->unsignedInteger('programs_count')->default(0);
            $table->unsignedInteger('accepted_programs_count')->default(0);
            $table->unsignedInteger('alumni_count')->default(0);
            $table->unsignedInteger('events_count')->default(0);
            $table->unsignedInteger('forum_posts_count')->default(0);
            $table->unsignedInteger('forum_comments_count')->default(0);
            $table->unsignedInteger('forum_reactions_count')->default(0);
            $table->string('province', 120)->nullable()->index();
            $table->string('city', 120)->nullable();
            $table->json('metadata_json')->nullable();
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_analytics_profiles');
        Schema::dropIfExists('analytics_etl_snapshots');
    }
};
