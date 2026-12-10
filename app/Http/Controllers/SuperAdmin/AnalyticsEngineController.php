<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AiDecisionAuditLog;
use App\Models\AnalyticsEtlSnapshot;
use App\Models\User;
use App\Models\UserAnalyticsProfile;
use App\Services\AiAssistantService;
use App\Services\IntelligentAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsEngineController extends Controller
{
    public function __construct(
        private IntelligentAnalyticsService $analyticsService,
        private AiAssistantService $aiAssistantService
    ) {
    }

    private function ensureSuperAdmin(): void
    {
        $user = Auth::user();
        if (!$user || !($user->hasRole('Super Admin') || $user->hasRole('superadmin') || User::isOfficialAdminEmail($user->email))) {
            abort(403, 'Akses khusus Super Admin untuk Engine Analisis Data Cerdas.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin();

        $snapshot = AnalyticsEtlSnapshot::query()->latest('id')->first();
        if (!$snapshot) {
            $snapshot = $this->analyticsService->runEtlPipeline(Auth::id());
        }

        $recentSnapshots = AnalyticsEtlSnapshot::query()
            ->select(['id', 'pipeline_version', 'status', 'execution_time_ms', 'created_at'])
            ->latest('id')
            ->limit(8)
            ->get();

        $maskPii = $request->boolean('mask_pii', false);

        $profilesQuery = UserAnalyticsProfile::query()
            ->with('user:id,name,email,status,avatar,profile_picture_url,created_at')
            ->orderByDesc('engagement_score');

        if ($cluster = $request->string('cluster')->trim()->value()) {
            $profilesQuery->where('cluster_label', $cluster);
        }
        if ($topic = $request->string('topic')->trim()->value()) {
            $profilesQuery->where('primary_topic', $topic);
        }
        if ($province = $request->string('province')->trim()->value()) {
            $profilesQuery->where('province', $province);
        }
        if ($q = $request->string('q')->trim()->value()) {
            $profilesQuery->whereHas('user', function ($uq) use ($q) {
                $uq->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            });
        }

        $profiles = $profilesQuery->paginate(15)->withQueryString();

        $provinces = UserAnalyticsProfile::query()
            ->whereNotNull('province')
            ->distinct()
            ->orderBy('province')
            ->pluck('province');

        $assistantLogs = AiDecisionAuditLog::query()
            ->latest('id')
            ->limit(6)
            ->get();

        return view('superadmin.analytics.index', compact(
            'snapshot',
            'recentSnapshots',
            'profiles',
            'provinces',
            'maskPii',
            'assistantLogs'
        ));
    }

    public function askAssistant(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin();

        $validated = $request->validate([
            'question' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        return response()->json(
            $this->aiAssistantService->ask($validated['question'], Auth::id())
        );
    }

    public function runEtl(Request $request): JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->ensureSuperAdmin();

        $snapshot = $this->analyticsService->runEtlPipeline(Auth::id());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'ETL Pipeline & AI/ML Analytics berhasil dijalankan.',
                'snapshot_id' => $snapshot->id,
                'execution_time_ms' => $snapshot->execution_time_ms,
                'sources_summary' => $snapshot->sources_summary,
            ]);
        }

        return redirect()->route('superadmin.analytics.index')
            ->with('success', 'ETL Pipeline selesai dalam ' . $snapshot->execution_time_ms . ' ms (Snapshot #' . $snapshot->id . ').');
    }

    public function apiSummary(Request $request): JsonResponse
    {
        $this->ensureSuperAdmin();
        $started = microtime(true);

        $snapshot = AnalyticsEtlSnapshot::query()->latest('id')->first()
            ?? $this->analyticsService->runEtlPipeline(Auth::id());

        return response()->json([
            'status' => 'ok',
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'snapshot' => $snapshot,
        ]);
    }

    public function exportMetadata(Request $request): StreamedResponse
    {
        $this->ensureSuperAdmin();
        $maskPii = $request->boolean('mask_pii', true);

        $rows = UserAnalyticsProfile::query()
            ->with('user:id,name,email,status')
            ->orderByDesc('engagement_score')
            ->get();

        $filename = 'ihi-user-metadata-analytics-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows, $maskPii) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'User ID', 'Nama', 'Email', 'Klaster ML', 'Engagement Score',
                'Rata-rata Sentimen', 'Topik Dominan', 'Jumlah Program', 'Diterima',
                'Alumni', 'Event', 'Post Forum', 'Komentar Forum', 'Reaksi Forum',
                'Provinsi', 'Kota',
            ]);

            foreach ($rows as $row) {
                $name = $row->user?->name ?? ('User #' . $row->user_id);
                $email = $row->user?->email ?? '';
                if ($maskPii) {
                    $name = Str::mask($name, '*', 2, max(1, mb_strlen($name) - 3));
                    $email = $email !== '' ? Str::mask($email, '*', 2, max(1, strpos($email, '@') ?: 4)) : '';
                }

                fputcsv($out, [
                    $row->user_id,
                    $name,
                    $email,
                    $row->cluster_label,
                    $row->engagement_score,
                    $row->sentiment_avg,
                    $row->primary_topic ?? '-',
                    $row->programs_count,
                    $row->accepted_programs_count,
                    $row->alumni_count,
                    $row->events_count,
                    $row->forum_posts_count,
                    $row->forum_comments_count,
                    $row->forum_reactions_count,
                    $row->province ?? '-',
                    $row->city ?? '-',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
