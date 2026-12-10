<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Models\UserBiodataValue;
use App\Services\EventTicketDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class PublicEventController extends Controller
{
    public function index()
    {
        $events = Event::where('status', 'published')
            ->orderBy('event_date', 'asc')
            ->get();

        return view('public.events-index', compact('events'));
    }

    public function show($id)
    {
        $event = is_numeric($id)
            ? Event::findOrFail($id)
            : Event::where('slug', $id)->firstOrFail();

        if (is_numeric($id) && !empty($event->slug)) {
            return redirect()->route('public.events.show', $event->slug, 301);
        }

        if (($event->status ?? 'published') === 'draft') {
            $canPreview = auth()->check() && (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Event Admin'));
            if (!$canPreview) {
                abort(404);
            }
        }

        $registeredCount = $event->activeRegistrationsCount();
        $isFull = $registeredCount >= $event->quota;

        $alreadyRegistered = false;
        $myRegistration = null;
        $userPhone = null;

        if (auth()->check()) {
            $myRegistration = EventRegistration::where('event_id', $event->id)
                ->where('user_id', auth()->id())
                ->where('payment_status', '!=', 'cancelled')
                ->first();
            $alreadyRegistered = (bool) $myRegistration;

            $userPhone = UserBiodataValue::where('user_id', auth()->id())
                ->whereHas('biodataField', function ($query) {
                    $query->where('name', 'like', '%hp%')
                        ->orWhere('name', 'like', '%whatsapp%')
                        ->orWhere('name', 'like', '%wa%')
                        ->orWhere('name', 'like', '%telepon%')
                        ->orWhere('name', 'like', '%phone%');
                })
                ->value('value');
        }

        return view('public.event-show', compact('event', 'registeredCount', 'isFull', 'alreadyRegistered', 'myRegistration', 'userPhone'));
    }

    public function showFormIhi($id)
    {
        $event = is_numeric($id)
            ? Event::findOrFail($id)
            : Event::where('slug', $id)->firstOrFail();

        if (is_numeric($id) && !empty($event->slug)) {
            return redirect()->route('public.events.form_ihi', $event->slug, 301);
        }

        if (($event->status ?? 'published') === 'draft') {
            $canPreview = auth()->check() && (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Event Admin'));
            if (!$canPreview) {
                abort(404);
            }
        }

        $registeredCount = $event->activeRegistrationsCount();
        $isFull = $registeredCount >= $event->quota;
        $myRegistration = null;
        $userPhone = null;

        if (auth()->check()) {
            $myRegistration = EventRegistration::where('event_id', $event->id)
                ->where('user_id', auth()->id())
                ->where('payment_status', '!=', 'cancelled')
                ->first();

            $userPhone = UserBiodataValue::where('user_id', auth()->id())
                ->whereHas('biodataField', function ($query) {
                    $query->where('name', 'like', '%hp%')
                        ->orWhere('name', 'like', '%whatsapp%')
                        ->orWhere('name', 'like', '%wa%')
                        ->orWhere('name', 'like', '%telepon%')
                        ->orWhere('name', 'like', '%phone%');
                })
                ->value('value');
        }

        return view('public.event-form-ihi', compact('event', 'registeredCount', 'isFull', 'myRegistration', 'userPhone'));
    }

    public function register(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if (($event->status ?? 'published') !== 'published') {
            return redirect()->back()->with('error', 'Pendaftaran event ini sedang tidak aktif.');
        }

        // Validate basic fields
        $rules = [];
        if (!auth()->check()) {
            if ($event->registration_type === 'logged_in') {
                return redirect()->route('login')->with('error', 'Anda harus masuk akun terlebih dahulu untuk mendaftar event ini.');
            }
            if ($event->registration_type === 'external') {
                return redirect()->away($event->external_link);
            }

            $rules['guest_name'] = 'required|string|max:255';
            $rules['guest_email'] = 'required|email|max:255';
            $rules['guest_phone'] = 'required|string|max:20';
        } else {
            if ($event->registration_type === 'external') {
                return redirect()->away($event->external_link);
            }
            $rules['guest_phone'] = 'nullable|string|max:20';
        }

        if ($event->registration_type === 'identity_required') {
            $rules['identity_number'] = 'required|string|max:80';
            $rules['institution'] = 'required|string|max:150';
        }

        // Validate custom form schema fields if any
        $schema = $event->form_schema ?? [];
        $formValues = [];

        foreach ($schema as $idx => $field) {
            $fieldName = 'field_' . $idx;
            $fieldType = $field['type'];
            $isRequired = isset($field['required']) && $field['required'];

            if ($fieldType === 'file') {
                $rules[$fieldName] = ($isRequired ? 'required' : 'nullable') . '|file|max:5120';
            } else {
                $validationType = $fieldType === 'number' ? 'numeric' : 'string';
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|') . $validationType;
            }
        }

        $request->validate($rules);

        if ($event->registration_type === 'identity_required') {
            $formValues[] = [
                'label' => 'Nomor Identitas (NIK / NIM / NIP)',
                'type' => 'text',
                'value' => trim((string) $request->input('identity_number')),
            ];
            $formValues[] = [
                'label' => 'Instansi / Komunitas / Asal Daerah',
                'type' => 'text',
                'value' => trim((string) $request->input('institution')),
            ];
        }

        // Process custom form inputs
        foreach ($schema as $idx => $field) {
            $fieldName = 'field_' . $idx;
            $fieldLabel = $field['name'];
            $fieldType = $field['type'];

            $val = $request->hasFile($fieldName)
                ? $request->file($fieldName)->store('event_submissions/' . $id, 'public')
                : $request->input($fieldName);

            $formValues[] = [
                'label' => $fieldLabel,
                'type' => $fieldType,
                'value' => $val
            ];
        }

        $ticketPrice = (int) ($event->ticket_price ?? 0);
        $ticketTier = $request->input('ticket_tier', $ticketPrice > 0 ? 'Reguler' : 'Gratis');

        $txResult = DB::transaction(function () use ($event, $request, $formValues, $ticketPrice, $ticketTier) {
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $activeCount = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('payment_status', '!=', 'cancelled')
                ->count();

            if ($activeCount >= $lockedEvent->quota) {
                return ['error' => 'Mohon maaf, kuota peserta untuk event ini sudah penuh!'];
            }

            if (auth()->check()) {
                $exists = EventRegistration::where('event_id', $lockedEvent->id)
                    ->where('user_id', auth()->id())
                    ->where('payment_status', '!=', 'cancelled')
                    ->exists();
                if ($exists) {
                    return ['error' => 'Anda sudah terdaftar dalam event ini.'];
                }
            } else {
                $exists = EventRegistration::where('event_id', $lockedEvent->id)
                    ->where('guest_email', trim($request->guest_email))
                    ->where('payment_status', '!=', 'cancelled')
                    ->exists();
                if ($exists) {
                    return ['error' => 'Email ini sudah terdaftar dalam event ini.'];
                }
            }

            do {
                $ticketNumber = 'IHI-EVT-' . strtoupper(Str::random(8));
            } while (EventRegistration::where('ticket_number', $ticketNumber)->exists());

            $registration = EventRegistration::create([
                'event_id' => $lockedEvent->id,
                'user_id' => auth()->check() ? auth()->id() : null,
                'guest_name' => auth()->check() ? null : trim($request->guest_name),
                'guest_email' => auth()->check() ? null : trim($request->guest_email),
                'guest_phone' => $request->filled('guest_phone') ? trim($request->guest_phone) : null,
                'ticket_number' => $ticketNumber,
                'ticket_tier' => $ticketTier,
                'payment_status' => $ticketPrice > 0 ? 'pending' : 'free',
                'total_amount' => $ticketPrice,
                'paid_at' => $ticketPrice > 0 ? null : now(),
                'form_values' => $formValues,
            ]);

            return ['registration' => $registration];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error'])->withInput();
        }

        /** @var EventRegistration $registration */
        $registration = $txResult['registration'];

        if ($registration->payment_status === 'pending') {
            return redirect()->route('public.events.checkout', $registration->ticket_number)
                ->with('info', 'Slot tiket Anda telah dikunci! Silakan selesaikan pembayaran untuk menerbitkan E-Tiket.');
        }

        EventTicketDeliveryService::dispatchTicketNotifications($registration);

        return redirect()->route('public.events.ticket', $registration->ticket_number)
            ->with('success', 'Pendaftaran event berhasil! E-Tiket & QR Code telah dikirim ke Email dan WhatsApp Anda.');
    }

    public function autofillAccount(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $user = User::whereRaw('LOWER(email) = ?', [strtolower(trim($request->email))])->first();

        if (!$user) {
            return response()->json([
                'found' => false,
                'message' => 'Akun dengan email tersebut belum terdaftar. Gunakan tab Daftar Manual.',
            ]);
        }

        return response()->json([
            'found' => true,
            'name' => $user->name,
            'email' => $user->email,
            'message' => 'Akun ditemukan: ' . $user->name . '. Siap kirim E-Tiket!',
        ]);
    }

    public function registerFast(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if (($event->status ?? 'published') !== 'published') {
            return redirect()->back()->with('error', 'Pendaftaran event ini sedang tidak aktif.');
        }

        $request->validate([
            'email' => 'required_without:nomor_induk|nullable|email|max:255',
            'nomor_induk' => 'nullable|string|max:100',
            'nomor_hp' => 'required|string|max:50'
        ]);

        $nomorHp = trim($request->nomor_hp);
        $user = null;

        if ($request->filled('email')) {
            $user = User::whereRaw('LOWER(email) = ?', [strtolower(trim($request->email))])->first();
            if (!$user) {
                return redirect()->back()->with('error', 'Akun dengan email tersebut tidak ditemukan di platform kami. Silakan gunakan tab Daftar Manual.')->withInput();
            }
        } else {
            $nomorInduk = trim((string) $request->nomor_induk);
            $progReg = \App\Models\Registration::where('final_id_number', $nomorInduk)->first();
            if (!$progReg) {
                return redirect()->back()->with('error', 'Data Nomor Induk Anda tidak terdaftar di platform kami.')->withInput();
            }
            $user = $progReg->user;
        }

        $ticketPrice = (int) ($event->ticket_price ?? 0);

        $txResult = DB::transaction(function () use ($event, $user, $nomorHp, $ticketPrice) {
            $lockedEvent = Event::where('id', $event->id)->lockForUpdate()->firstOrFail();

            $activeCount = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('payment_status', '!=', 'cancelled')
                ->count();

            if ($activeCount >= $lockedEvent->quota) {
                return ['error' => 'Mohon maaf, kuota peserta untuk event ini sudah penuh!'];
            }

            $exists = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->where('payment_status', '!=', 'cancelled')
                ->exists();

            if ($exists) {
                return ['error' => 'Akun Anda sudah terdaftar dalam event ini.'];
            }

            do {
                $ticketNumber = 'IHI-EVT-' . strtoupper(Str::random(8));
            } while (EventRegistration::where('ticket_number', $ticketNumber)->exists());

            $registration = EventRegistration::create([
                'event_id' => $lockedEvent->id,
                'user_id' => $user->id,
                'guest_phone' => $nomorHp,
                'ticket_number' => $ticketNumber,
                'ticket_tier' => $ticketPrice > 0 ? 'Reguler' : 'Gratis',
                'payment_status' => $ticketPrice > 0 ? 'pending' : 'free',
                'total_amount' => $ticketPrice,
                'paid_at' => $ticketPrice > 0 ? null : now(),
                'form_values' => []
            ]);

            return ['registration' => $registration];
        });

        if (isset($txResult['error'])) {
            return redirect()->back()->with('error', $txResult['error']);
        }

        /** @var EventRegistration $registration */
        $registration = $txResult['registration'];

        if ($registration->payment_status === 'pending') {
            return redirect()->route('public.events.checkout', $registration->ticket_number)
                ->with('info', 'Akun terdeteksi & kuota dikunci! Silakan selesaikan pembayaran.');
        }

        EventTicketDeliveryService::dispatchTicketNotifications($registration);

        return redirect()->route('public.events.ticket', $registration->ticket_number)
            ->with('success', 'Pendaftaran cepat berhasil! E-Tiket telah dikirim ke Email dan WhatsApp Anda.');
    }

    public function showCheckout($ticketNumber)
    {
        $registration = EventRegistration::with(['event', 'user'])
            ->where('ticket_number', $ticketNumber)
            ->firstOrFail();

        if (!in_array($registration->payment_status, ['pending', 'waiting_approval'], true)) {
            return redirect()->route('public.events.ticket', $registration->ticket_number);
        }

        return view('public.event-checkout', compact('registration'));
    }

    public function confirmCheckout(Request $request, $ticketNumber)
    {
        $request->validate([
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:100',
            'payment_proof' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'payment_proof.required' => 'Bukti pembayaran wajib diunggah sebelum mengirim konfirmasi.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa file gambar (JPG, PNG, atau WebP).',
            'payment_proof.max' => 'Ukuran bukti pembayaran maksimal 4 MB.',
        ]);

        $registration = DB::transaction(function () use ($request, $ticketNumber) {
            $reg = EventRegistration::where('ticket_number', $ticketNumber)
                ->lockForUpdate()
                ->firstOrFail();

            $proofPath = $request->file('payment_proof')->store('event_payment_proofs/' . $reg->event_id, 'public');

            if (in_array($reg->payment_status, ['pending', 'waiting_approval'], true)) {
                $reg->update([
                    'payment_status' => 'waiting_approval',
                    'payment_proof_path' => $proofPath,
                    'payment_submitted_at' => now(),
                    'payment_rejection_note' => null,
                    'payment_reference' => $request->input('payment_reference') ?: ('PROOF-' . strtoupper(Str::random(8))),
                ]);
            }

            return $reg->fresh(['event', 'user']);
        });

        return redirect()->route('public.events.checkout', $registration->ticket_number)
            ->with('success', 'Bukti pembayaran berhasil diunggah! Status tiket Anda sedang MENUNGGU ACC Admin. E-Tiket akan otomatis dikirim ke Email & WhatsApp setelah disetujui.');
    }

    public function showCertificate($token)
    {
        $registration = EventRegistration::with(['event', 'user'])
            ->where('certificate_token', $token)
            ->firstOrFail();

        return view('public.event-certificate', compact('registration'));
    }

    public function showTicket($ticketNumber)
    {
        $registration = EventRegistration::with('event')->where('ticket_number', $ticketNumber)->firstOrFail();
        
        // Generate QR Code inline for display
        $options = new QROptions([
            'outputInterface' => \chillerlan\QRCode\Output\QRGdImagePNG::class,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::L,
            'scale' => 5,
            'imageBase64' => true,
        ]);
        $qrcode = new QRCode($options);
        // The QR code contains the scan check-in link for admins!
        $scanUrl = route('superadmin.events.scan-checkin', $registration->ticket_number);
        $qrCodeUri = $qrcode->render($scanUrl);

        return view('public.event-ticket', compact('registration', 'qrCodeUri'));
    }

    public function showAttendance($id)
    {
        $event = Event::findOrFail($id);
        return view('public.event-attendance', compact('event'));
    }

    public function verifyTicketForAttendance(Request $request, $id)
    {
        $request->validate(['ticket_number' => 'required|string']);
        $ticket = trim($request->ticket_number);

        $registration = EventRegistration::where('event_id', $id)
            ->where('ticket_number', $ticket)
            ->first();

        if (!$registration) {
            return response()->json(['success' => false, 'message' => 'Nomor tiket tidak terdaftar untuk event ini.']);
        }

        $name = $registration->user ? $registration->user->name : $registration->guest_name;
        $email = $registration->user ? $registration->user->email : $registration->guest_email;

        return response()->json([
            'success' => true,
            'name' => $name,
            'email' => $email,
            'ticket_number' => $ticket,
            'already_attended' => !is_null($registration->attended_at),
            'certificate_redeemed' => !is_null($registration->certificate_redeemed_at),
            'certificate_token' => $registration->certificate_token,
        ]);
    }

    public function submitAttendance(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $isRedeemMode = (bool) $event->is_certificate_open;

        if (!$isRedeemMode && $event->attendance_method !== 'form') {
            return redirect()->back()->with('error', 'Kegiatan belum selesai dan absensi mandiri formulir tidak diaktifkan.');
        }

        $rules = [];
        $registration = null;
        $ticket = trim((string) $request->input('ticket_number', ''));

        if ($event->attendance_require_ticket || $ticket !== '') {
            if ($event->attendance_require_ticket && $ticket === '') {
                return redirect()->back()->with('error', 'Harap masukkan nomor tiket pendaftaran Anda.')->withInput();
            }

            if ($ticket !== '') {
                $registration = EventRegistration::where('event_id', $id)
                    ->where('ticket_number', $ticket)
                    ->first();
                if (!$registration && $event->attendance_require_ticket) {
                    return redirect()->back()->with('error', 'Nomor tiket tidak terdaftar untuk event ini.')->withInput();
                }
            }
        }

        if (!$registration && !auth()->check()) {
            $rules['guest_name'] = 'required|string|max:255';
            $rules['guest_email'] = 'required|email|max:255';
            $rules['guest_phone'] = 'required|string|max:20';
        }

        $redeemMode = $event->certificate_redeem_mode ?: 'both';
        $redeemChoice = $request->input('redeem_choice', 'both'); // dipakai saat mode 'either' ('token' atau 'survey')

        $needsToken = false;
        $needsSurvey = false;

        if ($isRedeemMode) {
            if ($redeemMode === 'token') {
                $needsToken = true;
            } elseif ($redeemMode === 'survey') {
                $needsSurvey = true;
            } elseif ($redeemMode === 'both') {
                $needsToken = true;
                $needsSurvey = true;
            } elseif ($redeemMode === 'either') {
                $needsToken = $redeemChoice === 'token';
                $needsSurvey = $redeemChoice !== 'token';
            }
        } else {
            $needsSurvey = true;
        }

        if ($needsToken) {
            $rules['redeem_token'] = 'required|string|max:64';
        }

        // Validate custom attendance/survey schema fields if needed
        $schema = $event->attendance_form_schema ?? [];
        $usingDefaultSurvey = $needsSurvey && empty($schema);

        if ($usingDefaultSurvey) {
            $rules['survey_rating'] = 'required|integer|min:1|max:5';
            $rules['survey_feedback'] = 'required|string|min:5|max:1000';
        } elseif ($needsSurvey) {
            foreach ($schema as $idx => $field) {
                $fieldName = 'field_' . $idx;
                $fieldType = $field['type'] ?? 'text';
                $isRequired = !empty($field['required']);

                if ($fieldType === 'file') {
                    $rules[$fieldName] = ($isRequired ? 'required' : 'nullable') . '|file|max:5120';
                } else {
                    $validationType = $fieldType === 'number' ? 'numeric' : 'string';
                    $rules[$fieldName] = ($isRequired ? 'required' : 'nullable') . '|' . $validationType;
                }
            }
        }

        $request->validate($rules);

        if ($needsToken) {
            $expectedToken = strtoupper(trim((string) ($event->certificate_redeem_token ?: $event->attendance_token)));
            $submittedToken = strtoupper(trim((string) $request->input('redeem_token')));
            if ($expectedToken === '' || !hash_equals($expectedToken, $submittedToken)) {
                return redirect()->back()
                    ->with('error', 'Kode token redeem sertifikat tidak valid. Silakan periksa kembali kode dari panitia.')
                    ->withInput();
            }
        }

        // Process survey/attendance answers
        $formValues = [];
        if ($usingDefaultSurvey) {
            $formValues[] = [
                'label' => 'Penilaian Kepuasan Kegiatan (1-5)',
                'type' => 'number',
                'value' => $request->input('survey_rating'),
            ];
            $formValues[] = [
                'label' => 'Kesan, Masukan & Saran Kegiatan',
                'type' => 'textarea',
                'value' => $request->input('survey_feedback'),
            ];
        } elseif ($needsSurvey) {
            foreach ($schema as $idx => $field) {
                $fieldName = 'field_' . $idx;
                $fieldLabel = $field['name'];
                $fieldType = $field['type'] ?? 'text';

                $val = $request->hasFile($fieldName)
                    ? $request->file($fieldName)->store('event_attendance_files/' . $id, 'public')
                    : $request->input($fieldName);

                $formValues[] = [
                    'label' => $fieldLabel,
                    'type' => $fieldType,
                    'value' => $val,
                ];
            }
        }

        // Cari registrasi existing bila belum ditemukan lewat nomor tiket
        if (!$registration) {
            if (auth()->check()) {
                $registration = EventRegistration::where('event_id', $id)
                    ->where('user_id', auth()->id())
                    ->first();
            } elseif ($request->filled('guest_email')) {
                $registration = EventRegistration::where('event_id', $id)
                    ->where('guest_email', trim((string) $request->guest_email))
                    ->first();
            }
        }

        if ($registration) {
            $updateData = [
                'attended_at' => $registration->attended_at ?? now(),
                'is_eligible_for_certificate' => $isRedeemMode ? true : $registration->is_eligible_for_certificate,
            ];
            if (!empty($formValues)) {
                $updateData['attendance_form_values'] = $formValues;
            }
            if ($isRedeemMode) {
                $updateData['certificate_redeemed_at'] = now();
            }
            $registration->update($updateData);
            $ticket = $registration->ticket_number;
        } else {
            do {
                $ticket = 'IHI-EVT-SELF-' . strtoupper(Str::random(6));
            } while (EventRegistration::where('ticket_number', $ticket)->exists());

            $registration = EventRegistration::create([
                'event_id' => $id,
                'user_id' => auth()->check() ? auth()->id() : null,
                'guest_name' => auth()->check() ? null : trim((string) $request->guest_name),
                'guest_email' => auth()->check() ? null : trim((string) $request->guest_email),
                'guest_phone' => auth()->check() ? null : trim((string) $request->guest_phone),
                'ticket_number' => $ticket,
                'attended_at' => now(),
                'form_values' => [],
                'attendance_form_values' => $formValues,
                'is_eligible_for_certificate' => $isRedeemMode,
                'certificate_redeemed_at' => $isRedeemMode ? now() : null,
            ]);
        }

        $certResult = null;
        if ($isRedeemMode || $event->auto_share_certificate) {
            $certResult = EventTicketDeliveryService::issueAndShareCertificate($registration);
        }

        $name = $registration->user ? $registration->user->name : $registration->guest_name;
        $successMsg = $isRedeemMode
            ? 'Redeem berhasil! Sertifikat digital Anda telah diterbitkan dan dapat langsung diunduh.'
            : 'Absensi Anda berhasil terekam! Sertifikat akan tersedia setelah kegiatan selesai.';

        return redirect()->back()->with([
            'success' => $successMsg,
            'claimed' => true,
            'ticket_number' => $ticket,
            'attendee_name' => $name,
            'certificate_token' => $certResult['token'] ?? null,
        ]);
    }
}
