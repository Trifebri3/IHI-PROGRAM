<?php

namespace Tests\Feature\Auth;

use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleSsoTest extends TestCase
{
    use RefreshDatabase;

    private function mockSocialiteGoogleUser(array $attributes): void
    {
        $socialiteUser = new SocialiteUser();
        $socialiteUser->id = $attributes['id'] ?? 'google-uid-123';
        $socialiteUser->name = $attributes['name'] ?? 'Peserta Google';
        $socialiteUser->email = $attributes['email'] ?? 'peserta.google@example.com';
        $socialiteUser->avatar = $attributes['avatar'] ?? 'https://lh3.googleusercontent.com/avatar.jpg';

        $provider = Mockery::mock(\Laravel\Socialite\Two\GoogleProvider::class);
        $provider->shouldReceive('stateless')->andReturnSelf();
        $provider->shouldReceive('with')->andReturnUsing(function ($params) use ($provider) {
            return $provider;
        });
        $provider->shouldReceive('user')->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    private function extractEncryptedState(string $intended = 'program'): string
    {
        $query = $intended !== 'program' ? '?intended=' . $intended : '';
        $response = $this->get('/auth/google' . $query);
        $response->assertRedirect();

        $location = $response->headers->get('Location');
        parse_str(parse_url($location, PHP_URL_QUERY) ?? '', $params);

        $this->assertArrayHasKey('state', $params);

        return $params['state'];
    }

    public function test_login_and_register_pages_display_active_google_buttons(): void
    {
        $this->withoutVite();

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee(route('auth.google'))
            ->assertSee('Masuk dengan Google');

        $this->get('/register')
            ->assertStatus(200)
            ->assertSee(route('auth.google'))
            ->assertSee('Daftar Cepat dengan Google');
    }

    public function test_google_callback_creates_verified_user_with_profile_and_address(): void
    {
        $state = $this->extractEncryptedState('program');

        $this->mockSocialiteGoogleUser([
            'id' => 'google-new-001',
            'name' => 'Ayu Lestari',
            'email' => 'Ayu.Lestari@Example.com',
            'avatar' => 'https://lh3.googleusercontent.com/ayu.jpg',
        ]);

        $response = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'ayu.lestari@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('google-new-001', $user->google_id);
        $this->assertSame('https://lh3.googleusercontent.com/ayu.jpg', $user->avatar);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->profile);
        $this->assertNotNull($user->address);
    }

    public function test_google_callback_links_existing_user_without_overwriting_password_or_name(): void
    {
        $existingUser = User::factory()->create([
            'name' => 'Budi Santoso Asli',
            'email' => 'budi@example.com',
            'password' => Hash::make('MyOriginalPassword123!'),
            'email_verified_at' => null,
        ]);

        $state = $this->extractEncryptedState('program');

        $this->mockSocialiteGoogleUser([
            'id' => 'google-existing-999',
            'name' => 'Budi Google Name',
            'email' => 'budi@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/budi.jpg',
        ]);

        $response = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($existingUser);

        $fresh = $existingUser->fresh();
        $this->assertSame('Budi Santoso Asli', $fresh->name);
        $this->assertTrue(Hash::check('MyOriginalPassword123!', $fresh->password));
        $this->assertSame('google-existing-999', $fresh->google_id);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertNotNull($fresh->profile);
        $this->assertNotNull($fresh->address);
    }

    public function test_google_callback_with_elearning_intent_issues_one_time_sso_token_with_full_programs(): void
    {
        Http::fake();

        $user = User::factory()->create([
            'name' => 'Citra Hijau',
            'email' => 'citra@example.com',
            'google_id' => 'google-citra-77',
            'avatar' => 'https://lh3.googleusercontent.com/citra.jpg',
        ]);

        $program = Program::create([
            'name' => 'Sekolah Lingkungan 2026',
            'description' => 'Program pelatihan lingkungan',
            'banner_path' => 'banners/sl2026.jpg',
            'logo_path' => 'logos/sl2026.png',
            'quota' => 100,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
            'status' => 'published',
        ]);

        Registration::create([
            'user_id' => $user->id,
            'program_id' => $program->id,
            'status' => 'passed',
            'final_id_number' => 'IHI-2026-077',
        ]);

        $state = $this->extractEncryptedState('elearning');

        $this->mockSocialiteGoogleUser([
            'id' => 'google-citra-77',
            'name' => 'Citra Hijau',
            'email' => 'citra@example.com',
            'avatar' => 'https://lh3.googleusercontent.com/citra.jpg',
        ]);

        $callbackResponse = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');
        $callbackResponse->assertRedirect();

        $redirectUrl = $callbackResponse->headers->get('Location');
        $this->assertStringStartsWith(
            config('services.lms.url') . '/sso/callback?token=',
            $redirectUrl
        );

        parse_str(parse_url($redirectUrl, PHP_URL_QUERY) ?? '', $query);
        $ssoToken = $query['token'] ?? '';
        $this->assertSame(64, strlen($ssoToken));

        // 1. Validasi pertama harus sukses dan mengembalikan payload identik dengan /api/auth/login
        $validateResponse = $this->postJson('/api/sso/validate', [
            'token' => $ssoToken,
        ]);

        $validateResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', 'Citra Hijau')
            ->assertJsonPath('data.user.email', 'citra@example.com')
            ->assertJsonPath('data.user.avatar', 'https://lh3.googleusercontent.com/citra.jpg')
            ->assertJsonPath('data.programs.0.program_id', $program->id)
            ->assertJsonPath('data.programs.0.program_name', 'Sekolah Lingkungan 2026')
            ->assertJsonPath('data.programs.0.program_description', 'Program pelatihan lingkungan')
            ->assertJsonPath('data.programs.0.banner_path', 'banners/sl2026.jpg')
            ->assertJsonPath('data.programs.0.logo_path', 'logos/sl2026.png')
            ->assertJsonPath('data.programs.0.nomor_induk', 'IHI-2026-077');

        $sanctumToken = $validateResponse->json('data.token');
        $this->assertNotEmpty($sanctumToken);

        // 2. Token bersifat one-time: validasi ulang harus ditolak (401)
        $this->postJson('/api/sso/validate', [
            'token' => $ssoToken,
        ])->assertStatus(401);

        // 3. Sanctum token valid untuk sync dinamis di /api/user/programs
        $this->withHeader('Authorization', 'Bearer ' . $sanctumToken)
            ->getJson('/api/user/programs')
            ->assertStatus(200)
            ->assertJsonPath('data.0.program_id', $program->id)
            ->assertJsonPath('data.0.nomor_induk', 'IHI-2026-077');
    }

    public function test_authenticated_user_can_jump_to_elearning_via_sso_route(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('sso.elearning'));
        $response->assertRedirect();

        $redirectUrl = $response->headers->get('Location');
        $this->assertStringStartsWith(
            config('services.lms.url') . '/sso/callback?token=',
            $redirectUrl
        );

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->sso_token);
        $this->assertSame(64, strlen($fresh->sso_token));
    }

    public function test_blocked_user_is_rejected_from_google_login(): void
    {
        User::factory()->create([
            'email' => 'blocked@example.com',
            'is_blocked' => true,
        ]);

        $state = $this->extractEncryptedState('program');

        $this->mockSocialiteGoogleUser([
            'id' => 'google-blocked',
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
        ]);

        $response = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_sso_validate_returns_super_admin_and_admin_program_roles_with_managed_programs(): void
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin Program', 'guard_name' => 'web']);

        $superAdmin = User::factory()->create(['email' => 'sa@example.com']);
        $superAdmin->assignRole('Super Admin');

        $saToken = \App\Http\Controllers\Api\SSOController::issueOneTimeToken($superAdmin);
        $this->postJson('/api/sso/validate', ['token' => $saToken])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'super_admin')
            ->assertJsonPath('data.user.managed_program_ids', []);

        $program = Program::create([
            'name' => 'Program Delegasi 1',
            'description' => 'Desc',
            'quota' => 50,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'status' => 'published',
        ]);

        $adminProgram = User::factory()->create(['email' => 'ap@instituthijauindonesia.or.id']);
        $adminProgram->assignRole('Admin Program');
        $adminProgram->managedPrograms()->attach($program->id);

        $apToken = \App\Http\Controllers\Api\SSOController::issueOneTimeToken($adminProgram);
        $this->postJson('/api/sso/validate', ['token' => $apToken])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'admin_program')
            ->assertJsonPath('data.user.is_verified', true)
            ->assertJsonPath('data.user.managed_program_ids', [$program->id]);

        // Akun Admin Program yang bukan @instituthijauindonesia.or.id tidak boleh mendapat role admin_program di SSO
        $nonOfficialAdmin = User::factory()->create(['email' => 'ap@gmail.com']);
        $nonOfficialAdmin->assignRole('Admin Program');
        $nonOfficialAdmin->managedPrograms()->attach($program->id);

        $badToken = \App\Http\Controllers\Api\SSOController::issueOneTimeToken($nonOfficialAdmin);
        $this->postJson('/api/sso/validate', ['token' => $badToken])
            ->assertStatus(200)
            ->assertJsonPath('data.user.role', 'student')
            ->assertJsonPath('data.user.managed_program_ids', []);
    }

    public function test_admin_program_requires_official_ihi_email_and_admins_can_upload_profile_photo_with_blue_check(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin Program', 'guard_name' => 'web']);

        $superAdmin = User::factory()->create(['email' => 'superadmin@instituthijauindonesia.or.id']);
        $superAdmin->assignRole('Super Admin');

        // 1. Gagal membuat Admin Program dengan email non-@instituthijauindonesia.or.id
        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Calon Admin',
                'email' => 'calon@gmail.com',
                'password' => 'Password123!',
                'role' => 'Admin Program',
            ])
            ->assertSessionHasErrors('email');

        // 2. Berhasil membuat Admin Program dengan email resmi @instituthijauindonesia.or.id + auto centang biru
        $this->actingAs($superAdmin)
            ->post(route('superadmin.users.store'), [
                'name' => 'Admin Resmi IHI',
                'email' => 'pj.program@instituthijauindonesia.or.id',
                'password' => 'Password123!',
                'role' => 'Admin Program',
            ])
            ->assertSessionHasNoErrors();

        $adminProgram = User::where('email', 'pj.program@instituthijauindonesia.or.id')->first();
        $this->assertNotNull($adminProgram);
        $this->assertNotNull($adminProgram->email_verified_at);
        $this->assertTrue($adminProgram->isVerifiedAccount());
        $this->assertTrue($superAdmin->isVerifiedAccount());

        // 3. Admin Program & Super Admin bisa upload foto profil via /profile
        $fakePhoto = \Illuminate\Http\UploadedFile::fake()->create('avatar.jpg', 100, 'image/jpeg');
        $this->actingAs($adminProgram)
            ->patch(route('profile.update'), [
                'name' => 'Admin Resmi IHI',
                'email' => 'pj.program@instituthijauindonesia.or.id',
                'profile_photo' => $fakePhoto,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors();

        $adminProgram->refresh();
        $this->assertNotNull($adminProgram->profile?->profile_photo_path);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($adminProgram->profile->profile_photo_path);

        // 4. Admin Program tidak bisa mengganti emailnya ke domain luar
        $this->actingAs($adminProgram)
            ->patch(route('profile.update'), [
                'name' => 'Admin Resmi IHI',
                'email' => 'admin@gmail.com',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_google_workspace_account_with_very_long_avatar_url_can_login(): void
    {
        $longAvatar = 'https://lh3.googleusercontent.com/a-/' . str_repeat('A', 900) . '=s96-c';
        $state = $this->extractEncryptedState('program');

        $this->mockSocialiteGoogleUser([
            'id' => 'google-workspace-900',
            'name' => 'OFFICIAL Digital Technology & Innovation',
            'email' => 'dti@instituthijauindonesia.or.id',
            'avatar' => $longAvatar,
        ]);

        $response = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::where('email', 'dti@instituthijauindonesia.or.id')->first();
        $this->assertNotNull($user);
        $this->assertSame($longAvatar, $user->avatar);
    }

    public function test_google_callback_with_alumni_intent_and_sso_alumni_route_redirect_to_alumni_portal(): void
    {
        $user = User::factory()->create(['email' => 'alumni@example.com']);

        // 1. Tombol Portal Alumni (SSO) dari sidebar Portal Program
        $directSso = $this->actingAs($user)->get(route('sso.alumni'));
        $directSso->assertRedirect();
        $this->assertStringStartsWith(
            config('services.alumni.url') . '/sso/callback?token=',
            $directSso->headers->get('Location')
        );

        // 2. Google Login dari Portal Alumni (?intended=alumni)
        $state = $this->extractEncryptedState('alumni');
        $this->mockSocialiteGoogleUser([
            'id' => 'google-alumni-1',
            'name' => 'Alumni Google',
            'email' => 'alumni@example.com',
        ]);

        $callback = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');
        $callback->assertRedirect();
        $this->assertStringStartsWith(
            config('services.alumni.url') . '/sso/callback?token=',
            $callback->headers->get('Location')
        );
    }

    public function test_admins_can_switch_to_participant_mode_and_back_to_admin_mode(): void
    {
        $this->withoutVite();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Admin Program', 'guard_name' => 'web']);
        $admin = User::factory()->create(['email' => 'switch@instituthijauindonesia.or.id']);
        $admin->assignRole('Admin Program');

        // 1. Switch ke Mode User Biasa
        $this->actingAs($admin)
            ->post(route('mode.switch.participant'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('view_as_participant', true);

        // 2. Dashboard merender view pesertabiasa.dashboard dengan tombol Kembali ke Mode Admin
        $this->actingAs($admin)
            ->withSession(['view_as_participant' => true])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertViewIs('pesertabiasa.dashboard')
            ->assertSee('Kembali ke Mode Admin');

        // 3. Switch kembali ke Mode Admin
        $this->actingAs($admin)
            ->withSession(['view_as_participant' => true])
            ->post(route('mode.switch.admin'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionMissing('view_as_participant');

        // 4. User biasa tidak boleh memanggil switch mode
        $student = User::factory()->create();
        $this->actingAs($student)
            ->post(route('mode.switch.participant'))
            ->assertStatus(403);
    }

    public function test_google_callback_from_elearning_allows_account_creation_and_flags_incomplete_profile(): void
    {
        $state = \Illuminate\Support\Facades\Crypt::encryptString(json_encode([
            'intended' => 'elearning',
            'nonce' => 'test-nonce-elearning',
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]));
        $email = 'baru.dari.elearning@example.com';

        $this->mockSocialiteGoogleUser([
            'id' => 'google-new-elearning',
            'name' => 'Peserta Baru LMS',
            'email' => $email,
            'avatar' => 'https://lh3.googleusercontent.com/new.jpg',
        ]);

        $response = $this->get('/auth/google/callback?state=' . urlencode($state) . '&code=fake-code');

        $response->assertRedirect();
        $redirectUrl = $response->headers->get('Location');
        $this->assertStringStartsWith(config('services.lms.url') . '/sso/callback?token=', $redirectUrl);
        $this->assertDatabaseHas('users', ['email' => $email]);

        // Validasi SSO token mengembalikan is_profile_complete = false & missing fields
        parse_str(parse_url($redirectUrl, PHP_URL_QUERY) ?? '', $query);
        $validateResp = $this->postJson('/api/sso/validate', ['token' => $query['token']]);
        $validateResp->assertOk()
            ->assertJsonPath('data.user.is_profile_complete', false);

        // Endpoint /api/user/profile-status juga mengembalikan status tidak lengkap
        $sanctumToken = $validateResp->json('data.token');
        $statusResp = $this->withToken($sanctumToken)->getJson('/api/user/profile-status');
        $statusResp->assertOk()
            ->assertJsonPath('data.is_complete', false);
    }
}
