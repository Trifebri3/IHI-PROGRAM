<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAndErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_webp_icons_exist_in_public_directory(): void
    {
        $icons = [
            'welcome.webp',
            'development.webp',
            'task.webp',
            'error.webp',
            'success.webp',
            'announcement.webp',
            'empty-material.webp',
        ];

        foreach ($icons as $icon) {
            $path = public_path('images/icons/' . $icon);
            $this->assertFileExists($path, "Ikon {$icon} harus tersedia di public/images/icons/");
        }
    }

    public function test_keep_alive_endpoint_returns_csrf_and_guest_status(): void
    {
        $response = $this->getJson('/session/keep-alive');

        $response->assertStatus(200)
            ->assertJsonStructure(['authenticated', 'csrf_token'])
            ->assertJson(['authenticated' => false]);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_keep_alive_endpoint_returns_authenticated_true_for_logged_in_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->getJson('/session/keep-alive');

        $response->assertStatus(200)
            ->assertJson(['authenticated' => true]);
    }

    public function test_unknown_route_renders_friendly_custom_404_with_icon(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-xyz-123');

        $response->assertStatus(404)
            ->assertSee('Halaman Tidak Ditemukan', false)
            ->assertSee('images/icons/development.webp', false);
    }

    public function test_unknown_api_route_returns_structured_json_404(): void
    {
        $response = $this->getJson('/api/endpoint-tidak-ditemukan-xyz');

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'code' => 404,
            ]);
    }

    public function test_all_custom_error_views_render_cleanly(): void
    {
        $codes = [401, 403, 404, 419, 429, 500, 503];

        foreach ($codes as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString('images/icons/', $html);
            $this->assertStringContainsString("Status {$code}", $html);
        }
    }

    public function test_animated_system_notifications_component_renders_with_flash_and_validation_errors(): void
    {
        $bag = new \Illuminate\Support\ViewErrorBag();
        $bag->put('default', new \Illuminate\Support\MessageBag(['file' => 'Ukuran file melebihi batas maksimal.']));

        session()->flash('success', 'Form pendaftaran berhasil disimpan.');

        $html = view('components.system-notifications', ['errors' => $bag])->render();

        $this->assertStringContainsString('ihiToastIn', $html);
        $this->assertStringContainsString('ihiToastShake', $html);
        $this->assertStringContainsString('window.ihiNotify', $html);
        $this->assertStringContainsString('Form pendaftaran berhasil disimpan.', $html);
        $this->assertStringContainsString('Ukuran file melebihi batas maksimal.', $html);
    }

    public function test_notifications_unread_count_never_sets_intended_url_or_shows_raw_json_on_browser_visit(): void
    {
        // Guest hit /notifications/unread-count tidak boleh redirect ke login dengan url.intended
        $guestResponse = $this->get('/notifications/unread-count');
        $guestResponse->assertStatus(401);
        $this->assertNull(session('url.intended'));

        // User login mengunjungi /notifications/unread-count langsung di browser diarahkan ke dashboard (bukan JSON mentah)
        $user = User::factory()->create(['email_verified_at' => now()]);
        $browserResponse = $this->actingAs($user)->get('/notifications/unread-count');
        $browserResponse->assertRedirect(route('dashboard'));

        // User login via AJAX JSON tetap mendapat unread_count JSON
        $jsonResponse = $this->actingAs($user)->getJson('/notifications/unread-count');
        $jsonResponse->assertStatus(200)->assertJsonStructure(['unread_count']);
    }
}
