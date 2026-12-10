<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StrictSessionAndNotificationRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_browser_visit_to_unread_count_redirects_to_login_without_intended_url(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        ])->get('/notifications/unread-count');

        $response->assertRedirect(route('login'));
        $this->assertNull(session('url.intended'));
    }

    public function test_guest_ajax_to_unread_count_returns_401_json_without_intended_url(): void
    {
        $response = $this->getJson('/notifications/unread-count');

        $response->assertStatus(401)
            ->assertJson([
                'status' => 'error',
                'code' => 401,
            ]);
        $this->assertNull(session('url.intended'));
    }

    public function test_authenticated_browser_visit_to_unread_count_redirects_to_dashboard(): void
    {
        $user = User::create([
            'name' => 'Peserta Test',
            'email' => 'peserta@example.com',
            'password' => Hash::make('password123'),
            'status' => 'Peserta',
        ]);

        $response = $this->actingAs($user)
            ->withHeaders([
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ])
            ->get('/notifications/unread-count');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_idle_session_timeout_logs_user_out_and_redirects_to_login(): void
    {
        config(['session.idle_timeout' => 1800]);

        $user = User::create([
            'name' => 'Idle User',
            'email' => 'idle@example.com',
            'password' => Hash::make('password123'),
            'status' => 'Peserta',
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                '_last_activity_at' => now()->subSeconds(2000)->timestamp,
                '_session_ua_hash' => sha1('Symfony'),
            ])
            ->get('/dashboard');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_agent_mismatch_invalidates_session_and_redirects_to_login(): void
    {
        $user = User::create([
            'name' => 'Hijack Test',
            'email' => 'hijack@example.com',
            'password' => Hash::make('password123'),
            'status' => 'Peserta',
        ]);

        $response = $this->actingAs($user)
            ->withSession([
                '_last_activity_at' => now()->timestamp,
                '_session_ua_hash' => sha1('OtherBrowser/1.0'),
            ])
            ->withHeaders([
                'User-Agent' => 'Chrome/130.0',
            ])
            ->get('/dashboard');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_stale_intended_unread_count_url_is_cleared_on_login(): void
    {
        $user = User::create([
            'name' => 'Login Clean',
            'email' => 'clean@example.com',
            'password' => Hash::make('password123'),
            'status' => 'Peserta',
        ]);

        $response = $this->withSession([
            'url.intended' => 'https://program.instituthijauindonesia.or.id/notifications/unread-count',
        ])->post('/login', [
            'email' => 'clean@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
