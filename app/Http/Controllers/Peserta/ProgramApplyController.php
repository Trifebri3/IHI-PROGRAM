<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramStage;
use App\Models\Registration;
use App\Models\RegistrationStageData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProgramApplyController extends Controller
{
    public function index(Request $request)
    {
        // --- FEATURE: ENGINE FILTER & SORTING NATIVE ---
        $query = Program::where('status', 'published');

        // Filter berdasarkan pencarian nama
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Sorting Option
      // --- GANTI TOTAL MENJADI INI: ---
if ($request->sort === 'soonest') {
    $query->orderBy('end_date', 'asc');
} elseif ($request->sort === 'latest') {
    $query->orderBy('created_at', 'desc');
} else {
    $query->orderBy('id', 'desc'); // Default urut berdasarkan ID data terbaru (Aman & Gacor!)
}

        $activePrograms = $query->get();

        // Ambil data registrasi user lengkap dengan log stage datanya agar bisa di-render di Blade
        $userRegistrations = Registration::with(['stageData', 'currentStage'])
            ->where('user_id', auth()->id())
            ->get()
            ->keyBy('program_id');

        return view('pesertabiasa.program.index', compact('activePrograms', 'userRegistrations'));
    }

    public function showApply($id)
    {
        $program = Program::findOrFail($id);

        // Cek apakah pendaftaran sudah tutup
        $isClosed = !$program->is_open;
        if ($isClosed) {
            return redirect()->route('programs.catalog')->with('error', 'Pendaftaran untuk program ini telah ditutup.');
        }

        // Cari data pendaftaran existing milik user
        $registration = Registration::where('user_id', auth()->id())->where('program_id', $id)->first();

        // JIKA BELUM PERNAH DAFTAR: Buka Tahapan Urutan Ke-1 (Sequence 1)
        if (!$registration) {
            $currentStage = ProgramStage::where('program_id', $id)->where('sequence', 1)->first();
            if (!$currentStage) {
                return redirect()->route('programs.catalog')->with('error', 'Pendaftaran belum siap. Panitia belum menyusun kuesioner awal!');
            }
            $previousValues = collect();
            $stageData = null;
            $isStageLocked = (bool)$currentStage->is_locked;
            return view('pesertabiasa.program.apply', compact('program', 'currentStage', 'registration', 'previousValues', 'stageData', 'isStageLocked'));
        }

        // JIKA SUDAH DAFTAR TAPI STATUSNYA GAGAL ATAU LULUS FINAL: Kunci Akses Form
        if ($registration->status !== 'process') {
            return redirect()->route('programs.catalog')->with('error', 'Siklus pendaftaran Anda untuk program ini telah selesai.');
        }

        // JIKA SEDANG BERPROSES: Ambil tahapan aktif yang ditunjuk oleh `current_stage_id`
        $currentStage = ProgramStage::where('program_id', $id)->findOrFail($registration->current_stage_id);
        $isStageLocked = (bool)$currentStage->is_locked;

        // Cek apakah user sudah mengirim jawaban untuk tahap aktif ini?
        $stageData = RegistrationStageData::where('registration_id', $registration->id)
            ->where('program_stage_id', $currentStage->id)
            ->first();

        // Kunci jika sudah kirim DAN statusnya bukan 'failed', 'revision', atau 'draft' (artinya 'pending' atau 'passed')
        if ($stageData && !empty($stageData->form_values) && !in_array($stageData->status, ['failed', 'revision', 'draft'])) {
            return redirect()->route('programs.catalog')->with('error', 'Anda sudah mengirimkan berkas untuk ' . $currentStage->name . '. Mohon tunggu penilaian panitia!');
        }

        // Ambil data jawaban lama untuk perbaikan/revisi/draf
        $previousValues = $stageData ? collect($stageData->form_values)->keyBy('field_name') : collect();

        return view('pesertabiasa.program.apply', compact('program', 'currentStage', 'registration', 'previousValues', 'stageData', 'isStageLocked'));
    }

    public function submitApply(Request $request, $id)
    {
        $program = Program::findOrFail($id);

        // Cek apakah pendaftaran sudah tutup
        if (now()->gt($program->end_date)) {
            return redirect()->back()->with('error', 'Pendaftaran program ini sudah ditutup.');
        }

        $registration = Registration::where('user_id', auth()->id())
            ->where('program_id', $id)
            ->first();

        if ($registration && $registration->status !== 'process') {
            return redirect()->route('programs.catalog')->with('error', 'Siklus pendaftaran Anda untuk program ini telah selesai.');
        }

        $currentStage = ProgramStage::where('program_id', $id)->findOrFail($registration ? $registration->current_stage_id : ProgramStage::where('program_id', $id)->orderBy('sequence')->firstOrFail()->id);

        if ($currentStage->is_locked) {
            return redirect()->back()->with('error', 'Tahapan ini belum dibuka atau sedang dikunci oleh panitia.');
        }

        $stageData = $registration ? RegistrationStageData::where('registration_id', $registration->id)
            ->where('program_stage_id', $currentStage->id)
            ->first() : null;

        $previousValues = $stageData ? collect($stageData->form_values)->keyBy('field_name') : collect();
        $formSchema = $currentStage->form_schema ?? [];

        // Auto-prepend protocol for URL fields before validation
        foreach ($formSchema as $index => $field) {
            $fieldName = "field_" . $index;
            if ($field['type'] === 'url' && $request->filled($fieldName)) {
                $val = trim($request->input($fieldName));
                if ($val && !preg_match('/^https?:\/\//i', $val)) {
                    $request->merge([$fieldName => 'https://' . $val]);
                }
            }
        }

        // --- VALIDASI FORM DINAMIS ---
        $rules = [];
        $messages = [];

        // Validasi harapan & motivasi jika pendaftaran baru (tahap awal)
        if (!$registration) {
            $rules['motivation'] = 'required|string|min:10|max:2000';
            $messages['motivation.required'] = 'Harapan & Motivasi wajib diisi untuk mengikuti program ini!';
            $messages['motivation.min'] = 'Harapan & Motivasi minimal berisi 10 karakter!';
        }

        foreach ($formSchema as $index => $field) {
            $fieldName = "field_" . $index;
            
            // Bila berkas sudah pernah diunggah sebelumnya, maka pengunggahan baru bersifat opsional (tidak wajib)
            $hasPreviousFile = $previousValues->has($field['name']) && !empty($previousValues->get($field['name'])['value']);
            $isFieldRequired = $field['required'] && !$hasPreviousFile;
            
            if ($field['type'] === 'checkbox') {
                $rules[$fieldName] = $isFieldRequired ? 'required|array|min:1' : 'nullable|array';
            } elseif ($field['type'] === 'file' || $field['type'] === 'image') {
                $maxFiles = max(1, (int) ($field['max_files'] ?? 1));
                if ($maxFiles > 1) {
                    $rules[$fieldName] = $isFieldRequired ? "required|array|min:1|max:{$maxFiles}" : "nullable|array|max:{$maxFiles}";
                    $rules[$fieldName . '.*'] = 'file|mimes:pdf,doc,docx,xls,xlsx,zip,rar,jpg,jpeg,png|max:5120';
                    $messages[$fieldName . '.max'] = "Jumlah berkas '" . $field['name'] . "' maksimal {$maxFiles} file!";
                    $messages[$fieldName . '.*.max'] = "Ukuran setiap berkas '" . $field['name'] . "' tidak boleh melebihi 5 MB!";
                } else {
                    $rules[$fieldName] = ($isFieldRequired ? 'required' : 'nullable') . '|file|mimes:pdf,doc,docx,xls,xlsx,zip,rar,jpg,jpeg,png|max:5120';
                }
            } else {
                $rules[$fieldName] = $isFieldRequired ? 'required' : 'nullable';

                if ($field['type'] === 'datetime') {
                    $rules[$fieldName] .= '|date';
                } elseif ($field['type'] === 'url') {
                    $rules[$fieldName] .= '|url|max:3000';
                } else {
                    $rules[$fieldName] .= '|string|max:3000';
                }
            }
            $messages[$fieldName . '.required'] = "Isian '" . $field['name'] . "' wajib dipenuhi!";
            $messages[$fieldName . '.max'] = "Ukuran berkas '" . $field['name'] . "' tidak boleh melebihi 5 MB!";
            if ($field['type'] === 'url') {
                $messages[$fieldName . '.url'] = "Isian '" . $field['name'] . "' wajib diisi dengan link URL yang valid (diawali dengan http:// atau https://)!";
            }
        }
        $request->validate($rules, $messages);

        $processedValues = [];

        // --- PROSES SIMPAN TRANSACTION-SAFE ---
        DB::transaction(function() use ($request, $id, $registration, $currentStage, $formSchema, $stageData, $previousValues, &$processedValues) {

            foreach ($formSchema as $index => $field) {
                $fieldName = "field_" . $index;
                $value = $request->input($fieldName);

                if ($field['type'] === 'checkbox' && is_array($value)) {
                    $value = implode(', ', $value);
                }

                if ($field['type'] === 'file' || $field['type'] === 'image') {
                    $maxFiles = max(1, (int) ($field['max_files'] ?? 1));
                    if ($request->hasFile($fieldName)) {
                        $uploaded = $request->file($fieldName);
                        if (is_array($uploaded)) {
                            $paths = [];
                            foreach (array_slice($uploaded, 0, $maxFiles) as $fileObj) {
                                $paths[] = $fileObj->store('program_submissions', 'public');
                            }
                            $value = $paths;
                        } else {
                            $value = $uploaded->store('program_submissions', 'public');
                        }
                        // Hapus file lama jika diunggah file pengganti baru
                        $oldPath = $previousValues->get($field['name'])['value'] ?? null;
                        foreach ((array) $oldPath as $op) {
                            if ($op) {
                                \Illuminate\Support\Facades\Storage::disk('public')->delete($op);
                            }
                        }
                    } else {
                        // Pertahankan file lama
                        $value = $previousValues->get($field['name'])['value'] ?? null;
                    }
                }

                $processedValues[] = [
                    'field_name' => $field['name'],
                    'type' => $field['type'],
                    'value' => $value
                ];
            }

            // Jika pendaftaran baru (Tahap 1)
            if (!$registration) {
                $registration = Registration::create([
                    'user_id' => auth()->id(),
                    'program_id' => $id,
                    'current_stage_id' => $currentStage->id,
                    'status' => 'process',
                    'motivation' => trim($request->motivation)
                ]);

                RegistrationStageData::create([
                    'registration_id' => $registration->id,
                    'program_stage_id' => $currentStage->id,
                    'form_values' => $processedValues,
                    'status' => 'pending'
                ]);
            } else {
                // Jika mengisi form tahap lanjutan atau perbaikan kuesioner
                RegistrationStageData::updateOrCreate(
                    [
                        'registration_id' => $registration->id,
                        'program_stage_id' => $currentStage->id
                    ],
                    [
                        'form_values' => $processedValues,
                        'status' => 'pending' // Kembalikan ke review tertunda (pending)
                    ]
                );
            }
        });

        $emailCopySent = false;
        if ($request->boolean('send_copy_to_email') && auth()->user()?->email) {
            try {
                $user = auth()->user();
                $rowsHtml = '';
                foreach ($processedValues as $item) {
                    $label = e((string) ($item['field_name'] ?? 'Pertanyaan'));
                    $val = $item['value'] ?? '-';
                    if (in_array($item['type'] ?? '', ['file', 'image'], true) && $val) {
                        $names = array_map(fn ($p) => basename((string) $p), (array) $val);
                        $display = 'Berkas terunggah (' . e(implode(', ', $names)) . ')';
                    } elseif (is_array($val)) {
                        $display = e(implode(', ', $val));
                    } else {
                        $display = e((string) ($val !== '' && $val !== null ? $val : '-'));
                    }
                    $rowsHtml .= "<tr><td style=\"padding:8px 10px;border:1px solid #e2e8f0;font-weight:bold;background:#f8fafc;width:38%;\">{$label}</td><td style=\"padding:8px 10px;border:1px solid #e2e8f0;\">{$display}</td></tr>";
                }

                $html = "<div style=\"font-family:Arial,sans-serif;max-width:640px;margin:0 auto;color:#0f172a;\">"
                    . "<h2 style=\"color:#065f46;margin-bottom:4px;\">Salinan Jawaban Formulir</h2>"
                    . "<p style=\"font-size:13px;color:#475569;\">Halo <strong>" . e($user->name) . "</strong>, berikut salinan jawaban yang Anda kirimkan untuk:</p>"
                    . "<p style=\"font-size:13px;\"><strong>Program:</strong> " . e($program->name) . "<br><strong>Tahapan:</strong> " . e($currentStage->name) . "<br><strong>Waktu Kirim:</strong> " . now()->format('d M Y H:i') . " WIB</p>"
                    . "<table style=\"width:100%;border-collapse:collapse;font-size:13px;margin-top:12px;\">{$rowsHtml}</table>"
                    . "<p style=\"font-size:12px;color:#64748b;margin-top:16px;\">Institut Hijau Indonesia &middot; program.instituthijauindonesia.or.id</p>"
                    . "</div>";

                \Illuminate\Support\Facades\Mail::html($html, function ($message) use ($user, $program, $currentStage) {
                    $message->to($user->email, $user->name)
                        ->subject("[Salinan Jawaban] {$program->name} — {$currentStage->name}");
                });
                $emailCopySent = true;
            } catch (\Throwable $e) {
                \Log::warning('Gagal mengirim salinan jawaban ke email peserta: ' . $e->getMessage());
            }
        }

        return redirect()->route('program.apply.submitted', $program->id)->with([
            'submitted_stage_name' => $currentStage->name,
            'submitted_closing_message' => $currentStage->closing_message,
            'submitted_email_copy' => $emailCopySent ? auth()->user()?->email : null,
        ]);
    }

    public function showSubmitted($id)
    {
        $program = Program::findOrFail($id);

        return view('pesertabiasa.program.submitted', [
            'program' => $program,
            'stageName' => session('submitted_stage_name', 'Tahapan Pendaftaran'),
            'closingMessage' => session('submitted_closing_message'),
            'emailCopyTo' => session('submitted_email_copy'),
        ]);
    }

    public function saveDraft(Request $request, $id)
    {
        try {
            $program = Program::findOrFail($id);

            $registration = Registration::where('user_id', auth()->id())
                ->where('program_id', $id)
                ->first();

            if ($registration && $registration->status !== 'process') {
                return response()->json(['success' => false, 'message' => 'Pendaftaran program ini sudah selesai.'], 403);
            }

            $currentStage = ProgramStage::where('program_id', $id)->findOrFail($registration ? $registration->current_stage_id : ProgramStage::where('program_id', $id)->orderBy('sequence')->firstOrFail()->id);

            if ($currentStage->is_locked) {
                return response()->json(['success' => false, 'message' => 'Tahapan ini belum dibuka atau sedang dikunci oleh panitia.'], 403);
            }

            $stageData = $registration ? RegistrationStageData::where('registration_id', $registration->id)
                ->where('program_stage_id', $currentStage->id)
                ->first() : null;

            $previousValues = $stageData ? collect($stageData->form_values)->keyBy('field_name') : collect();
            $formSchema = $currentStage->form_schema ?? [];

            // Auto-prepend protocol for URL fields before saving draft
            foreach ($formSchema as $index => $field) {
                $fieldName = "field_" . $index;
                if ($field['type'] === 'url' && $request->filled($fieldName)) {
                    $val = trim($request->input($fieldName));
                    if ($val && !preg_match('/^https?:\/\//i', $val)) {
                        $request->merge([$fieldName => 'https://' . $val]);
                    }
                }
            }

            $processedValues = [];

            foreach ($formSchema as $index => $field) {
                $fieldName = "field_" . $index;
                $value = $request->input($fieldName);

                if ($field['type'] === 'checkbox' && is_array($value)) {
                    $value = implode(', ', $value);
                }

                if ($field['type'] === 'file' || $field['type'] === 'image') {
                    $maxFiles = max(1, (int) ($field['max_files'] ?? 1));
                    if ($request->hasFile($fieldName)) {
                        $uploaded = $request->file($fieldName);
                        if (is_array($uploaded)) {
                            $paths = [];
                            foreach (array_slice($uploaded, 0, $maxFiles) as $fileObj) {
                                $paths[] = $fileObj->store('program_submissions', 'public');
                            }
                            $value = $paths;
                        } else {
                            $value = $uploaded->store('program_submissions', 'public');
                        }
                        // Hapus file lama jika diunggah file pengganti baru
                        $oldPath = $previousValues->get($field['name'])['value'] ?? null;
                        foreach ((array) $oldPath as $op) {
                            if ($op) {
                                \Illuminate\Support\Facades\Storage::disk('public')->delete($op);
                            }
                        }
                    } else {
                        // Pertahankan file lama
                        $value = $previousValues->get($field['name'])['value'] ?? null;
                    }
                }

                $processedValues[] = [
                    'field_name' => $field['name'],
                    'type' => $field['type'],
                    'value' => $value
                ];
            }

            DB::transaction(function() use ($request, $id, &$registration, $currentStage, $processedValues) {
                if (!$registration) {
                    $registration = Registration::create([
                        'user_id' => auth()->id(),
                        'program_id' => $id,
                        'current_stage_id' => $currentStage->id,
                        'status' => 'process',
                        'motivation' => $request->motivation ? trim($request->motivation) : null
                    ]);

                    RegistrationStageData::create([
                        'registration_id' => $registration->id,
                        'program_stage_id' => $currentStage->id,
                        'form_values' => $processedValues,
                        'status' => 'draft'
                    ]);
                } else {
                    if ($request->has('motivation')) {
                        $registration->update([
                            'motivation' => $request->motivation ? trim($request->motivation) : $registration->motivation
                        ]);
                    }

                    RegistrationStageData::updateOrCreate(
                        [
                            'registration_id' => $registration->id,
                            'program_stage_id' => $currentStage->id
                        ],
                        [
                            'form_values' => $processedValues,
                            'status' => 'draft'
                        ]
                    );
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Draf berhasil disimpan di database!',
                'draft_saved_at' => now()->format('H:i:s')
            ]);
        } catch (\Exception $e) {
            \Log::error('Gagal menyimpan draf ke database: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan sistem saat menyimpan draf.'], 500);
        }
    }
}
