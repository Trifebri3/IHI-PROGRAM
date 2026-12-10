<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\EventTicketDeliveryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PesertaEventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::where('status', 'published')
            ->withCount(['registrations as registrations_count' => function ($q) {
                $q->where('payment_status', '!=', 'cancelled');
            }]);

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->sort === 'soonest') {
            $query->orderBy('event_date', 'asc');
        } elseif ($request->sort === 'latest') {
            $query->orderBy('created_at', 'desc');
        } else {
            $query->orderBy('id', 'desc');
        }

        $events = $query->get();

        $myRegistrations = EventRegistration::where('user_id', auth()->id())
            ->where('payment_status', '!=', 'cancelled')
            ->get()
            ->keyBy('event_id');

        $myJoinedEvents = $myRegistrations->keys()->toArray();

        return view('pesertabiasa.event.index', compact('events', 'myRegistrations', 'myJoinedEvents'));
    }

    public function showRegisterForm($id)
    {
        $event = Event::findOrFail($id);
        $existing = EventRegistration::where('user_id', auth()->id())
            ->where('event_id', $id)
            ->where('payment_status', '!=', 'cancelled')
            ->first();

        if ($existing) {
            return redirect()->route('events.dashboard', $id)->with('info', 'Anda sudah terdaftar di acara ini.');
        }

        $slugOrId = $event->slug ?: $event->id;
        if ($event->registration_type === 'form_ihi') {
            return redirect()->route('public.events.form_ihi', $slugOrId);
        }

        return redirect()->route('public.events.show', $slugOrId);
    }

    public function submitRegistration(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $rules = [];
        foreach ($event->form_schema ?? [] as $index => $field) {
            $inputName = 'field_' . $index;
            $isRequired = !empty($field['required']);
            $rules[$inputName] = $isRequired ? 'required' : 'nullable';
            $rules[$inputName] .= ($field['type'] === 'file')
                ? '|file|mimes:pdf,jpg,jpeg,png,webp|max:5120'
                : (($field['type'] === 'number') ? '|numeric' : '|string|max:1000');
        }
        $request->validate($rules);

        $processedValues = [];
        foreach ($event->form_schema ?? [] as $index => $field) {
            $inputName = 'field_' . $index;
            $value = ($field['type'] === 'file' && $request->hasFile($inputName))
                ? $request->file($inputName)->store('event_submissions/' . $id, 'public')
                : $request->input($inputName);

            $processedValues[] = [
                'label' => $field['name'],
                'type' => $field['type'],
                'value' => $value,
            ];
        }

        $ticketPrice = (int) ($event->ticket_price ?? 0);

        $txResult = DB::transaction(function () use ($id, $processedValues, $ticketPrice) {
            $lockedEvent = Event::where('id', $id)->lockForUpdate()->firstOrFail();
            $activeCount = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('payment_status', '!=', 'cancelled')
                ->count();

            if ($activeCount >= $lockedEvent->quota) {
                return ['error' => 'Kuota pendaftaran acara sudah penuh!'];
            }

            $exists = EventRegistration::where('user_id', auth()->id())
                ->where('event_id', $lockedEvent->id)
                ->where('payment_status', '!=', 'cancelled')
                ->exists();
            if ($exists) {
                return ['error' => 'Anda sudah terdaftar di acara ini.'];
            }

            do {
                $ticketNumber = 'IHI-EVT-' . strtoupper(Str::random(8));
            } while (EventRegistration::where('ticket_number', $ticketNumber)->exists());

            $registration = EventRegistration::create([
                'user_id' => auth()->id(),
                'event_id' => $lockedEvent->id,
                'ticket_number' => $ticketNumber,
                'ticket_tier' => $ticketPrice > 0 ? 'Reguler' : 'Gratis',
                'payment_status' => $ticketPrice > 0 ? 'pending' : 'free',
                'total_amount' => $ticketPrice,
                'paid_at' => $ticketPrice > 0 ? null : now(),
                'form_values' => $processedValues,
            ]);

            return ['registration' => $registration];
        });

        if (isset($txResult['error'])) {
            return redirect()->route('events.catalog')->with('error', $txResult['error']);
        }

        /** @var EventRegistration $registration */
        $registration = $txResult['registration'];

        if ($registration->payment_status === 'pending') {
            return redirect()->route('public.events.checkout', $registration->ticket_number)
                ->with('info', 'Tiket Anda berhasil dipesan! Silakan unggah bukti pembayaran agar di-ACC panitia.');
        }

        EventTicketDeliveryService::dispatchTicketNotifications($registration);

        return redirect()->route('events.dashboard', $id)
            ->with('success', 'Pendaftaran berhasil! E-Tiket & QR Code telah dikirim ke Email dan WhatsApp Anda.');
    }

    public function showDashboard($id)
    {
        $event = Event::findOrFail($id);

        $myRegistration = EventRegistration::where('user_id', auth()->id())
            ->where('event_id', $id)
            ->where('payment_status', '!=', 'cancelled')
            ->firstOrFail();

        $ticketNumber = EventTicketDeliveryService::ensureTicketNumber($myRegistration);
        $qrCodeUri = null;
        if (in_array($myRegistration->payment_status, ['free', 'paid'], true)) {
            $qrCodeUri = EventTicketDeliveryService::buildTicketQrDataUri($ticketNumber);
        }

        return view('pesertabiasa.event.dashboard', compact('event', 'myRegistration', 'qrCodeUri'));
    }

    public function submitAttendance(Request $request, $id)
    {
        $request->validate(['token_input' => 'required|string']);
        $event = Event::findOrFail($id);

        if (!$event->is_attendance_open || empty($event->attendance_token)) {
            return redirect()->route('events.dashboard', $id)->with('error', 'Sesi pengisian token absensi belum dibuka oleh panitia!');
        }

        if (strtoupper(trim($request->token_input)) !== strtoupper($event->attendance_token)) {
            return redirect()->route('events.dashboard', $id)->with('error', 'Kode Token salah! Presensi gagal diverifikasi.');
        }

        $registration = EventRegistration::where('user_id', auth()->id())
            ->where('event_id', $id)
            ->where('payment_status', '!=', 'cancelled')
            ->firstOrFail();

        $registration->update(['attended_at' => now()]);
        EventTicketDeliveryService::issueAndShareCertificate($registration);

        return redirect()->route('events.dashboard', $id)
            ->with('success', 'Absensi berhasil! Kehadiran tercatat dan piagam digital otomatis diterbitkan.');
    }

    public function printCertificate($id)
    {
        $event = Event::findOrFail($id);

        $myRegistration = EventRegistration::where('user_id', auth()->id())
            ->where('event_id', $id)
            ->whereNotNull('attended_at')
            ->firstOrFail();

        if (!empty($myRegistration->certificate_token) && !$event->certificate_template_path) {
            return redirect()->route('public.events.certificate', $myRegistration->certificate_token);
        }

        if (!$event->certificate_template_path) {
            return redirect()->route('events.dashboard', $id)->with('error', 'Panitia belum menerbitkan dokumen berkas piagam penghargaan.');
        }

        $certNumber = 'CERT-' . str_pad($myRegistration->id, 4, '0', STR_PAD_LEFT) . '-' . str_pad($event->id, 2, '0', STR_PAD_LEFT) . '-' . date('Y', strtotime($event->event_date));

        return view('pesertabiasa.event.certificate_print', compact('event', 'myRegistration', 'certNumber'));
    }
}
