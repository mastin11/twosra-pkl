<?php

namespace App\Services;

use App\Models\Dudi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\PembimbingDudi;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class ExcelImportService
{
    public function preview(string $type, UploadedFile $file): array
    {
        $rows = $this->readRows($file);

        return match ($type) {
            'dudi' => $this->validateDudiRows($rows),
            'siswa' => $this->validateSiswaRows($rows),
            'guru' => $this->validateGuruRows($rows),
        };
    }

    public function import(string $type, UploadedFile $file): int
    {
        $result = $this->preview($type, $file);
        if ($result['error_count'] > 0 || $result['valid_count'] === 0) {
            throw new \InvalidArgumentException(
                $result['error_count'] > 0
                    ? "Upload ditolak: ditemukan {$result['error_count']} baris duplikat atau tidak valid."
                    : 'File Excel tidak memiliki baris data yang valid.'
            );
        }

        $items = $result['payload'];

        DB::transaction(function () use ($type, $items) {
            if ($type === 'dudi') {
                $pass = Hash::make('dudi1234');
                foreach ($items as $item) {
                    $dudi = Dudi::create($item['dudi']);
                    $user = User::create([
                        'name' => $item['dudi']['nama_pic'],
                        'username' => $item['dudi']['kontak_pic'],
                        'password' => $pass,
                        'no_hp' => $item['dudi']['kontak_pic'],
                        'is_active' => true,
                        'must_change_password' => true,
                    ]);
                    $user->assignRole('dudi');
                    PembimbingDudi::create([
                        'user_id' => $user->id,
                        'dudi_id' => $dudi->id,
                        'nama_lengkap' => $item['dudi']['nama_pic'],
                        'jabatan' => 'Pembimbing Lapangan (PIC Utama)',
                        'no_hp' => $item['dudi']['kontak_pic'],
                        'is_pic_utama' => true,
                    ]);
                }
            } elseif ($type === 'siswa') {
                foreach ($items as $item) {
                    $user = User::create([
                        'name' => $item['nama_lengkap'],
                        'username' => $item['nisn'],
                        'no_hp' => $item['no_hp'] ?? null,
                        'password' => Hash::make($item['nisn']),
                        'is_active' => true,
                        'must_change_password' => true,
                    ]);
                    $user->assignRole('siswa');
                    Siswa::create([
                        'user_id' => $user->id,
                        'kelas_id' => $item['kelas_id'],
                        'nisn' => $item['nisn'],
                        'nama_lengkap' => $item['nama_lengkap'],
                        'jenis_kelamin' => $item['jenis_kelamin'],
                        'tempat_lahir' => $item['tempat_lahir'],
                        'tanggal_lahir' => $item['tanggal_lahir'],
                    ]);
                }
            } elseif ($type === 'guru') {
                $pass = Hash::make('smkn2sragen');
                foreach ($items as $item) {
                    $user = User::create([
                        'name' => $item['full_name'],
                        'username' => $item['username'],
                        'email' => $item['email'],
                        'no_hp' => $item['no_hp'],
                        'password' => $pass,
                        'is_active' => true,
                        'must_change_password' => true,
                    ]);
                    $user->assignRole('guru');
                    Guru::create([
                        'user_id' => $user->id,
                        'nip' => $item['nip'],
                        'gelar_depan' => $item['gelar_depan'],
                        'nama_lengkap' => $item['nama_lengkap'],
                        'gelar_belakang' => $item['gelar_belakang'],
                        'no_hp_guru' => $item['no_hp'],
                    ]);
                }
            }
        });

        return count($items);
    }

    private function readRows(UploadedFile $file): Collection
    {
        $collector = new class implements ToCollection, WithHeadingRow
        {
            public Collection $rows;

            public function collection(Collection $collection): void
            {
                $this->rows = $collection;
            }
        };

        Excel::import($collector, $file);

        return $collector->rows ?? collect();
    }

    private function validateDudiRows(Collection $rows): array
    {
        $existingUsernames = User::pluck('username')->flip();
        $seen = [];
        $preview = [];
        $payload = [];
        $errorCount = 0;

        foreach ($rows as $idx => $row) {
            $nama = trim((string) ($row['nama_perusahaan'] ?? ''));
            $pic = trim((string) ($row['nama_pic'] ?? ''));
            $kontak = trim((string) ($row['kontak_pic'] ?? ''));
            $errors = [];

            if ($nama === '' || $pic === '' || $kontak === '') {
                $errors[] = 'Kolom nama_perusahaan, nama_pic, dan kontak_pic wajib diisi';
            }
            if ($kontak !== '' && $existingUsernames->has($kontak)) {
                $errors[] = "Kontak PIC {$kontak} sudah terdaftar di database";
            }
            if ($kontak !== '' && isset($seen[$kontak])) {
                $errors[] = "Kontak PIC {$kontak} duplikat di dalam file Excel";
            }
            if ($kontak !== '') {
                $seen[$kontak] = true;
            }

            $isValid = empty($errors);
            if (! $isValid) {
                $errorCount++;
            } else {
                $payload[] = [
                    'dudi' => [
                        'nama_perusahaan' => $nama,
                        'bidang_usaha' => trim((string) ($row['bidang_usaha'] ?? '')) ?: null,
                        'alamat' => trim((string) ($row['alamat'] ?? '-')) ?: '-',
                        'latitude' => is_numeric($row['latitude'] ?? null) ? (float) $row['latitude'] : -7.4245,
                        'longitude' => is_numeric($row['longitude'] ?? null) ? (float) $row['longitude'] : 111.0221,
                        'radius_meter' => is_numeric($row['radius_meter'] ?? null) ? (int) $row['radius_meter'] : 100,
                        'jam_masuk' => trim((string) ($row['jam_masuk'] ?? '08:00')) ?: '08:00',
                        'jam_pulang' => trim((string) ($row['jam_pulang'] ?? '17:00')) ?: '17:00',
                        'toleransi_menit' => is_numeric($row['toleransi_menit'] ?? null) ? (int) $row['toleransi_menit'] : 15,
                        'hari_kerja' => in_array((int) ($row['hari_kerja'] ?? 5), [5, 6], true) ? (int) $row['hari_kerja'] : 5,
                        'nama_pic' => $pic,
                        'kontak_pic' => $kontak,
                        'is_active' => true,
                    ],
                ];
            }

            $preview[] = [
                'row' => $idx + 2,
                'key' => $kontak ?: '-',
                'label' => $nama ?: '(Kosong)',
                'status' => $isValid ? 'valid' : 'error',
                'message' => $isValid ? 'Valid' : implode('; ', $errors),
            ];
        }

        return [
            'valid_count' => count($payload),
            'error_count' => $errorCount,
            'rows' => $preview,
            'payload' => $payload,
        ];
    }

    private function validateSiswaRows(Collection $rows): array
    {
        $existingNisn = Siswa::pluck('nisn')->flip();
        $existingUser = User::pluck('username')->flip();
        $kelasMap = Kelas::pluck('id', 'nama_kelas');
        $seen = [];
        $preview = [];
        $payload = [];
        $errorCount = 0;

        foreach ($rows as $idx => $row) {
            $nisn = trim((string) ($row['nisn'] ?? ''));
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $kelasNama = trim((string) ($row['kelas'] ?? ''));
            $jk = strtoupper(trim((string) ($row['jenis_kelamin'] ?? 'L')));
            $noHp = trim((string) ($row['no_hp'] ?? '')) ?: null;
            $errors = [];

            if ($nisn === '' || $nama === '' || $kelasNama === '') {
                $errors[] = 'Kolom nisn, nama_lengkap, dan kelas wajib diisi';
            }
            if ($noHp !== null && mb_strlen($noHp) > 20) {
                $errors[] = 'no_hp maksimal 20 karakter';
            }
            if ($kelasNama !== '' && ! $kelasMap->has($kelasNama)) {
                $errors[] = "Kelas '{$kelasNama}' tidak ditemukan di Master Kelas";
            }
            if (! in_array($jk, ['L', 'P'], true)) {
                $errors[] = 'jenis_kelamin harus L atau P';
            }
            if ($nisn !== '' && ($existingNisn->has($nisn) || $existingUser->has($nisn))) {
                $errors[] = "NISN {$nisn} sudah terdaftar di database";
            }
            if ($nisn !== '' && isset($seen[$nisn])) {
                $errors[] = "NISN {$nisn} duplikat di dalam file Excel";
            }
            if ($nisn !== '') {
                $seen[$nisn] = true;
            }

            $isValid = empty($errors);
            if (! $isValid) {
                $errorCount++;
            } else {
                $payload[] = [
                    'nisn' => $nisn,
                    'nama_lengkap' => $nama,
                    'kelas_id' => $kelasMap->get($kelasNama),
                    'jenis_kelamin' => $jk,
                    'tempat_lahir' => trim((string) ($row['tempat_lahir'] ?? '')) ?: null,
                    'tanggal_lahir' => trim((string) ($row['tanggal_lahir'] ?? '')) ?: null,
                    'no_hp' => $noHp,
                ];
            }

            $preview[] = [
                'row' => $idx + 2,
                'key' => $nisn ?: '-',
                'label' => $nama ?: '(Kosong)',
                'status' => $isValid ? 'valid' : 'error',
                'message' => $isValid ? "Valid ({$kelasNama})" : implode('; ', $errors),
            ];
        }

        return [
            'valid_count' => count($payload),
            'error_count' => $errorCount,
            'rows' => $preview,
            'payload' => $payload,
        ];
    }

    private function validateGuruRows(Collection $rows): array
    {
        $existingNip = Guru::whereNotNull('nip')->pluck('nip')->flip();
        $existingEmail = User::whereNotNull('email')->pluck('email')->flip();
        $existingUser = User::pluck('username')->flip();
        $seenNip = [];
        $seenEmail = [];
        $preview = [];
        $payload = [];
        $errorCount = 0;

        foreach ($rows as $idx => $row) {
            $nip = trim((string) ($row['nip'] ?? ''));
            $depan = trim((string) ($row['gelar_depan'] ?? '')) ?: null;
            $nama = trim((string) ($row['nama_lengkap'] ?? ''));
            $belakang = trim((string) ($row['gelar_belakang'] ?? '')) ?: null;
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $noHp = trim((string) ($row['no_hp'] ?? '')) ?: null;
            $errors = [];

            if ($nama === '' || $email === '') {
                $errors[] = 'Kolom nama_lengkap dan email wajib diisi';
            }
            if ($email !== '' && $existingEmail->has($email)) {
                $errors[] = "Email {$email} sudah terdaftar";
            }
            if ($email !== '' && isset($seenEmail[$email])) {
                $errors[] = "Email {$email} duplikat di Excel";
            }
            if ($nip !== '' && ($existingNip->has($nip) || $existingUser->has($nip))) {
                $errors[] = "NIP {$nip} sudah terdaftar";
            }
            if ($nip !== '' && isset($seenNip[$nip])) {
                $errors[] = "NIP {$nip} duplikat di Excel";
            }

            if ($email !== '') {
                $seenEmail[$email] = true;
            }
            if ($nip !== '') {
                $seenNip[$nip] = true;
            }

            $isValid = empty($errors);
            if (! $isValid) {
                $errorCount++;
            } else {
                $fullName = trim(($depan ? $depan.' ' : '').$nama.($belakang ? ', '.$belakang : ''));
                $payload[] = [
                    'nip' => $nip ?: null,
                    'gelar_depan' => $depan,
                    'nama_lengkap' => $nama,
                    'gelar_belakang' => $belakang,
                    'full_name' => $fullName,
                    'email' => $email,
                    'username' => $nip ?: $email,
                    'no_hp' => $noHp,
                ];
            }

            $preview[] = [
                'row' => $idx + 2,
                'key' => $nip ?: $email,
                'label' => $nama ?: '(Kosong)',
                'status' => $isValid ? 'valid' : 'error',
                'message' => $isValid ? 'Valid' : implode('; ', $errors),
            ];
        }

        return [
            'valid_count' => count($payload),
            'error_count' => $errorCount,
            'rows' => $preview,
            'payload' => $payload,
        ];
    }
}
