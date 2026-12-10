<?php

namespace Tests\Feature;

use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\PeriodePkl;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DudiSeeder;
use Database\Seeders\MasterAkademikSeeder;
use Database\Seeders\PeriodePlotingSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudTest extends TestCase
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

    public function test_admin_can_crud_periode_jurusan_kelas_siswa_and_guru(): void
    {
        $admin = User::where('username', 'admin@smkn2sragen.sch.id')->firstOrFail();

        // 1. Periode CRUD (create, edit, delete draft)
        $this->actingAs($admin)->post('/admin/periode', [
            'nama_periode' => '2028/2029 Gelombang 1',
            'tanggal_mulai' => '2028-08-01',
            'tanggal_selesai' => '2028-12-20',
        ])->assertRedirect();

        $periode = PeriodePkl::where('nama_periode', '2028/2029 Gelombang 1')->firstOrFail();
        $this->actingAs($admin)->put("/admin/periode/{$periode->id}", [
            'nama_periode' => '2028/2029 Gelombang 1 Revisi',
            'tanggal_mulai' => '2028-08-01',
            'tanggal_selesai' => '2028-12-21',
        ])->assertRedirect();
        $this->actingAs($admin)->delete("/admin/periode/{$periode->id}")->assertRedirect();

        // 2. Jurusan & Kelas CRUD
        $this->actingAs($admin)->post('/admin/jurusan', [
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
        ])->assertRedirect();
        $jurusan = Jurusan::where('kode_jurusan', 'RPL')->firstOrFail();

        $this->actingAs($admin)->post('/admin/kelas', [
            'jurusan_id' => $jurusan->id,
            'nama_kelas' => 'XI RPL 1',
            'tingkatan' => 11,
        ])->assertRedirect();
        $kelas = Kelas::where('nama_kelas', 'XI RPL 1')->firstOrFail();

        // 3. Siswa Edit & Bulk Delete
        $siswaIds = Siswa::take(2)->pluck('id')->all();
        $this->actingAs($admin)->post('/admin/siswa/bulk-delete', ['ids' => $siswaIds])->assertRedirect();
        $this->assertDatabaseMissing('siswa', ['id' => $siswaIds[0]]);

        // 4. Guru Create & Edit
        $this->actingAs($admin)->post('/admin/guru', [
            'nip' => '199901012025011001',
            'nama_lengkap' => 'Andi Pratama',
            'gelar_belakang' => 'S.Pd.',
            'email' => 'andi.pratama@smkn2sragen.sch.id',
        ])->assertRedirect();
        $this->assertDatabaseHas('guru', ['nip' => '199901012025011001']);

        // 5. DUDI Template & Bulk Delete (DUDI baru tanpa ploting)
        $this->actingAs($admin)->get('/admin/dudi/template')->assertOk();
        $this->actingAs($admin)->post('/admin/dudi', [
            'nama_perusahaan' => 'PT Uji Hapus',
            'alamat' => 'Jl. Uji No. 1',
            'latitude' => -7.42,
            'longitude' => 111.02,
            'radius_meter' => 100,
            'jam_masuk' => '08:00',
            'jam_pulang' => '17:00',
            'toleransi_menit' => 15,
            'hari_kerja' => 5,
            'nama_pic' => 'Budi Uji',
            'kontak_pic' => '081999888777',
        ])->assertRedirect();
        $dudiBaru = \App\Models\Dudi::where('nama_perusahaan', 'PT Uji Hapus')->firstOrFail();
        $this->actingAs($admin)->post('/admin/dudi/bulk-delete', ['ids' => [$dudiBaru->id]])->assertRedirect();
        $this->assertDatabaseMissing('dudi', ['id' => $dudiBaru->id]);

        // 6. Siswa & Guru Template + Preview + Tolak Duplikat CSV/Excel
        $this->actingAs($admin)->get('/admin/siswa/template')->assertOk();
        $this->actingAs($admin)->get('/admin/guru/template')->assertOk();

        $dupCsv = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'dup_siswa.csv',
            "nisn,nama_lengkap,kelas,jenis_kelamin,tempat_lahir,tanggal_lahir\n0084120003,Duplikat,XI TKJ 1,L,Sragen,2009-01-01\n"
        );
        $this->actingAs($admin)->post('/admin/siswa/preview', ['file' => $dupCsv])
            ->assertOk()
            ->assertJsonPath('error_count', 1);

        $this->actingAs($admin)->post('/admin/siswa/import', ['file' => $dupCsv])
            ->assertSessionHasErrors('file');

        $validCsv = \Illuminate\Http\UploadedFile::fake()->createWithContent(
            'valid_siswa.csv',
            "nisn,nama_lengkap,kelas,jenis_kelamin,tempat_lahir,tanggal_lahir\n0084999991,Siswa Import Baru,XI TKJ 1,P,Sragen,2009-02-02\n"
        );
        $this->actingAs($admin)->post('/admin/siswa/import', ['file' => $validCsv])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('siswa', ['nisn' => '0084999991']);
    }
}
