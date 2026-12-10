<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use Database\Seeders\DudiSeeder;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\PeriodePlotingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CronEvaluasiPresensiTest extends TestCase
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
        ]);
    }

    public function test_cron_marks_tap_alpa_and_preserves_menunggu_approval(): void
    {
        $workDate = '2026-09-02'; // Rabu (hari kerja dalam periode aktif)
        $plotings = PlotingPkl::orderBy('id')->take(3)->get();

        // Siswa 1: hanya absen masuk -> harus jadi TAP
        Presensi::create([
            'ploting_pkl_id' => $plotings[0]->id,
            'tanggal' => $workDate,
            'jam_masuk' => '07:50:00',
            'status' => 'H',
        ]);

        // Siswa 2: sedang MENUNGGU_APPROVAL -> tidak boleh dialpakan
        Presensi::create([
            'ploting_pkl_id' => $plotings[1]->id,
            'tanggal' => $workDate,
            'status' => 'MENUNGGU_APPROVAL',
        ]);

        // Siswa 3: tidak ada presensi -> harus jadi A (Alpa)
        $this->artisan('pkl:evaluasi-presensi', ['--date' => $workDate])
            ->assertExitCode(0);

        $this->assertEquals('TAP', Presensi::where('ploting_pkl_id', $plotings[0]->id)->whereDate('tanggal', $workDate)->value('status'));
        $this->assertEquals('MENUNGGU_APPROVAL', Presensi::where('ploting_pkl_id', $plotings[1]->id)->whereDate('tanggal', $workDate)->value('status'));
        $this->assertEquals('A', Presensi::where('ploting_pkl_id', $plotings[2]->id)->whereDate('tanggal', $workDate)->value('status'));
    }

    public function test_cron_marks_libur_on_holiday(): void
    {
        $holiday = '2026-09-03';
        HariLibur::create(['tanggal' => $holiday, 'keterangan' => 'Libur Uji', 'tipe' => 'sekolah_manual']);

        $this->artisan('pkl:evaluasi-presensi', ['--date' => $holiday])
            ->assertExitCode(0);

        $firstPloting = PlotingPkl::firstOrFail();
        $this->assertEquals('L', Presensi::where('ploting_pkl_id', $firstPloting->id)->whereDate('tanggal', $holiday)->value('status'));
    }
}
