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
            'status' => 'published',
            'registration_type' => 'public',
            'auto_share_certificate' => true,
            'form_schema' => [],
        ]);

        $this->post("/events/{$event->id}/register", [
            'guest_name' => 'Budi Santoso',
            'guest_email' => 'budi@example.com',
            'guest_phone' => '085611223344',
        ])->assertRedirect();

        $reg = EventRegistration::where('guest_email', 'budi@example.com')->firstOrFail();
        $this->assertEquals('pending', $reg->payment_status);
        $this->assertEquals(50000, $reg->total_amount);

        // Halaman checkout dapat diakses
        $this->get(route('public.events.checkout', $reg->ticket_number))
            ->assertStatus(200)
            ->assertSee('50.000');

        // Konfirmasi pembayaran checkout publik
        $this->post(route('public.events.checkout.confirm', $reg->ticket_number), [
            'payment_method' => 'qris',
        ])->assertRedirect(route('public.events.ticket', $reg->ticket_number));

        $reg->refresh();
        $this->assertEquals('paid', $reg->payment_status);
        $this->assertNotNull($reg->paid_at);
        $this->assertNotNull($reg->wa_sent_at);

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
}
