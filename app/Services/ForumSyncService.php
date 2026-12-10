<?php

namespace App\Services;

use App\Http\Controllers\Api\AuthController;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ForumSyncService
{
    public static function syncUser(User $user): void
    {
        $forumUrl = rtrim((string) config('services.forum.url', ''), '/');
        $apiKey = (string) config('services.lms_api_key', '');

        if ($forumUrl === '') {
            return;
        }

        try {
            $payload = AuthController::buildLmsAuthPayload($user);
            $u = $payload['user'] ?? [];

            Http::timeout(3)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-LMS-API-KEY' => $apiKey,
                ])
                ->post($forumUrl . '/api/v1/forum/moderation/sync-user', [
                    'id' => $u['id'] ?? $user->id,
                    'name' => $u['name'] ?? $user->name,
                    'email' => $u['email'] ?? $user->email,
                    'avatar_url' => $u['avatar'] ?? null,
                    'is_verified' => (bool) ($u['is_verified'] ?? false),
                    'is_forum_restricted' => (bool) ($user->is_forum_restricted ?? false),
                    'is_blocked' => (bool) ($user->is_blocked ?? false),
                    'role' => $u['role'] ?? $user->status ?? 'Peserta',
                    'managed_program_ids' => $u['managed_program_ids'] ?? [],
                    'program_badges' => $u['program_badges'] ?? [],
                ]);
        } catch (\Throwable $e) {
            Log::warning('Sinkronisasi akun ke Green Forum dilewati: ' . $e->getMessage(), [
                'user_id' => $user->id,
            ]);
        }
    }
}
