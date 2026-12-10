<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class InPortalSsoController extends Controller
{
    public function redirectToInPortal()
    {
        $inUrl = rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/');
        return redirect()->away($inUrl . '/sso/program');
    }

    public function callback(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        if (strlen($token) !== 64) {
            return redirect()->route('login')->with('error', 'Token SSO IN Portal tidak valid.');
        }

        $inUrl = rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/');
        $apiKey = (string) config('services.in_portal.api_key', '');

        try {
            $resp = Http::withoutVerifying()
                ->timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-IN-API-KEY' => $apiKey,
                ])
                ->post($inUrl . '/api/sso/validate', ['token' => $token]);

            if (!$resp->successful()) {
                return redirect()->route('login')->with('error', 'Token SSO IN Portal kedaluwarsa atau tidak valid.');
            }

            $data = $resp->json();
            $portalUser = $data['data']['user'] ?? $data['user'] ?? null;

            if (empty($portalUser['email'])) {
                return redirect()->route('login')->with('error', 'Data email pengguna dari IN Portal tidak tersedia.');
            }

            $email = Str::lower(trim((string) $portalUser['email']));
            $name = Str::limit(trim((string) ($portalUser['name'] ?? 'Pengguna IHI')), 250, '');
            $avatar = $portalUser['avatar_url'] ?? $portalUser['avatar'] ?? null;

            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user) {
                if ($user->is_blocked) {
                    return redirect()->route('login')->with('error', 'Akun Anda sedang ditangguhkan oleh admin.');
                }

                if ($user->email_verified_at === null) {
                    $user->email_verified_at = now();
                    $user->save();
                }
            } else {
                $user = DB::transaction(function () use ($email, $name, $avatar) {
                    $created = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => Hash::make(Str::random(32)),
                        'avatar' => $avatar,
                        'email_verified_at' => now(),
                    ]);

                    $created->profile()->firstOrCreate(['user_id' => $created->id], ['profile_photo_path' => null]);
                    $created->address()->firstOrCreate(
                        ['user_id' => $created->id],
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

                    return $created;
                });
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->route('dashboard')->with('success', 'Berhasil masuk melalui SSO IN Portal!');
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', 'Gagal terhubung ke IN Portal SSO: ' . $e->getMessage());
        }
    }
}
