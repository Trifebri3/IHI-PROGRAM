<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AlumniCertificate;
use App\Models\AlumniProfile;
use App\Models\AlumniProgram;
use App\Models\AlumniVerificationRequest;
use App\Models\PiagamCertificate;
use App\Models\Program;
use App\Models\User;
use App\Models\UserAlumni;
use App\Services\AlumniService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SuperAlumniController extends Controller
{
    public function __construct(protected AlumniService $alumniService)
    {
    }

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        foreach (Program::all() as $p) {
            AlumniProgram::firstOrCreate(
                ['program_id' => $p->id],
                [
                    'name' => $p->name,
                    'year' => $p->start_date ? date('Y', strtotime($p->start_date)) : date('Y'),
                ]
            );
        }

        $this->alumniService->syncFromPiagamCertificates(null);

        $q = trim((string) $request->input('q', ''));
        $programId = $request->input('program_id');
        $year = $request->input('year');

        $alumniQuery = UserAlumni::with(['user.alumniProfile', 'alumniProgram.program'])
            ->where('verification_status', 'approved')
            ->whereHas('user', function ($uq) {
                $uq->whereDoesntHave('roles', fn ($rq) => $rq->whereIn('name', ['Super Admin', 'Admin Program']));
            })
            ->latest();

        if ($q !== '') {
            $alumniQuery->whereHas('user', function ($uq) use ($q) {
                $uq->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhereHas('alumniProfile', fn ($ap) => $ap->where('alumni_number', 'like', "%{$q}%"));
            });
        }

        if ($programId) {
            $alumniQuery->whereHas('alumniProgram', fn ($ap) => $ap->where('program_id', $programId));
        }

        if ($year) {
            $alumniQuery->whereHas('alumniProgram', fn ($ap) => $ap->where('year', $year));
        }

        $alumniList = $alumniQuery->paginate(20)->withQueryString();

        $userIds = $alumniList->pluck('user_id')->unique()->values();
        $nipsByUser = \App\Models\Registration::with('program:id,name')
            ->whereIn('user_id', $userIds)
            ->whereNotNull('final_id_number')
            ->where('final_id_number', '!=', '')
            ->get()
            ->groupBy('user_id');

        $piagamCountByUser = collect();
        if (class_exists(PiagamCertificate::class)) {
            $piagamCountByUser = PiagamCertificate::with('registration:id,user_id')
                ->whereHas('registration', fn ($rq) => $rq->whereIn('user_id', $userIds))
                ->get()
                ->groupBy(fn ($p) => $p->registration?->user_id)
                ->map->count();
        }

        $verificationRequests = AlumniVerificationRequest::with(['user', 'alumniProgram'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->take(30)
            ->get();

        $programs = Program::orderBy('name')->get(['id', 'name', 'start_date']);
        $years = AlumniProgram::distinct()->orderByDesc('year')->pluck('year')->filter();

        $stats = [
            'total_alumni' => UserAlumni::where('verification_status', 'approved')
                ->whereHas('user', fn ($uq) => $uq->whereDoesntHave('roles', fn ($rq) => $rq->whereIn('name', ['Super Admin', 'Admin Program'])))
                ->distinct('user_id')
                ->count('user_id'),
            'total_piagam' => (class_exists(PiagamCertificate::class) ? PiagamCertificate::count() : 0) + AlumniCertificate::count(),
            'pending_verifications' => AlumniVerificationRequest::where('status', 'pending')->count(),
            'total_programs' => AlumniProgram::count(),
        ];

        return view('superadmin.alumni.index', compact(
            'alumniList',
            'nipsByUser',
            'piagamCountByUser',
            'verificationRequests',
            'programs',
            'years',
            'stats',
            'q',
            'programId',
            'year'
        ));
    }

    public function show(User $user)
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $user->load(['alumniProfile', 'userProfile']);

        $registrations = \App\Models\Registration::with('program:id,name,start_date')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $alumniPrograms = UserAlumni::with('alumniProgram.program')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $piagamCertificates = class_exists(PiagamCertificate::class)
            ? PiagamCertificate::with(['program:id,name', 'registration:id,user_id,final_id_number,batch'])
                ->whereHas('registration', fn ($q) => $q->where('user_id', $user->id))
                ->latest()
                ->get()
            : collect();

        $alumniCertificates = AlumniCertificate::with('alumniProgram.program')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        $verificationRequests = AlumniVerificationRequest::with('alumniProgram')
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('superadmin.alumni.show', compact(
            'user',
            'registrations',
            'alumniPrograms',
            'piagamCertificates',
            'alumniCertificates',
            'verificationRequests'
        ));
    }

    public function syncFromPiagam()
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $synced = $this->alumniService->syncFromPiagamCertificates(null);

        return back()->with('success', "Sinkronisasi selesai: {$synced} data pemilik Piagam Resmi dipastikan tercatat sebagai Alumni.");
    }

    public function storeManual(Request $request)
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'program_id' => ['required', 'exists:programs,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();
        $program = Program::findOrFail($validated['program_id']);

        $alumniProgram = AlumniProgram::firstOrCreate(
            ['program_id' => $program->id],
            [
                'name' => $program->name,
                'year' => $program->start_date ? date('Y', strtotime($program->start_date)) : date('Y'),
            ]
        );

        DB::transaction(function () use ($user, $alumniProgram, $validated) {
            if (! $user->alumniProfile) {
                AlumniProfile::create([
                    'user_id' => $user->id,
                    'uuid' => (string) Str::uuid(),
                    'alumni_number' => $this->alumniService->generateAlumniNumber(),
                ]);
            }

            UserAlumni::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'alumni_program_id' => $alumniProgram->id,
                ],
                [
                    'uuid' => (string) Str::uuid(),
                    'verification_status' => 'approved',
                    'extra_info' => [
                        'catatan' => $validated['notes'] ?? 'Ditetapkan langsung oleh Super Admin',
                        'method' => 'superadmin_manual',
                    ],
                ]
            );
        });

        return back()->with('success', "{$user->name} berhasil ditetapkan sebagai Alumni Terverifikasi pada program {$program->name}.");
    }

    public function processVerification(Request $request, int $id)
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $req = AlumniVerificationRequest::with(['user', 'alumniProgram'])->findOrFail($id);

        DB::transaction(function () use ($req, $validated) {
            if ($validated['action'] === 'approve') {
                $req->update([
                    'status' => 'approved',
                    'admin_notes' => $validated['admin_notes'] ?? 'Disetujui oleh Super Admin',
                ]);

                $user = $req->user;
                if ($user && ! $user->alumniProfile) {
                    AlumniProfile::create([
                        'user_id' => $user->id,
                        'uuid' => (string) Str::uuid(),
                        'alumni_number' => $this->alumniService->generateAlumniNumber(),
                    ]);
                }

                if ($user && $req->alumni_program_id) {
                    UserAlumni::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'alumni_program_id' => $req->alumni_program_id,
                        ],
                        [
                            'uuid' => (string) Str::uuid(),
                            'verification_status' => 'approved',
                            'extra_info' => ['method' => 'manual_verification'],
                        ]
                    );
                }
            } else {
                $req->update([
                    'status' => 'rejected',
                    'admin_notes' => $validated['admin_notes'] ?? 'Ditolak oleh Super Admin',
                ]);
            }
        });

        return back()->with('success', 'Pengajuan verifikasi alumni berhasil diproses.');
    }

    public function revoke(UserAlumni $userAlumni)
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $name = $userAlumni->user?->name ?? 'Alumni';
        $userAlumni->delete();

        return back()->with('success', "Status alumni {$name} pada program terkait telah dicabut.");
    }

    public function exportCsv()
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);

        $rows = UserAlumni::with(['user.registrations', 'alumniProgram.program'])
            ->where('verification_status', 'approved')
            ->whereHas('user', fn ($uq) => $uq->whereDoesntHave('roles', fn ($rq) => $rq->whereIn('name', ['Super Admin', 'Admin Program'])))
            ->orderBy('user_id')
            ->get();

        $filename = 'data-semua-alumni-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['User ID', 'Nomor Induk Program (NIP)', 'Nama', 'Email', 'Program', 'Tahun', 'Status Verifikasi']);
            foreach ($rows as $row) {
                $nips = $row->user?->registrations
                    ?->pluck('final_id_number')
                    ->filter()
                    ->unique()
                    ->implode(' | ') ?: '-';
                fputcsv($out, [
                    $row->user_id,
                    $nips,
                    $row->user?->name ?? '-',
                    $row->user?->email ?? '-',
                    $row->alumniProgram?->program?->name ?? $row->alumniProgram?->name ?? '-',
                    $row->alumniProgram?->year ?? '-',
                    $row->verification_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
