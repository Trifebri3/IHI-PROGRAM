<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserAlumni;
use App\Models\AlumniCertificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlumniApiController extends Controller
{
    /**
     * Get profile of the logged-in alumni
     */
    public function me(Request $request)
    {
        $user = $request->user();
        $user->load('alumniProfile');

        $hasApprovedAlumni = UserAlumni::where('user_id', $user->id)
            ->where('verification_status', 'approved')
            ->exists();

        $hasCertificate = AlumniCertificate::where('user_id', $user->id)->exists();

        $hasPiagam = class_exists(\App\Models\PiagamCertificate::class)
            && \App\Models\PiagamCertificate::whereNotNull('published_at')
                ->whereHas('registration', fn ($q) => $q->where('user_id', $user->id))
                ->exists();

        $isVerifiedAlumni = $hasApprovedAlumni || $hasCertificate || $hasPiagam;

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => AuthController::resolveAvatarUrl($user),
                'role' => AuthController::resolveUserRole($user),
                'roles' => $user->getRoleNames()->values()->all(),
                'managed_program_ids' => AuthController::getManagedProgramIds($user),
                'status' => $user->status,
                'has_piagam' => $hasCertificate || $hasPiagam,
                'is_verified_alumni' => $isVerifiedAlumni,
                'alumni_profile' => $user->alumniProfile ? [
                    'alumni_number' => $user->alumniProfile->alumni_number,
                    'uuid' => $user->alumniProfile->uuid,
                    'bio' => $user->alumniProfile->bio,
                    'photo_url' => $user->alumniProfile->photo_path ? asset('storage/' . $user->alumniProfile->photo_path) : null,
                ] : null
            ]
        ]);
    }

    /**
     * Get graduated programs history
     */
    public function programs(Request $request)
    {
        $user = $request->user();
        
        $programs = UserAlumni::with('alumniProgram')
            ->where('user_id', $user->id)
            ->where('verification_status', 'approved')
            ->get()
            ->map(function ($pivot) {
                return [
                    'uuid' => $pivot->uuid,
                    'program_name' => $pivot->alumniProgram->name,
                    'year' => $pivot->alumniProgram->year,
                    'extra_info' => $pivot->extra_info,
                    'verified_at' => $pivot->created_at->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $programs
        ]);
    }

    /**
     * Get digital certificates list
     */
    public function certificates(Request $request)
    {
        $user = $request->user();

        $certificates = AlumniCertificate::with('alumniProgram')
            ->where('user_id', $user->id)
            ->get()
            ->map(function ($cert) {
                return [
                    'uuid' => $cert->uuid,
                    'certificate_number' => $cert->certificate_number,
                    'program_name' => $cert->alumniProgram->name,
                    'year' => $cert->alumniProgram->year,
                    'extra_info' => $cert->extra_info,
                    'download_url' => route('peserta.alumni.certificate.download', $cert->uuid),
                    'verification_url' => route('public.alumni.verify', $cert->uuid),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $certificates
        ]);
    }

    /**
     * Bulk export all verified alumni for auto-sync to alumni.instituthijauindonesia.or.id
     */
    public function directorySync(Request $request)
    {
        $clientKey = $request->header('X-ALUMNI-CLIENT-KEY');
        $lmsKey = $request->header('X-LMS-API-KEY');
        $expectedClientKey = config('services.alumni_client.key');
        $expectedLmsKey = config('services.lms_api_key');

        $authorized = (!empty($expectedClientKey) && hash_equals((string) $expectedClientKey, (string) $clientKey))
            || (!empty($expectedLmsKey) && hash_equals((string) $expectedLmsKey, (string) $lmsKey));

        if (! $authorized) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid sync API key.',
            ], 403);
        }

        // Pastikan semua pemilik Piagam resmi tersinkron menjadi UserAlumni terlebih dahulu
        app(\App\Services\AlumniService::class)->syncFromPiagamCertificates(null);

        $approvedUserIds = UserAlumni::where('verification_status', 'approved')->pluck('user_id');
        $certUserIds = AlumniCertificate::pluck('user_id');
        $piagamUserIds = class_exists(\App\Models\PiagamCertificate::class)
            ? \App\Models\PiagamCertificate::with('registration:id,user_id')
                ->whereNotNull('published_at')
                ->get()
                ->pluck('registration.user_id')
                ->filter()
            : collect();

        $allUserIds = $approvedUserIds
            ->merge($certUserIds)
            ->merge($piagamUserIds)
            ->filter()
            ->unique()
            ->values();

        $users = \App\Models\User::with(['alumniProfile', 'userProfile'])
            ->whereIn('id', $allUserIds)
            ->whereDoesntHave('roles', fn ($rq) => $rq->whereIn('name', ['Super Admin', 'Admin Program']))
            ->orderBy('id')
            ->get();

        $userAlumniByUser = UserAlumni::with('alumniProgram.program')
            ->whereIn('user_id', $allUserIds)
            ->where('verification_status', 'approved')
            ->get()
            ->groupBy('user_id');

        $piagamsByUser = class_exists(\App\Models\PiagamCertificate::class)
            ? \App\Models\PiagamCertificate::with(['registration:id,user_id,batch,final_id_number', 'program'])
                ->whereNotNull('published_at')
                ->whereHas('registration', fn ($q) => $q->whereIn('user_id', $allUserIds))
                ->get()
                ->groupBy(fn ($p) => $p->registration?->user_id)
            : collect();

        $registrationsByUser = \App\Models\Registration::with('program:id,name')
            ->whereIn('user_id', $allUserIds)
            ->whereNotNull('final_id_number')
            ->where('final_id_number', '!=', '')
            ->get()
            ->groupBy('user_id');

        $items = $users->map(function ($user) use ($userAlumniByUser, $piagamsByUser, $registrationsByUser) {
            $nipByProgramId = $registrationsByUser->get($user->id, collect())
                ->pluck('final_id_number', 'program_id')
                ->all();

            $programs = [];
            foreach ($userAlumniByUser->get($user->id, collect()) as $ua) {
                $progName = $ua->alumniProgram?->program?->name ?? $ua->alumniProgram?->name;
                $pid = $ua->alumniProgram?->program_id;
                if ($progName) {
                    $programs[$progName] = [
                        'program_id' => $pid,
                        'program_name' => $progName,
                        'batch' => (string) ($ua->alumniProgram?->year ?? ''),
                        'nomor_induk' => $pid ? ($nipByProgramId[$pid] ?? null) : null,
                    ];
                }
            }
            foreach ($piagamsByUser->get($user->id, collect()) as $piagam) {
                $progName = $piagam->program?->name;
                if ($progName && ! isset($programs[$progName])) {
                    $programs[$progName] = [
                        'program_id' => $piagam->program_id,
                        'program_name' => $progName,
                        'batch' => (string) ($piagam->registration?->batch ?? ''),
                        'nomor_induk' => $piagam->registration?->final_id_number ?? ($nipByProgramId[$piagam->program_id] ?? null),
                    ];
                }
            }

            $allNips = collect($nipByProgramId)->filter()->unique()->values()->all();

            $userProfile = $user->userProfile;
            $profile = $user->alumniProfile;

            return [
                'master_user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => AuthController::resolveAvatarUrl($user),
                'role' => AuthController::resolveUserRole($user),
                'nomor_induk_list' => $allNips,
                'bio' => $profile?->bio,
                'province' => $userProfile?->province ?? $userProfile?->provinsi ?? null,
                'city' => $userProfile?->city ?? $userProfile?->kota ?? null,
                'profession' => $userProfile?->occupation ?? $userProfile?->pekerjaan ?? null,
                'organization' => $userProfile?->institution ?? $userProfile?->instansi ?? null,
                'programs' => array_values($programs),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'count' => $items->count(),
            'data' => $items,
        ]);
    }

    /**
     * Lookup user by Email, Nomor Induk Program (NIP), or Name for CARE WhatsApp verification
     */
    public function careLookupUser(Request $request)
    {
        $careKey = (string) $request->header('X-CARE-CLIENT-KEY', '');
        $lmsKey = (string) $request->header('X-LMS-API-KEY', '');
        $expectedCareKey = (string) config('services.care.client_key', '');
        $expectedLmsKey = (string) config('services.lms_api_key', '');

        $authorized = ($expectedCareKey !== '' && hash_equals($expectedCareKey, $careKey))
            || ($expectedLmsKey !== '' && hash_equals($expectedLmsKey, $lmsKey));

        if (! $authorized) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['success' => false, 'data' => null]);
        }

        $user = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower($q)])->first();

        if (! $user) {
            $reg = \App\Models\Registration::where('final_id_number', $q)->first();
            if ($reg) {
                $user = \App\Models\User::find($reg->user_id);
            }
        }

        if (! $user && mb_strlen($q) >= 3) {
            $user = \App\Models\User::where('name', 'like', "%{$q}%")->first();
        }

        if (! $user) {
            return response()->json(['success' => false, 'data' => null]);
        }

        $nips = \App\Models\Registration::where('user_id', $user->id)
            ->whereNotNull('final_id_number')
            ->where('final_id_number', '!=', '')
            ->pluck('final_id_number')
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'nip' => $nips->implode(', ') ?: null,
            ],
        ]);
    }
}
