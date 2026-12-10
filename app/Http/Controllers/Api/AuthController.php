<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Resolve avatar URL (prioritaskan foto profil lokal jika sudah diunggah, fallback ke avatar Google).
     */
    public static function resolveAvatarUrl(User $user): ?string
    {
        $user->loadMissing('profile');

        if ($user->profile && !empty($user->profile->profile_photo_path)) {
            return url('storage/' . ltrim($user->profile->profile_photo_path, '/'));
        }

        return $user->avatar ?: null;
    }

    /**
     * Ambil daftar program yang berstatus 'passed' dengan format standar LMS.
     */
    public static function getPassedPrograms(int $userId)
    {
        return DB::table('registrations')
            ->join('programs', 'registrations.program_id', '=', 'programs.id')
            ->where('registrations.user_id', $userId)
            ->where('registrations.status', 'passed')
            ->select(
                'programs.id as program_id',
                'programs.name as program_name',
                'programs.description as program_description',
                'programs.banner_path',
                'programs.logo_path',
                'programs.theme_color',
                'registrations.final_id_number as nomor_induk'
            )
            ->get()
            ->map(function ($row) {
                $row->theme_color = \App\Support\ProgramTheme::sanitize($row->theme_color ?? null);
                return $row;
            });
    }

    /**
     * Ambil seluruh badge program & status alumni/peserta untuk sinkronisasi ke Green Forum.
     */
    public static function getForumProgramBadges(User $user): array
    {
        $badges = [];
        $seenPrograms = [];

        // 1. Cek alumni resmi (user_alumni approved)
        if (\Illuminate\Support\Facades\Schema::hasTable('user_alumni')) {
            $alumniRows = DB::table('user_alumni')
                ->leftJoin('alumni_programs', 'user_alumni.alumni_program_id', '=', 'alumni_programs.id')
                ->leftJoin('programs', 'alumni_programs.program_id', '=', 'programs.id')
                ->where('user_alumni.user_id', $user->id)
                ->where('user_alumni.verification_status', 'approved')
                ->select(
                    'programs.id as program_id',
                    DB::raw('COALESCE(programs.name, alumni_programs.name) as program_name'),
                    'programs.theme_color',
                    'alumni_programs.year as graduation_year'
                )
                ->get();

            foreach ($alumniRows as $ar) {
                if (empty($ar->program_name)) {
                    continue;
                }
                $key = strtolower(trim($ar->program_name));
                $seenPrograms[$key] = true;
                $badges[] = [
                    'program_id' => $ar->program_id ? (int) $ar->program_id : null,
                    'program_name' => $ar->program_name,
                    'theme_color' => \App\Support\ProgramTheme::sanitize($ar->theme_color ?? null),
                    'role_label' => 'Alumni',
                    'is_alumni' => true,
                    'graduation_year' => $ar->graduation_year ? (string) $ar->graduation_year : null,
                ];
            }
        }

        // 2. Cek sertifikat piagam terbit (otomatis Alumni)
        $piagamProgramIds = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('piagam_certificates')) {
            $piagamProgramIds = DB::table('piagam_certificates')
                ->join('registrations', 'piagam_certificates.participant_id', '=', 'registrations.id')
                ->where('registrations.user_id', $user->id)
                ->where('piagam_certificates.status', 'published')
                ->pluck('piagam_certificates.program_id')
                ->flip()
                ->all();
        }

        // 3. Cek pendaftaran program (registrations)
        $regRows = DB::table('registrations')
            ->join('programs', 'registrations.program_id', '=', 'programs.id')
            ->where('registrations.user_id', $user->id)
            ->select('programs.id as program_id', 'programs.name as program_name', 'programs.theme_color', 'registrations.status')
            ->get();

        foreach ($regRows as $rr) {
            $key = strtolower(trim($rr->program_name));
            if (isset($seenPrograms[$key])) {
                continue;
            }
            $seenPrograms[$key] = true;
            $isAlumni = isset($piagamProgramIds[$rr->program_id]);
            $roleLabel = $isAlumni
                ? 'Alumni'
                : ($rr->status === 'passed' ? 'Official Peserta' : 'Pendaftar');

            $badges[] = [
                'program_id' => (int) $rr->program_id,
                'program_name' => $rr->program_name,
                'theme_color' => \App\Support\ProgramTheme::sanitize($rr->theme_color ?? null),
                'role_label' => $roleLabel,
                'is_alumni' => $isAlumni,
                'graduation_year' => null,
            ];
        }

        return $badges;
    }

    /**
     * Petakan role Spatie di Portal Program ke role standar ekosistem (E-Learning & Alumni).
     */
    public static function resolveUserRole(User $user): string
    {
        if ($user->hasRole('Super Admin')) {
            return 'super_admin';
        }

        if ($user->hasRole('Admin Program') && User::isOfficialAdminEmail($user->email)) {
            return 'admin_program';
        }

        return 'student';
    }

    /**
     * Ambil daftar ID program yang dikelola oleh Admin Program (relasi program_manager).
     */
    public static function getManagedProgramIds(User $user): array
    {
        if (!$user->hasRole('Admin Program') || !User::isOfficialAdminEmail($user->email)) {
            return [];
        }

        return $user->managedPrograms()
            ->pluck('programs.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Cek apakah data pendaftaran user di Portal Program sudah lengkap seluruhnya
     * (Foto Profil, Alamat valid, Biodata wajib, dan Persetujuan S&K).
     */
    public static function resolveProfileCompletionStatus(User $user): array
    {
        if ($user->hasRole(['Super Admin', 'Admin Program'])) {
            return [
                'is_complete' => true,
                'missing' => [],
                'complete_url' => url('/dashboard'),
            ];
        }

        $user->loadMissing(['profile', 'address']);
        $missing = [];

        $hasPhoto = $user->profile && !empty($user->profile->profile_photo_path);
        if (!$hasPhoto) {
            $missing[] = 'Foto Profil';
        }

        $isValidField = static function (?string $val): bool {
            $trimmed = trim((string) $val);
            return $trimmed !== '' && $trimmed !== '-' && strtoupper($trimmed) !== 'N/A';
        };

        $hasAddress = $user->address
            && $isValidField($user->address->provinsi ?? null)
            && $isValidField($user->address->kabupaten ?? null)
            && $isValidField($user->address->kecamatan ?? null)
            && $isValidField($user->address->desa ?? null);
        if (!$hasAddress) {
            $missing[] = 'Alamat Lengkap (Provinsi s.d. Desa)';
        }

        $requiredFieldsCount = \App\Models\BiodataField::where('is_required', true)->count();
        if ($requiredFieldsCount > 0) {
            $userFilledCount = DB::table('user_biodata_values')
                ->where('user_id', $user->id)
                ->whereIn('biodata_field_id', function ($query) {
                    $query->select('id')->from('biodata_fields')->where('is_required', true);
                })
                ->count();

            if ($userFilledCount < $requiredFieldsCount) {
                $missing[] = 'Biodata Wajib';
            }
        }

        if (is_null($user->terms_accepted_at)) {
            $missing[] = 'Persetujuan Syarat & Ketentuan';
        }

        return [
            'is_complete' => count($missing) === 0,
            'missing' => $missing,
            'complete_url' => url('/dashboard'),
        ];
    }

    /**
     * Susun payload autentikasi standar ekosistem (token Sanctum, profil + role user, dan daftar program).
     * Dipakai bersama oleh login email/password dan SSO/Google agar data & role 100% sinkron.
     */
    public static function buildLmsAuthPayload(User $user): array
    {
        $myPrograms = self::getPassedPrograms($user->id);
        $token = $user->createToken('lms_access_token')->plainTextToken;
        $role = self::resolveUserRole($user);
        $managedProgramIds = self::getManagedProgramIds($user);
        $profileCompletion = self::resolveProfileCompletionStatus($user);

        return [
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => self::resolveAvatarUrl($user),
                'role' => $role,
                'roles' => $user->getRoleNames()->values()->all(),
                'managed_program_ids' => $managedProgramIds,
                'is_verified' => $user->isVerifiedAccount(),
                'is_profile_complete' => $profileCompletion['is_complete'],
                'profile_completion' => $profileCompletion,
                'program_badges' => self::getForumProgramBadges($user),
            ],
            'programs' => $myPrograms,
        ];
    }

    /**
     * POST /api/auth/login
     * Validasi kredensial dan kirimkan token Sanctum beserta data akses program
     */
    public function login(Request $request)
    {
        // 1. Validasi Input
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // 2. Cari User Berdasarkan Email
        $user = User::where('email', strtolower(trim($request->email)))->first();

        // 3. Verifikasi Password
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau password salah.'
            ], 401);
        }

        // 4. Pastikan akun tidak diblokir
        if ($user->is_blocked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sedang ditangguhkan oleh admin. Silakan hubungi pihak penyelenggara.'
            ], 403);
        }

        // 5. Response Payload terstandarisasi
        return response()->json([
            'status' => 'success',
            'message' => 'Login berhasil',
            'data' => self::buildLmsAuthPayload($user),
        ], 200);
    }

    /**
     * GET /api/auth/me
     * Mengambil profil user yang sedang aktif berdasarkan token
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $userData = $user->toArray();
        $profileCompletion = self::resolveProfileCompletionStatus($user);
        $userData['avatar'] = self::resolveAvatarUrl($user);
        $userData['role'] = self::resolveUserRole($user);
        $userData['roles'] = $user->getRoleNames()->values()->all();
        $userData['managed_program_ids'] = self::getManagedProgramIds($user);
        $userData['is_verified'] = $user->isVerifiedAccount();
        $userData['is_profile_complete'] = $profileCompletion['is_complete'];
        $userData['profile_completion'] = $profileCompletion;

        return response()->json([
            'status' => 'success',
            'data' => $userData
        ], 200);
    }

    /**
     * GET /api/user/profile-status
     * API khusus untuk mengecek apakah data pendaftaran user di Portal Program sudah lengkap atau belum.
     */
    public function profileStatus(Request $request)
    {
        $user = $request->user();
        $status = self::resolveProfileCompletionStatus($user);

        return response()->json([
            'status' => 'success',
            'data' => $status,
        ], 200);
    }

    /**
     * GET /api/user/programs
     * Mengambil ulang daftar program jika LMS membutuhkannya secara dinamis
     */
    public function myPrograms(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'status' => 'success',
            'data' => self::getPassedPrograms($user->id)
        ], 200);
    }

    /**
     * GET /api/programs
     * Mengambil semua daftar program untuk keperluan referensi LMS
     */
    public function allPrograms()
    {
        $programs = DB::table('programs')
            ->select('id', 'name', 'theme_color', 'logo_path', 'banner_path')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($row) {
                $row->theme_color = \App\Support\ProgramTheme::sanitize($row->theme_color ?? null);
                return $row;
            });

        return response()->json([
            'status' => 'success',
            'data' => $programs
        ], 200);
    }

    /**
     * GET /api/programs/{id}/participants
     * Mengirim daftar peserta yang lulus di suatu program ke LMS
     */
    public function programParticipants($id)
    {
        $participants = DB::table('registrations')
            ->join('users', 'registrations.user_id', '=', 'users.id')
            ->leftJoin('user_profiles', 'users.id', '=', 'user_profiles.user_id')
            ->where('registrations.program_id', $id)
            ->where('registrations.status', 'passed')
            ->select(
                'users.id',
                'users.name',
                'users.email',
                'users.avatar',
                'user_profiles.profile_photo_path',
                'registrations.final_id_number as nip'
            )
            ->get()
            ->map(function ($row) {
                $avatar = !empty($row->profile_photo_path)
                    ? url('storage/' . ltrim($row->profile_photo_path, '/'))
                    : ($row->avatar ?: null);

                return [
                    'id' => $row->id,
                    'name' => $row->name,
                    'email' => $row->email,
                    'nip' => $row->nip,
                    'avatar' => $avatar,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $participants
        ], 200);
    }
}
