<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventTicketingModuleTest extends TestCase
{
    use RefreshDatabase;

    private function ensureRoles(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Event Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Peserta', 'guard_name' => 'web']);
    }

    public function test_event_admin_rbac_restricts_peserta_and_allows_event_admin_own_events(): void
    {
        $this->ensureRoles();

        $peserta = User::factory()->create(['email_verified_at' => now()]);
        $peserta->assignRole('Peserta');

        $eventAdmin = User::factory()->create(['email_verified_at' => now()]);
        $eventAdmin->assignRole('Event Admin');

        $otherAdmin = User::factory()->create(['email_verified_at' => now()]);
        $otherAdmin->assignRole('Event Admin');

        $this->actingAs($peserta)
            ->get('/event-admin/events')
            ->assertStatus(403);

        $response = $this->actingAs($eventAdmin)->post('/event-admin/events/store', [
            'title' => 'Green Youth Summit 2026',
            'location' => 'Jakarta Convention Center',
            'event_date' => now()->addDays(7)->toDateString(),
            'event_time' => '09:00',
            'quota' => 50,
            'ticket_price' => 75000,
            'status' => 'draft',
            'registration_type' => 'public',
        ]);

        $response->assertRedirect();
        $event = Event::where('title', 'Green Youth Summit 2026')->firstOrFail();
        $this->assertEquals($eventAdmin->id, $event->created_by);
        $this->assertEquals(75000, $event->ticket_price);
        $this->assertEquals('draft', $event->status);

        // Event Admin lain tidak boleh mengakses event milik eventAdmin
        $this->actingAs($otherAdmin)
            ->get("/event-admin/events/{$event->id}/dashboard")
            ->assertStatus(403);
    }

    public function test_realtime_ticket_availability_api_and_overbooking_prevention(): void
    {
        $event = Event::create([
            'title' => 'Workshop Iklim Terbatas',
            'location' => 'Zoom Meeting',
            'event_date' => now()->addDays(3)->toDateString(),
            'event_time' => '13:00',
            'quota' => 1,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'public',
            'form_schema' => [],
        ]);

        $this->getJson("/api/v1/events/{$event->id}/availability")
            ->assertStatus(200)
            ->assertJsonPath('data.remaining_quota', 1)
            ->assertJsonPath('data.is_sold_out', false);

        Http::fake(['https://api.fonnte.com/*' => Http::response(['status' => true], 200)]);

        // Pendaftar pertama berhasil
        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Peserta Pertama',
            'guest_email' => 'pertama@example.com',
            'guest_phone' => '081234567890',
        ])->assertRedirect();

        // Sync API menolak permintaan tiket kedua (409)
        $this->postJson("/api/v1/events/{$event->id}/sync", ['quantity' => 1])
            ->assertStatus(409)
            ->assertJsonPath('data.available', false)
            ->assertJsonPath('data.remaining_quota', 0);

        // Pendaftar kedua via web dicegah (tidak terjadi overbooking)
        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Peserta Kedua',
            'guest_email' => 'kedua@example.com',
            'guest_phone' => '081234567891',
        ])->assertRedirect();

        $this->assertEquals(1, EventRegistration::where('event_id', $event->id)->count());
    }

    public function test_public_free_registration_with_custom_form_sends_eticket_to_email_and_whatsapp(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true, 'detail' => 'sent'], 200),
        ]);

        $event = Event::create([
            'title' => 'Webinar Ekologi Kota',
            'location' => 'https://meet.google.com/ihi-webinar',
            'event_date' => now()->addDays(5)->toDateString(),
            'event_time' => '19:30',
            'quota' => 100,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'public',
            'form_schema' => [
                ['name' => 'Asal Komunitas', 'type' => 'text', 'required' => true],
            ],
        ]);

        $response = $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Siti Lestari',
            'guest_email' => 'siti@example.com',
            'guest_phone' => '081298765432',
            'field_0' => 'Komunitas Hijau Bandung',
        ]);

        $reg = EventRegistration::where('guest_email', 'siti@example.com')->firstOrFail();
        $response->assertRedirect(route('public.events.ticket', $reg->ticket_number));

        $this->assertEquals('free', $reg->payment_status);
        $this->assertNotNull($reg->wa_sent_at);
        $this->assertNotNull($reg->email_sent_at);
        $this->assertEquals('Komunitas Hijau Bandung', $reg->form_values[0]['value']);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', config('services.fonnte.token'))
                && ($request['target'] ?? '') === '6281298765432'
                && str_contains($request['message'] ?? '', 'E-TIKET RESMI');
        });
    }

    public function test_public_paid_checkout_flow_and_auto_share_piagam_on_checkin(): void
    {
        $this->ensureRoles();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('Super Admin');

        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $event = Event::create([
            'title' => 'Bootcamp Kepemimpinan Hijau',
            'location' => 'Bandung Eco Hub',
            'event_date' => now()->addDays(10)->toDateString(),
            'event_time' => '08:30',
            'quota' => 25,
            'ticket_price' => 50000,
            'bank_name' => 'Bank Syariah Indonesia (BSI)',
            'bank_account_number' => '7123456789',
            'bank_account_name' => 'Institut Hijau Indonesia',
            'status' => 'published',
            'registration_type' => 'public',
            'auto_share_certificate' => true,
            'form_schema' => [],
        ]);

        // Katalog publik /events menampilkan event
        $this->get(route('public.events.index'))
            ->assertStatus(200)
            ->assertSee('Bootcamp Kepemimpinan Hijau');

        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi@example.com',
            'guest_phone' => '085611223344',
        ])->assertRedirect();

        $reg = EventRegistration::where('guest_email', 'budi@example.com')->firstOrFail();
        $this->assertEquals('pending', $reg->payment_status);
        $this->assertEquals(50000, $reg->total_amount);

        // Halaman checkout menampilkan info rekening tujuan
        $this->get(route('public.events.checkout', $reg->ticket_number))
            ->assertStatus(200)
            ->assertSee('50.000')
            ->assertSee('7123456789')
            ->assertSee('Bank Syariah Indonesia (BSI)');

        // Submit tanpa bukti transfer ditolak validasi
        $this->post(route('public.events.checkout.confirm', $reg->ticket_number), [
            'payment_method' => 'transfer_bank',
        ])->assertSessionHasErrors('payment_proof');

        // Unggah bukti transfer valid -> status menjadi waiting_approval (Menunggu ACC)
        \Illuminate\Support\Facades\Storage::fake('public');
        $proofFile = \Illuminate\Http\UploadedFile::fake()->image('bukti-transfer.jpg');

        $this->post(route('public.events.checkout.confirm', $reg->ticket_number), [
            'payment_method' => 'transfer_bank',
            'payment_reference' => 'TRX-BSI-001',
            'payment_proof' => $proofFile,
        ])->assertRedirect(route('public.events.checkout', $reg->ticket_number));

        $reg->refresh();
        $this->assertEquals('waiting_approval', $reg->payment_status);
        $this->assertNotNull($reg->payment_proof_path);
        $this->assertNull($reg->wa_sent_at);

        // Admin ACC pembayaran -> status paid & E-Tiket terkirim ke Email + WA
        $this->actingAs($admin)
            ->post(route('superadmin.events.payment.confirm', [$event->id, $reg->id]))
            ->assertRedirect();

        $reg->refresh();
        $this->assertEquals('paid', $reg->payment_status);
        $this->assertNotNull($reg->paid_at);
        $this->assertNotNull($reg->wa_sent_at);
        $this->assertNotNull($reg->email_sent_at);

        // Check-in scanner mencatat kehadiran & auto-share piagam
        $this->actingAs($admin)
            ->getJson(route('superadmin.events.scan-checkin', $reg->ticket_number))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $reg->refresh();
        $this->assertNotNull($reg->attended_at);
        $this->assertTrue($reg->is_eligible_for_certificate);
        $this->assertNotNull($reg->certificate_token);
        $this->assertNotNull($reg->certificate_shared_at);

        // Halaman piagam publik dapat diakses dan dibagikan
        $this->get(route('public.events.certificate', $reg->certificate_token))
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee($reg->certificate_token);
    }

    public function test_online_seminar_with_identity_required_and_custom_invitation_email(): void
    {
        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        $event = Event::create([
            'title' => 'Sosialisasi Ekosistem Hijau Nasional',
            'event_category' => 'sosialisasi',
            'event_mode' => 'online',
            'location' => 'Zoom Meeting Resmi IHI',
            'online_meeting_link' => 'https://zoom.us/j/9988776655',
            'event_date' => now()->addDays(4)->toDateString(),
            'event_time' => '10:00',
            'quota' => 200,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'identity_required',
            'invitation_subject' => 'Undangan Khusus {nama} - {judul_event}',
            'invitation_body' => "Yth. {nama},\nSilakan hadir pada {judul_event} via tautan: {link_meeting}\nTiket Anda: {nomor_tiket}",
            'form_schema' => [],
        ]);

        // Wajib masukkan identitas (NIK & Instansi)
        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Rina Kartika',
            'guest_email' => 'rina@example.com',
            'guest_phone' => '081355667788',
        ])->assertSessionHasErrors(['identity_number', 'institution']);

        // Submit lengkap dengan identitas
        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Rina Kartika',
            'guest_email' => 'rina@example.com',
            'guest_phone' => '081355667788',
            'identity_number' => '3273010101990001',
            'institution' => 'Universitas Hijau',
        ])->assertRedirect();

        $reg = EventRegistration::where('guest_email', 'rina@example.com')->firstOrFail();
        $this->assertEquals('3273010101990001', $reg->form_values[0]['value']);
        $this->assertEquals('Universitas Hijau', $reg->form_values[1]['value']);
        $this->assertNotNull($reg->email_sent_at);

        // Pastikan hasil kirim undangan langsung juga berfungsi untuk admin
        $sent = \App\Services\EventTicketDeliveryService::sendOnlineInvitationEmail($reg);
        $this->assertTrue($sent);
    }

    public function test_form_ihi_inline_builder_and_public_form_submission(): void
    {
        $this->ensureRoles();

        $eventAdmin = User::factory()->create(['email_verified_at' => now()]);
        $eventAdmin->assignRole('Event Admin');

        Http::fake([
            'https://api.fonnte.com/*' => Http::response(['status' => true], 200),
        ]);

        // Buat event sekaligus dengan Form IHI langsung
        $this->actingAs($eventAdmin)->post('/event-admin/events/store', [
            'title' => 'Seminar Form IHI Terpadu',
            'event_category' => 'seminar',
            'event_mode' => 'online',
            'location' => 'Zoom Meeting',
            'event_date' => now()->addDays(6)->toDateString(),
            'event_time' => '14:00',
            'quota' => 100,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'form_ihi',
            'form_ihi_fields' => [
                ['name' => 'Kategori Peserta', 'type' => 'select', 'options' => 'Mahasiswa, Umum, Dosen', 'required' => 1],
                ['name' => 'Alasan Mengikuti', 'type' => 'textarea', 'required' => 1],
            ],
        ])->assertRedirect();

        $event = Event::where('title', 'Seminar Form IHI Terpadu')->firstOrFail();
        $this->assertEquals('form_ihi', $event->registration_type);
        $this->assertCount(2, $event->form_schema);
        $this->assertEquals(['Mahasiswa', 'Umum', 'Dosen'], $event->form_schema[0]['options']);

        // Simulasikan pengunjung publik (keluar dari sesi admin)
        auth()->logout();

        // Akses via ID numerik otomatis redirect 301 ke URL slug
        $this->get(route('public.events.show', $event->id))
            ->assertRedirect(route('public.events.show', $event->slug));

        // Halaman detail event (slug) mengarahkan ke Form IHI (slug)
        $this->get(route('public.events.show', $event->slug))
            ->assertStatus(200)
            ->assertSee(route('public.events.form_ihi', $event->slug));

        // Halaman Form IHI menampilkan pertanyaan yang dirakit langsung
        $this->get(route('public.events.form_ihi', $event->slug))
            ->assertStatus(200)
            ->assertSee('Kategori Peserta')
            ->assertSee('Mahasiswa')
            ->assertSee('Alasan Mengikuti');

        // Submit Form IHI
        $this->post(route('public.events.register', $event->id), [
            'guest_name' => 'Dewi Anggraini',
            'guest_email' => 'dewi@example.com',
            'guest_phone' => '081277889900',
            'field_0' => 'Mahasiswa',
            'field_1' => 'Ingin belajar aksi iklim bersama IHI.',
        ])->assertRedirect();

        $reg = EventRegistration::where('guest_email', 'dewi@example.com')->firstOrFail();
        $this->assertEquals('Mahasiswa', $reg->form_values[0]['value']);
        $this->assertEquals('Ingin belajar aksi iklim bersama IHI.', $reg->form_values[1]['value']);
    }

    public function test_events_catalog_route_is_not_shadowed_by_public_event_show(): void
    {
        $this->ensureRoles();
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('Peserta');

        Event::create([
            'title' => 'Event Katalog Peserta',
            'location' => 'Aula IHI',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '09:00',
            'quota' => 50,
            'status' => 'published',
            'registration_type' => 'public',
            'form_schema' => [],
        ]);

        $this->actingAs($user)
            ->withoutVite()
            ->withoutMiddleware([
                \App\Http\Middleware\EnsureProfileCompleted::class,
                \App\Http\Middleware\CheckProfileCompletion::class,
            ])
            ->get('/events/catalog')
            ->assertStatus(200)
            ->assertSee('Event Katalog Peserta');
    }

    public function test_peserta_event_room_displays_ticket_qr_online_link_and_issues_piagam_on_token_attendance(): void
    {
        $this->ensureRoles();
        Http::fake(['https://api.fonnte.com/*' => Http::response(['status' => true], 200)]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('Peserta');

        $event = Event::create([
            'title' => 'Seminar AIoT Nasional',
            'event_category' => 'seminar',
            'event_mode' => 'online',
            'location' => 'Zoom Meeting',
            'online_meeting_link' => 'https://zoom.us/j/123456789',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '10:00',
            'quota' => 50,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'public',
            'is_attendance_open' => true,
            'attendance_token' => 'EVT-9999',
            'form_schema' => [],
        ]);

        // Daftar melalui endpoint peserta
        $this->actingAs($user)
            ->withoutVite()
            ->withoutMiddleware([
                \App\Http\Middleware\EnsureProfileCompleted::class,
                \App\Http\Middleware\CheckProfileCompletion::class,
            ])
            ->post(route('events.register.store', $event->id), [])
            ->assertRedirect(route('events.dashboard', $event->id));

        $reg = EventRegistration::where('user_id', $user->id)->where('event_id', $event->id)->firstOrFail();
        $this->assertNotNull($reg->ticket_number);

        // Ruang Event menampilkan nomor tiket & link meeting online
        $this->actingAs($user)
            ->withoutVite()
            ->withoutMiddleware([
                \App\Http\Middleware\EnsureProfileCompleted::class,
                \App\Http\Middleware\CheckProfileCompletion::class,
            ])
            ->get(route('events.dashboard', $event->id))
            ->assertStatus(200)
            ->assertSee($reg->ticket_number)
            ->assertSee('https://zoom.us/j/123456789');

        // Isi token presensi -> otomatis terbit certificate_token
        $this->actingAs($user)
            ->withoutVite()
            ->withoutMiddleware([
                \App\Http\Middleware\EnsureProfileCompleted::class,
                \App\Http\Middleware\CheckProfileCompletion::class,
            ])
            ->post(route('events.attendance.verify', $event->id), [
                'token_input' => 'EVT-9999',
            ])->assertRedirect(route('events.dashboard', $event->id));

        $reg->refresh();
        $this->assertNotNull($reg->attended_at);
        $this->assertNotNull($reg->certificate_token);
    }

    public function test_fast_account_lookup_by_email_and_whatsapp_sends_eticket(): void
    {
        Http::fake(['https://api.fonnte.com/*' => Http::response(['status' => true], 200)]);

        $user = User::factory()->create([
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'email_verified_at' => now(),
        ]);

        $event = Event::create([
            'title' => 'Webinar Ekosistem Hijau',
            'location' => 'Zoom Meeting',
            'event_date' => now()->addDays(3)->toDateString(),
            'event_time' => '09:00',
            'quota' => 50,
            'ticket_price' => 0,
            'status' => 'published',
            'registration_type' => 'public',
            'form_schema' => [],
        ]);

        // Live auto-check endpoint
        $this->postJson(route('public.events.autofill_account'), ['email' => 'andi@example.com'])
            ->assertStatus(200)
            ->assertJson(['found' => true, 'name' => 'Andi Wijaya']);

        $this->postJson(route('public.events.autofill_account'), ['email' => 'tidakada@example.com'])
            ->assertStatus(200)
            ->assertJson(['found' => false]);

        // Daftar cepat pakai email & nomor WA -> E-Tiket terkirim
        $this->post(route('public.events.register_fast', $event->id), [
            'email' => 'andi@example.com',
            'nomor_hp' => '081234567890',
        ])->assertRedirect();

        $reg = EventRegistration::where('event_id', $event->id)->where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('081234567890', $reg->guest_phone);
        $this->assertNotNull($reg->wa_sent_at);
        $this->assertNotNull($reg->email_sent_at);
    }

    public function test_manual_single_invitation_endpoint_marks_invitation_sent_at(): void
    {
        $this->ensureRoles();
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('Super Admin');

        $event = Event::create([
            'title' => 'Seminar Batch Invitation',
            'event_category' => 'seminar',
            'event_mode' => 'online',
            'location' => 'Zoom Meeting',
            'online_meeting_link' => 'https://zoom.us/j/5555',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '10:00',
            'quota' => 50,
            'status' => 'published',
            'registration_type' => 'public',
            'form_schema' => [],
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Tamu Batch',
            'guest_email' => 'tamu.batch@example.com',
            'ticket_number' => 'IHI-EVT-BATCH01',
            'payment_status' => 'free',
        ]);

        $this->assertNull($reg->invitation_sent_at);

        $this->actingAs($admin)
            ->postJson(route('superadmin.events.invitations.send_one', [$event->id, $reg->id]))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'registration_id' => $reg->id]);

        // Pastikan halaman dashboard & scanner dapat dirender tanpa ParseError
        $this->actingAs($admin)
            ->withoutVite()
            ->get(route('superadmin.events.dashboard', $event->id))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->withoutVite()
            ->get(route('superadmin.events.scanner', $event->id))
            ->assertStatus(200);

        $reg->refresh();
        $this->assertNotNull($reg->invitation_sent_at);
    }
}
