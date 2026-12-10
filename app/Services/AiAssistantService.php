<?php

namespace App\Services;

use App\Models\AiDecisionAuditLog;
use App\Models\AnalyticsEtlSnapshot;
use App\Models\UserAnalyticsProfile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiAssistantService
{
    public function __construct(private IntelligentAnalyticsService $analyticsService)
    {
    }

    /**
     * Answer an executive question grounded strictly in the latest ETL snapshot & ML predictions.
     */
    public function ask(string $question, ?int $adminUserId = null): array
    {
        $started = microtime(true);
        $snapshot = AnalyticsEtlSnapshot::query()->latest('id')->first()
            ?? $this->analyticsService->runEtlPipeline($adminUserId);

        $highRiskCount = UserAnalyticsProfile::query()->where('dropout_risk_prob', '>=', 0.65)->count();
        $totalProfiles = max(1, UserAnalyticsProfile::query()->count());
        $highRiskPct = round(($highRiskCount / $totalProfiles) * 100, 1);

        $engineMode = 'local_grounded';
        $answer = null;

        $aiUrl = rtrim((string) config('services.ai_engine.url', ''), '/');
        if ($aiUrl !== '' && !app()->runningUnitTests()) {
            try {
                $resp = Http::timeout(6)
                    ->withHeaders([
                        'Accept' => 'application/json',
                        'X-AI-ENGINE-KEY' => (string) config('services.ai_engine.api_key', ''),
                    ])
                    ->post($aiUrl . '/internal/v1/assistant/ask', [
                        'question' => $question,
                        'snapshot_id' => $snapshot->id,
                        'snapshot_context' => [
                            'overview_metrics' => $snapshot->overview_metrics,
                            'sentiment_analysis' => $snapshot->sentiment_analysis,
                            'trend_classification' => $snapshot->trend_classification,
                            'participation_clusters' => $snapshot->participation_clusters,
                            'high_risk_inactivity_pct' => $highRiskPct,
                        ],
                    ]);

                if ($resp->successful() && !empty($resp->json('answer'))) {
                    $answer = (string) $resp->json('answer');
                    $engineMode = (string) $resp->json('engine_mode', 'python_llm');
                }
            } catch (\Throwable $e) {
                $answer = null;
            }
        }

        $synthesized = $this->synthesizeGroundedAnswer($question, $snapshot, $highRiskCount, $highRiskPct);
        if (!$answer) {
            $answer = $synthesized['answer'];
        }

        $latencyMs = max(1, (int) round((microtime(true) - $started) * 1000));

        $evidence = [
            'snapshot_id' => $snapshot->id,
            'period' => optional($snapshot->created_at)->format('d M Y H:i'),
            'pipeline_version' => $snapshot->pipeline_version,
            'high_risk_count' => $highRiskCount,
            'high_risk_pct' => $highRiskPct,
            'recommended_actions' => $synthesized['recommended_actions'],
            'evaluation_indicators' => $synthesized['evaluation_indicators'],
        ];

        AiDecisionAuditLog::create([
            'admin_user_id' => $adminUserId,
            'snapshot_id' => $snapshot->id,
            'question' => $question,
            'answer' => $answer,
            'evidence_json' => $evidence,
            'engine_mode' => $engineMode,
            'latency_ms' => $latencyMs,
        ]);

        return [
            'status' => 'ok',
            'engine_mode' => $engineMode,
            'latency_ms' => $latencyMs,
            'snapshot_id' => $snapshot->id,
            'answer' => $answer,
            'evidence' => $evidence,
        ];
    }

    private function synthesizeGroundedAnswer(string $question, AnalyticsEtlSnapshot $snapshot, int $highRiskCount, float $highRiskPct): array
    {
        $q = Str::lower($question);
        $ov = $snapshot->overview_metrics ?? [];
        $sent = $snapshot->sentiment_analysis ?? [];
        $trends = $snapshot->trend_classification ?? [];
        $clusters = $snapshot->participation_clusters['clusters'] ?? [];
        $provinces = $snapshot->participation_clusters['top_provinces'] ?? [];

        $topTopic = $trends['topics'][0]['topic'] ?? 'Belum terklasifikasi';
        $topTopicCount = $trends['topics'][0]['count'] ?? 0;
        $topProvince = $provinces[0]['province'] ?? 'Belum terpetakan';
        $topProvUsers = $provinces[0]['users'] ?? 0;

        $passiveCluster = collect($clusters)->firstWhere('key', 'passive_observer');
        $passivePct = $passiveCluster['pct'] ?? 0;

        $actions = [];
        $indicators = [
            'Peningkatan tingkat kehadiran & konversi pendaftar program',
            'Penurunan persentase klaster Passive / At-Risk',
            'Peningkatan partisipasi aktif di Green Forum',
        ];

        if (str_contains($q, 'risiko') || str_contains($q, 'pasif') || str_contains($q, 'drop') || str_contains($q, 'turun') || str_contains($q, 'rendah')) {
            $answer = sprintf(
                'Berdasarkan Snapshot #%d, terdeteksi %d akun (%s%%) memiliki probabilitas risiko pasif/drop-off tinggi (>= 65%%), dengan klaster Passive/At-Risk sebesar %s%%. Faktor penjelas utama meliputi akun belum mendaftar program, belum ada interaksi di Green Forum, atau tidak aktif > 30 hari setelah registrasi.',
                $snapshot->id,
                $highRiskCount,
                $highRiskPct,
                $passivePct
            );
            $actions = [
                'Kirim kampanye re-engagement terarah (Email & WhatsApp) ke segmen berisiko pasif.',
                'Evaluasi kesesuaian jadwal serta distribusi informasi pembukaan program dan event.',
                'Tawarkan program/event pengantar yang selaras dengan topik dominan (' . $topTopic . ').',
            ];
        } elseif (str_contains($q, 'topik') || str_contains($q, 'isu') || str_contains($q, 'forum') || str_contains($q, 'sentimen') || str_contains($q, 'minat')) {
            $answer = sprintf(
                'Berdasarkan Snapshot #%d dari %d teks korpus (Green Forum & motivasi pendaftar), topik paling diminati adalah "%s" (%d kontribusi). Sentimen komunitas tercatat %s%% positif, %s%% netral, dan %s%% negatif (skor rata-rata %s).',
                $snapshot->id,
                $sent['total_analyzed'] ?? 0,
                $topTopic,
                $topTopicCount,
                $sent['distribution']['positive_pct'] ?? 0,
                $sent['distribution']['neutral_pct'] ?? 0,
                $sent['distribution']['negative_pct'] ?? 0,
                $sent['average_score'] ?? 0
            );
            $actions = [
                'Selaraskan tema kurikulum program dan webinar berikutnya dengan topik "' . $topTopic . '".',
                'Libatkan kontributor klaster Eco-Champion sebagai mentor atau pemantik diskusi.',
            ];
        } elseif (str_contains($q, 'wilayah') || str_contains($q, 'provinsi') || str_contains($q, 'daerah') || str_contains($q, 'sebaran')) {
            $answer = sprintf(
                'Berdasarkan Snapshot #%d, konsentrasi pengguna tertinggi berada di provinsi %s (%d pengguna). Total pendaftar program mencapai %d dengan tingkat penerimaan %s%% dan %d alumni terverifikasi.',
                $snapshot->id,
                $topProvince,
                $topProvUsers,
                $ov['total_registrations'] ?? 0,
                $ov['acceptance_rate_pct'] ?? 0,
                $ov['total_alumni_verified'] ?? 0
            );
            $actions = [
                'Optimalkan jejaring alumni di ' . $topProvince . ' sebagai simpul kegiatan regional.',
                'Perluas sosialisasi digital ke provinsi dengan tingkat konversi/partisipasi rendah.',
            ];
        } else {
            $answer = sprintf(
                'Ringkasan Ekosistem (Snapshot #%d): Total %d akun terdaftar, %d pendaftar program (tingkat penerimaan %s%%), %d alumni terverifikasi, dan %d interaksi Green Forum. Topik terpopuler adalah "%s" dengan sentimen positif %s%%, sementara %d akun (%s%%) teridentifikasi berisiko pasif.',
                $snapshot->id,
                $ov['total_users'] ?? 0,
                $ov['total_registrations'] ?? 0,
                $ov['acceptance_rate_pct'] ?? 0,
                $ov['total_alumni_verified'] ?? 0,
                $ov['forum_interactions'] ?? 0,
                $topTopic,
                $sent['distribution']['positive_pct'] ?? 0,
                $highRiskCount,
                $highRiskPct
            );
            $actions = [
                'Fokuskan pembukaan program/event pada tema "' . $topTopic . '" yang paling banyak diminati.',
                'Jalankan program aktivasi untuk menurunkan rasio pengguna berisiko pasif (' . $highRiskPct . '%).',
                'Pantau perubahan klasterisasi dan sentimen pada siklus ETL berikutnya.',
            ];
        }

        return [
            'answer' => $answer,
            'recommended_actions' => $actions,
            'evaluation_indicators' => $indicators,
        ];
    }
}
