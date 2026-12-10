<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Api\SSOController;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Arahkan user ke halaman OAuth Google.
     * Mendukung parameter ?intended=elearning atau ?intended=alumni agar user yang masuk
     * dari E-Learning / Portal Alumni otomatis diarahkan kembali dengan sesi SSO penuh.
     */
    public function redirect(Request $request)
    {
        $requestedIntended = (string) $request->query('intended', 'program');
        $intended = in_array($requestedIntended, ['elearning', 'alumni', 'forum'], true)
            ? $requestedIntended
            : 'program';

        $statePayload = Crypt::encryptString(json_encode([
            'intended' => $intended,
            'nonce' => Str::random(16),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]));

        return Socialite::driver('google')
            ->stateless()
            ->with([
                'state' => $statePayload,
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    /**
     * Callback dari Google OAuth.
     * - Jika akun sudah ada (via google_id atau email): tautkan Google tanpa menimpa password/nama.
     * - Jika akun baru: buat akun lengkap (email_verified_at, profile, address) seperti registrasi normal.
     * - Login ke Portal Program, lalu jika intended=elearning, terbitkan one-time SSO token ke E-Learning.
     */
    public function callback(Request $request)
    {
        $intended = 'program';
        $lmsUrl = rtrim(config('services.lms.url', 'https://e-learning.instituthijauindonesia.or.id'), '/');
        $alumniUrl = rtrim(config('services.alumni.url', 'https://alumni.instituthijauindonesia.or.id'), '/');
        $forumUrl = rtrim(config('services.forum.url', 'https://forum.instituthijauindonesia.or.id'), '/');

        // 1. Validasi & decode state OAuth terenkripsi
        $rawState = $request->query('state');
        if (!empty($rawState)) {
            try {
                $decoded = json_decode(Crypt::decryptString($rawState), true);
                if (!is_array($decoded) || ($decoded['expires_at'] ?? 0) < now()->timestamp) {
                    return $this->failedRedirect('program', $lmsUrl, $alumniUrl, 'Sesi login Google telah kedaluwarsa. Silakan coba lagi.');
                }
                if (in_array($decoded['intended'] ?? 'program', ['elearning', 'alumni', 'forum'], true)) {
                    $intended = $decoded['intended'];
                }
            } catch (\Throwable $e) {
                Log::warning('Google OAuth invalid state: ' . $e->getMessage());
                return $this->failedRedirect('program', $lmsUrl, $alumniUrl, 'Sesi login Google tidak valid. Silakan ulangi proses login.');
            }
        }

        // Jika user membatalkan login di layar Google
        if ($request->has('error')) {
            return $this->failedRedirect($intended, $lmsUrl, $alumniUrl, 'Login dengan Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();

            $email = strtolower(trim((string) $googleUser->getEmail()));
            $googleId = (string) $googleUser->getId();
            $googleName = Str::limit(trim((string) $googleUser->getName()), 250, '');
            $googleAvatar = $googleUser->getAvatar();
            $safeInlineAvatar = (!empty($googleAvatar) && strlen($googleAvatar) <= 255) ? $googleAvatar : null;

            if (empty($email)) {
                return $this->failedRedirect($intended, $lmsUrl, $alumniUrl, 'Akun Google Anda tidak menyediakan alamat email yang valid.');
            }

            // 2. Cari user yang sudah ada berdasarkan google_id atau email
            $user = User::where('google_id', $googleId)
                ->orWhereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($user) {
                if ($user->is_blocked) {
                    return $this->failedRedirect(
                        $intended,
                        $lmsUrl,
                        $alumniUrl,
                        'Akun Anda telah ditangguhkan/diblokir oleh admin program. Silakan hubungi pihak penyelenggara.',
                        'account_blocked'
                    );
                }

                // Tautkan akun Google TANPA menimpa password atau nama yang sudah ada
                DB::transaction(function () use ($user, $googleId, $safeInlineAvatar) {
                    $dirty = false;

                    if (empty($user->google_id)) {
                        $user->google_id = $googleId;
                        $dirty = true;
                    }

                    if (!empty($safeInlineAvatar) && (empty($user->avatar) || str_starts_with($user->avatar, 'https://lh3.googleusercontent.com'))) {
                        $user->avatar = $safeInlineAvatar;
                        $dirty = true;
                    }

                    if ($user->email_verified_at === null) {
                        $user->email_verified_at = now();
                        $dirty = true;
                    }

                    if ($dirty) {
                        $user->save();
                    }

                    // Pastikan relasi profile & address tersedia agar tidak null pointer di view/middleware
                    $user->profile()->firstOrCreate(
                        ['user_id' => $user->id],
                        ['profile_photo_path' => null]
                    );

                    $user->address()->firstOrCreate(
                        ['user_id' => $user->id],
                        [
                            'negara' => '-',
                            'provinsi' => '-',
                            'kabupaten' => '-',
                            'kecamatan' => '-',
                            'desa' => '-',
                            'kampung' => '-',
                            'detail_alamat' => '-',
                        ]
                    );
                });
            } else {
                // 3. Buat akun baru yang konsisten 100% dengan registrasi reguler
                $user = DB::transaction(function () use ($email, $googleId, $googleName, $safeInlineAvatar) {
                    $newUser = User::create([
                        'name' => $googleName !== '' ? $googleName : explode('@', $email)[0],
                        'email' => $email,
                        'google_id' => $googleId,
                        'avatar' => $safeInlineAvatar,
                        'password' => Hash::make(Str::random(32)),
                    ]);

                    // Email dari Google sudah terverifikasi
                    $newUser->email_verified_at = now();
                    $newUser->save();

                    $newUser->profile()->create([
                        'profile_photo_path' => null,
                    ]);

                    $newUser->address()->create([
                        'negara' => '-',
                        'provinsi' => '-',
                        'kabupaten' => '-',
                        'kecamatan' => '-',
                        'desa' => '-',
                        'kampung' => '-',
                        'detail_alamat' => '-',
                    ]);

                    return $newUser;
                });
            }

            // 3b. Simpan URL avatar Google Workspace yang panjang (>255 karakter) secara aman
            // (berhasil penuh setelah migrasi kolom avatar ke TEXT, dan tidak memblokir login bila migrasi belum dijalankan)
            if (!empty($googleAvatar) && strlen($googleAvatar) > 255 && (empty($user->avatar) || str_starts_with($user->avatar, 'https://lh3.googleusercontent.com'))) {
                try {
                    $user->update(['avatar' => $googleAvatar]);
                } catch (\Throwable $avatarEx) {
                    Log::warning('Google avatar URL melebihi batas kolom avatar (jalankan php artisan migrate): ' . $avatarEx->getMessage());
                }
            }

            // 4. Login user ke Portal Program
            Auth::login($user, true);
            $request->session()->regenerate();
            $request->session()->put('_last_activity_at', now()->timestamp);
            $request->session()->put('_session_ua_hash', sha1((string) $request->userAgent()));
            \App\Services\ForumSyncService::syncUser($user);

            $intendedUrl = (string) $request->session()->get('url.intended', '');
            if ($intendedUrl !== '' && \Illuminate\Support\Str::contains($intendedUrl, ['/notifications', '/session/', '/api/', '/livewire/'])) {
                $request->session()->forget('url.intended');
            }

            // 5. Jika login berasal dari E-Learning atau Portal Alumni, terbitkan one-time SSO token & redirect
            if ($intended === 'elearning') {
                $ssoToken = SSOController::issueOneTimeToken($user);
                return redirect()->away($lmsUrl . '/sso/callback?token=' . urlencode($ssoToken));
            }

            if ($intended === 'alumni') {
                $ssoToken = SSOController::issueOneTimeToken($user);
                return redirect()->away($alumniUrl . '/sso/callback?token=' . urlencode($ssoToken));
            }

            if ($intended === 'forum') {
                $ssoToken = SSOController::issueOneTimeToken($user);
                return redirect()->away($forumUrl . '/sso/callback?token=' . urlencode($ssoToken));
            }

            // 6. Jika login/registrasi berasal dari Portal Program, masuk ke dashboard
            // (Middleware biodata, identity-gate, dan terms otomatis mengarahkan user baru untuk melengkapi data)
            return redirect()->intended(route('dashboard', absolute: false));

        } catch (\Throwable $e) {
            Log::error('Google Login Error: ' . $e->getMessage(), [
                'exception' => get_class($e),
            ]);

            return $this->failedRedirect(
                $intended,
                $lmsUrl,
                $alumniUrl,
                'Gagal masuk dengan akun Google. Silakan coba lagi beberapa saat lagi.'
            );
        }
    }

    /**
     * Helper redirect error sesuai asal permintaan (Program, E-Learning, atau Alumni).
     */
    private function failedRedirect(string $intended, string $lmsUrl, string $alumniUrl, string $message, string $errorCode = 'google_failed')
    {
        if ($intended === 'elearning') {
            return redirect()->away($lmsUrl . '/?error=' . urlencode($errorCode));
        }

        if ($intended === 'alumni') {
            return redirect()->away($alumniUrl . '/?error=' . urlencode($errorCode));
        }

        if ($intended === 'forum') {
            $forumUrl = rtrim(config('services.forum.url', 'https://forum.instituthijauindonesia.or.id'), '/');
            return redirect()->away($forumUrl . '/login?error=' . urlencode($errorCode));
        }

        return redirect()->route('login')->with('error', $message);
    }
}
