<?php

namespace App\Services;

use App\Models\EventRegistration;
use App\Models\UserBiodataValue;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EventTicketDeliveryService
{
    /**
     * Pastikan registrasi lama maupun baru selalu memiliki nomor tiket unik.
     */
    public static function ensureTicketNumber(EventRegistration $registration): string
    {
        if (!empty($registration->ticket_number)) {
            return $registration->ticket_number;
        }

        do {
            $ticket = 'IHI-EVT-' . strtoupper(Str::random(8));
        } while (EventRegistration::where('ticket_number', $ticket)->exists());

        $registration->forceFill(['ticket_number' => $ticket])->saveQuietly();

        return $ticket;
    }

    /**
     * Ambil nama, email, dan nomor WhatsApp peserta (mendukung akun terdaftar & tamu publik).
     */
    public static function resolveAttendeeContact(EventRegistration $registration): array
    {
        $registration->loadMissing(['user', 'event']);
        $user = $registration->user;

        $name = $user ? $user->name : ($registration->guest_name ?? 'Peserta Event');
        $email = $user ? $user->email : $registration->guest_email;
        $phone = $registration->guest_phone;

        if ($user && empty($phone)) {
            $phone = UserBiodataValue::where('user_id', $user->id)
                ->whereHas('biodataField', function ($query) {
                    $query->where('name', 'like', '%hp%')
                        ->orWhere('name', 'like', '%whatsapp%')
                        ->orWhere('name', 'like', '%wa%')
                        ->orWhere('name', 'like', '%telepon%')
                        ->orWhere('name', 'like', '%phone%');
                })
                ->value('value');
        }

        return [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
        ];
    }

    /**
     * Hasilkan QR Code Data URI untuk check-in tiket.
     */
    public static function buildTicketQrDataUri(string $ticketNumber): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::L,
            'scale' => 5,
            'imageBase64' => true,
        ]);
        $qrcode = new QRCode($options);
        $scanUrl = route('superadmin.events.scan-checkin', $ticketNumber);

        return $qrcode->render($scanUrl);
    }

    /**
     * Kirim E-Tiket resmi ke Email dan WhatsApp (Fonnte).
     */
    public static function dispatchTicketNotifications(EventRegistration $registration): array
    {
        $registration->loadMissing(['event', 'user']);
        $ticketNumber = self::ensureTicketNumber($registration);
        $event = $registration->event;
        $contact = self::resolveAttendeeContact($registration);
        $ticketUrl = route('public.events.ticket', $ticketNumber);
        $attendanceUrl = route('public.events.attendance', $event->id);
        $dateText = date('d M Y', strtotime($event->event_date));

        $emailSent = false;
        $waSent = false;

        // 1. Kirim E-Tiket via Email
        if (($event->email_notification_enabled ?? true) && !empty($contact['email'])) {
            try {
                $qrDataUri = self::buildTicketQrDataUri($registration->ticket_number);
                $priceLabel = $registration->total_amount > 0
                    ? 'Rp ' . number_format($registration->total_amount, 0, ',', '.')
                    : 'Gratis (Free Pass)';
                $tierLabel = $registration->ticket_tier ?: 'Reguler';

                Mail::send([], [], function ($message) use ($contact, $registration, $event, $qrDataUri, $ticketUrl, $attendanceUrl, $dateText, $priceLabel, $tierLabel) {
                    $safeName = e($contact['name']);
                    $safeTitle = e($event->title);
                    $safeLoc = e($event->location);
                    $safeTicket = e($registration->ticket_number);

                    $message->to($contact['email'], $contact['name'])
                        ->subject("E-Tiket Event: {$event->title} [{$registration->ticket_number}]")
                        ->html("
                            <div style='font-family: \"Plus Jakarta Sans\", Arial, sans-serif; padding: 28px; max-width: 600px; margin: auto; border: 1px solid #e2e8f0; border-radius: 20px; background: #ffffff; color: #1e293b;'>
                                <div style='text-align: center; margin-bottom: 18px;'>
                                    <span style='font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #047857; background: #ecfdf5; padding: 6px 16px; border-radius: 9999px; border: 1px solid #a7f3d0;'>Institut Hijau Indonesia</span>
                                </div>
                                <h2 style='text-align: center; font-size: 20px; font-weight: 800; margin: 8px 0 4px; color: #0f172a;'>E-Tiket Event Anda Siap!</h2>
                                <p style='text-align: center; font-size: 13px; color: #475569; margin-top: 0;'>Halo <strong>{$safeName}</strong>, berikut detail tiket resmi Anda:</p>

                                <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px; margin: 18px 0;'>
                                    <div style='font-size: 15px; font-weight: 800; color: #047857; margin-bottom: 8px;'>{$safeTitle}</div>
                                    <p style='margin: 4px 0; font-size: 12px;'><strong>Nomor Tiket:</strong> <span style='font-family: monospace; font-weight: 800; color: #047857;'>{$safeTicket}</span></p>
                                    <p style='margin: 4px 0; font-size: 12px;'><strong>Kategori / Biaya:</strong> {$tierLabel} ({$priceLabel})</p>
                                    <p style='margin: 4px 0; font-size: 12px;'><strong>Jadwal:</strong> {$dateText} pukul {$event->event_time} WIB</p>
                                    <p style='margin: 4px 0; font-size: 12px;'><strong>Lokasi / Akses:</strong> {$safeLoc}</p>
                                </div>

                                <div style='text-align: center; margin: 18px 0;'>
                                    <img src='{$qrDataUri}' alt='QR Check-In' style='width: 175px; height: 175px; border: 1px solid #cbd5e1; padding: 8px; border-radius: 12px;' />
                                    <p style='font-size: 11px; color: #64748b; margin-top: 8px;'>Tunjukkan QR Code ini kepada petugas saat check-in kehadiran.</p>
                                </div>

                                <div style='text-align: center; margin-top: 20px;'>
                                    <a href='{$ticketUrl}' style='display: inline-block; background: #059669; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 12px; padding: 12px 22px; border-radius: 10px; margin: 4px;'>Buka E-Tiket Digital</a>
                                    <a href='{$attendanceUrl}' style='display: inline-block; background: #0f172a; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 12px; padding: 12px 22px; border-radius: 10px; margin: 4px;'>Link Absensi & Piagam</a>
                                </div>
                            </div>
                        ");
                });

                $emailSent = true;
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email E-Tiket: ' . $e->getMessage(), [
                    'ticket_number' => $registration->ticket_number,
                ]);
            }
        }

        // 2. Kirim E-Tiket via WhatsApp (Fonnte)
        if (($event->whatsapp_notification_enabled ?? true) && !empty($contact['phone'])) {
            $waMessage = "*E-TIKET RESMI - INSTITUT HIJAU INDONESIA*\n\n"
                . "Halo *{$contact['name']}*,\n"
                . "Pendaftaran Anda untuk kegiatan *{$event->title}* telah terkonfirmasi.\n\n"
                . "Detail Tiket:\n"
                . "• No. Tiket: *{$registration->ticket_number}*\n"
                . "• Tanggal: {$dateText} ({$event->event_time} WIB)\n"
                . "• Lokasi/Link: {$event->location}\n\n"
                . "Lihat E-Tiket & QR Code Check-in:\n{$ticketUrl}\n\n"
                . "Link Absensi & Klaim Piagam:\n{$attendanceUrl}\n\n"
                . "_Pesan otomatis dari Care Institut Hijau Indonesia_";

            $waRes = FonnteWhatsAppService::sendMessage($contact['phone'], $waMessage);
            $waSent = (bool) ($waRes['success'] ?? false);
        }

        $registration->forceFill([
            'email_sent_at' => $emailSent ? now() : $registration->email_sent_at,
            'wa_sent_at' => $waSent ? now() : $registration->wa_sent_at,
        ])->save();

        $invitationSent = false;
        if (in_array($event->event_mode ?? 'offline', ['online', 'hybrid'], true)) {
            $invitationSent = self::sendOnlineInvitationEmail($registration);
        }

        return [
            'email_sent' => $emailSent,
            'wa_sent' => $waSent,
            'invitation_sent' => $invitationSent,
        ];
    }

    /**
     * Kirim Email Undangan Resmi (untuk kegiatan Online / Hybrid) dengan kata-kata yang dapat diatur Admin.
     */
    public static function sendOnlineInvitationEmail(EventRegistration $registration): bool
    {
        $registration->loadMissing(['event', 'user']);
        $ticketNumber = self::ensureTicketNumber($registration);
        $event = $registration->event;
        $contact = self::resolveAttendeeContact($registration);

        if (!($event->email_notification_enabled ?? true) || empty($contact['email'])) {
            return false;
        }

        $dateText = date('d M Y', strtotime($event->event_date));
        $meetingLink = $event->online_meeting_link ?: $event->location;
        $categoryLabel = ucfirst($event->event_category ?: 'Kegiatan');

        $defaultSubject = "Undangan Resmi {$categoryLabel} Online: {$event->title}";
        $defaultBody = "Halo {nama},\n\n"
            . "Anda diundang untuk mengikuti {$categoryLabel} Online \"{judul_event}\" yang diselenggarakan oleh Institut Hijau Indonesia.\n\n"
            . "Jadwal: {tanggal} pukul {waktu} WIB\n"
            . "Nomor Tiket: {nomor_tiket}\n"
            . "Tautan Pertemuan: {link_meeting}\n\n"
            . "Mohon bergabung tepat waktu sebelum acara dimulai. Terima kasih!";

        $replacements = [
            '{nama}' => $contact['name'],
            '{judul_event}' => $event->title,
            '{kategori}' => $categoryLabel,
            '{tanggal}' => $dateText,
            '{waktu}' => $event->event_time,
            '{lokasi}' => $event->location,
            '{link_meeting}' => $meetingLink,
            '{nomor_tiket}' => $ticketNumber,
        ];

        $subject = strtr(trim((string) ($event->invitation_subject ?: $defaultSubject)), $replacements);
        $rawBody = trim((string) ($event->invitation_body ?: $defaultBody));
        $formattedBodyHtml = nl2br(e(strtr($rawBody, $replacements)));
        $ticketUrl = route('public.events.ticket', $ticketNumber);

        try {
            Mail::send([], [], function ($message) use ($contact, $subject, $formattedBodyHtml, $meetingLink, $ticketUrl, $categoryLabel, $event) {
                $safeTitle = e($event->title);
                $safeMeeting = e($meetingLink);
                $isUrl = filter_var($meetingLink, FILTER_VALIDATE_URL) !== false;

                $meetingButtonHtml = $isUrl
                    ? "<a href='{$safeMeeting}' style='display: inline-block; background: #059669; color: #ffffff; text-decoration: none; font-weight: 800; font-size: 13px; padding: 13px 24px; border-radius: 12px; margin: 4px;'>Gabung Ruang Meeting Online &rarr;</a>"
                    : '';

                $message->to($contact['email'], $contact['name'])
                    ->subject($subject)
                    ->html("
                        <div style='font-family: \"Plus Jakarta Sans\", Arial, sans-serif; padding: 28px; max-width: 600px; margin: auto; border: 1px solid #e2e8f0; border-radius: 20px; background: #ffffff; color: #1e293b;'>
                            <div style='text-align: center; margin-bottom: 16px;'>
                                <span style='font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #047857; background: #ecfdf5; padding: 6px 16px; border-radius: 9999px; border: 1px solid #a7f3d0;'>Undangan {$categoryLabel} Online</span>
                            </div>
                            <h2 style='text-align: center; font-size: 19px; font-weight: 800; color: #0f172a; margin-bottom: 16px;'>{$safeTitle}</h2>
                            <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; font-size: 13px; line-height: 1.7; color: #334155;'>
                                {$formattedBodyHtml}
                            </div>
                            <div style='text-align: center; margin-top: 22px;'>
                                {$meetingButtonHtml}
                                <a href='{$ticketUrl}' style='display: inline-block; background: #0f172a; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 12px; padding: 12px 20px; border-radius: 12px; margin: 4px;'>Lihat E-Tiket Saya</a>
                            </div>
                        </div>
                    ");
            });

            $registration->forceFill([
                'invitation_sent_at' => now(),
            ])->saveQuietly();

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email undangan online: ' . $e->getMessage(), [
                'ticket_number' => $registration->ticket_number,
            ]);
            return false;
        }
    }

    /**
     * Terbitkan token piagam & kirim otomatis (Auto-Share Piagam) ke Email & WhatsApp setelah peserta hadir.
     */
    public static function issueAndShareCertificate(EventRegistration $registration): array
    {
        $registration->loadMissing(['event', 'user']);
        $event = $registration->event;

        if (empty($registration->certificate_token)) {
            $registration->certificate_token = 'PIAGAM-' . strtoupper(Str::random(12));
        }

        $registration->is_eligible_for_certificate = true;
        $registration->save();

        if (!($event->auto_share_certificate ?? true)) {
            return ['shared' => false, 'token' => $registration->certificate_token];
        }

        if ($registration->certificate_shared_at) {
            return ['shared' => true, 'already_shared' => true, 'token' => $registration->certificate_token];
        }

        $contact = self::resolveAttendeeContact($registration);
        $certificateUrl = route('public.events.certificate', $registration->certificate_token);

        $emailShared = false;
        $waShared = false;

        if (($event->email_notification_enabled ?? true) && !empty($contact['email'])) {
            try {
                Mail::send([], [], function ($message) use ($contact, $event, $certificateUrl) {
                    $safeName = e($contact['name']);
                    $safeTitle = e($event->title);
                    $message->to($contact['email'], $contact['name'])
                        ->subject("Piagam Digital Anda Telah Terbit: {$event->title}")
                        ->html("
                            <div style='font-family: Arial, sans-serif; padding: 28px; max-width: 600px; margin: auto; border: 1px solid #e2e8f0; border-radius: 20px; background: #ffffff;'>
                                <h2 style='color: #047857; margin-top: 0;'>Selamat, {$safeName}!</h2>
                                <p style='font-size: 14px; color: #334155;'>Terima kasih telah menghadiri kegiatan <strong>{$safeTitle}</strong>. Kehadiran Anda telah tercatat dan piagam digital Anda siap diakses serta dibagikan:</p>
                                <div style='text-align: center; margin: 24px 0;'>
                                    <a href='{$certificateUrl}' style='display: inline-block; background: #059669; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 13px; padding: 13px 24px; border-radius: 12px;'>Lihat & Bagikan Piagam Digital</a>
                                </div>
                                <p style='font-size: 12px; color: #64748b;'>Tautan verifikasi resmi: {$certificateUrl}</p>
                            </div>
                        ");
                });
                $emailShared = true;
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email auto-share piagam: ' . $e->getMessage());
            }
        }

        if (($event->whatsapp_notification_enabled ?? true) && !empty($contact['phone'])) {
            $waMessage = "*PIAGAM DIGITAL TERBIT - INSTITUT HIJAU INDONESIA*\n\n"
                . "Selamat *{$contact['name']}*!\n"
                . "Kehadiran Anda pada kegiatan *{$event->title}* telah tercatat.\n\n"
                . "Akses, unduh, dan bagikan Piagam Resmi Anda melalui tautan berikut:\n"
                . "{$certificateUrl}\n\n"
                . "_Care Institut Hijau Indonesia_";

            $waRes = FonnteWhatsAppService::sendMessage($contact['phone'], $waMessage);
            $waShared = (bool) ($waRes['success'] ?? false);
        }

        if ($emailShared || $waShared) {
            $registration->forceFill(['certificate_shared_at' => now()])->save();
        }

        return [
            'shared' => $emailShared || $waShared,
            'email_shared' => $emailShared,
            'wa_shared' => $waShared,
            'token' => $registration->certificate_token,
            'url' => $certificateUrl,
        ];
    }
}
