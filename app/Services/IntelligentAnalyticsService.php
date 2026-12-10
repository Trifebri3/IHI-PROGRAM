<?php

namespace App\Services;

use App\Models\AccountVerification;
use App\Models\AnalyticsEtlSnapshot;
use App\Models\AuditLog;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserActivityEvent;
use App\Models\UserAlumni;
use App\Models\UserAnalyticsProfile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IntelligentAnalyticsService
{
    public const PIPELINE_VERSION = 'v1.0-nlp-kmeans';

    /**
     * Positive & negative bilingual lexicon for green/sustainability NLP sentiment.
     */
    private const POSITIVE_LEXICON = [
        'solusi' => 1.4, 'inovasi' => 1.4, 'kolaborasi' => 1.3, 'berkelanjutan' => 1.5,
        'hijau' => 1.1, 'semangat' => 1.2, 'peduli' => 1.2, 'aksi' => 1.0,
        'daur ulang' => 1.3, 'terbarukan' => 1.4, 'sukses' => 1.5, 'mendukung' => 1.2,
        'dukung' => 1.2, 'mantap' => 1.3, 'bagus' => 1.2, 'keren' => 1.2,
        'inspiratif' => 1.4, 'positif' => 1.3, 'berhasil' => 1.4, 'hebat' => 1.3,
        'manfaat' => 1.2, 'bersih' => 1.1, 'lestari' => 1.4, 'edukasi' => 1.1,
        'harapan' => 1.1, 'maju' => 1.1, 'optimal' => 1.2, 'ramah lingkungan' => 1.5,
        'sustainable' => 1.4, 'clean' => 1.2, 'green' => 1.1, 'impact' => 1.3,
        'great' => 1.2, 'good' => 1.1, 'awesome' => 1.3, 'solution' => 1.3,
        'collaboration' => 1.3, 'renewable' => 1.4, 'protect' => 1.2, 'hope' => 1.1,
    ];

    private const NEGATIVE_LEXICON = [
        'polusi' => -1.3, 'sampah' => -0.9, 'krisis' => -1.4, 'rusak' => -1.4,
        'gagal' => -1.5, 'lambat' => -1.2, 'masalah' => -1.1, 'pencemaran' => -1.4,
        'banjir' => -1.3, 'kekeringan' => -1.3, 'kecewa' => -1.4, 'sulit' => -1.0,
        'buruk' => -1.4, 'parah' => -1.3, 'bencana' => -1.4, 'limbah' => -1.1,
        'emisi' => -0.9, 'deforestasi' => -1.4, 'kotor' => -1.2, 'macet' => -1.0,
        'error' => -1.2, 'susah' => -1.1, 'bingung' => -0.9, 'kurang' => -0.8,
        'pollution' => -1.3, 'crisis' => -1.4, 'waste' => -1.0, 'broken' => -1.3,
        'bad' => -1.2, 'fail' => -1.4, 'damage' => -1.3, 'toxic' => -1.4,
        'spam' => -1.5, 'hoax' => -1.5,
    ];

    private const NEGATIONS = ['tidak', 'bukan', 'belum', 'jangan', 'kurang', 'no', 'not', 'never'];

    private const TOPIC_TAXONOMY = [
        'Climate & Sustainability' => ['iklim', 'climate', 'karbon', 'carbon', 'emisi', 'pemanasan', 'sustainability', 'berkelanjutan', 'lestari', 'net zero', 'hijau'],
        'Waste & Circular Economy' => ['sampah', 'plastik', 'daur ulang', 'recycle', 'zero waste', 'sirkular', 'circular', 'limbah', 'kompos', 'bank sampah'],
        'Environmental Technology' => ['teknologi', 'ai', 'iot', 'sensor', 'aplikasi', 'digital', 'data', 'green tech', 'inovasi', 'sistem', 'smart'],
        'Renewable Energy' => ['energi', 'surya', 'solar', 'angin', 'listrik', 'terbarukan', 'renewable', 'panel', 'baterai', 'hidro'],
        'Agriculture & Food Security' => ['pangan', 'pertanian', 'tani', 'tanaman', 'pohon', 'hutan', 'mangrove', 'agro', 'kebun', 'organik', 'food'],
        'Education & Youth Movement' => ['pemuda', 'youth', 'kampus', 'sekolah', 'edukasi', 'belajar', 'mahasiswa', 'pelatihan', 'workshop', 'beasiswa', 'gli'],
        'Policy & Governance' => ['kebijakan', 'pemerintah', 'regulasi', 'hukum', 'policy', 'advokasi', 'tata kelola', 'undang', 'anggaran', 'daerah'],
        'Social & Community Action' => ['komunitas', 'relawan', 'volunteer', 'sosial', 'masyarakat', 'gerakan', 'aksi', 'kampanye', 'gotong royong'],
    ];

    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'untuk', 'pada', 'dengan', 'ini', 'itu', 'adalah',
        'atau', 'juga', 'akan', 'ada', 'bisa', 'dapat', 'dalam', 'kita', 'kami', 'mereka',
        'saya', 'anda', 'sudah', 'belum', 'tidak', 'jika', 'kalau', 'karena', 'agar', 'supaya',
        'the', 'and', 'for', 'with', 'that', 'this', 'from', 'are', 'was', 'have', 'has',
        'lebih', 'sangat', 'sebagai', 'oleh', 'tentang', 'banyak', 'semua', 'jadi', 'harus',
    ];

    /**
     * Execute full ETL pipeline (Extract -> Transform -> Load) and persist snapshot.
     */
    public function runEtlPipeline(?int $triggeredBy = null): AnalyticsEtlSnapshot
    {
        $startedAt = microtime(true);

        // 1. EXTRACT
        $extracted = $this->extractAllSources();

        // 2. TRANSFORM (NLP Sentiment, Topic Classification, Clustering, Insights)
        $sentiment = $this->computeSentimentAnalysis($extracted['texts']);
        $trends = $this->computeTrendClassification($extracted['texts'], $extracted['registrations'], $extracted['forum_posts'], $extracted['event_registrations']);
        $clustering = $this->computeUserClustering($extracted);
        $activityTelemetry = $this->computeActivityTelemetry($extracted);
        $overview = $this->computeOverviewMetrics($extracted, $clustering);
        $insights = $this->generateDecisionInsights($overview, $sentiment, $trends, $clustering, $extracted);

        $elapsedMs = (int) round((microtime(true) - $startedAt) * 1000);

        // 3. LOAD
        $this->persistUserAnalyticsProfiles($clustering['profiles']);

        return AnalyticsEtlSnapshot::create([
            'pipeline_version' => self::PIPELINE_VERSION,
            'status' => 'completed',
            'triggered_by' => $triggeredBy,
            'execution_time_ms' => max(1, $elapsedMs),
            'sources_summary' => $extracted['sources_summary'],
            'overview_metrics' => $overview,
            'sentiment_analysis' => $sentiment,
            'trend_classification' => $trends,
            'participation_clusters' => $clustering['summary'],
            'activity_telemetry' => $activityTelemetry,
            'decision_insights' => $insights,
        ]);
    }

    private function selectExisting(string $table, array $columns): array
    {
        $available = Schema::getColumnListing($table);
        $filtered = array_values(array_intersect($columns, $available));
        return count($filtered) > 0 ? $filtered : ['id'];
    }

    /**
     * Extract data from Portal tables + Green Forum (API with local DB fallback).
     */
    public function extractAllSources(): array
    {
        $users = User::query()
            ->select($this->selectExisting('users', ['id', 'name', 'email', 'status', 'is_blocked', 'is_forum_restricted', 'email_verified_at', 'created_at']))
            ->get();

        $verifications = Schema::hasTable('account_verifications')
            ? AccountVerification::query()->get()->keyBy('user_id')
            : collect();

        $programs = Program::query()
            ->select($this->selectExisting('programs', ['id', 'name', 'slug', 'status', 'quota', 'start_date', 'end_date', 'created_at']))
            ->get();
        $programMap = $programs->keyBy('id');

        $registrations = Registration::query()
            ->select($this->selectExisting('registrations', ['id', 'user_id', 'program_id', 'status', 'motivation', 'batch', 'location', 'region', 'participant_status', 'tags', 'created_at']))
            ->get();

        $events = Schema::hasTable('events')
            ? Event::query()->select($this->selectExisting('events', ['id', 'title', 'event_category', 'event_mode', 'status', 'quota', 'event_date']))->get()
            : collect();

        $eventRegistrations = Schema::hasTable('event_registrations')
            ? EventRegistration::query()->select($this->selectExisting('event_registrations', ['id', 'event_id', 'user_id', 'status', 'checked_in_at', 'payment_status', 'created_at']))->get()
            : collect();

        $userAlumni = Schema::hasTable('user_alumni')
            ? UserAlumni::query()->select($this->selectExisting('user_alumni', ['id', 'user_id', 'alumni_program_id', 'verification_status', 'created_at']))->get()
            : collect();

        $auditLogs = Schema::hasTable('audit_logs')
            ? AuditLog::query()->select(['id', 'user_id', 'action', 'created_at'])->latest('created_at')->limit(500)->get()
            : collect();

        $activityEvents = Schema::hasTable('user_activity_events')
            ? UserActivityEvent::query()
                ->select(['id', 'user_id', 'session_id', 'event_type', 'feature_key', 'route_name', 'path', 'program_id', 'event_id', 'device_type', 'created_at'])
                ->latest('created_at')
                ->limit(10000)
                ->get()
            : collect();

        // Extract Green Forum (Live API first, fallback to local discussions tables)
        $forumData = $this->extractForumData();

        // Collect text corpus for NLP (Forum posts + comments + Program applicant motivations)
        $texts = [];
        foreach ($forumData['posts'] as $post) {
            $body = trim(($post['title'] ?? '') . ' ' . ($post['content'] ?? ''));
            if ($body !== '') {
                $texts[] = [
                    'source' => 'green_forum_post',
                    'user_id' => $post['user_id'] ?? null,
                    'author_name' => $post['author_name'] ?? 'Anggota Forum',
                    'text' => $body,
                    'created_at' => $post['created_at'] ?? now()->toIso8601String(),
                ];
            }
        }
        foreach ($forumData['comments'] as $comment) {
            $body = trim((string) ($comment['content'] ?? ''));
            if ($body !== '') {
                $texts[] = [
                    'source' => 'green_forum_comment',
                    'user_id' => $comment['user_id'] ?? null,
                    'author_name' => $comment['author_name'] ?? 'Anggota Forum',
                    'text' => $body,
                    'created_at' => $comment['created_at'] ?? now()->toIso8601String(),
                ];
            }
        }
        foreach ($registrations as $reg) {
            $mot = trim((string) ($reg->motivation ?? ''));
            if ($mot !== '') {
                $texts[] = [
                    'source' => 'program_motivation',
                    'user_id' => $reg->user_id,
                    'author_name' => optional($users->firstWhere('id', $reg->user_id))->name ?? 'Pendaftar',
                    'text' => $mot,
                    'created_at' => optional($reg->created_at)->toIso8601String() ?? now()->toIso8601String(),
                ];
            }
        }

        return [
            'users' => $users,
            'verifications' => $verifications,
            'programs' => $programs,
            'program_map' => $programMap,
            'registrations' => $registrations,
            'events' => $events,
            'event_registrations' => $eventRegistrations,
            'user_alumni' => $userAlumni,
            'audit_logs' => $auditLogs,
            'activity_events' => $activityEvents,
            'forum_posts' => collect($forumData['posts']),
            'forum_comments' => collect($forumData['comments']),
            'forum_reactions' => collect($forumData['reactions']),
            'texts' => $texts,
            'sources_summary' => [
                'users' => $users->count(),
                'programs' => $programs->count(),
                'registrations' => $registrations->count(),
                'events' => $events->count(),
                'event_registrations' => $eventRegistrations->count(),
                'user_alumni' => $userAlumni->count(),
                'forum_posts' => count($forumData['posts']),
                'forum_comments' => count($forumData['comments']),
                'forum_reactions' => count($forumData['reactions']),
                'audit_logs' => $auditLogs->count(),
                'activity_events' => $activityEvents->count(),
                'nlp_corpus_size' => count($texts),
                'forum_source' => $forumData['source'],
            ],
        ];
    }

    private function extractForumData(): array
    {
        $forumUrl = rtrim((string) config('services.forum.url', ''), '/');
        if ($forumUrl !== '' && !app()->runningUnitTests()) {
            try {
                $response = Http::timeout(3)->acceptJson()->get($forumUrl . '/api/v1/forum/discussions', [
                    'per_page' => 100,
                ]);

                if ($response->successful()) {
                    $json = $response->json();
                    $items = $json['data'] ?? $json['discussions'] ?? [];
                    if (is_array($items) && count($items) > 0) {
                        $posts = [];
                        foreach ($items as $item) {
                            $posts[] = [
                                'id' => $item['id'] ?? null,
                                'user_id' => $item['user']['id'] ?? ($item['user_id'] ?? null),
                                'author_name' => $item['user']['name'] ?? 'Anggota Forum',
                                'title' => $item['title'] ?? '',
                                'content' => $item['content'] ?? '',
                                'reactions_count' => (int) ($item['reactions_count'] ?? 0),
                                'comments_count' => (int) ($item['comments_count'] ?? 0),
                                'created_at' => $item['created_at'] ?? now()->toIso8601String(),
                            ];
                        }

                        return [
                            'source' => 'forum_api',
                            'posts' => $posts,
                            'comments' => [],
                            'reactions' => [],
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // Fallback to local tables below
            }
        }

        $posts = [];
        $comments = [];
        $reactions = [];

        if (Schema::hasTable('discussions')) {
            $posts = Discussion::query()
                ->with('user:id,name')
                ->latest()
                ->limit(500)
                ->get()
                ->map(fn ($d) => [
                    'id' => $d->id,
                    'user_id' => $d->user_id,
                    'author_name' => $d->user?->name ?? 'Anggota',
                    'title' => $d->title,
                    'content' => $d->content,
                    'reactions_count' => 0,
                    'comments_count' => 0,
                    'created_at' => optional($d->created_at)->toIso8601String() ?? now()->toIso8601String(),
                ])
                ->all();
        }

        if (Schema::hasTable('discussion_comments')) {
            $comments = DiscussionComment::query()
                ->with('user:id,name')
                ->latest()
                ->limit(1000)
                ->get()
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'discussion_id' => $c->discussion_id,
                    'user_id' => $c->user_id,
                    'author_name' => $c->user?->name ?? 'Anggota',
                    'content' => $c->content,
                    'created_at' => optional($c->created_at)->toIso8601String() ?? now()->toIso8601String(),
                ])
                ->all();
        }

        if (Schema::hasTable('discussion_reactions')) {
            $reactions = DiscussionReaction::query()
                ->select(['id', 'discussion_id', 'user_id', 'type', 'created_at'])
                ->limit(2000)
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'discussion_id' => $r->discussion_id,
                    'user_id' => $r->user_id,
                    'type' => $r->type ?? 'like',
                ])
                ->all();
        }

        return [
            'source' => 'local_db',
            'posts' => $posts,
            'comments' => $comments,
            'reactions' => $reactions,
        ];
    }

    /**
     * NLP Lexicon-based Sentiment Analysis with negation inversion.
     */
    public function analyzeSentiment(string $text): array
    {
        $clean = Str::lower(preg_replace('/[^\p{L}\p{N}\s#]/u', ' ', $text) ?? '');
        $tokens = array_values(array_filter(preg_split('/\s+/', trim($clean)) ?: []));

        if (count($tokens) === 0) {
            return ['label' => 'neutral', 'score' => 0.0, 'confidence' => 0.5];
        }

        $score = 0.0;
        $hits = 0;

        foreach ($tokens as $idx => $token) {
            $prevToken = $idx > 0 ? $tokens[$idx - 1] : null;
            $negated = $prevToken !== null && in_array($prevToken, self::NEGATIONS, true);

            $weight = 0.0;
            if (isset(self::POSITIVE_LEXICON[$token])) {
                $weight = self::POSITIVE_LEXICON[$token];
            } elseif (isset(self::NEGATIVE_LEXICON[$token])) {
                $weight = self::NEGATIVE_LEXICON[$token];
            }

            if ($weight !== 0.0) {
                if ($negated) {
                    $weight = -$weight * 0.85;
                }
                $score += $weight;
                $hits++;
            }
        }

        // Phrase check for multi-word lexicon entries
        foreach (['daur ulang', 'ramah lingkungan'] as $phrase) {
            if (str_contains($clean, $phrase)) {
                $score += self::POSITIVE_LEXICON[$phrase];
                $hits++;
            }
        }

        $normalized = $hits > 0 ? max(-1.0, min(1.0, $score / max(1.5, $hits * 1.15))) : 0.0;
        $label = $normalized >= 0.15 ? 'positive' : ($normalized <= -0.15 ? 'negative' : 'neutral');
        $confidence = round(min(0.98, 0.52 + abs($normalized) * 0.42 + min(0.15, $hits * 0.03)), 2);

        return [
            'label' => $label,
            'score' => round($normalized, 3),
            'confidence' => $confidence,
        ];
    }

    /**
     * Topic classification into 8 green taxonomy domains.
     */
    public function classifyTopic(string $text): string
    {
        $clean = Str::lower($text);
        $bestTopic = 'Social & Community Action';
        $bestScore = 0;

        foreach (self::TOPIC_TAXONOMY as $topic => $keywords) {
            $matches = 0;
            foreach ($keywords as $kw) {
                if (str_contains($clean, $kw)) {
                    $matches++;
                }
            }
            if ($matches > $bestScore) {
                $bestScore = $matches;
                $bestTopic = $topic;
            }
        }

        return $bestTopic;
    }

    private function computeSentimentAnalysis(array $texts): array
    {
        $counts = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
        $sumScore = 0.0;
        $topicSentiments = [];
        $samples = [];

        foreach ($texts as $item) {
            $res = $this->analyzeSentiment($item['text']);
            $topic = $this->classifyTopic($item['text']);

            $counts[$res['label']]++;
            $sumScore += $res['score'];

            if (!isset($topicSentiments[$topic])) {
                $topicSentiments[$topic] = ['count' => 0, 'sum' => 0.0, 'positive' => 0, 'negative' => 0];
            }
            $topicSentiments[$topic]['count']++;
            $topicSentiments[$topic]['sum'] += $res['score'];
            if ($res['label'] === 'positive') {
                $topicSentiments[$topic]['positive']++;
            } elseif ($res['label'] === 'negative') {
                $topicSentiments[$topic]['negative']++;
            }

            if (count($samples) < 12) {
                $samples[] = [
                    'source' => $item['source'],
                    'author' => $item['author_name'],
                    'excerpt' => Str::limit($item['text'], 110),
                    'topic' => $topic,
                    'sentiment' => $res['label'],
                    'score' => $res['score'],
                    'confidence' => $res['confidence'],
                ];
            }
        }

        $total = max(1, count($texts));
        $avgScore = count($texts) > 0 ? round($sumScore / count($texts), 3) : 0.0;

        $byTopic = [];
        foreach ($topicSentiments as $topic => $data) {
            $byTopic[] = [
                'topic' => $topic,
                'count' => $data['count'],
                'avg_score' => round($data['sum'] / max(1, $data['count']), 3),
                'positive_rate' => round(($data['positive'] / max(1, $data['count'])) * 100, 1),
            ];
        }
        usort($byTopic, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'total_analyzed' => count($texts),
            'average_score' => $avgScore,
            'overall_label' => $avgScore >= 0.12 ? 'positive' : ($avgScore <= -0.12 ? 'negative' : 'neutral'),
            'distribution' => [
                'positive' => $counts['positive'],
                'neutral' => $counts['neutral'],
                'negative' => $counts['negative'],
                'positive_pct' => round(($counts['positive'] / $total) * 100, 1),
                'neutral_pct' => round(($counts['neutral'] / $total) * 100, 1),
                'negative_pct' => round(($counts['negative'] / $total) * 100, 1),
            ],
            'by_topic' => $byTopic,
            'samples' => $samples,
        ];
    }

    private function computeTrendClassification(array $texts, $registrations, $forumPosts, $eventRegistrations): array
    {
        $topicCounts = [];
        $hashtagCounts = [];
        $keywordCounts = [];

        foreach ($texts as $item) {
            $topic = $this->classifyTopic($item['text']);
            $topicCounts[$topic] = ($topicCounts[$topic] ?? 0) + 1;

            if (preg_match_all('/#([a-zA-Z0-9_]{2,40})/', $item['text'], $m)) {
                foreach ($m[1] as $tag) {
                    $tagKey = '#' . Str::lower($tag);
                    $hashtagCounts[$tagKey] = ($hashtagCounts[$tagKey] ?? 0) + 1;
                }
            }

            $clean = Str::lower(preg_replace('/[^\p{L}\s]/u', ' ', $item['text']) ?? '');
            foreach (preg_split('/\s+/', trim($clean)) ?: [] as $word) {
                if (mb_strlen($word) >= 4 && !in_array($word, self::STOPWORDS, true)) {
                    $keywordCounts[$word] = ($keywordCounts[$word] ?? 0) + 1;
                }
            }
        }

        arsort($topicCounts);
        arsort($hashtagCounts);
        arsort($keywordCounts);

        // Monthly time-series (last 6 months)
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $key = $dt->format('Y-m');
            $months[$key] = [
                'month' => $dt->translatedFormat('M Y'),
                'registrations' => 0,
                'forum_posts' => 0,
                'event_registrations' => 0,
            ];
        }

        foreach ($registrations as $r) {
            $k = optional($r->created_at)->format('Y-m');
            if ($k && isset($months[$k])) {
                $months[$k]['registrations']++;
            }
        }
        foreach ($forumPosts as $p) {
            try {
                $k = Carbon::parse($p['created_at'] ?? now())->format('Y-m');
                if (isset($months[$k])) {
                    $months[$k]['forum_posts']++;
                }
            } catch (\Throwable $e) {
            }
        }
        foreach ($eventRegistrations as $er) {
            $k = optional($er->created_at)->format('Y-m');
            if ($k && isset($months[$k])) {
                $months[$k]['event_registrations']++;
            }
        }

        $topicsFormatted = [];
        foreach ($topicCounts as $topic => $count) {
            $topicsFormatted[] = ['topic' => $topic, 'count' => $count];
        }

        $hashtagsFormatted = [];
        foreach (array_slice($hashtagCounts, 0, 10, true) as $tag => $count) {
            $hashtagsFormatted[] = ['tag' => $tag, 'count' => $count];
        }

        $keywordsFormatted = [];
        foreach (array_slice($keywordCounts, 0, 15, true) as $word => $count) {
            $keywordsFormatted[] = ['keyword' => $word, 'count' => $count];
        }

        return [
            'topics' => $topicsFormatted,
            'trending_hashtags' => $hashtagsFormatted,
            'top_keywords' => $keywordsFormatted,
            'monthly_series' => array_values($months),
        ];
    }

    private function computeUserClustering(array $extracted): array
    {
        $users = $extracted['users'];
        $verifications = $extracted['verifications'];
        $programMap = $extracted['program_map'];
        $regsByUser = $extracted['registrations']->groupBy('user_id');
        $eventsByUser = $extracted['event_registrations']->groupBy('user_id');
        $alumniByUser = $extracted['user_alumni']->groupBy('user_id');
        $postsByUser = $extracted['forum_posts']->groupBy('user_id');
        $commentsByUser = $extracted['forum_comments']->groupBy('user_id');
        $reactionsByUser = $extracted['forum_reactions']->groupBy('user_id');
        $activityByUser = $extracted['activity_events']->groupBy('user_id');

        $textsByUser = [];
        foreach ($extracted['texts'] as $t) {
            if (!empty($t['user_id'])) {
                $textsByUser[$t['user_id']][] = $t['text'];
            }
        }

        $clusterCounts = [
            'eco_champion' => 0,
            'active_learner' => 0,
            'rising_contributor' => 0,
            'passive_observer' => 0,
        ];
        $provinceStats = [];
        $profiles = [];

        foreach ($users as $user) {
            $uRegs = $regsByUser->get($user->id, collect());
            $uEvents = $eventsByUser->get($user->id, collect());
            $uAlumni = $alumniByUser->get($user->id, collect());
            $uPosts = $postsByUser->get($user->id, collect());
            $uComments = $commentsByUser->get($user->id, collect());
            $uReactions = $reactionsByUser->get($user->id, collect());

            $acceptedCount = $uRegs->filter(fn ($r) => in_array(Str::lower((string) $r->status), ['passed', 'accepted', 'diterima', 'lulus', 'graduated'], true))->count();
            $approvedAlumniCount = $uAlumni->filter(fn ($a) => $a->verification_status === 'approved')->count();
            $attendedEventsCount = $uEvents->filter(fn ($e) => !is_null($e->checked_in_at ?? null))->count();

            $postsCount = $uPosts->count();
            $commentsCount = $uComments->count();
            $reactionsCount = $uReactions->count();

            // Composite engagement score
            $engagementScore = round(
                ($uRegs->count() * 10)
                + ($acceptedCount * 20)
                + ($approvedAlumniCount * 25)
                + ($uEvents->count() * 8)
                + ($attendedEventsCount * 12)
                + ($postsCount * 12)
                + ($commentsCount * 5)
                + ($reactionsCount * 2),
                2
            );

            // Clustering classification
            if ($engagementScore >= 55 || ($acceptedCount >= 1 && ($postsCount + $commentsCount) >= 1)) {
                $cluster = 'eco_champion';
            } elseif ($acceptedCount >= 1 || $approvedAlumniCount >= 1 || $uEvents->count() >= 1) {
                $cluster = 'active_learner';
            } elseif ($uRegs->count() >= 1 || ($postsCount + $commentsCount) >= 1) {
                $cluster = 'rising_contributor';
            } else {
                $cluster = 'passive_observer';
            }
            $clusterCounts[$cluster]++;

            // NLP per user
            $userTexts = $textsByUser[$user->id] ?? [];
            $sentimentAvg = 0.0;
            $primaryTopic = null;
            if (count($userTexts) > 0) {
                $combined = implode(' ', $userTexts);
                $sentimentAvg = $this->analyzeSentiment($combined)['score'];
                $primaryTopic = $this->classifyTopic($combined);
            }

            $verif = $verifications->get($user->id);
            $firstReg = $uRegs->first();
            $province = $verif?->province ?? $firstReg?->region ?? null;
            $city = $verif?->city ?? $firstReg?->location ?? null;

            if ($province) {
                if (!isset($provinceStats[$province])) {
                    $provinceStats[$province] = ['province' => $province, 'users' => 0, 'accepted' => 0, 'forum_active' => 0];
                }
                $provinceStats[$province]['users']++;
                if ($acceptedCount > 0 || $approvedAlumniCount > 0) {
                    $provinceStats[$province]['accepted']++;
                }
                if (($postsCount + $commentsCount) > 0) {
                    $provinceStats[$province]['forum_active']++;
                }
            }

            $joinedPrograms = $uRegs->map(function ($r) use ($programMap) {
                $p = $programMap->get($r->program_id);
                return [
                    'program_id' => $r->program_id,
                    'program_name' => $p?->name ?? 'Program #' . $r->program_id,
                    'status' => $r->status,
                    'batch' => $r->batch,
                ];
            })->values()->all();

            // Logistic Drop-off / Inactivity Risk Probability + Explainable AI Factors
            $daysSinceReg = $user->created_at ? (int) now()->diffInDays($user->created_at) : 0;
            $z = 0.85
                - (0.70 * $acceptedCount)
                - (0.90 * $approvedAlumniCount)
                - (0.45 * $attendedEventsCount)
                - (0.50 * $postsCount)
                - (0.25 * $commentsCount)
                - (0.20 * $uRegs->count())
                + ($daysSinceReg > 30 && $uRegs->count() === 0 ? 0.45 : 0.0);
            $dropoutRiskProb = round(1.0 / (1.0 + exp(-$z)), 4);

            $explainableFactors = [];
            if ($uRegs->count() === 0) {
                $explainableFactors[] = 'Belum mendaftar program apa pun';
            }
            if (($postsCount + $commentsCount) === 0) {
                $explainableFactors[] = 'Belum ada interaksi di Green Forum';
            }
            if ($daysSinceReg > 30 && $uRegs->count() === 0 && $uEvents->count() === 0) {
                $explainableFactors[] = 'Akun pasif > ' . $daysSinceReg . ' hari sejak registrasi';
            }
            if ($acceptedCount > 0) {
                $explainableFactors[] = 'Lolos/diterima di ' . $acceptedCount . ' program';
            }
            if (($postsCount + $commentsCount) > 0) {
                $explainableFactors[] = 'Aktif di Green Forum (' . ($postsCount + $commentsCount) . ' kontribusi)';
            }
            if ($attendedEventsCount > 0) {
                $explainableFactors[] = 'Hadir di ' . $attendedEventsCount . ' event';
            }
            $explainableFactors = array_slice($explainableFactors, 0, 3);

            $profiles[] = [
                'user_id' => $user->id,
                'cluster_label' => $cluster,
                'engagement_score' => $engagementScore,
                'sentiment_avg' => $sentimentAvg,
                'dropout_risk_prob' => $dropoutRiskProb,
                'explainable_factors' => $explainableFactors,
                'primary_topic' => $primaryTopic,
                'programs_count' => $uRegs->count(),
                'accepted_programs_count' => $acceptedCount,
                'alumni_count' => $approvedAlumniCount,
                'events_count' => $uEvents->count(),
                'forum_posts_count' => $postsCount,
                'forum_comments_count' => $commentsCount,
                'forum_reactions_count' => $reactionsCount,
                'province' => $province,
                'city' => $city,
                'metadata_json' => [
                    'account_status' => $user->status ?? 'Peserta',
                    'is_verified' => !is_null($user->email_verified_at),
                    'is_blocked' => (bool) $user->is_blocked,
                    'is_forum_restricted' => (bool) $user->is_forum_restricted,
                    'institution' => $verif?->institution ?? null,
                    'joined_programs' => $joinedPrograms,
                    'attended_events_count' => $attendedEventsCount,
                    'page_views_count' => $activityByUser->get($user->id, collect())->count(),
                    'top_features' => $activityByUser->get($user->id, collect())
                        ->pluck('feature_key')
                        ->filter()
                        ->countBy()
                        ->sortDesc()
                        ->take(3)
                        ->keys()
                        ->values()
                        ->all(),
                    'last_visited_page' => optional($activityByUser->get($user->id, collect())->first())->path,
                    'last_active_at' => optional(optional($activityByUser->get($user->id, collect())->first())->created_at)->toIso8601String(),
                    'registered_at' => optional($user->created_at)->toIso8601String(),
                ],
                'computed_at' => now(),
            ];
        }

        $topProvinces = array_values($provinceStats);
        usort($topProvinces, fn ($a, $b) => $b['users'] <=> $a['users']);

        $totalUsers = max(1, $users->count());

        return [
            'profiles' => $profiles,
            'summary' => [
                'clusters' => [
                    ['key' => 'eco_champion', 'label' => 'Eco-Champion', 'description' => 'Aktif di Program & Green Forum (Engagement >= 55)', 'count' => $clusterCounts['eco_champion'], 'pct' => round(($clusterCounts['eco_champion'] / $totalUsers) * 100, 1)],
                    ['key' => 'active_learner', 'label' => 'Active Learner', 'description' => 'Peserta diterima, Alumni, atau aktif hadir Event', 'count' => $clusterCounts['active_learner'], 'pct' => round(($clusterCounts['active_learner'] / $totalUsers) * 100, 1)],
                    ['key' => 'rising_contributor', 'label' => 'Rising Contributor', 'description' => 'Pendaftar Program atau kontributor baru di Forum', 'count' => $clusterCounts['rising_contributor'], 'pct' => round(($clusterCounts['rising_contributor'] / $totalUsers) * 100, 1)],
                    ['key' => 'passive_observer', 'label' => 'Passive / At-Risk', 'description' => 'Akun terdaftar tanpa aktivitas program atau forum', 'count' => $clusterCounts['passive_observer'], 'pct' => round(($clusterCounts['passive_observer'] / $totalUsers) * 100, 1)],
                ],
                'top_provinces' => array_slice($topProvinces, 0, 10),
            ],
        ];
    }

    private function computeActivityTelemetry(array $extracted): array
    {
        // Pure Portal Program & Event telemetry (strictly excluding Green Forum)
        $events = $extracted['activity_events']->filter(function ($ev) {
            return !str_contains((string) ($ev->path ?? ''), '/forum')
                && !str_contains((string) ($ev->route_name ?? ''), 'forum');
        });

        $programs = $extracted['programs'];
        $registrations = $extracted['registrations'];
        $verifications = $extracted['verifications'];
        $alumniByUser = $extracted['user_alumni']->where('verification_status', 'approved')->groupBy('user_id');
        $regsByProgram = $registrations->groupBy('program_id');
        $clicksByProgram = $events->whereNotNull('program_id')->groupBy('program_id');

        $programPerf = [];
        foreach ($programs as $prog) {
            $pRegs = $regsByProgram->get($prog->id, collect());
            $pEvents = $clicksByProgram->get($prog->id, collect());
            $pClicks = $pEvents->count();
            $formOpens = $pEvents->filter(fn ($e) => str_contains((string) $e->feature_key, 'Form') || str_contains((string) $e->path, 'apply'))->count();
            $totalRegs = $pRegs->count();
            $passed = $pRegs->filter(fn ($r) => in_array(Str::lower((string) $r->status), ['passed', 'accepted', 'diterima', 'lulus', 'graduated'], true))->count();
            $pending = $pRegs->filter(fn ($r) => Str::lower((string) $r->status) === 'pending')->count();
            $failed = $pRegs->filter(fn ($r) => in_array(Str::lower((string) $r->status), ['failed', 'rejected', 'ditolak'], true))->count();
            $quota = (int) ($prog->quota ?? 0);

            $programPerf[] = [
                'program_id' => $prog->id,
                'program_name' => $prog->name,
                'status' => $prog->status,
                'quota' => $quota,
                'views_clicks' => $pClicks,
                'form_opens' => $formOpens,
                'registrations_count' => $totalRegs,
                'passed_count' => $passed,
                'pending_count' => $pending,
                'failed_count' => $failed,
                'click_to_reg_rate_pct' => $pClicks > 0 ? round(min(100, ($totalRegs / $pClicks) * 100), 1) : 0.0,
                'acceptance_rate_pct' => $totalRegs > 0 ? round(($passed / $totalRegs) * 100, 1) : 0.0,
                'quota_fill_pct' => $quota > 0 ? round(min(100, ($totalRegs / $quota) * 100), 1) : null,
            ];
        }
        usort($programPerf, fn ($a, $b) => ($b['views_clicks'] + $b['registrations_count']) <=> ($a['views_clicks'] + $a['registrations_count']));

        // Pure Program & Alumni Location Equity Analysis (Provinces & Cities)
        $provAgg = [];
        $cityAgg = [];
        $totalLocatedRegs = 0;

        foreach ($registrations as $reg) {
            $verif = $verifications->get($reg->user_id);
            $prov = trim((string) ($verif?->province ?? $reg->region ?? ''));
            $city = trim((string) ($verif?->city ?? $reg->location ?? ''));
            $isPassed = in_array(Str::lower((string) $reg->status), ['passed', 'accepted', 'diterima', 'lulus', 'graduated'], true);
            $hasAlumni = $alumniByUser->has($reg->user_id);

            if ($prov !== '') {
                $totalLocatedRegs++;
                if (!isset($provAgg[$prov])) {
                    $provAgg[$prov] = [
                        'province' => $prov,
                        'total_registrations' => 0,
                        'user_ids' => [],
                        'passed_count' => 0,
                        'alumni_user_ids' => [],
                    ];
                }
                $provAgg[$prov]['total_registrations']++;
                $provAgg[$prov]['user_ids'][$reg->user_id] = true;
                if ($isPassed) {
                    $provAgg[$prov]['passed_count']++;
                }
                if ($hasAlumni) {
                    $provAgg[$prov]['alumni_user_ids'][$reg->user_id] = true;
                }
            }

            if ($city !== '') {
                $cityKey = $city . '|' . $prov;
                if (!isset($cityAgg[$cityKey])) {
                    $cityAgg[$cityKey] = [
                        'city' => $city,
                        'province' => $prov !== '' ? $prov : '-',
                        'total_registrations' => 0,
                        'passed_count' => 0,
                    ];
                }
                $cityAgg[$cityKey]['total_registrations']++;
                if ($isPassed) {
                    $cityAgg[$cityKey]['passed_count']++;
                }
            }
        }

        $totalLocatedDenom = max(1, $totalLocatedRegs);
        $provincesList = [];
        foreach ($provAgg as $p) {
            $sharePct = round(($p['total_registrations'] / $totalLocatedDenom) * 100, 1);
            $equityStatus = $sharePct >= 20 ? 'Terkonsentrasi' : ($sharePct >= 8 ? 'Sedang' : 'Kurang Terwakili');
            $provincesList[] = [
                'province' => $p['province'],
                'total_registrations' => $p['total_registrations'],
                'unique_participants' => count($p['user_ids']),
                'passed_count' => $p['passed_count'],
                'alumni_count' => count($p['alumni_user_ids']),
                'share_pct' => $sharePct,
                'equity_status' => $equityStatus,
            ];
        }
        usort($provincesList, fn ($a, $b) => $b['total_registrations'] <=> $a['total_registrations']);

        $citiesList = array_values($cityAgg);
        usort($citiesList, fn ($a, $b) => $b['total_registrations'] <=> $a['total_registrations']);

        // Top Pages & Features (Portal Program)
        $topPages = $events->groupBy('path')->map(function ($group, $path) {
            $first = $group->first();
            return [
                'path' => $path,
                'route_name' => $first->route_name ?? '-',
                'feature_key' => $first->feature_key ?? $path,
                'views' => $group->count(),
                'unique_users' => $group->pluck('user_id')->filter()->unique()->count(),
            ];
        })->sortByDesc('views')->take(10)->values()->all();

        $topFeatures = $events->whereNotNull('feature_key')
            ->groupBy('feature_key')
            ->map(fn ($group, $key) => [
                'feature_key' => $key,
                'clicks' => $group->count(),
                'unique_users' => $group->pluck('user_id')->filter()->unique()->count(),
            ])
            ->sortByDesc('clicks')
            ->take(10)
            ->values()
            ->all();

        $devices = [
            'desktop' => $events->where('device_type', 'desktop')->count(),
            'mobile' => $events->where('device_type', 'mobile')->count(),
            'tablet' => $events->where('device_type', 'tablet')->count(),
        ];

        $hourly = array_fill(0, 24, 0);
        $dayMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $daily = array_fill_keys(array_values($dayMap), 0);

        foreach ($events as $ev) {
            if ($ev->created_at) {
                $h = (int) $ev->created_at->format('G');
                $hourly[$h]++;
                $dName = $dayMap[(int) $ev->created_at->format('N')] ?? 'Senin';
                $daily[$dName]++;
            }
        }

        $peakHourIdx = array_keys($hourly, max($hourly))[0] ?? 0;
        $peakHourLabel = sprintf('%02d:00 - %02d:00', $peakHourIdx, ($peakHourIdx + 1) % 24);
        $peakDayName = array_keys($daily, max($daily))[0] ?? 'Senin';
        $formOpensTotal = $events->filter(fn ($e) => str_contains((string) $e->feature_key, 'Form'))->count();

        return [
            'total_events' => $events->count(),
            'form_opens_total' => $formOpensTotal,
            'unique_active_users' => $events->pluck('user_id')->filter()->unique()->count(),
            'program_performance' => $programPerf,
            'location_equity' => [
                'total_provinces_reached' => count($provincesList),
                'total_cities_reached' => count($citiesList),
                'provinces' => array_slice($provincesList, 0, 15),
                'top_cities' => array_slice($citiesList, 0, 15),
            ],
            'traffic_patterns' => [
                'peak_hour' => $peakHourLabel,
                'peak_hour_count' => $hourly[$peakHourIdx] ?? 0,
                'peak_day' => $peakDayName,
                'peak_day_count' => $daily[$peakDayName] ?? 0,
                'daily_heatmap' => $daily,
            ],
            'top_pages' => $topPages,
            'top_features' => $topFeatures,
            'device_breakdown' => $devices,
            'hourly_heatmap' => $hourly,
        ];
    }

    private function computeOverviewMetrics(array $extracted, array $clustering): array
    {
        $totalUsers = $extracted['users']->count();
        $totalRegs = $extracted['registrations']->count();
        $acceptedRegs = $extracted['registrations']->filter(fn ($r) => in_array(Str::lower((string) $r->status), ['passed', 'accepted', 'diterima', 'lulus', 'graduated'], true))->count();
        $alumniCount = $extracted['user_alumni']->where('verification_status', 'approved')->count();
        $forumTotal = $extracted['forum_posts']->count() + $extracted['forum_comments']->count();
        $avgEngagement = count($clustering['profiles']) > 0
            ? round(collect($clustering['profiles'])->avg('engagement_score'), 2)
            : 0.0;

        return [
            'total_users' => $totalUsers,
            'total_programs' => $extracted['programs']->count(),
            'total_registrations' => $totalRegs,
            'accepted_registrations' => $acceptedRegs,
            'acceptance_rate_pct' => $totalRegs > 0 ? round(($acceptedRegs / $totalRegs) * 100, 1) : 0.0,
            'total_alumni_verified' => $alumniCount,
            'total_events' => $extracted['events']->count(),
            'total_event_registrations' => $extracted['event_registrations']->count(),
            'forum_interactions' => $forumTotal,
            'avg_engagement_score' => $avgEngagement,
        ];
    }

    private function generateDecisionInsights(array $overview, array $sentiment, array $trends, array $clustering, array $extracted): array
    {
        $insights = [];

        // 1. Top Trending Topic vs Program Alignment
        $topTopic = $trends['topics'][0] ?? null;
        if ($topTopic) {
            $insights[] = [
                'priority' => 'high',
                'category' => 'Green Forum & Program',
                'title' => 'Topik Dominan: ' . $topTopic['topic'],
                'metric' => $topTopic['count'] . ' kontribusi terklasifikasi',
                'recommendation' => 'Tema "' . $topTopic['topic'] . '" mendominasi percakapan publik. Pertimbangkan membuka batch program, webinar, atau kurikulum khusus pada topik ini untuk meningkatkan konversi pendaftar.',
            ];
        }

        // 2. Passive/At-Risk User Activation
        $passive = collect($clustering['summary']['clusters'])->firstWhere('key', 'passive_observer');
        if ($passive && $passive['pct'] >= 30) {
            $insights[] = [
                'priority' => 'high',
                'category' => 'Retensi & Aktivasi',
                'title' => $passive['pct'] . '% Pengguna Masuk Klaster Passive / At-Risk',
                'metric' => $passive['count'] . ' akun belum aktif di program maupun forum',
                'recommendation' => 'Kirim kampanye re-engagement (email/WhatsApp) yang mengarahkan pengguna pasif ke program terbuka atau diskusi trending di Green Forum.',
            ];
        }

        // 3. Sentiment Monitoring
        if (($sentiment['distribution']['negative_pct'] ?? 0) >= 25) {
            $insights[] = [
                'priority' => 'high',
                'category' => 'Analisis Sentimen NLP',
                'title' => 'Peningkatan Sentimen Negatif Terdeteksi (' . $sentiment['distribution']['negative_pct'] . '%)',
                'metric' => 'Skor rata-rata: ' . $sentiment['average_score'],
                'recommendation' => 'Periksa sampel diskusi/motivasi bersentimen negatif untuk mengidentifikasi keluhan teknis, isu lingkungan mendesak, atau kebutuhan moderasi.',
            ];
        } else {
            $insights[] = [
                'priority' => 'info',
                'category' => 'Analisis Sentimen NLP',
                'title' => 'Sentimen Komunitas Kondusif (' . ($sentiment['distribution']['positive_pct'] ?? 0) . '% Positif)',
                'metric' => 'Skor rata-rata: ' . ($sentiment['average_score'] ?? 0),
                'recommendation' => 'Diskusi isu hijau berlangsung konstruktif. Angkat kontributor Eco-Champion sebagai mentor atau pembicara pada event mendatang.',
            ];
        }

        // 4. Regional Gap Insight
        $topProvince = $clustering['summary']['top_provinces'][0] ?? null;
        if ($topProvince) {
            $conv = $topProvince['users'] > 0 ? round(($topProvince['accepted'] / $topProvince['users']) * 100, 1) : 0;
            $insights[] = [
                'priority' => 'medium',
                'category' => 'Sebaran Geografis',
                'title' => 'Konsentrasi Tertinggi di ' . $topProvince['province'],
                'metric' => $topProvince['users'] . ' pengguna (konversi diterima ' . $conv . '%)',
                'recommendation' => 'Gunakan jejaring alumni di ' . $topProvince['province'] . ' sebagai regional hub, serta perluas promosi program ke provinsi dengan partisipasi rendah.',
            ];
        }

        return $insights;
    }

    private function persistUserAnalyticsProfiles(array $profiles): void
    {
        $now = now();
        $rows = array_map(function ($p) use ($now) {
            return [
                'user_id' => $p['user_id'],
                'cluster_label' => $p['cluster_label'],
                'engagement_score' => $p['engagement_score'],
                'sentiment_avg' => $p['sentiment_avg'],
                'dropout_risk_prob' => $p['dropout_risk_prob'] ?? 0,
                'explainable_factors' => json_encode($p['explainable_factors'] ?? []),
                'primary_topic' => $p['primary_topic'],
                'programs_count' => $p['programs_count'],
                'accepted_programs_count' => $p['accepted_programs_count'],
                'alumni_count' => $p['alumni_count'],
                'events_count' => $p['events_count'],
                'forum_posts_count' => $p['forum_posts_count'],
                'forum_comments_count' => $p['forum_comments_count'],
                'forum_reactions_count' => $p['forum_reactions_count'],
                'province' => $p['province'],
                'city' => $p['city'],
                'metadata_json' => json_encode($p['metadata_json']),
                'computed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $profiles);

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 200) as $chunk) {
                UserAnalyticsProfile::upsert(
                    $chunk,
                    ['user_id'],
                    [
                        'cluster_label', 'engagement_score', 'sentiment_avg', 'dropout_risk_prob', 'explainable_factors', 'primary_topic',
                        'programs_count', 'accepted_programs_count', 'alumni_count', 'events_count',
                        'forum_posts_count', 'forum_comments_count', 'forum_reactions_count',
                        'province', 'city', 'metadata_json', 'computed_at', 'updated_at',
                    ]
                );
            }
        });
    }
}
