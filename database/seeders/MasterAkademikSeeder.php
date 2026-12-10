<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\Jurusan;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = Hash::make('smkn2sragen');

        // 1. Admin
        $admin = User::create([
            'name' => 'Admin SMKN 2 Sragen',
            'username' => 'admin@smkn2sragen.sch.id',
            'email' => 'admin@smkn2sragen.sch.id',
            'password' => $adminPassword,
            'no_hp' => '08112630001',
            'is_active' => true,
        ]);
        $admin->assignRole('admin');

        // 2. 6 Jurusan SMKN 2 Sragen + 12 Kelas (2 rombel per jurusan)
        $jurusanData = [
            ['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan', 'desc' => 'Infrastruktur jaringan, server, dan fiber optik'],
            ['kode' => 'TITL', 'nama' => 'Teknik Instalasi Tenaga Listrik', 'desc' => 'Instalasi listrik industri, panel daya, dan otomasi'],
            ['kode' => 'TP', 'nama' => 'Teknik Pemesinan', 'desc' => 'Bubut, frais, dan pemrograman mesin CNC'],
            ['kode' => 'TKR', 'nama' => 'Teknik Kendaraan Ringan', 'desc' => 'Perawatan mesin, kelistrikan, dan sasis otomotif'],
            ['kode' => 'TKP', 'nama' => 'Teknik Konstruksi dan Perumahan', 'desc' => 'Pelaksanaan konstruksi bangunan dan struktur'],
            ['kode' => 'DPIB', 'nama' => 'Desain Pemodelan dan Informasi Bangunan', 'desc' => 'CAD arsitektur, RAB, dan pemodelan BIM'],
        ];

        $kelasMap = [];
        foreach ($jurusanData as $j) {
            $jurusan = Jurusan::create([
                'kode_jurusan' => $j['kode'],
                'nama_jurusan' => $j['nama'],
                'deskripsi' => $j['desc'],
            ]);

            $kelasMap[$j['kode']] = [
                Kelas::create(['jurusan_id' => $jurusan->id, 'nama_kelas' => "XI {$j['kode']} 1", 'tingkatan' => 11]),
                Kelas::create(['jurusan_id' => $jurusan->id, 'nama_kelas' => "XI {$j['kode']} 2", 'tingkatan' => 11]),
            ];
        }

        // 3. 20 Guru Pembimbing (6 guru pertama merangkap Koordinator Jurusan)
        $guruData = [
            ['nip' => '198003122006041001', 'depan' => '', 'nama' => 'Budi Santoso', 'belakang' => 'S.Kom.'],
            ['nip' => '197911042005012002', 'depan' => 'Dra.', 'nama' => 'Nurhayati', 'belakang' => 'M.Pd.'],
            ['nip' => '198207152008011003', 'depan' => '', 'nama' => 'Eko Prasetyo', 'belakang' => 'S.Pd., M.T.'],
            ['nip' => '197805202003121004', 'depan' => 'Drs.', 'nama' => 'Bambang Sutrisno', 'belakang' => ''],
            ['nip' => '198409102009021005', 'depan' => '', 'nama' => 'Agus Salim', 'belakang' => 'S.T.'],
            ['nip' => '198501182010012006', 'depan' => '', 'nama' => 'Sri Wahyuni', 'belakang' => 'S.T., M.Eng.'],
            ['nip' => '198604222011011007', 'depan' => '', 'nama' => 'Hendra Gunawan', 'belakang' => 'S.T.'],
            ['nip' => '198708142012122008', 'depan' => '', 'nama' => 'Rina Marlina', 'belakang' => 'S.Kom.'],
            ['nip' => '198312032009031009', 'depan' => '', 'nama' => 'Slamet Riyadi', 'belakang' => 'S.Pd.'],
            ['nip' => '198902272014021010', 'depan' => '', 'nama' => 'Wahyu Nugroho', 'belakang' => 'S.T.'],
            ['nip' => '199006112015022011', 'depan' => '', 'nama' => 'Dewi Kartika', 'belakang' => 'S.Pd.'],
            ['nip' => '198810052014031012', 'depan' => '', 'nama' => 'Arif Rahman', 'belakang' => 'S.Pd.'],
            ['nip' => '199103192019031013', 'depan' => '', 'nama' => 'Fajar Setiawan', 'belakang' => 'S.Kom.'],
            ['nip' => '199207252019032014', 'depan' => '', 'nama' => 'Lestari Handayani', 'belakang' => 'S.Pd.'],
            ['nip' => '198111302007011015', 'depan' => '', 'nama' => 'Joko Susilo', 'belakang' => 'S.T.'],
            ['nip' => '198506082010011016', 'depan' => '', 'nama' => 'Teguh Widodo', 'belakang' => 'S.Pd.'],
            ['nip' => '199304122020122017', 'depan' => '', 'nama' => 'Ratna Sari', 'belakang' => 'S.T.'],
            ['nip' => '199409212020121018', 'depan' => '', 'nama' => 'Dimas Saputra', 'belakang' => 'S.Pd.'],
            ['nip' => '198701152011012019', 'depan' => '', 'nama' => 'Endah Purwati', 'belakang' => 'S.Pd.'],
            ['nip' => '199508092022211020', 'depan' => '', 'nama' => 'Rizky Hidayat', 'belakang' => 'S.T.'],
        ];

        foreach ($guruData as $idx => $g) {
            $fullName = trim(($g['depan'] ? $g['depan'] . ' ' : '') . $g['nama'] . ($g['belakang'] ? ', ' . $g['belakang'] : ''));
            $emailSlug = strtolower(str_replace(' ', '.', $g['nama']));

            $user = User::create([
                'name' => $fullName,
                'username' => $g['nip'],
                'email' => "{$emailSlug}@smkn2sragen.sch.id",
                'password' => $adminPassword,
                'no_hp' => '08122600' . str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);

            $user->assignRole('guru');
            if ($idx < 6) {
                $user->assignRole('koordinator');
            }

            Guru::create([
                'user_id' => $user->id,
                'nip' => $g['nip'],
                'nama_lengkap' => $g['nama'],
                'no_hp_guru' => $user->no_hp,
                'gelar_depan' => $g['depan'] ?: null,
                'gelar_belakang' => $g['belakang'] ?: null,
            ]);
        }

        // 4. 192 Siswa (32 siswa per jurusan: 16 per rombel)
        $firstNamesMale = ['Ahmad', 'Bagus', 'Dimas', 'Fajar', 'Galih', 'Hendra', 'Ilham', 'Joko', 'Kurniawan', 'Lukman', 'Muhammad', 'Naufal', 'Pratama', 'Reza', 'Satria', 'Wahyu'];
        $firstNamesFemale = ['Aulia', 'Bella', 'Citra', 'Dewi', 'Eka', 'Fitri', 'Gita', 'Hana', 'Intan', 'Kartika', 'Laras', 'Maya', 'Nadia', 'Putri', 'Rina', 'Siti'];
        $lastNames = ['Fauzi', 'Pratama', 'Wijaya', 'Saputra', 'Nugroho', 'Rahmawati', 'Kusuma', 'Hidayat', 'Setiawan', 'Lestari', 'Permata', 'Mahendra', 'Santoso', 'Wibowo', 'Sari', 'Utami'];
        $kotaLahir = ['Sragen', 'Karanganyar', 'Ngawi', 'Surakarta', 'Boyolali'];

        $counter = 1;
        foreach ($kelasMap as $kode => $rombelList) {
            foreach ($rombelList as $rombelIdx => $kelas) {
                for ($i = 0; $i < 16; $i++) {
                    $isMale = ($i % 2 === 0);
                    $first = $isMale
                        ? $firstNamesMale[($counter + $i) % count($firstNamesMale)]
                        : $firstNamesFemale[($counter + $i) % count($firstNamesFemale)];
                    $last = $lastNames[($counter * 3 + $i + $rombelIdx) % count($lastNames)];
                    $nama = "{$first} {$last}";
                    $nisn = '008412' . str_pad((string) $counter, 4, '0', STR_PAD_LEFT);

                    $user = User::create([
                        'name' => $nama,
                        'username' => $nisn,
                        'email' => null,
                        'password' => Hash::make($nisn),
                        'no_hp' => '08564200' . str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
                        'is_active' => true,
                    ]);
                    $user->assignRole('siswa');

                    Siswa::create([
                        'user_id' => $user->id,
                        'kelas_id' => $kelas->id,
                        'nisn' => $nisn,
                        'nama_lengkap' => $nama,
                        'tempat_lahir' => $kotaLahir[$counter % count($kotaLahir)],
                        'tanggal_lahir' => sprintf('2009-%02d-%02d', (($counter % 12) + 1), (($counter % 28) + 1)),
                        'jenis_kelamin' => $isMale ? 'L' : 'P',
                        'alamat' => 'Jl. Raya Sukowati No. ' . ($counter + 10) . ', Sragen',
                        'nama_ortu' => 'Bapak ' . $last,
                        'no_hp_ortu' => '08132900' . str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
                    ]);

                    $counter++;
                }
            }
        }
    }
}
