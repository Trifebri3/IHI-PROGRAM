<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SSOController extends Controller
{
    /**
     * Buat one-time SSO token (berlaku 2 menit) untuk handoff ke E-Learning.
     */
    public static function issueOneTimeToken(User $user): string
    {
        $token = bin2hex(random_bytes(32));

        $user->update([
            'sso_token' => $token,
            'sso_token_expires_at' => now()->addMinutes(5),
        ]);

        return $token;
    }

    /**
     * GET /sso/elearning (Web Route, middleware: auth)
     * Redirect langsung peserta yang sudah login di Portal Program ke E-Learning secara otomatis.
     */
    public function redirectToElearning(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->is_blocked) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }

        $token = self::issueOneTimeToken($user);
        $lmsUrl = rtrim(config('services.lms.url', 'https://e-learning.instituthijauindonesia.or.id'), '/');

        return redirect()->away($lmsUrl . '/sso/callback?token=' . urlencode($token));
    }

    /**
     * GET /sso/alumni (Web Route, middleware: auth)
     * Redirect langsung user yang sudah login di Portal Program ke Portal Alumni secara otomatis.
     */
    public function redirectToAlumni(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->is_blocked) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }

        $token = self::issueOneTimeToken($user);
        $alumniUrl = rtrim(config('services.alumni.url', 'https://alumni.instituthijauindonesia.or.id'), '/');

        return redirect()->away($alumniUrl . '/sso/callback?token=' . urlencode($token));
    }

    /**
     * GET /sso/forum (Web Route, middleware: auth)
     * Redirect langsung user yang sudah login di Portal Program ke Green Forum Standalone.
     */
    public function redirectToForum(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->is_blocked) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }

        $token = self::issueOneTimeToken($user);
        $forumUrl = rtrim(config('services.forum.url', 'https://forum.instituthijauindonesia.or.id'), '/');

        return redirect()->away($forumUrl . '/sso/callback?token=' . urlencode($token));
    }

    /**
     * GET /sso/care (Web Route, middleware: auth)
     * Redirect langsung user yang sudah login di Portal Program ke CARE IHI secara otomatis.
     */
    public function redirectToCare(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->is_blocked) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }

        $token = self::issueOneTimeToken($user);
        $careUrl = rtrim(config('services.care.url', 'https://care.instituthijauindonesia.or.id'), '/');

        return redirect()->away($careUrl . '/sso/callback?token=' . urlencode($token));
    }

    /**
     * GET /sso/authorize?redirect=... (Web Route, middleware: auth)
     * Endpoint SSO generik untuk aplikasi ekosistem IHI yang mengirim parameter redirect callback.
     */
    public function authorizeRedirect(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->is_blocked) {
            return redirect()->route('dashboard')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
        }

        $redirectUrl = trim((string) $request->query('redirect', ''));
        $parsed = parse_url($redirectUrl);
        $host = strtolower((string) ($parsed['host'] ?? ''));

        $allowedHosts = [
            'in.instituthijauindonesia.or.id',
            'care.instituthijauindonesia.or.id',
            'forum.instituthijauindonesia.or.id',
            'alumni.instituthijauindonesia.or.id',
            'e-learning.instituthijauindonesia.or.id',
            'localhost',
            '127.0.0.1',
        ];

        if ($redirectUrl === '' || !in_array($host, $allowedHosts, true)) {
            $redirectUrl = rtrim(config('services.care.url', 'https://care.instituthijauindonesia.or.id'), '/') . '/sso/callback';
        }

        $token = self::issueOneTimeToken($user);
        $separator = str_contains($redirectUrl, '?') ? '&' : '?';

        return redirect()->away($redirectUrl . $separator . 'token=' . urlencode($token));
    }

    /**
     * POST /api/sso/login (Legacy API Key login)
     */
    public function loginApi(Request $request)
    {
        if ($request->header('X-LMS-API-KEY') !== config('services.lms_api_key')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if (Auth::attempt($request->only('email', 'password'))) {
            $user = Auth::user();

            if ($user->is_blocked) {
                return response()->json(['message' => 'Akun diblokir'], 403);
            }

            $payload = AuthController::buildLmsAuthPayload($user);

            return response()->json([
                'status' => 'success',
                'data' => $payload,
                'user' => $payload['user'],
                'programs' => $payload['programs'],
            ]);
        }

        return response()->json(['message' => 'Login gagal'], 401);
    }

    /**
     * POST /api/sso/generate-token (Sanctum)
     */
    public function generateToken(Request $request)
    {
        $user = $request->user();

        if ($user->is_blocked) {
            return response()->json(['status' => 'error', 'message' => 'Akun diblokir'], 403);
        }

        $token = self::issueOneTimeToken($user);
        $lmsUrl = rtrim(config('services.lms.url', 'https://e-learning.instituthijauindonesia.or.id'), '/');

        return response()->json([
            'status' => 'success',
            'token' => $token,
            'redirect_url' => $lmsUrl . '/sso/callback?token=' . urlencode($token),
        ]);
    }

    /**
     * POST /api/sso/validate
     * Validasi one-time token SSO dari E-Learning dan kembalikan payload lengkap
     * (Sanctum token, user profile, dan daftar program lulus) yang 100% sama dengan /api/auth/login.
     */
    public function validateToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string|size:64',
        ]);

        $user = DB::transaction(function () use ($request) {
            $foundUser = User::where('sso_token', $request->token)
                ->where('sso_token_expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if (!$foundUser) {
                return null;
            }

            // One-time usage: segera hapus token agar tidak bisa dipakai ulang
            $foundUser->update([
                'sso_token' => null,
                'sso_token_expires_at' => null,
            ]);

            return $foundUser;
        });

        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token SSO tidak valid atau telah kedaluwarsa.',
            ], 401);
        }

        if ($user->is_blocked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sedang ditangguhkan oleh admin.',
            ], 403);
        }

        $payload = AuthController::buildLmsAuthPayload($user);

        return response()->json([
            'status' => 'success',
            'message' => 'Login SSO berhasil',
            'data' => $payload,
        ], 200);
    }

    /**
     * POST /api/sso/refresh-token (Sanctum)
     * Refresh token API LMS secara berkala selama pengguna masih aktif agar tidak kedaluwarsa mendadak.
     */
    public function refreshToken(Request $request)
    {
        $user = $request->user();
        if (!$user || $user->is_blocked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi pengguna tidak valid atau diblokir.',
            ], 401);
        }

        $request->user()->currentAccessToken()?->delete();
        $payload = AuthController::buildLmsAuthPayload($user);

        return response()->json([
            'status' => 'success',
            'message' => 'Token API berhasil diperbarui.',
            'data' => $payload,
        ], 200);
    }
}
