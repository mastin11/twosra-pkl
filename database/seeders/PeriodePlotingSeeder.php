<?php

namespace Database\Seeders;

use App\Models\Dudi;
use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\KoordinatorJurusan;
use App\Models\PeriodePkl;
use App\Models\PlotingPkl;
use App\Models\Siswa;
use Illuminate\Database\Seeder;

class PeriodePlotingSeeder extends Seeder
{
    public function run(): void
    {
        PeriodePkl::create([
            'nama_periode' => '2025/2026 Gelombang 2',
            'tanggal_mulai' => '2026-01-05',
            'tanggal_selesai' => '2026-04-30',
            'status' => 'diarsipkan',
            'diarsipkan_pada' => '2026-05-05 10:00:00',
        ]);

        $periodeAktif = PeriodePkl::create([
            'nama_periode' => '2026/2027 Gelombang 1',
            'tanggal_mulai' => '2026-08-03',
            'tanggal_selesai' => '2026-12-31',
            'status' => 'aktif',
        ]);

        PeriodePkl::create([
            'nama_periode' => '2026/2027 Gelombang 2',
            'tanggal_mulai' => '2027-01-11',
            'tanggal_selesai' => '2027-04-30',
            'status' => 'draft',
        ]);

        // Tetapkan 6 Koordinator Jurusan (guru ke-1 s/d ke-6)
        $jurusanList = Jurusan::orderBy('id')->get();
        $guruList = Guru::orderBy('id')->get();
        $dudiList = Dudi::with('pembimbingDudi')->orderBy('id')->get();

        foreach ($jurusanList as $jIdx => $jurusan) {
            KoordinatorJurusan::create([
                'periode_id' => $periodeAktif->id,
                'jurusan_id' => $jurusan->id,
                'guru_id' => $guruList[$jIdx]->id,
            ]);

            // 32 siswa jurusan ini dibagi rata ke 2 DUDI (16 siswa/DUDI) & 2 Guru pembimbing (guru 6..17)
            $siswaJurusan = Siswa::whereHas('kelas', fn ($q) => $q->where('jurusan_id', $jurusan->id))
                ->orderBy('id')
                ->get();

            foreach ($siswaJurusan as $sIdx => $siswa) {
                $slot = $sIdx < 16 ? 0 : 1;
                $dudi = $dudiList[($jIdx * 2) + $slot];
                $guru = $guruList[6 + ($jIdx * 2) + $slot];
                $mentor = $dudi->pembimbingDudi->first();

                PlotingPkl::create([
                    'periode_id' => $periodeAktif->id,
                    'siswa_id' => $siswa->id,
                    'dudi_id' => $dudi->id,
                    'guru_id' => $guru->id,
                    'pembimbing_dudi_id' => $mentor?->id,
                    'status' => 'aktif',
                ]);
            }
        }
    }
}
