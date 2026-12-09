<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Program;
use App\Models\Registration;
use App\Models\Address;
use App\Models\PiagamCertificate;
use App\Models\AlumniCertificate;
use App\Models\AlumniProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PublicStatisticController extends Controller
{
    public function index()
    {
        Program::clearPublicSlugCache();
        $programs = Program::where('status', 'published')->get();
        return view('public.index', compact('programs'));
    }

    /**
     * Ambil user_id untuk 3 layer data:
     * 1. pendaftar (semua pendaftar program)
     * 2. official (Official Peserta: sudah punya final_id_number atau status passed)
     * 3. alumni (Alumni: sudah punya sertifikat/piagam terbit pada program ini)
     */
    private function getProgramLayerUserIds(int $programId): array
    {
        $pendaftarUserIds = Registration::where('program_id', $programId)
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $officialUserIds = Registration::where('program_id', $programId)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('final_id_number')
                        ->where('final_id_number', '!=', '');
                })->orWhere('status', 'passed');
            })
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        // Alumni via PiagamCertificate milik program ini yang sudah memiliki file_path / status terbit
        $piagamUserIds = PiagamCertificate::query()
            ->join('registrations', 'piagam_certificates.participant_id', '=', 'registrations.id')
            ->where('piagam_certificates.program_id', $programId)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('piagam_certificates.file_path')
                        ->where('piagam_certificates.file_path', '!=', '');
                })->orWhereIn('piagam_certificates.status', ['generated', 'published']);
            })
            ->pluck('registrations.user_id');

        // Alumni via AlumniCertificate yang terhubung ke AlumniProgram milik program ini
        $alumniProgramIds = AlumniProgram::where('program_id', $programId)->pluck('id');
        $alumniCertUserIds = $alumniProgramIds->isNotEmpty()
            ? AlumniCertificate::whereIn('alumni_program_id', $alumniProgramIds)
                ->where(function ($q) {
                    $q->where(function ($sub) {
                        $sub->whereNotNull('file_path')->where('file_path', '!=', '');
                    })->orWhere(function ($sub) {
                        $sub->whereNotNull('certificate_number')->where('certificate_number', '!=', '');
                    });
                })
                ->pluck('user_id')
            : collect();

        $alumniUserIds = $piagamUserIds
            ->merge($alumniCertUserIds)
            ->filter()
            ->unique()
            ->values();

        return [
            'pendaftar' => $pendaftarUserIds,
            'official'  => $officialUserIds,
            'alumni'    => $alumniUserIds,
        ];
    }

    /**
     * Ambil user_id untuk 3 layer data secara kumulatif (seluruh program).
     */
    private function getAllProgramLayerUserIds(): array
    {
        $pendaftarUserIds = Registration::query()
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $officialUserIds = Registration::query()
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('final_id_number')
                        ->where('final_id_number', '!=', '');
                })->orWhere('status', 'passed');
            })
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->values();

        $piagamUserIds = PiagamCertificate::query()
            ->join('registrations', 'piagam_certificates.participant_id', '=', 'registrations.id')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('piagam_certificates.file_path')
                        ->where('piagam_certificates.file_path', '!=', '');
                })->orWhereIn('piagam_certificates.status', ['generated', 'published']);
            })
            ->pluck('registrations.user_id');

        $alumniCertUserIds = AlumniCertificate::query()
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('file_path')->where('file_path', '!=', '');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('certificate_number')->where('certificate_number', '!=', '');
                });
            })
            ->pluck('user_id');

        $alumniUserIds = $piagamUserIds
            ->merge($alumniCertUserIds)
            ->filter()
            ->unique()
            ->values();

        return [
            'pendaftar' => $pendaftarUserIds,
            'official'  => $officialUserIds,
            'alumni'    => $alumniUserIds,
        ];
    }

    /**
     * Saring alamat agar nilai placeholder ('-', kosong, N/A) tidak mengotori grafik & tabel provinsi.
     */
    private function applyValidProvinceFilter($query)
    {
        return $query
            ->whereNotNull('provinsi')
            ->whereRaw("TRIM(provinsi) != ''")
            ->whereRaw("TRIM(provinsi) != '-'")
            ->whereRaw("UPPER(TRIM(provinsi)) != 'N/A'");
    }

    /**
     * Standarisasi nama provinsi agar ejaan berbeda (misal: DKI Jakarta vs Daerah Khusus Ibukota Jakarta)
     * tergabung rapi menjadi 1 baris di grafik dan tabel.
     */
    private function normalizeProvinceLabel(string $raw): string
    {
        $cleaned = strtoupper(trim(preg_replace('/\s+/', ' ', $raw)));
        $cleaned = preg_replace('/^(PROVINSI|PROV\.)\s+/', '', $cleaned);
        $cleaned = preg_replace('/\bKEP\.\s*/', 'KEPULAUAN ', $cleaned);
        $cleaned = preg_replace('/\bDI\.\s*/', 'DI ', $cleaned);
        $cleaned = preg_replace('/\s+/', ' ', trim($cleaned));

        $aliases = [
            'DAERAH KHUSUS IBUKOTA JAKARTA' => 'DKI JAKARTA',
            'JAKARTA' => 'DKI JAKARTA',
            'DKI JAKARTA' => 'DKI JAKARTA',
            'DAERAH ISTIMEWA YOGYAKARTA' => 'DI YOGYAKARTA',
            'YOGYAKARTA' => 'DI YOGYAKARTA',
            'DI YOGYAKARTA' => 'DI YOGYAKARTA',
            'NANGGROE ACEH DARUSSALAM' => 'ACEH',
            'DI ACEH' => 'ACEH',
            'NAD' => 'ACEH',
            'BANGKA BELITUNG' => 'KEPULAUAN BANGKA BELITUNG',
            'KEPULAUAN BANGKA BELITUNG' => 'KEPULAUAN BANGKA BELITUNG',
            'PROBANTEN' => 'BANTEN',
        ];

        return $aliases[$cleaned] ?? $cleaned;
    }

    /**
     * Bangun struktur lengkap 1 layer (total, stats provinsi valid, dan data alamat untuk peta).
     */
    private function buildLayerData(Collection $userIds, int $totalOverride = null): array
    {
        if ($userIds->isEmpty()) {
            return [
                'total'        => $totalOverride ?? 0,
                'provinces'    => 0,
                'stats'        => [],
                'participants' => [],
            ];
        }

        $rows = $this->applyValidProvinceFilter(Address::whereIn('user_id', $userIds))
            ->select('provinsi', 'kabupaten')
            ->get();

        $provinceCounts = [];
        $participants = [];

        foreach ($rows as $row) {
            $provCanonical = $this->normalizeProvinceLabel((string) $row->provinsi);
            if ($provCanonical === '' || $provCanonical === '-' || $provCanonical === 'N/A') {
                continue;
            }

            $provinceCounts[$provCanonical] = ($provinceCounts[$provCanonical] ?? 0) + 1;
            $participants[] = [
                'provinsi'  => $provCanonical,
                'kabupaten' => trim((string) ($row->kabupaten ?? '')),
            ];
        }

        arsort($provinceCounts);

        $stats = [];
        foreach ($provinceCounts as $provName => $count) {
            $stats[] = [
                'provinsi' => $provName,
                'total'    => (int) $count,
            ];
        }

        return [
            'total'        => $totalOverride ?? $userIds->count(),
            'provinces'    => count($stats),
            'stats'        => $stats,
            'participants' => $participants,
        ];
    }

    public function showProgramStats(Request $request, string $program)
    {
        Program::clearPublicSlugCache();
        $programModel = Program::resolveBySlugOrId($program);
        abort_if(!$programModel, 404);

        // Redirect permanen URL lama berbasis angka ID ke URL slug nama program
        $canonicalSlug = $programModel->public_slug;
        if (ctype_digit($program) && $program !== $canonicalSlug) {
            return redirect()->route(
                'public.program.stats',
                array_merge(['program' => $canonicalSlug], $request->query()),
                301
            );
        }

        $layerUserIds = $this->getProgramLayerUserIds($programModel->id);

        $totalPendaftar = Registration::where('program_id', $programModel->id)->count();
        $totalOfficial = Registration::where('program_id', $programModel->id)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('final_id_number')
                        ->where('final_id_number', '!=', '');
                })->orWhere('status', 'passed');
            })
            ->count();
        $totalAlumni = $layerUserIds['alumni']->count();

        $layers = [
            'pendaftar' => array_merge(
                [
                    'key'              => 'pendaftar',
                    'label'            => 'Pendaftar',
                    'title'            => 'Total Pendaftar Program',
                    'description'      => 'Seluruh calon peserta yang telah mendaftar pada program ini.',
                    'participantLabel' => 'Pendaftar',
                    'theme'            => 'sky',
                    'chartColor'       => '#0284c7',
                    'chartHoverColor'  => '#0369a1',
                ],
                $this->buildLayerData($layerUserIds['pendaftar'], $totalPendaftar)
            ),
            'official' => array_merge(
                [
                    'key'              => 'official',
                    'label'            => 'Official Peserta',
                    'title'            => 'Total Official Peserta',
                    'description'      => 'Peserta yang telah lolos seleksi dan diterima resmi sebagai Official Peserta.',
                    'participantLabel' => 'Official Peserta',
                    'theme'            => 'emerald',
                    'chartColor'       => $programModel->theme_palette['shades']['600'],
                    'chartHoverColor'  => $programModel->theme_palette['shades']['700'],
                ],
                $this->buildLayerData($layerUserIds['official'], $totalOfficial)
            ),
            'alumni' => array_merge(
                [
                    'key'              => 'alumni',
                    'label'            => 'Alumni',
                    'title'            => 'Total Alumni Bersertifikat',
                    'description'      => 'Peserta yang telah menyelesaikan program dan memiliki sertifikat resmi.',
                    'participantLabel' => 'Alumni',
                    'theme'            => 'amber',
                    'chartColor'       => '#d97706',
                    'chartHoverColor'  => '#b45309',
                ],
                $this->buildLayerData($layerUserIds['alumni'], $totalAlumni)
            ),
        ];

        $initialLayer = in_array($request->query('layer'), ['pendaftar', 'official', 'alumni'], true)
            ? $request->query('layer')
            : 'pendaftar';

        // Kompatibilitas variabel lama
        $stats = collect($layers[$initialLayer]['stats'])->map(fn ($r) => (object) $r);
        $participantsData = $layers[$initialLayer]['participants'];
        $totalPeserta = $layers[$initialLayer]['total'];

        return view('public.statistics', [
            'program'          => $programModel,
            'layers'           => $layers,
            'initialLayer'     => $initialLayer,
            'stats'            => $stats,
            'participantsData' => $participantsData,
            'totalPeserta'     => $totalPeserta,
        ]);
    }

    public function mapData(Request $request, string $program)
    {
        $programModel = Program::resolveBySlugOrId($program);
        abort_if(!$programModel, 404);

        $layerUserIds = $this->getProgramLayerUserIds($programModel->id);

        if ($request->boolean('layers')) {
            return response()->json([
                'pendaftar' => $this->buildLayerData($layerUserIds['pendaftar'])['participants'],
                'official'  => $this->buildLayerData($layerUserIds['official'])['participants'],
                'alumni'    => $this->buildLayerData($layerUserIds['alumni'])['participants'],
            ]);
        }

        $layer = $request->query('layer', 'official');
        $targetIds = $layerUserIds[$layer] ?? $layerUserIds['official'];

        return response()->json($this->buildLayerData($targetIds)['participants']);
    }

    public function participants(Request $request, string $program)
    {
        Program::clearPublicSlugCache();
        $programModel = Program::resolveBySlugOrId($program);
        abort_if(!$programModel, 404);

        // Redirect permanen URL lama berbasis angka ID ke URL slug nama program
        $canonicalSlug = $programModel->public_slug;
        if (ctype_digit($program) && $program !== $canonicalSlug) {
            return redirect()->route(
                'public.program.participants',
                array_merge(['program' => $canonicalSlug], $request->query()),
                301
            );
        }

        $query = Registration::with(['user.profile', 'user.address', 'user.verification'])
            ->where('program_id', $programModel->id)
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('final_id_number')
                        ->where('final_id_number', '!=', '');
                })->orWhere('status', 'passed');
            })
            ->whereHas('user.address', function ($q) use ($request) {
                if ($request->filled('provinsi')) $q->where('provinsi', $request->provinsi);
                if ($request->filled('kabupaten')) $q->where('kabupaten', $request->kabupaten);
            });

        $participants = $query->paginate(12)->withQueryString();

        $provinces = $this->applyValidProvinceFilter(Address::query())
            ->distinct()
            ->orderBy('provinsi')
            ->pluck('provinsi');

        $regencies = $request->provinsi
            ? Address::where('provinsi', $request->provinsi)->distinct()->pluck('kabupaten')
            : [];

        return view('public.participants', [
            'program'      => $programModel,
            'participants' => $participants,
            'provinces'    => $provinces,
            'regencies'    => $regencies,
        ]);
    }

    public function mapDataAll(Request $request)
    {
        $layerUserIds = $this->getAllProgramLayerUserIds();

        if ($request->boolean('layers')) {
            return response()->json([
                'pendaftar' => $this->buildLayerData($layerUserIds['pendaftar'])['participants'],
                'official'  => $this->buildLayerData($layerUserIds['official'])['participants'],
                'alumni'    => $this->buildLayerData($layerUserIds['alumni'])['participants'],
                'counts'    => [
                    'pendaftar' => Registration::count(),
                    'official'  => Registration::where(function ($q) {
                        $q->where(function ($sub) {
                            $sub->whereNotNull('final_id_number')->where('final_id_number', '!=', '');
                        })->orWhere('status', 'passed');
                    })->count(),
                    'alumni'    => $layerUserIds['alumni']->count(),
                ],
            ]);
        }

        $layer = $request->query('layer', 'official');
        $targetIds = $layerUserIds[$layer] ?? $layerUserIds['official'];

        return response()->json($this->buildLayerData($targetIds)['participants']);
    }
}
