<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AlumniCertificate;
use App\Models\AlumniProgram;
use App\Models\PiagamCertificate;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicProgramStatsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithAddress(string $email, string $provinsi, string $kabupaten): User
    {
        $user = User::factory()->create(['email' => $email]);
        Address::create([
            'user_id' => $user->id,
            'negara' => 'Indonesia',
            'provinsi' => $provinsi,
            'kabupaten' => $kabupaten,
            'kecamatan' => '-',
            'desa' => '-',
            'kampung' => '-',
        ]);

        return $user;
    }

    public function test_numeric_program_stats_url_redirects_permanently_to_slug_url(): void
    {
        $program = Program::create([
            'name' => 'Civic Education Batch II',
            'description' => 'Program pendidikan kewarganegaraan.',
            'quota' => 500,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'published',
        ]);

        $response = $this->get('/public/program/' . $program->id . '/stats');

        $response->assertStatus(301);
        $response->assertRedirect(route('public.program.stats', ['program' => 'civic-education-batch-ii']));
    }

    public function test_slug_stats_page_computes_three_layers_and_filters_dash_provinces(): void
    {
        $this->withoutVite();

        $program = Program::create([
            'name' => 'Civic Education Batch II',
            'description' => 'Program pendidikan kewarganegaraan.',
            'quota' => 500,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'status' => 'published',
        ]);

        // 1. Pendaftar saja (belum diterima), alamat '-' (placeholder)
        $u1 = $this->makeUserWithAddress('pendaftar@example.com', '-', '-');
        Registration::create([
            'user_id' => $u1->id,
            'program_id' => $program->id,
        ]);

        // 2. Official Peserta (punya final_id_number), belum punya sertifikat
        $u2 = $this->makeUserWithAddress('official@example.com', 'Kalimantan Timur', 'Kota Balikpapan');
        Registration::create([
            'user_id' => $u2->id,
            'program_id' => $program->id,
            'status' => 'passed',
            'final_id_number' => 'PRG202600001',
        ]);

        // 3. Alumni via PiagamCertificate
        $u3 = $this->makeUserWithAddress('alumni1@example.com', 'Daerah Istimewa Yogyakarta', 'Kabupaten Bantul');
        $reg3 = Registration::create([
            'user_id' => $u3->id,
            'program_id' => $program->id,
            'status' => 'passed',
            'final_id_number' => 'PRG202600002',
        ]);
        PiagamCertificate::create([
            'program_id' => $program->id,
            'participant_id' => $reg3->id,
            'certificate_number' => 'CERT-001',
            'file_path' => 'piagam/cert-001.pdf',
            'status' => 'published',
            'qr_token' => (string) Str::uuid(),
        ]);

        // 4. Alumni via AlumniCertificate
        $u4 = $this->makeUserWithAddress('alumni2@example.com', 'Jawa Timur', 'Kota Surabaya');
        Registration::create([
            'user_id' => $u4->id,
            'program_id' => $program->id,
            'status' => 'passed',
            'final_id_number' => 'PRG202600003',
        ]);
        $alumniProgram = AlumniProgram::create([
            'program_id' => $program->id,
            'name' => $program->name,
            'year' => 2026,
        ]);
        AlumniCertificate::create([
            'user_id' => $u4->id,
            'alumni_program_id' => $alumniProgram->id,
            'certificate_number' => 'ALM-001',
            'file_path' => 'certificates/alm-001.pdf',
            'uuid' => (string) Str::uuid(),
        ]);

        $response = $this->get('/public/program/civic-education-batch-ii/stats');
        $response->assertOk();
        $response->assertSee('Official Peserta');
        $response->assertSee('Alumni');

        $layers = $response->viewData('layers');

        // Total counts across 3 layers
        $this->assertSame(4, $layers['pendaftar']['total']);
        $this->assertSame(3, $layers['official']['total']);
        $this->assertSame(2, $layers['alumni']['total']);

        // Placeholder '-' province must be excluded from geographic stats
        $this->assertSame(3, $layers['pendaftar']['provinces']);
        $this->assertSame(3, $layers['official']['provinces']);
        $this->assertSame(2, $layers['alumni']['provinces']);

        // Numeric participants URL also redirects 301 to slug
        $partRedirect = $this->get('/public/program/' . $program->id . '/participants');
        $partRedirect->assertStatus(301);
        $partRedirect->assertRedirect(route('public.program.participants', ['program' => 'civic-education-batch-ii']));

        // Cumulative 3-layer endpoint returns all 3 layers & counts
        $allLayersResp = $this->getJson('/public/program/map-data-all?layers=1');
        $allLayersResp->assertOk()
            ->assertJsonPath('counts.pendaftar', 4)
            ->assertJsonPath('counts.official', 3)
            ->assertJsonPath('counts.alumni', 2);
    }
}
