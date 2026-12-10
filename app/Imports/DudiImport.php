<?php

namespace App\Imports;

use App\Models\Dudi;
use App\Models\PembimbingDudi;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class DudiImport implements ToCollection, WithHeadingRow
{
    public int $imported = 0;

    public int $skipped = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $row) {
            $nama = trim((string) ($row['nama_perusahaan'] ?? ''));
            $kontak = trim((string) ($row['kontak_pic'] ?? ''));
            $pic = trim((string) ($row['nama_pic'] ?? ''));

            if ($nama === '' || $kontak === '' || $pic === '' || User::where('username', $kontak)->exists()) {
                $this->skipped++;
                continue;
            }

            DB::transaction(function () use ($row, $nama, $kontak, $pic) {
                $dudi = Dudi::create([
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
                ]);

                $user = User::create([
                    'name' => $pic,
                    'username' => $kontak,
                    'password' => Hash::make('dudi1234'),
                    'no_hp' => $kontak,
                    'is_active' => true,
                ]);
                $user->assignRole('dudi');

                PembimbingDudi::create([
                    'user_id' => $user->id,
                    'dudi_id' => $dudi->id,
                    'nama_lengkap' => $pic,
                    'jabatan' => 'Pembimbing Lapangan (PIC Utama)',
                    'no_hp' => $kontak,
                    'is_pic_utama' => true,
                ]);

                $this->imported++;
            });
        }
    }
}
