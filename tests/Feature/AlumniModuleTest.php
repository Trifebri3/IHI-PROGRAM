<?php

namespace Tests\Feature;

use App\Models\AlumniAlbumTemplate;
use App\Models\AlumniProgram;
use App\Models\PiagamCertificate;
use App\Models\PiagamTemplate;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use App\Models\UserAlumni;
use App\Services\AlumniService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AlumniModuleTest extends TestCase
{
    use RefreshDatabase;

    private function ensureRoles(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Admin Program', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Peserta', 'guard_name' => 'web']);
    }

    public function test_legacy_alumni_manual_verification_request_and_admin_approval(): void
    {
        $this->ensureRoles();
        Storage::fake('public');

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('Super Admin');

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('Peserta');

        $file = UploadedFile::fake()->image('piagam-lama.jpg');

        $this->actingAs($user)
            ->withoutMiddleware([\App\Http\Middleware\EnsureProfileCompleted::class, \App\Http\Middleware\CheckProfileCompletion::class])
            ->post(route('peserta.alumni.verify.store'), [
                'program_id' => 'other',
                'legacy_program_name' => 'Green Leadership Batch 1',
                'legacy_year' => '2022',
                'notes' => 'Alumni angkatan pertama',
                'certificate_scan' => $file,
            ])->assertRedirect(route('peserta.alumni.index'));

        $req = \App\Models\AlumniVerificationRequest::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals('pending', $req->status);
        $this->assertEquals('Green Leadership Batch 1', $req->legacy_program_name);

        $this->actingAs($admin)
            ->post(route('adminprogram.alumni.verifications.process', $req->id), [
                'action' => 'approve',
                'predikat' => 'Sangat Baik',
                'jam_pelatihan' => 40,
            ])->assertRedirect(route('adminprogram.alumni.verifications'));

        $user->refresh();
        $this->assertEquals('Alumni', $user->status);
        $this->assertDatabaseHas('user_alumni', [
            'user_id' => $user->id,
            'verification_status' => 'approved',
        ]);
    }

    public function test_user_with_published_piagam_automatically_becomes_alumni(): void
    {
        $this->ensureRoles();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $program = Program::create([
            'name' => 'Civic Education 2026',
            'slug' => 'civic-education-2026',
            'quota' => 100,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(3)->toDateString(),
        ]);
        $registration = Registration::create([
            'user_id' => $user->id,
            'program_id' => $program->id,
            'status' => 'passed',
        ]);

        $tpl = PiagamTemplate::create([
            'name' => 'Template Civic',
            'file_path' => 'piagam/tpl.pdf',
            'total_pages' => 1,
        ]);

        PiagamCertificate::create([
            'program_id' => $program->id,
            'participant_id' => $registration->id,
            'template_id' => $tpl->id,
            'certificate_number' => 'PIAGAM-2026-001',
            'qr_token' => 'qr-civic-001',
            'status' => 'published',
            'final_grade' => 95.00,
            'published_at' => now(),
        ]);

        $synced = app(AlumniService::class)->syncFromPiagamCertificates();
        $this->assertEquals(1, $synced);

        $user->refresh();
        $this->assertEquals('Alumni', $user->status);
        $this->assertDatabaseHas('user_alumni', [
            'user_id' => $user->id,
            'verification_status' => 'approved',
            'source' => 'piagam_auto',
        ]);
    }

    public function test_manual_embed_alumni_and_canva_album_studio_print(): void
    {
        $this->ensureRoles();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('Super Admin');

        $targetUser = User::factory()->create([
            'name' => 'Raka Pratama',
            'email' => 'raka.alumni@example.com',
            'email_verified_at' => now(),
        ]);

        $alumniProgram = AlumniProgram::create([
            'name' => 'Green Fellowship',
            'year' => '2026',
        ]);

        // Embed manual oleh Admin Program
        $this->actingAs($admin)
            ->post(route('adminprogram.alumni.embed_manual'), [
                'email' => 'raka.alumni@example.com',
                'alumni_program_id' => $alumniProgram->id,
                'predikat' => 'Teladan',
            ])->assertRedirect();

        $this->assertDatabaseHas('user_alumni', [
            'user_id' => $targetUser->id,
            'alumni_program_id' => $alumniProgram->id,
            'verification_status' => 'approved',
            'source' => 'manual_embed',
        ]);

        // Buka Studio Album Alumni
        $this->actingAs($admin)
            ->withoutVite()
            ->get(route('adminprogram.alumni.album_studio'))
            ->assertStatus(200)
            ->assertSee('Cetak &amp; Atur Layout Album Alumni', false);

        // Simpan Template Layout ala Canva
        $layoutConfig = json_encode([
            'card_style' => 'classic',
            'card_radius' => 16,
            'photo_shape' => 'circle',
            'show_photo' => true,
            'show_nia' => true,
            'show_program' => true,
            'show_predikat' => true,
            'show_bio' => true,
            'element_order' => ['photo', 'name', 'nia', 'program', 'predikat', 'bio'],
        ]);

        $this->actingAs($admin)
            ->post(route('adminprogram.alumni.album_templates.save'), [
                'name' => 'Album Khusus Angkatan 2026',
                'paper_size' => 'a4_landscape',
                'columns' => 3,
                'rows_per_page' => 2,
                'bg_color' => '#f8fafc',
                'accent_color' => '#047857',
                'header_title' => 'Direktori Resmi Alumni 2026',
                'header_subtitle' => 'Institut Hijau Indonesia',
                'layout_config' => $layoutConfig,
            ])->assertRedirect();

        $tpl = AlumniAlbumTemplate::where('name', 'Album Khusus Angkatan 2026')->firstOrFail();

        // Cetak Album sesuai template
        $this->actingAs($admin)
            ->get(route('adminprogram.alumni.album_print', ['template_id' => $tpl->id]))
            ->assertStatus(200)
            ->assertSee('Direktori Resmi Alumni 2026')
            ->assertSee('Raka Pratama')
            ->assertSee('Teladan');
    }
}
