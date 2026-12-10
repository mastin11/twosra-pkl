<?php

namespace Database\Seeders;

use App\Models\Dudi;
use App\Models\Jurusan;
use App\Models\PembimbingDudi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DudiSeeder extends Seeder
{
    public function run(): void
    {
        $dudiPassword = Hash::make('dudi1234');

        $jurusanMap = Jurusan::pluck('id', 'kode_jurusan');

        // 12 Mitra DUDI SMKN 2 Sragen (2 DUDI relevan per jurusan)
        $dudiList = [
            ['jurusan' => 'TKJ', 'nama' => 'PT Telkom Akses Sragen', 'bidang' => 'Telekomunikasi & Jaringan', 'alamat' => 'Jl. Raya Sukowati No. 112, Sragen', 'lat' => -7.42451000, 'lng' => 111.02215000, 'radius' => 80, 'masuk' => '08:00:00', 'pulang' => '17:00:00', 'hari' => 5, 'pic' => 'Heri Susanto', 'wa' => '081234560001'],
            ['jurusan' => 'TKJ', 'nama' => 'CV Solusi Digital Network', 'bidang' => 'ISP & Infrastruktur Server', 'alamat' => 'Jl. Ahmad Yani No. 45, Sragen', 'lat' => -7.42712000, 'lng' => 111.01894000, 'radius' => 100, 'masuk' => '08:00:00', 'pulang' => '16:30:00', 'hari' => 5, 'pic' => 'Maya Sari', 'wa' => '081234560002'],
            ['jurusan' => 'TITL', 'nama' => 'PT PLN (Persero) ULP Sragen', 'bidang' => 'Kelistrikan & Distribusi Daya', 'alamat' => 'Jl. Dr. Sutomo No. 18, Sragen', 'lat' => -7.42310000, 'lng' => 111.01950000, 'radius' => 100, 'masuk' => '07:30:00', 'pulang' => '16:30:00', 'hari' => 5, 'pic' => 'Teguh Santoso', 'wa' => '081234560003'],
            ['jurusan' => 'TITL', 'nama' => 'CV Cahaya Panel Mandiri', 'bidang' => 'Instalasi Panel Industri', 'alamat' => 'Jl. Veteran No. 64, Sragen', 'lat' => -7.43020000, 'lng' => 111.02580000, 'radius' => 80, 'masuk' => '08:00:00', 'pulang' => '17:00:00', 'hari' => 5, 'pic' => 'Bambang Haryanto', 'wa' => '081234560004'],
            ['jurusan' => 'TP', 'nama' => 'PT Sritex Engineering', 'bidang' => 'Pemesinan & Maintenance Tekstil', 'alamat' => 'Jl. KH. Samanhudi No. 88, Sukoharjo', 'lat' => -7.67410000, 'lng' => 110.83520000, 'radius' => 100, 'masuk' => '07:30:00', 'pulang' => '16:00:00', 'hari' => 6, 'pic' => 'Gunawan Wibisono', 'wa' => '081234560005'],
            ['jurusan' => 'TP', 'nama' => 'CV Karya Teknik Mesin', 'bidang' => 'Fabrikasi & CNC Machining', 'alamat' => 'Kawasan Industri Masaran, Sragen', 'lat' => -7.45890000, 'lng' => 110.94620000, 'radius' => 90, 'masuk' => '08:00:00', 'pulang' => '16:30:00', 'hari' => 6, 'pic' => 'Suyanto', 'wa' => '081234560006'],
            ['jurusan' => 'TKR', 'nama' => 'Nasmoco Toyota Slamet Riyadi', 'bidang' => 'Otomotif & Servis Kendaraan', 'alamat' => 'Jl. Slamet Riyadi No. 558, Surakarta', 'lat' => -7.56080000, 'lng' => 110.79320000, 'radius' => 100, 'masuk' => '08:00:00', 'pulang' => '16:30:00', 'hari' => 6, 'pic' => 'Joko Purnomo', 'wa' => '081234560007'],
            ['jurusan' => 'TKR', 'nama' => 'Bengkel Maju Motor Sragen', 'bidang' => 'Servis & Kelistrikan Mobil', 'alamat' => 'Jl. Raya Timur Km 3, Sragen', 'lat' => -7.42090000, 'lng' => 111.04510000, 'radius' => 70, 'masuk' => '08:00:00', 'pulang' => '16:30:00', 'hari' => 6, 'pic' => 'Andi Kurniawan', 'wa' => '081234560008'],
            ['jurusan' => 'TKP', 'nama' => 'PT Wijaya Konstruksi Nusantara', 'bidang' => 'Konstruksi Sipil & Bangunan', 'alamat' => 'Jl. Ring Road Utara No. 21, Sragen', 'lat' => -7.41650000, 'lng' => 111.01540000, 'radius' => 100, 'masuk' => '07:30:00', 'pulang' => '16:30:00', 'hari' => 6, 'pic' => 'Ir. Hadi Pratama', 'wa' => '081234560009'],
            ['jurusan' => 'TKP', 'nama' => 'CV Bangun Karya Perumahan', 'bidang' => 'Properti & Konstruksi Perumahan', 'alamat' => 'Jl. Brigjen Katamso No. 9, Sragen', 'lat' => -7.42840000, 'lng' => 111.02890000, 'radius' => 90, 'masuk' => '08:00:00', 'pulang' => '16:30:00', 'hari' => 6, 'pic' => 'Dedi Supriyanto', 'wa' => '081234560010'],
            ['jurusan' => 'DPIB', 'nama' => 'CV Graha Arsitektur Sragen', 'bidang' => 'Konsultan Arsitektur & BIM', 'alamat' => 'Jl. Diponegoro No. 34, Sragen', 'lat' => -7.42590000, 'lng' => 111.02110000, 'radius' => 80, 'masuk' => '08:00:00', 'pulang' => '17:00:00', 'hari' => 5, 'pic' => 'Rizka Amalia, S.Ars.', 'wa' => '081234560011'],
            ['jurusan' => 'DPIB', 'nama' => 'Studio Desain Ruang Solo', 'bidang' => 'Desain Interior & Pemodelan 3D', 'alamat' => 'Jl. Adi Sucipto No. 102, Surakarta', 'lat' => -7.55120000, 'lng' => 110.78540000, 'radius' => 80, 'masuk' => '08:30:00', 'pulang' => '17:00:00', 'hari' => 5, 'pic' => 'Feri Anggara, S.T.', 'wa' => '081234560012'],
        ];

        foreach ($dudiList as $item) {
            $dudi = Dudi::create([
                'nama_perusahaan' => $item['nama'],
                'bidang_usaha' => $item['bidang'],
                'alamat' => $item['alamat'],
                'latitude' => $item['lat'],
                'longitude' => $item['lng'],
                'radius_meter' => $item['radius'],
                'jam_masuk' => $item['masuk'],
                'jam_pulang' => $item['pulang'],
                'toleransi_menit' => 15,
                'hari_kerja' => $item['hari'],
                'nama_pic' => $item['pic'],
                'kontak_pic' => $item['wa'],
                'is_active' => true,
            ]);

            if (isset($jurusanMap[$item['jurusan']])) {
                $dudi->jurusan()->sync([$jurusanMap[$item['jurusan']]]);
            }

            $user = User::create([
                'name' => $item['pic'],
                'username' => $item['wa'],
                'email' => null,
                'password' => $dudiPassword,
                'no_hp' => $item['wa'],
                'is_active' => true,
            ]);

            if (isset($jurusanMap[$item['jurusan']])) {
                $dudi->jurusan()->sync([$jurusanMap[$item['jurusan']]]);
            }
            $user->assignRole('dudi');

            PembimbingDudi::create([
                'user_id' => $user->id,
                'dudi_id' => $dudi->id,
                'nama_lengkap' => $item['pic'],
                'jabatan' => 'Pembimbing Lapangan (PIC Utama)',
                'no_hp' => $item['wa'],
                'is_pic_utama' => true,
            ]);
        }
    }
}
