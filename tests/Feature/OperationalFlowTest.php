<?php

namespace Tests\Feature;

use App\Models\AspekNilai;
use App\Models\Perizinan;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use App\Models\User;
use Database\Seeders\AspekNilaiDanLiburSeeder;
use Database\Seeders\DudiSeeder;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\PeriodePlotingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalFlowTest extends TestCase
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

    public function test_siswa_checkin_validates_geofencing_radius(): void
    {
        $siswaUser = User::where('username', '0084120001')->firstOrFail();
        $ploting = PlotingPkl::where('siswa_id', $siswaUser->siswa->id)->firstOrFail();
        $dudi = $ploting->dudi;

        // Luar radius (jauh di Jakarta)
        $this->actingAs($siswaUser)
            ->post('/siswa/presensi/masuk', ['latitude' => -6.200000, 'longitude' => 106.816666])
            ->assertSessionHasErrors('gps');

        // Dalam radius (titik persis DUDI)
        $this->actingAs($siswaUser)
            ->post('/siswa/presensi/masuk', [
                'latitude' => (float) $dudi->latitude,
                'longitude' => (float) $dudi->longitude,
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(
            Presensi::where('ploting_pkl_id', $ploting->id)
                ->whereDate('tanggal', now()->toDateString())
                ->exists()
        );
    }

    public function test_siswa_jurnal_enforces_h_plus_1_cutoff(): void
    {
        Storage::fake('public');
        $siswaUser = User::where('username', '0084120001')->firstOrFail();

        $this->actingAs($siswaUser)->post('/siswa/jurnal', [
            'tanggal' => now()->subDays(3)->toDateString(),
            'judul_kegiatan' => 'Telat 3 hari',
            'deskripsi' => 'Harusnya ditolak',
            'foto' => UploadedFile::fake()->image('kegiatan.jpg', 400, 400)->size(100),
        ])->assertSessionHasErrors('tanggal');

        $this->actingAs($siswaUser)->post('/siswa/jurnal', [
            'tanggal' => now()->toDateString(),
            'judul_kegiatan' => 'Instalasi Switch',
            'deskripsi' => 'Berhasil',
            'foto' => UploadedFile::fake()->image('kegiatan.jpg', 400, 400)->size(100),
        ])->assertSessionHasNoErrors();
    }

    public function test_dual_approval_izin_creates_presensi_range(): void
    {
        Storage::fake('public');
        $siswaUser = User::where('username', '0084120001')->firstOrFail();
        $ploting = PlotingPkl::where('siswa_id', $siswaUser->siswa->id)->firstOrFail();
        $dudiUser = $ploting->pembimbingDudi->user;
        $guruUser = $ploting->guru->user;

        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        $this->actingAs($siswaUser)->post('/siswa/izin', [
            'jenis_izin' => 'S',
            'tanggal_mulai' => $today,
            'tanggal_selesai' => $tomorrow,
            'keterangan' => 'Demam',
            'berkas' => UploadedFile::fake()->image('surat.jpg', 300, 300)->size(80),
        ])->assertSessionHasNoErrors();

        $izin = Perizinan::firstOrFail();
        $this->assertEquals('pending', $izin->status_final);

        $this->actingAs($dudiUser)->post("/dudi/izin/{$izin->id}/decide", ['decision' => 'disetujui'])->assertRedirect();
        $this->actingAs($guruUser)->post("/guru/izin/{$izin->id}/decide", ['decision' => 'disetujui'])->assertRedirect();

        $this->assertEquals('disetujui', $izin->fresh()->status_final);
        $this->assertEquals(2, Presensi::where('ploting_pkl_id', $ploting->id)->where('status', 'S')->count());
    }

    public function test_koordinator_override_uses_10_aspects_and_blocks_other_jurusan(): void
    {
        $koordinatorTkj = User::where('username', '198003122006041001')->firstOrFail();
        $siswaTkj = User::where('username', '0084120001')->firstOrFail();
        $siswaTitl = User::where('username', '0084120033')->firstOrFail();

        $plotingTkj = PlotingPkl::where('siswa_id', $siswaTkj->siswa->id)->firstOrFail();
        $plotingTitl = PlotingPkl::where('siswa_id', $siswaTitl->siswa->id)->firstOrFail();

        $scores = AspekNilai::aktif()->pluck('id')->mapWithKeys(fn ($id) => [$id => 90])->all();

        // Lintas jurusan harus 403
        $this->actingAs($koordinatorTkj)
            ->post("/koordinator/nilai/{$plotingTitl->id}/override", ['scores' => $scores])
            ->assertForbidden();

        // Jurusan sendiri sukses + is_override = true
        $this->actingAs($koordinatorTkj)
            ->post("/koordinator/nilai/{$plotingTkj->id}/override", ['scores' => $scores])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('rekap_nilai_akhir', [
            'ploting_pkl_id' => $plotingTkj->id,
            'is_override' => true,
            'nilai_rata_rata' => 90.00,
        ]);
    }
}
