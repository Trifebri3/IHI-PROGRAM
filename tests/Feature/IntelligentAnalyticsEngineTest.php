<?php

namespace Tests\Feature;

use App\Models\AnalyticsEtlSnapshot;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserActivityEvent;
use App\Models\UserAnalyticsProfile;
use App\Services\IntelligentAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IntelligentAnalyticsEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_nlp_sentiment_and_topic_classification(): void
    {
        $service = app(IntelligentAnalyticsService::class);

        $pos = $service->analyzeSentiment('Inovasi energi terbarukan dan kolaborasi daur ulang sangat bagus untuk masa depan berkelanjutan');
        $this->assertSame('positive', $pos['label']);
        $this->assertGreaterThan(0.15, $pos['score']);

        $neg = $service->analyzeSentiment('Krisis polusi sampah dan pencemaran limbah semakin parah dan rusak');
        $this->assertSame('negative', $neg['label']);
        $this->assertLessThan(-0.15, $neg['score']);

        $negated = $service->analyzeSentiment('Program ini tidak bagus dan tidak mendukung');
        $this->assertLessThan(0, $negated['score']);

        $topic = $service->classifyTopic('Mari kurangi sampah plastik dengan konsep circular economy dan bank sampah');
        $this->assertSame('Waste & Circular Economy', $topic);
    }

    public function test_etl_pipeline_and_user_clustering_and_superadmin_dashboard(): void
    {
        $this->withoutVite();

        $admin = User::factory()->create([
            'name' => 'Super Admin DTI',
            'email' => 'dti@instituthijauindonesia.or.id',
            'email_verified_at' => now(),
        ]);

        $champion = User::factory()->create([
            'name' => 'Budi Eco Champion',
            'email' => 'budi@example.com',
            'email_verified_at' => now(),
        ]);

        $passive = User::factory()->create([
            'name' => 'Siti Passive',
            'email' => 'siti@example.com',
            'email_verified_at' => now(),
        ]);

        $program = Program::create([
            'name' => 'Green Leadership Indonesia',
            'slug' => 'gli-2026',
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
        ]);

        Registration::create([
            'user_id' => $champion->id,
            'program_id' => $program->id,
            'status' => 'passed',
            'region' => 'Jawa Barat',
            'location' => 'Bandung',
            'motivation' => 'Saya ingin membangun inovasi energi terbarukan dan kolaborasi hijau #ClimateAction',
        ]);

        $disc = Discussion::create([
            'user_id' => $champion->id,
            'title' => 'Solusi Pengelolaan Sampah Plastik Kampus',
            'content' => 'Gerakan daur ulang dan bank sampah sangat mendukung keberlanjutan lingkungan #ZeroWaste',
        ]);

        DiscussionComment::create([
            'discussion_id' => $disc->id,
            'user_id' => $champion->id,
            'content' => 'Setuju, kolaborasi pemuda sangat penting untuk aksi iklim.',
        ]);

        UserActivityEvent::create([
            'user_id' => $champion->id,
            'event_type' => 'program_view',
            'feature_key' => 'Lihat Statistik Program',
            'route_name' => 'public.program.stats',
            'path' => '/public/program/gli-2026/stats',
            'program_id' => $program->id,
            'device_type' => 'mobile',
            'created_at' => now(),
        ]);

        // Non-admin denied
        $this->actingAs($passive)
            ->get(route('superadmin.analytics.index'))
            ->assertStatus(403);

        // Superadmin can open dashboard & trigger ETL
        $this->actingAs($admin)
            ->get(route('superadmin.analytics.index'))
            ->assertStatus(200)
            ->assertSee('Engine Analisis')
            ->assertSee('Budi Eco Champion');

        $this->assertDatabaseCount('analytics_etl_snapshots', 1);
        $snapshot = AnalyticsEtlSnapshot::first();
        $this->assertSame('completed', $snapshot->status);
        $this->assertSame(1, $snapshot->activity_telemetry['total_events'] ?? 0);
        $this->assertSame(1, $snapshot->activity_telemetry['program_performance'][0]['views_clicks'] ?? 0);
        $this->assertSame(1, $snapshot->activity_telemetry['program_performance'][0]['passed_count'] ?? 0);
        $this->assertSame(1, $snapshot->activity_telemetry['location_equity']['total_provinces_reached'] ?? 0);
        $this->assertSame('Jawa Barat', $snapshot->activity_telemetry['location_equity']['provinces'][0]['province'] ?? null);
        $this->assertSame('Bandung', $snapshot->activity_telemetry['location_equity']['top_cities'][0]['city'] ?? null);
        $this->assertNotEmpty($snapshot->activity_telemetry['traffic_patterns']['peak_hour'] ?? null);

        $championProfile = UserAnalyticsProfile::where('user_id', $champion->id)->first();
        $this->assertNotNull($championProfile);
        $this->assertSame('eco_champion', $championProfile->cluster_label);
        $this->assertSame('Jawa Barat', $championProfile->province);

        $passiveProfile = UserAnalyticsProfile::where('user_id', $passive->id)->first();
        $this->assertSame('passive_observer', $passiveProfile->cluster_label);
    }

    public function test_restful_analytics_api_endpoints_and_pii_masking(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin API',
            'email' => 'admin.api@instituthijauindonesia.or.id',
            'email_verified_at' => now(),
        ]);

        $member = User::factory()->create([
            'name' => 'Rahmawati Putri',
            'email' => 'rahmawati.putri@example.com',
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($member);
        $this->getJson('/api/v1/analytics/overview')->assertStatus(403);

        Sanctum::actingAs($admin);

        $this->postJson('/api/v1/analytics/run-etl')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->getJson('/api/v1/analytics/overview')
            ->assertOk()
            ->assertJsonStructure(['status', 'latency_ms', 'overview', 'decision_insights']);

        $this->getJson('/api/v1/analytics/sentiment')
            ->assertOk()
            ->assertJsonStructure(['status', 'latency_ms', 'sentiment_analysis']);

        $this->getJson('/api/v1/analytics/trends')
            ->assertOk()
            ->assertJsonStructure(['status', 'latency_ms', 'trend_classification']);

        $this->getJson('/api/v1/analytics/clusters')
            ->assertOk()
            ->assertJsonStructure(['status', 'latency_ms', 'participation_clusters']);

        $metaResp = $this->getJson('/api/v1/analytics/users-metadata?mask_pii=1')
            ->assertOk()
            ->assertJsonPath('privacy_masked', true);

        $emails = collect($metaResp->json('data'))->pluck('email')->implode(',');
        $this->assertStringNotContainsString('rahmawati.putri@example.com', $emails);

        // AI Executive Assistant endpoint + Audit Log
        $this->postJson('/api/v1/analytics/ask', [
            'question' => 'Mengapa ada peserta yang berisiko pasif atau drop-off?',
        ])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['answer', 'snapshot_id', 'engine_mode', 'evidence' => ['recommended_actions', 'evaluation_indicators']]);

        $this->assertDatabaseCount('ai_decision_audit_logs', 1);
    }

    public function test_artisan_etl_command_runs_cleanly(): void
    {
        $this->artisan('analytics:run-etl')
            ->assertExitCode(0);

        $this->assertDatabaseCount('analytics_etl_snapshots', 1);
    }
}
