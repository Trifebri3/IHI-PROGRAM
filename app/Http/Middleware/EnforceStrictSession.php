<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceStrictSession
{
    /**
     * Route prefix/path yang tidak boleh tersimpan ke url.intended
     * dan tidak dihitung sebagai aktivitas interaktif user.
     */
    private const BACKGROUND_PATTERNS = [
        'notifications*',
        'session/*',
        'api/*',
        'livewire/*',
        'up',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession()) {
            $this->sanitizeIntendedUrl($request);

            if (Auth::check()) {
                // 1. Validasi binding User-Agent untuk mencegah pembajakan cookie sesi lintas perangkat/tool
                $currentUaHash = sha1((string) $request->userAgent());
                $sessionUaHash = $request->session()->get('_session_ua_hash');

                if ($sessionUaHash !== null && !hash_equals($sessionUaHash, $currentUaHash)) {
                    return $this->terminateSessionAndRedirect($request, 'Sesi keamanan tidak valid. Silakan login kembali.');
                }

                if ($sessionUaHash === null) {
                    $request->session()->put('_session_ua_hash', $currentUaHash);
                }

                // 2. Perketat idle timeout di sisi server (polling background tidak memperpanjang waktu idle)
                $idleTimeoutSeconds = (int) config('session.idle_timeout', 1800); // default 30 menit
                $lastActivityAt = (int) $request->session()->get('_last_activity_at', 0);
                $now = now()->timestamp;

                if ($idleTimeoutSeconds > 0 && $lastActivityAt > 0 && ($now - $lastActivityAt) >= $idleTimeoutSeconds) {
                    return $this->terminateSessionAndRedirect(
                        $request,
                        'Sesi Anda berakhir otomatis karena tidak ada aktivitas. Silakan login kembali.'
                    );
                }

                if (!$this->isBackgroundRequest($request)) {
                    $request->session()->put('_last_activity_at', $now);
                } elseif ($lastActivityAt === 0) {
                    $request->session()->put('_last_activity_at', $now);
                }
            }
        }

        return $next($request);
    }

    private function sanitizeIntendedUrl(Request $request): void
    {
        $intended = $request->session()->get('url.intended');
        if (!is_string($intended) || $intended === '') {
            return;
        }

        $path = ltrim((string) parse_url($intended, PHP_URL_PATH), '/');
        foreach (self::BACKGROUND_PATTERNS as $pattern) {
            if (\Illuminate\Support\Str::is($pattern, $path)) {
                $request->session()->forget('url.intended');
                return;
            }
        }
    }

    private function isBackgroundRequest(Request $request): bool
    {
        foreach (self::BACKGROUND_PATTERNS as $pattern) {
            if ($request->is($pattern)) {
                return true;
            }
        }

        return false;
    }

    private function terminateSessionAndRedirect(Request $request, string $message): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax() || $request->is('notifications/*', 'session/*', 'api/*')) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'message' => $message,
                'redirect' => route('login'),
            ], 401)->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        return redirect()->route('login')
            ->with('warning', $message)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
