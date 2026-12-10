<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventTicketDeliveryService;
use App\Services\ImageOptimizationService;
use Illuminate\Http\Request;

class SuperEventController extends Controller
{
    private function authorizeEventAccess(Event $event): void
    {
        $user = auth()->user();
        if ($user && $user->hasRole('Super Admin')) {
            return;
        }

        if (!$user || !$user->hasRole('Event Admin') || (int) $event->created_by !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola event ini.');
        }
    }

    public function index()
    {
        $query = Event::withCount('registrations')->orderBy('event_date', 'desc');
        if (auth()->check() && !auth()->user()->hasRole('Super Admin')) {
            $query->where('created_by', auth()->id());
        }

        $events = $query->get();
        return view('superadmin.event.index', compact('events'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'event_category' => 'nullable|in:event,seminar,sosialisasi,workshop,webinar',
            'event_mode' => 'nullable|in:offline,online,hybrid',
            'location' => 'required|string|max:255',
            'online_meeting_link' => 'nullable|url|max:500',
            'event_date' => 'required|date',
            'event_time' => 'required',
            'quota' => 'required|integer|min:1',
            'ticket_price' => 'nullable|integer|min:0',
            'status' => 'nullable|in:draft,published,closed',
            'registration_type' => 'required|in:public,identity_required,form_ihi,external,logged_in',
            'external_link' => 'nullable|required_if:registration_type,external|url|max:500',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:80',
            'bank_account_name' => 'nullable|string|max:120',
            'payment_instructions' => 'nullable|string|max:2000',
            'invitation_subject' => 'nullable|string|max:255',
            'invitation_body' => 'nullable|string|max:5000',
            'banner' => 'nullable|image|max:3072'
        ]);

        $bannerPath = null;
        if ($request->hasFile('banner')) {
            $bannerPath = ImageOptimizationService::storeOptimizedBanner($request->file('banner'), 'event_banners');
        }

        $inlineFormSchema = [];
        foreach ((array) $request->input('form_ihi_fields', []) as $fieldItem) {
            $fName = trim((string) ($fieldItem['name'] ?? ''));
            if ($fName === '') {
                continue;
            }
            $fType = in_array($fieldItem['type'] ?? 'text', ['text', 'textarea', 'number', 'select', 'file'], true)
                ? $fieldItem['type']
                : 'text';
            $options = [];
            if ($fType === 'select' && !empty($fieldItem['options'])) {
                $options = array_values(array_filter(array_map('trim', explode(',', (string) $fieldItem['options']))));
            }
            $inlineFormSchema[] = [
                'name' => $fName,
                'type' => $fType,
                'options' => $options,
                'required' => !empty($fieldItem['required']),
            ];
        }

        $event = Event::create([
            'created_by' => auth()->id(),
            'title' => trim($request->title),
            'event_category' => $request->input('event_category', 'event') ?: 'event',
            'event_mode' => $request->input('event_mode', 'offline') ?: 'offline',
            'description' => $request->description,
            'location' => trim($request->location),
            'online_meeting_link' => $request->online_meeting_link,
            'event_date' => $request->event_date,
            'event_time' => $request->event_time,
            'quota' => $request->quota,
            'ticket_price' => (int) ($request->input('ticket_price', 0) ?? 0),
            'status' => $request->input('status', 'published') ?: 'published',
            'registration_type' => $request->registration_type,
            'external_link' => $request->registration_type === 'external' ? $request->external_link : null,
            'banner_path' => $bannerPath,
            'auto_share_certificate' => $request->has('auto_share_certificate') ? (bool) $request->boolean('auto_share_certificate') : true,
            'whatsapp_notification_enabled' => $request->has('whatsapp_notification_enabled') ? (bool) $request->boolean('whatsapp_notification_enabled') : true,
            'email_notification_enabled' => $request->has('email_notification_enabled') ? (bool) $request->boolean('email_notification_enabled') : true,
            'bank_name' => $request->bank_name,
            'bank_account_number' => $request->bank_account_number,
            'bank_account_name' => $request->bank_account_name,
            'payment_instructions' => $request->payment_instructions,
            'invitation_subject' => $request->invitation_subject,
            'invitation_body' => $request->invitation_body,
            'form_schema' => $inlineFormSchema
        ]);

        return redirect()->back()->with('success', 'Event "' . $event->title . '" berhasil disimpan!');
    }

    // --- 🚀 METHOD BARU: DEDICATED EVENT DASHBOARD & LIVE RECAP ---
    public function showDashboard($id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        // Tarik semua data pendaftar lengkap beserta jawaban kustom JSON & status absennya
        $recapSubmissions = EventRegistration::with('user')->where('event_id', $id)->orderBy('created_at', 'desc')->get();

        $salesStats = [
            'total_registrations' => $recapSubmissions->where('payment_status', '!=', 'cancelled')->count(),
            'paid_count' => $recapSubmissions->where('payment_status', 'paid')->count(),
            'free_count' => $recapSubmissions->where('payment_status', 'free')->count(),
            'pending_count' => $recapSubmissions->whereIn('payment_status', ['pending', 'waiting_approval'])->count(),
            'waiting_approval_count' => $recapSubmissions->where('payment_status', 'waiting_approval')->count(),
            'attended_count' => $recapSubmissions->whereNotNull('attended_at')->count(),
            'total_revenue' => (int) $recapSubmissions->where('payment_status', 'paid')->sum('total_amount'),
            'wa_sent_count' => $recapSubmissions->whereNotNull('wa_sent_at')->count(),
            'email_sent_count' => $recapSubmissions->whereNotNull('email_sent_at')->count(),
            'certificate_shared_count' => $recapSubmissions->whereNotNull('certificate_shared_at')->count(),
        ];

        return view('superadmin.event.dashboard', compact('event', 'recapSubmissions', 'salesStats'));
    }

    public function updatePricingAndStatus(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $validated = $request->validate([
            'status' => 'required|in:draft,published,closed',
            'event_category' => 'nullable|in:event,seminar,sosialisasi,workshop,webinar',
            'event_mode' => 'nullable|in:offline,online,hybrid',
            'registration_type' => 'nullable|in:public,identity_required,form_ihi,external,logged_in',
            'online_meeting_link' => 'nullable|url|max:500',
            'quota' => 'required|integer|min:1',
            'ticket_price' => 'required|integer|min:0',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:80',
            'bank_account_name' => 'nullable|string|max:120',
            'payment_instructions' => 'nullable|string|max:2000',
            'invitation_subject' => 'nullable|string|max:255',
            'invitation_body' => 'nullable|string|max:5000',
        ]);

        $event->update([
            'status' => $validated['status'],
            'event_category' => $validated['event_category'] ?? $event->event_category,
            'event_mode' => $validated['event_mode'] ?? $event->event_mode,
            'registration_type' => $validated['registration_type'] ?? $event->registration_type,
            'online_meeting_link' => $validated['online_meeting_link'] ?? null,
            'quota' => $validated['quota'],
            'ticket_price' => $validated['ticket_price'],
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'payment_instructions' => $validated['payment_instructions'] ?? null,
            'invitation_subject' => $validated['invitation_subject'] ?? null,
            'invitation_body' => $validated['invitation_body'] ?? null,
            'auto_share_certificate' => $request->boolean('auto_share_certificate'),
            'whatsapp_notification_enabled' => $request->boolean('whatsapp_notification_enabled'),
            'email_notification_enabled' => $request->boolean('email_notification_enabled'),
        ]);

        return redirect()->back()->with('success', 'Pengaturan event, mode online/undangan, harga, dan kuota berhasil diperbarui!');
    }

    public function sendInvitations($id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $registrations = EventRegistration::with('user')
            ->where('event_id', $event->id)
            ->whereIn('payment_status', ['free', 'paid'])
            ->get();

        $sent = 0;
        foreach ($registrations as $reg) {
            if (EventTicketDeliveryService::sendOnlineInvitationEmail($reg)) {
                $sent++;
            }
        }

        return redirect()->back()->with('success', "Undangan email berhasil dikirim ke {$sent} peserta terdaftar!");
    }

    public function sendInvitationOne(Request $request, $id, $registrationId)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $registration = EventRegistration::with(['event', 'user'])
            ->where('event_id', $event->id)
            ->findOrFail($registrationId);

        $ok = EventTicketDeliveryService::sendOnlineInvitationEmail($registration);
        $registration->refresh();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $ok,
                'registration_id' => $registration->id,
                'invitation_sent_at' => $registration->invitation_sent_at?->format('d M Y H:i'),
                'message' => $ok
                    ? 'Undangan email berhasil dikirim.'
                    : 'Gagal mengirim undangan (email peserta kosong atau nonaktif).',
            ], $ok ? 200 : 422);
        }

        return redirect()->back()->with(
            $ok ? 'success' : 'error',
            $ok ? 'Undangan email berhasil dikirim ke peserta.' : 'Gagal mengirim undangan email.'
        );
    }

    public function confirmPayment($id, $registrationId)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $registration = EventRegistration::where('event_id', $event->id)->findOrFail($registrationId);
        $registration->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
            'payment_reference' => $registration->payment_reference ?: ('MANUAL-' . strtoupper(substr(md5(uniqid()), 0, 8))),
        ]);

        $delivery = EventTicketDeliveryService::dispatchTicketNotifications($registration);

        return redirect()->back()->with('success', 'Pembayaran di-ACC & E-Tiket terkirim (Email: ' . ($delivery['email_sent'] ? 'OK' : 'Skip') . ', WA: ' . ($delivery['wa_sent'] ? 'OK' : 'Skip') . ').');
    }

    public function rejectPayment(Request $request, $id, $registrationId)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $registration = EventRegistration::where('event_id', $event->id)->findOrFail($registrationId);
        $registration->update([
            'payment_status' => 'pending',
            'payment_rejection_note' => $request->input('note', 'Bukti pembayaran ditolak atau belum jelas. Silakan unggah ulang bukti transfer yang valid.'),
        ]);

        return redirect()->back()->with('warning', 'Bukti pembayaran ditolak. Peserta diminta mengunggah ulang bukti transfer.');
    }

    public function shareCertificate($id, $registrationId)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $registration = EventRegistration::where('event_id', $event->id)->findOrFail($registrationId);
        if (!$registration->attended_at) {
            $registration->update(['attended_at' => now()]);
        }

        $res = EventTicketDeliveryService::issueAndShareCertificate($registration);

        return redirect()->back()->with('success', 'Piagam berhasil diterbitkan & dibagikan! Token: ' . ($res['token'] ?? '-'));
    }

    public function bulkShareCertificates($id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        if (!$event->is_certificate_open) {
            $event->update(['is_certificate_open' => true]);
        }

        $attendees = EventRegistration::where('event_id', $event->id)
            ->whereNotNull('attended_at')
            ->get();

        $count = 0;
        foreach ($attendees as $reg) {
            EventTicketDeliveryService::issueAndShareCertificate($reg);
            $count++;
        }

        return redirect()->back()->with('success', "Berhasil menerbitkan & auto-share piagam untuk {$count} peserta hadir!");
    }

    public function storeFormSchema(Request $request, $id)
    {
        $request->validate([
            'field_name' => 'required|string|max:100',
            'field_type' => 'required|in:text,textarea,number,select,file',
            'field_options' => 'nullable|string|max:500',
        ]);
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $options = [];
        if ($request->field_type === 'select' && $request->filled('field_options')) {
            $options = array_values(array_filter(array_map('trim', explode(',', (string) $request->field_options))));
        }

        $schema = $event->form_schema ?? [];
        $schema[] = [
            'name' => trim($request->field_name),
            'type' => $request->field_type,
            'options' => $options,
            'required' => $request->has('is_required')
        ];

        $event->update(['form_schema' => $schema]);
        return redirect()->back()->with('success', 'Atribut Formulir IHI sukses dipasang!');
    }

    public function deleteFormSchema($id, $index)
    {
        $event = Event::findOrFail($id);
        $schema = $event->form_schema ?? [];

        if (isset($schema[$index])) {
            unset($schema[$index]);
        }

        $event->update(['form_schema' => array_values($schema)]);
        return redirect()->route('superadmin.events.dashboard', $id)->with('success', 'Atribut Formulir berhasil dicabut.');
    }

    public function toggleAttendance(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        if ($event->is_attendance_open) {
            // Tutup Absen & Hapus Token
            $event->update(['is_attendance_open' => false, 'attendance_token' => null]);
            $msg = 'Sesi absensi event resmi ditutup.';
        } else {
            // Buka Absen & Bangun Token Acak Unik (Cth: EVT-48A1)
            $token = 'EVT-' . strtoupper(substr(md5(uniqid()), 0, 4));
            $event->update(['is_attendance_open' => true, 'attendance_token' => $token]);
            $msg = 'Sesi absensi berhasil dibuka dengan KODE TOKEN: ' . $token;
        }

        return redirect()->route('superadmin.events.dashboard', $id)->with('success', $msg);
    }

    public function destroy($id)
    {
        Event::findOrFail($id)->delete();
        return redirect()->route('superadmin.events.index')->with('success', 'Data event berhasil dihapus.');
    }


    // Tambahkan method ini di dalam class SuperEventController Anda:

public function printRecap($id)
{
    // Tarik data induk event
    $event = Event::withCount('registrations')->findOrFail($id);

    // Tarik data seluruh pendaftar, data isian formulir kustom, dan jam absensi mereka
    $recapSubmissions = EventRegistration::with('user')
        ->where('event_id', $id)
        ->orderBy('attended_at', 'desc') // Utamakan yang hadir di atas
        ->orderBy('created_at', 'asc')
        ->get();

    return view('superadmin.event.print_recap', compact('event', 'recapSubmissions'));
}

// Tambahkan method ini di dalam class SuperEventController Anda:

public function uploadCertificateTemplate(Request $request, $id)
{
    $request->validate([
        'certificate_template' => 'nullable|image|mimes:png|max:3072',
        'certificate_link' => 'nullable|url|max:500'
    ]);

    $event = Event::findOrFail($id);

    $data = [
        'certificate_link' => $request->certificate_link
    ];

    if ($request->hasFile('certificate_template')) {
        $path = $request->file('certificate_template')->store('event_certificate_templates', 'public');
        $data['certificate_template_path'] = $path;
    }

    $event->update($data);

    return redirect()->route('superadmin.events.dashboard', $id)
        ->with('success', 'Pengaturan sertifikat digital berhasil diperbarui!');
}

public function storeAttendanceFormSchema(Request $request, $id)
{
    $request->validate([
        'field_name' => 'required|string|max:150',
        'field_type' => 'required|in:text,textarea,number,select,file',
        'field_options' => 'nullable|string|max:500',
    ]);
    $event = Event::findOrFail($id);
    $this->authorizeEventAccess($event);

    $options = [];
    if ($request->field_type === 'select' && $request->filled('field_options')) {
        $options = array_values(array_filter(array_map('trim', explode(',', (string) $request->field_options))));
    }

    $schema = $event->attendance_form_schema ?? [];
    $schema[] = [
        'name' => trim($request->field_name),
        'type' => $request->field_type,
        'options' => $options,
        'required' => $request->has('is_required')
    ];

    $event->update(['attendance_form_schema' => $schema]);
    return redirect()->back()->with('success', 'Pertanyaan Angket / Survey Kepuasan berhasil ditambahkan!');
}

public function deleteAttendanceFormSchema($id, $index)
{
    $event = Event::findOrFail($id);
    $schema = $event->attendance_form_schema ?? [];

    if (isset($schema[$index])) {
        unset($schema[$index]);
    }

    $event->update(['attendance_form_schema' => array_values($schema)]);
    return redirect()->route('superadmin.events.dashboard', $id)->with('success', 'Atribut Formulir Absensi berhasil dicabut.');
}

    public function scanCheckin(Request $request, $ticketNumber)
    {
        $registration = EventRegistration::with('event')->where('ticket_number', $ticketNumber)->first();

        if (!$registration) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Tiket tidak ditemukan untuk event ini.']);
            }
            abort(404, 'Tiket tidak ditemukan.');
        }

        $name = $registration->user ? $registration->user->name : $registration->guest_name;

        // Atomic single-scan check-in: hanya boleh tercatat 1 kali
        $markedNow = EventRegistration::where('id', $registration->id)
            ->whereNull('attended_at')
            ->update(['attended_at' => now()]);

        if ($markedNow === 0) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'already_attended' => true,
                    'name' => $name,
                    'ticket' => $ticketNumber,
                    'attended_at' => optional($registration->attended_at)->format('H:i:s'),
                    'message' => "Tiket {$ticketNumber} atas nama {$name} sudah melakukan absensi sebelumnya (Scan QR hanya berlaku 1 kali)."
                ]);
            }

            return view('superadmin.event.scan-success', [
                'registration' => $registration,
                'name' => $name,
                'event' => $registration->event,
                'alreadyAttended' => true,
            ]);
        }

        $registration->refresh();

        $certResult = null;
        $event = $registration->event;
        if ($event && $event->is_certificate_open && $event->auto_share_certificate) {
            $certResult = EventTicketDeliveryService::issueAndShareCertificate($registration);
        }

        if ($request->wantsJson() || $request->ajax()) {
            $message = ($event && $event->is_certificate_open && $event->auto_share_certificate)
                ? "Absensi {$name} ({$ticketNumber}) berhasil dicatat & piagam otomatis diterbitkan!"
                : "Absensi {$name} ({$ticketNumber}) berhasil dicatat! Sertifikat dapat diklaim setelah kegiatan selesai.";

            return response()->json([
                'success' => true,
                'already_attended' => false,
                'name' => $name,
                'ticket' => $ticketNumber,
                'certificate_token' => $certResult['token'] ?? null,
                'certificate_released' => (bool) ($event && $event->is_certificate_open && $event->auto_share_certificate),
                'message' => $message,
            ]);
        }

        return view('superadmin.event.scan-success', [
            'registration' => $registration,
            'name' => $name,
            'event' => $registration->event
        ]);
    }

    public function updateAttendanceSettings(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $request->validate([
            'attendance_method' => 'required|in:scan,token,form',
        ]);

        $event->update([
            'attendance_method' => $request->attendance_method,
            'attendance_require_ticket' => $request->has('attendance_require_ticket') ? (bool)$request->attendance_require_ticket : false
        ]);

        return redirect()->route('superadmin.events.dashboard', $id)->with('success', 'Metode & Kebijakan Absensi berhasil diperbarui!');
    }

    public function toggleCertificateRelease($id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $opening = !$event->is_certificate_open;
        $data = ['is_certificate_open' => $opening];

        if ($opening && empty($event->certificate_redeem_token)) {
            $data['certificate_redeem_token'] = $event->attendance_token ?: ('CERT-' . strtoupper(substr(md5(uniqid('', true)), 0, 5)));
        }

        $event->update($data);

        $msg = $opening
            ? 'Kegiatan ditandai selesai & tautan klaim/redeem sertifikat resmi dibuka! Token Redeem: ' . ($event->fresh()->certificate_redeem_token ?? '-')
            : 'Klaim/redeem sertifikat ditutup sementara.';

        return redirect()->back()->with('success', $msg);
    }

    public function updateCertificateRedeemSettings(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $this->authorizeEventAccess($event);

        $validated = $request->validate([
            'certificate_redeem_mode' => 'required|in:token,survey,both,either',
            'certificate_redeem_token' => 'nullable|string|max:64',
        ]);

        $mode = $validated['certificate_redeem_mode'];
        $token = trim((string) ($validated['certificate_redeem_token'] ?? ''));

        if (in_array($mode, ['token', 'both', 'either'], true) && $token === '') {
            $token = $event->certificate_redeem_token
                ?: ($event->attendance_token ?: ('CERT-' . strtoupper(substr(md5(uniqid('', true)), 0, 5))));
        }

        $event->update([
            'certificate_redeem_mode' => $mode,
            'certificate_redeem_token' => $token !== '' ? strtoupper($token) : $event->certificate_redeem_token,
            'is_certificate_open' => $request->boolean('is_certificate_open'),
        ]);

        return redirect()->back()->with('success', 'Pengaturan syarat redeem sertifikat berhasil disimpan!');
    }

    public function showScanner($id)
    {
        $event = Event::findOrFail($id);
        return view('superadmin.event.scanner', compact('event'));
    }
}
