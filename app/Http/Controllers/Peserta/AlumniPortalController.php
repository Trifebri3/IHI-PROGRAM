<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\AlumniProfile;
use App\Models\AlumniProgram;
use App\Models\UserAlumni;
use App\Models\AlumniCertificate;
use App\Models\AlumniVerificationRequest;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class AlumniPortalController extends Controller
{
    /**
     * Show Alumni Portal Dashboard for current user
     */
    public function index()
    {
        $user = Auth::user();
        app(\App\Services\AlumniService::class)->syncFromPiagamCertificates(null, $user->id);

        // Eager load relationships
        $user->load(['alumniProfile', 'alumniCertificates.alumniProgram']);
        
        $graduatedPrograms = UserAlumni::with('alumniProgram')
            ->where('user_id', $user->id)
            ->where('verification_status', 'approved')
            ->get();

        $pendingRequests = AlumniVerificationRequest::with('alumniProgram')
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'revision'])
            ->get();

        return view('pesertabiasa.alumni.index', compact('user', 'graduatedPrograms', 'pendingRequests'));
    }

    /**
     * Show manual verification form
     */
    public function showVerifyForm()
    {
        $userId = Auth::id();
        
        // Get program IDs user is already registered and approved in
        $registeredProgramIds = UserAlumni::where('user_id', $userId)
            ->where('verification_status', 'approved')
            ->whereNotNull('alumni_program_id')
            ->get()
            ->map(function ($ua) {
                return $ua->alumniProgram->program_id;
            })
            ->filter()
            ->toArray();

        // Show all programs from programs table that the user has not verified yet
        $programs = Program::whereNotIn('id', $registeredProgramIds)->orderBy('name')->get();

        return view('pesertabiasa.alumni.verify-manual', compact('programs'));
    }

    /**
     * Submit manual verification request
     */
    public function submitVerifyRequest(Request $request)
    {
        $request->validate([
            'program_id' => 'nullable|string',
            'legacy_program_name' => 'nullable|required_if:program_id,other|string|max:200',
            'legacy_year' => 'nullable|string|max:10',
            'notes' => 'nullable|string|max:1000',
            'certificate_scan' => 'required|file|mimes:jpeg,png,jpg,pdf|max:5120', // Max 5MB
        ]);

        $userId = Auth::id();
        $legacyName = null;
        $legacyYear = $request->input('legacy_year') ?: date('Y');

        if ($request->filled('program_id') && $request->program_id !== 'other' && is_numeric($request->program_id)) {
            $program = Program::findOrFail((int) $request->program_id);
            $year = $program->start_date ? date('Y', strtotime($program->start_date)) : $legacyYear;
            $alumniProgram = AlumniProgram::firstOrCreate(
                ['program_id' => $program->id],
                [
                    'name' => $program->name,
                    'year' => $year,
                ]
            );
        } else {
            $legacyName = trim((string) $request->legacy_program_name);
            if ($legacyName === '') {
                return redirect()->back()->with('error', 'Silakan pilih program atau tuliskan nama program lama Anda.')->withInput();
            }
            $alumniProgram = AlumniProgram::firstOrCreate(
                ['name' => $legacyName, 'year' => $legacyYear, 'program_id' => null]
            );
        }

        // Check if there is already an active request or verified program
        $exists = AlumniVerificationRequest::where('user_id', $userId)
            ->where('alumni_program_id', $alumniProgram->id)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($exists) {
            return redirect()->route('peserta.alumni.index')
                ->with('error', 'Permohonan verifikasi untuk program ini sudah terkirim atau disetujui.');
        }

        // Store file
        $path = $request->file('certificate_scan')->store('verification_requests', 'public');

        AlumniVerificationRequest::create([
            'user_id' => $userId,
            'alumni_program_id' => $alumniProgram->id,
            'legacy_program_name' => $legacyName,
            'legacy_year' => $legacyYear,
            'certificate_scan_path' => $path,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        return redirect()->route('peserta.alumni.index')
            ->with('success', 'Permohonan verifikasi alumni berhasil dikirim dan sedang menunggu review Admin Program!');
    }

    /**
     * Download digital certificate file
     */
    public function downloadCertificate($uuid)
    {
        $certificate = AlumniCertificate::where('uuid', $uuid)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $path = Storage::disk('public')->path($certificate->file_path);
        
        if (!file_exists($path)) {
            return redirect()->back()->with('error', 'File sertifikat tidak ditemukan di storage.');
        }

        return response()->download($path, 'Certificate_' . ($certificate->certificate_number ?? $uuid) . '.pdf');
    }
}
