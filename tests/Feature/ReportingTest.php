<?php

namespace Tests\Feature;

use App\Models\AspekNilai;
use App\Models\PlotingPkl;
use App\Models\SertifikatPkl;
use App\Models\User;
use App\Services\PenilaianService;
use Database\Seeders\AspekNilaiDanLiburSeeder;
use Database\Seeders\DudiSeeder;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\PeriodePlotingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleSeeder::class,
            MasterAkademikSeeder::class,
            DudiSeeder::class,
            PeriodePlotingSeeder::class,
            AspekNilaiDanLiburSeeder::class,
        ]);
    }

    public function test_koordinator_can_export_excel_pdf_zip_and_verify_qr_publicly(): void
    {
        $koordinator = User::where('username', '198003122006041001')->firstOrFail();
        $siswa = User::where('username', '0084120001')->firstOrFail();
        $ploting = PlotingPkl::where('siswa_id', $siswa->siswa->id)->firstOrFail();

        // Nilai & terbitkan sertifikat
        $scores = AspekNilai::aktif()->pluck('id')->mapWithKeys(fn ($id) => [$id => 92])->all();
        app(PenilaianService::class)->saveScores($ploting, $scores, 'Sangat baik', $koordinator->id, false);
        $this->actingAs($koordinator)->post("/koordinator/sertifikat/{$ploting->id}/issue")->assertRedirect();

        $sertifikat = SertifikatPkl::where('ploting_pkl_id', $ploting->id)->firstOrFail();

        // Excel Exports
        $this->actingAs($koordinator)->get('/koordinator/export/presensi?bulan=2026-09')->assertOk();
        $this->actingAs($koordinator)->get('/koordinator/export/nilai')->assertOk();

        // Single PDF
        $pdfResp = $this->actingAs($siswa)->get("/sertifikat/{$ploting->id}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // Batch ZIP
        $this->actingAs($koordinator)->get('/koordinator/sertifikat/batch-zip')->assertOk();

        // Public QR Verify
        $this->get("/verifikasi-sertifikat/{$sertifikat->kode_qr_hash}")
            ->assertOk()
            ->assertSee($sertifikat->nomor_sertifikat);
    }
}
