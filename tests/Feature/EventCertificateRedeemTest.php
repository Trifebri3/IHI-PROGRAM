<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventCertificateRedeemTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@instituthijauindonesia.or.id',
            'password' => Hash::make('password123'),
            'status' => 'Super Admin',
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('Super Admin');
        return $admin;
    }

    private function createEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'title' => 'Seminar AIOT Regeneratif',
            'event_category' => 'seminar',
            'event_mode' => 'offline',
            'description' => 'Seminar tentang AIoT.',
            'location' => 'Jakarta',
            'event_date' => now()->addDays(2)->toDateString(),
            'event_time' => '09:00',
            'quota' => 100,
            'ticket_price' => 0,
            'registration_type' => 'public',
            'status' => 'published',
            'attendance_method' => 'scan',
            'attendance_require_ticket' => true,
            'is_certificate_open' => false,
            'certificate_redeem_mode' => 'both',
            'auto_share_certificate' => true,
            'whatsapp_notification_enabled' => false,
            'email_notification_enabled' => false,
        ], $overrides));
    }

    public function test_scan_checkin_does_not_issue_certificate_before_event_is_marked_finished(): void
    {
        $admin = $this->createSuperAdmin();
        $event = $this->createEvent(['is_certificate_open' => false]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Ridho',
            'guest_email' => 'ridho@example.com',
            'guest_phone' => '081234567890',
            'ticket_number' => 'IHI-EVT-STGQ2EEX',
            'payment_status' => 'paid',
            'form_values' => [],
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('superadmin.events.scan-checkin', $reg->ticket_number));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'certificate_released' => false,
            ]);

        $reg->refresh();
        $firstAttendedAt = $reg->attended_at;
        $this->assertNotNull($firstAttendedAt);
        $this->assertNull($reg->certificate_token);

        // Scan kedua kali harus ditolak sebagai already_attended dan waktu hadir tetap 1 kali
        $second = $this->actingAs($admin)
            ->getJson(route('superadmin.events.scan-checkin', $reg->ticket_number));

        $second->assertOk()
            ->assertJson([
                'success' => true,
                'already_attended' => true,
            ]);

        $reg->refresh();
        $this->assertEquals($firstAttendedAt->timestamp, $reg->attended_at->timestamp);
    }

    public function test_admin_toggle_opens_certificate_release_and_token_redeem_works(): void
    {
        $admin = $this->createSuperAdmin();
        $event = $this->createEvent([
            'certificate_redeem_mode' => 'token',
            'attendance_require_ticket' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('superadmin.events.certificate.toggle', $event->id))
            ->assertRedirect();

        $event->refresh();
        $this->assertTrue($event->is_certificate_open);
        $this->assertNotEmpty($event->certificate_redeem_token);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Peserta Token',
            'guest_email' => 'token@example.com',
            'guest_phone' => '081234567891',
            'ticket_number' => 'IHI-EVT-TOK123',
            'payment_status' => 'paid',
            'form_values' => [],
        ]);

        // Wrong token rejected
        $this->post(route('public.events.attendance.submit', $event->id), [
            'ticket_number' => $reg->ticket_number,
            'redeem_token' => 'SALAH-999',
        ])->assertSessionHas('error');

        $reg->refresh();
        $this->assertNull($reg->certificate_token);

        // Correct token accepted & certificate issued
        $this->post(route('public.events.attendance.submit', $event->id), [
            'ticket_number' => $reg->ticket_number,
            'redeem_token' => $event->certificate_redeem_token,
        ])->assertSessionHas('claimed', true);

        $reg->refresh();
        $this->assertNotNull($reg->certificate_token);
        $this->assertNotNull($reg->certificate_redeemed_at);
    }

    public function test_redeem_both_and_either_modes_work_with_survey_and_token(): void
    {
        $eventBoth = $this->createEvent([
            'is_certificate_open' => true,
            'certificate_redeem_mode' => 'both',
            'certificate_redeem_token' => 'CERT-BOTH1',
            'attendance_require_ticket' => true,
        ]);

        $regBoth = EventRegistration::create([
            'event_id' => $eventBoth->id,
            'guest_name' => 'Peserta Both',
            'guest_email' => 'both@example.com',
            'guest_phone' => '081234567892',
            'ticket_number' => 'IHI-EVT-BOTH1',
            'payment_status' => 'paid',
            'form_values' => [],
        ]);

        // Submitting token without survey fails validation
        $this->post(route('public.events.attendance.submit', $eventBoth->id), [
            'ticket_number' => $regBoth->ticket_number,
            'redeem_token' => 'CERT-BOTH1',
        ])->assertSessionHasErrors(['survey_rating', 'survey_feedback']);

        // Submitting both token + survey succeeds
        $this->post(route('public.events.attendance.submit', $eventBoth->id), [
            'ticket_number' => $regBoth->ticket_number,
            'redeem_token' => 'CERT-BOTH1',
            'survey_rating' => 5,
            'survey_feedback' => 'Acara sangat bermanfaat dan rapi.',
        ])->assertSessionHas('claimed', true);

        $regBoth->refresh();
        $this->assertNotNull($regBoth->certificate_token);
        $this->assertCount(2, $regBoth->attendance_form_values);

        // Mode 'either': allow survey alone without token
        $eventEither = $this->createEvent([
            'is_certificate_open' => true,
            'certificate_redeem_mode' => 'either',
            'certificate_redeem_token' => 'CERT-EITH1',
            'attendance_require_ticket' => true,
        ]);

        $regEither = EventRegistration::create([
            'event_id' => $eventEither->id,
            'guest_name' => 'Peserta Either',
            'guest_email' => 'either@example.com',
            'guest_phone' => '081234567893',
            'ticket_number' => 'IHI-EVT-EITH1',
            'payment_status' => 'paid',
            'form_values' => [],
        ]);

        $this->post(route('public.events.attendance.submit', $eventEither->id), [
            'ticket_number' => $regEither->ticket_number,
            'redeem_choice' => 'survey',
            'survey_rating' => 4,
            'survey_feedback' => 'Materi bagus sekali.',
        ])->assertSessionHas('claimed', true);

        $regEither->refresh();
        $this->assertNotNull($regEither->certificate_token);
    }

    public function test_guest_can_redeem_without_entering_ticket_number(): void
    {
        $event = $this->createEvent([
            'is_certificate_open' => true,
            'certificate_redeem_mode' => 'token',
            'certificate_redeem_token' => 'CERT-SIMPLE',
            'attendance_require_ticket' => true,
        ]);

        $reg = EventRegistration::create([
            'event_id' => $event->id,
            'guest_name' => 'Siti Mudah',
            'guest_email' => 'siti@example.com',
            'guest_phone' => '081234567894',
            'ticket_number' => 'IHI-EVT-SIMPLE',
            'payment_status' => 'paid',
            'form_values' => [],
        ]);

        // Redeem langsung pakai nama & email + token tanpa input ticket_number
        $this->post(route('public.events.attendance.submit', $event->id), [
            'guest_name' => 'Siti Mudah',
            'guest_email' => 'siti@example.com',
            'redeem_token' => 'CERT-SIMPLE',
        ])->assertSessionHas('claimed', true);

        $reg->refresh();
        $this->assertNotNull($reg->certificate_token);
        $this->assertNotNull($reg->certificate_redeemed_at);
    }
}
