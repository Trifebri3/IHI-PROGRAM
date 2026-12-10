<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEtlSnapshot;
use App\Models\User;
use App\Models\UserAnalyticsProfile;
use App\Services\AiAssistantService;
use App\Services\IntelligentAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IntelligentAnalyticsApiController extends Controller
{
    public function __construct(
        private IntelligentAnalyticsService $analyticsService,
        private AiAssistantService $aiAssistantService
    ) {
    }

    private function authorizeSuperAdmin(Request $request): ?JsonResponse
    {
        $user = $request->user();
        if (!$user || !($user->hasRole('Super Admin') || $user->hasRole('superadmin') || User::isOfficialAdminEmail($user->email))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Endpoint ini khusus Super Admin.',
            ], 403);
        }

        return null;
    }

    private function latestSnapshot(Request $request): AnalyticsEtlSnapshot
    {
        return AnalyticsEtlSnapshot::query()->latest('id')->first()
            ?? $this->analyticsService->runEtlPipeline($request->user()?->id);
    }

    public function overview(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }
        $started = microtime(true);
        $snapshot = $this->latestSnapshot($request);

        return response()->json([
            'status' => 'ok',
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'pipeline_version' => $snapshot->pipeline_version,
            'snapshot_id' => $snapshot->id,
            'computed_at' => optional($snapshot->created_at)->toIso8601String(),
            'sources_summary' => $snapshot->sources_summary,
            'overview' => $snapshot->overview_metrics,
            'activity_telemetry' => $snapshot->activity_telemetry,
            'decision_insights' => $snapshot->decision_insights,
        ]);
    }

    public function sentiment(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }
        $started = microtime(true);
        $snapshot = $this->latestSnapshot($request);

        return response()->json([
            'status' => 'ok',
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'snapshot_id' => $snapshot->id,
            'sentiment_analysis' => $snapshot->sentiment_analysis,
        ]);
    }

    public function trends(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }
        $started = microtime(true);
        $snapshot = $this->latestSnapshot($request);

        return response()->json([
            'status' => 'ok',
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'snapshot_id' => $snapshot->id,
            'trend_classification' => $snapshot->trend_classification,
        ]);
    }

    public function clusters(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }
        $started = microtime(true);
        $snapshot = $this->latestSnapshot($request);

        return response()->json([
            'status' => 'ok',
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'snapshot_id' => $snapshot->id,
            'participation_clusters' => $snapshot->participation_clusters,
        ]);
    }

    public function usersMetadata(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }
        $started = microtime(true);
        $maskPii = $request->boolean('mask_pii', true);

        if (UserAnalyticsProfile::query()->count() === 0) {
            $this->analyticsService->runEtlPipeline($request->user()?->id);
        }

        $query = UserAnalyticsProfile::query()
            ->with('user:id,name,email,status')
            ->orderByDesc('engagement_score');

        if ($cluster = $request->string('cluster')->trim()->value()) {
            $query->where('cluster_label', $cluster);
        }
        if ($province = $request->string('province')->trim()->value()) {
            $query->where('province', $province);
        }

        $perPage = min(100, max(5, $request->integer('per_page', 20)));
        $paginated = $query->paginate($perPage);

        $data = $paginated->getCollection()->map(function (UserAnalyticsProfile $profile) use ($maskPii) {
            $name = $profile->user?->name ?? ('User #' . $profile->user_id);
            $email = $profile->user?->email ?? '';
            if ($maskPii) {
                $name = Str::mask($name, '*', 2, max(1, mb_strlen($name) - 3));
                $email = $email !== '' ? Str::mask($email, '*', 2, max(1, strpos($email, '@') ?: 4)) : '';
            }

            return [
                'user_id' => $profile->user_id,
                'name' => $name,
                'email' => $email,
                'cluster_label' => $profile->cluster_label,
                'engagement_score' => $profile->engagement_score,
                'sentiment_avg' => $profile->sentiment_avg,
                'primary_topic' => $profile->primary_topic,
                'programs_count' => $profile->programs_count,
                'accepted_programs_count' => $profile->accepted_programs_count,
                'alumni_count' => $profile->alumni_count,
                'events_count' => $profile->events_count,
                'forum_posts_count' => $profile->forum_posts_count,
                'forum_comments_count' => $profile->forum_comments_count,
                'forum_reactions_count' => $profile->forum_reactions_count,
                'province' => $profile->province,
                'city' => $profile->city,
                'metadata' => $profile->metadata_json,
            ];
        })->values();

        return response()->json([
            'status' => 'ok',
            'privacy_masked' => $maskPii,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
            'data' => $data,
        ]);
    }

    public function runEtl(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }

        $snapshot = $this->analyticsService->runEtlPipeline($request->user()?->id);

        return response()->json([
            'status' => 'ok',
            'message' => 'ETL Pipeline selesai dieksekusi.',
            'snapshot_id' => $snapshot->id,
            'execution_time_ms' => $snapshot->execution_time_ms,
            'sources_summary' => $snapshot->sources_summary,
        ]);
    }

    public function ask(Request $request): JsonResponse
    {
        if ($denied = $this->authorizeSuperAdmin($request)) {
            return $denied;
        }

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        return response()->json(
            $this->aiAssistantService->ask($validated['question'], $request->user()?->id)
        );
    }
}
