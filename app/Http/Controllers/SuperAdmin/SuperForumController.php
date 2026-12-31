<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Fluent;

class SuperForumController extends Controller
{
    private function forumApiBase(): string
    {
        return rtrim((string) config('services.forum.url', 'https://forum.instituthijauindonesia.or.id'), '/') . '/api/v1/forum/moderation';
    }

    private function forumHeaders(): array
    {
        return array_filter([
            'X-LMS-API-KEY' => (string) config('services.lms_api_key', ''),
            'Accept' => 'application/json',
        ]);
    }

    private function toFluentUser(?array $u): Fluent
    {
        return new Fluent([
            'id' => $u['id'] ?? 0,
            'portal_user_id' => $u['portal_user_id'] ?? null,
            'name' => $u['name'] ?? 'Pengguna Forum',
            'username' => $u['username'] ?? null,
            'email' => $u['email'] ?? '-',
            'avatar_url' => $u['avatar_url'] ?? null,
            'is_forum_restricted' => (bool) ($u['is_forum_restricted'] ?? false),
            'is_blocked' => (bool) ($u['is_blocked'] ?? false),
        ]);
    }

    private function toFluentDiscussion(array $d): Fluent
    {
        return new Fluent([
            'id' => $d['id'] ?? 0,
            'title' => $d['title'] ?? 'Tanpa Judul',
            'slug' => $d['slug'] ?? null,
            'content' => $d['content'] ?? '',
            'shares_count' => (int) ($d['shares_count'] ?? 0),
            'views_count' => (int) ($d['views_count'] ?? 0),
            'comments_count' => (int) ($d['comments_count'] ?? 0),
            'reactions_count' => (int) ($d['reactions_count'] ?? 0),
            'reports_count' => (int) ($d['reports_count'] ?? 0),
            'reposts_count' => (int) ($d['reposts_count'] ?? 0),
            'engagement_score' => (int) ($d['engagement_score'] ?? 0),
            'anomaly_reasons' => $d['anomaly_reasons'] ?? [],
            'anomaly_score' => (int) ($d['anomaly_score'] ?? 0),
            'is_anomalous' => (bool) ($d['is_anomalous'] ?? false),
            'created_at' => ! empty($d['created_at']) ? Carbon::parse($d['created_at']) : now(),
            'url' => $d['url'] ?? (rtrim((string) config('services.forum.url'), '/') . '/forum/topic/' . ($d['id'] ?? 0)),
            'user' => $this->toFluentUser($d['user'] ?? null),
        ]);
    }

    public function index(Request $request)
    {
        $reportStatus = $request->get('report_status', 'all');
        $searchDiscussion = $request->get('search_discussion', '');
        $forumSynced = false;
        $forumSyncError = null;

        try {
            $resp = Http::timeout(8)
                ->withHeaders($this->forumHeaders())
                ->get($this->forumApiBase() . '/overview', [
                    'report_status' => $reportStatus,
                    'search_discussion' => $searchDiscussion,
                ]);

            if ($resp->successful() && $resp->json('status') === 'success') {
                $payload = $resp->json('data', []);
                $kpis = $payload['kpis'] ?? [];

                $totalDiscussions = (int) ($kpis['total_discussions'] ?? 0);
                $totalComments = (int) ($kpis['total_comments'] ?? 0);
                $totalReactions = (int) ($kpis['total_reactions'] ?? 0);
                $totalShares = (int) ($kpis['total_shares'] ?? 0);
                $pendingReports = (int) ($kpis['pending_reports'] ?? 0);
                $restrictedUsersCount = (int) ($kpis['restricted_users_count'] ?? 0);
                $blockedUsersCount = (int) ($kpis['blocked_users_count'] ?? 0);
                $anomalousCount = (int) ($kpis['anomalous_count'] ?? 0);

                $trendingDiscussions = collect($payload['trending_discussions'] ?? [])
                    ->map(fn ($d) => $this->toFluentDiscussion($d));

                $anomalousDiscussions = collect($payload['anomalous_discussions'] ?? [])
                    ->map(fn ($d) => $this->toFluentDiscussion($d));

                $reportItems = collect($payload['reports'] ?? [])->map(function ($r) {
                    $disc = ! empty($r['discussion']) ? new Fluent([
                        'id' => $r['discussion']['id'] ?? 0,
                        'title' => $r['discussion']['title'] ?? 'Diskusi',
                        'url' => $r['discussion']['url'] ?? '#',
                        'user' => $this->toFluentUser($r['discussion']['author'] ?? null),
                    ]) : null;

                    return new Fluent([
                        'id' => $r['id'] ?? 0,
                        'reason' => $r['reason'] ?? '-',
                        'notes' => $r['action_taken'] ?? null,
                        'status' => $r['status'] ?? 'pending',
                        'action_taken' => $r['action_taken'] ?? null,
                        'created_at' => now(),
                        'created_at_human' => $r['created_at_human'] ?? '-',
                        'user' => $this->toFluentUser($r['reporter'] ?? null),
                        'discussion' => $disc,
                        'actionAdmin' => ! empty($r['action_admin']) ? new Fluent($r['action_admin']) : null,
                    ]);
                });
                $reports = new LengthAwarePaginator($reportItems, $reportItems->count(), 20, 1, [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]);

                $discItems = collect($payload['discussions'] ?? [])
                    ->map(fn ($d) => $this->toFluentDiscussion($d));
                $discussions = new LengthAwarePaginator($discItems, $discItems->count(), 20, 1, [
                    'path' => $request->url(),
                    'query' => $request->query(),
                ]);

                $recentComments = collect($payload['recent_comments'] ?? [])->map(fn ($c) => new Fluent([
                    'id' => $c['id'] ?? 0,
                    'content' => $c['content'] ?? '',
                    'created_at' => now(),
                    'created_at_human' => $c['created_at_human'] ?? '-',
                    'user' => $this->toFluentUser($c['user'] ?? null),
                    'discussion' => ! empty($c['discussion']) ? new Fluent($c['discussion']) : null,
                ]));

                $moderatedUsers = collect($payload['moderated_users'] ?? [])
                    ->map(fn ($u) => $this->toFluentUser($u));

                $forumSynced = true;

                return view('superadmin.forum.index', compact(
                    'forumSynced',
                    'forumSyncError',
                    'totalDiscussions',
                    'totalComments',
                    'totalReactions',
                    'totalShares',
                    'pendingReports',
                    'restrictedUsersCount',
                    'blockedUsersCount',
                    'anomalousCount',
                    'trendingDiscussions',
                    'anomalousDiscussions',
                    'reports',
                    'reportStatus',
                    'discussions',
                    'searchDiscussion',
                    'recentComments',
                    'moderatedUsers'
                ));
            }
            $forumSyncError = 'API Green Forum mengembalikan status ' . $resp->status();
        } catch (\Throwable $e) {
            $forumSyncError = 'Gagal terhubung ke API Green Forum: ' . $e->getMessage();
        }

        // Fallback lokal apabila API Green Forum belum dapat dijangkau
        $totalDiscussions = Discussion::count();
        $totalComments = DiscussionComment::count();
        $totalReactions = DiscussionReaction::count();
        $totalShares = (int) Discussion::sum('shares_count');
        $pendingReports = DiscussionReport::where('status', 'pending')->count();
        $restrictedUsersCount = User::where('is_forum_restricted', true)->count();
        $blockedUsersCount = User::where('is_blocked', true)->count();

        $trendingDiscussions = Discussion::with(['user.profile', 'user.verification'])
            ->withCount(['reactions', 'comments', 'reposts'])
            ->get()
            ->map(function ($d) {
                $d->engagement_score = ($d->reactions_count * 2)
                    + ($d->comments_count * 3)
                    + ($d->reposts_count * 3)
                    + ((int) $d->shares_count * 2);
                return $d;
            })
            ->sortByDesc('engagement_score')
            ->take(5);

        $anomalousDiscussions = collect();
        $anomalousCount = 0;

        $reportsQuery = DiscussionReport::with(['user.profile', 'discussion.user.profile', 'actionAdmin'])->latest();
        if ($reportStatus !== 'all') {
            $reportsQuery->where('status', $reportStatus);
        }
        $reports = $reportsQuery->paginate(8, ['*'], 'reports_page')->withQueryString();

        $discussionsQuery = Discussion::with(['user.profile', 'user.verification'])
            ->withCount(['comments', 'reactions', 'reports', 'reposts'])
            ->latest();

        if ($searchDiscussion) {
            $discussionsQuery->where(function ($q) use ($searchDiscussion) {
                $q->where('title', 'like', "%{$searchDiscussion}%")
                    ->orWhere('content', 'like', "%{$searchDiscussion}%")
                    ->orWhereHas('user', function ($u) use ($searchDiscussion) {
                        $u->where('name', 'like', "%{$searchDiscussion}%")
                            ->orWhere('email', 'like', "%{$searchDiscussion}%");
                    });
            });
        }

        $discussions = $discussionsQuery->paginate(8, ['*'], 'discussions_page')->withQueryString();
        $recentComments = DiscussionComment::with(['user.profile', 'discussion'])->latest()->take(8)->get();
        $moderatedUsers = User::where('is_forum_restricted', true)->orWhere('is_blocked', true)->with('profile')->latest()->take(10)->get();

        return view('superadmin.forum.index', compact(
            'forumSynced',
            'forumSyncError',
            'totalDiscussions',
            'totalComments',
            'totalReactions',
            'totalShares',
            'pendingReports',
            'restrictedUsersCount',
            'blockedUsersCount',
            'anomalousCount',
            'trendingDiscussions',
            'anomalousDiscussions',
            'reports',
            'reportStatus',
            'discussions',
            'searchDiscussion',
            'recentComments',
            'moderatedUsers'
        ));
    }

    public function takedownDiscussion(Request $request, $id)
    {
        try {
            $resp = Http::timeout(6)->withHeaders($this->forumHeaders())->delete($this->forumApiBase() . "/discussions/{$id}");
            if ($resp->successful()) {
                return back()->with('success', $resp->json('message', 'Diskusi berhasil di-takedown dari Green Forum.'));
            }
        } catch (\Throwable $e) {
            // fallback lokal
        }

        $discussion = Discussion::findOrFail($id);
        $title = $discussion->title;
        DiscussionReport::where('discussion_id', $discussion->id)->update([
            'status' => 'action_taken',
            'action_taken' => 'Diskusi di-takedown oleh admin',
            'action_taken_by' => auth()->id(),
        ]);
        $discussion->delete();

        return back()->with('success', "Diskusi '{$title}' berhasil di-takedown.");
    }

    public function takedownComment(Request $request, $id)
    {
        try {
            $resp = Http::timeout(6)->withHeaders($this->forumHeaders())->delete($this->forumApiBase() . "/comments/{$id}");
            if ($resp->successful()) {
                return back()->with('success', $resp->json('message', 'Komentar berhasil di-takedown dari Green Forum.'));
            }
        } catch (\Throwable $e) {
            // fallback lokal
        }

        $comment = DiscussionComment::findOrFail($id);
        $comment->delete();

        return back()->with('success', 'Komentar berhasil di-takedown.');
    }

    public function toggleRestrictUser(Request $request, $id)
    {
        try {
            $resp = Http::timeout(6)->withHeaders($this->forumHeaders())->post($this->forumApiBase() . "/users/{$id}/restrict");
            if ($resp->successful()) {
                return back()->with('success', $resp->json('message', 'Status pembatasan akun di Green Forum diperbarui.'));
            }
        } catch (\Throwable $e) {
            // fallback lokal
        }

        $user = User::findOrFail($id);
        $user->is_forum_restricted = ! $user->is_forum_restricted;
        $user->save();

        return back()->with('success', "Status pembatasan akun {$user->name} diperbarui.");
    }

    public function toggleBlockUser(Request $request, $id)
    {
        try {
            $resp = Http::timeout(6)->withHeaders($this->forumHeaders())->post($this->forumApiBase() . "/users/{$id}/block");
            if ($resp->successful()) {
                return back()->with('success', $resp->json('message', 'Status blokir akun di Green Forum diperbarui.'));
            }
        } catch (\Throwable $e) {
            // fallback lokal
        }

        $user = User::findOrFail($id);
        $user->is_blocked = ! $user->is_blocked;
        $user->save();

        return back()->with('success', "Status blokir akun {$user->name} diperbarui.");
    }

    public function resolveReport(Request $request, $id)
    {
        $status = $request->input('status', 'resolved');
        $actionTaken = $request->input('action_taken', 'Laporan ditinjau oleh admin');

        try {
            $resp = Http::timeout(6)->withHeaders($this->forumHeaders())->post($this->forumApiBase() . "/reports/{$id}/resolve", [
                'status' => $status,
                'action_taken' => $actionTaken,
            ]);
            if ($resp->successful()) {
                return back()->with('success', $resp->json('message', 'Laporan Green Forum berhasil diperbarui.'));
            }
        } catch (\Throwable $e) {
            // fallback lokal
        }

        $report = DiscussionReport::findOrFail($id);
        $report->update([
            'status' => $status,
            'action_taken' => $actionTaken,
            'action_taken_by' => auth()->id(),
        ]);

        return back()->with('success', 'Laporan berhasil diperbarui.');
    }
}
