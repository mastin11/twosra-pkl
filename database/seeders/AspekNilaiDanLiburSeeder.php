<?php

namespace Database\Seeders;

use App\Models\AspekNilai;
use App\Models\HariLibur;
use Illuminate\Database\Seeder;

class AspekNilaiDanLiburSeeder extends Seeder
{
    public function run(): void
    {
        // 10 Aspek Penilaian Seragam (5 Non-Teknis / Kepribadian + 5 Teknis / Kompetensi)
        $aspek = [
            ['nama' => 'Disiplin & Kehadiran', 'kategori' => 'non_teknis', 'urutan' => 1],
            ['nama' => 'Kerja Sama Tim', 'kategori' => 'non_teknis', 'urutan' => 2],
            ['nama' => 'Inisiatif & Komunikasi', 'kategori' => 'non_teknis', 'urutan' => 3],
            ['nama' => 'Tanggung Jawab', 'kategori' => 'non_teknis', 'urutan' => 4],
            ['nama' => 'Sikap Kerja & Penampilan', 'kategori' => 'non_teknis', 'urutan' => 5],
            ['nama' => 'Penguasaan Kompetensi Keahlian', 'kategori' => 'teknis', 'urutan' => 6],
            ['nama' => 'Kualitas & Ketepatan Hasil Kerja', 'kategori' => 'teknis', 'urutan' => 7],
            ['nama' => 'Keselamatan & Prosedur K3', 'kategori' => 'teknis', 'urutan' => 8],
            ['nama' => 'Dokumentasi & Pelaporan', 'kategori' => 'teknis', 'urutan' => 9],
            ['nama' => 'Kreativitas & Pemecahan Masalah', 'kategori' => 'teknis', 'urutan' => 10],
        ];

        foreach ($aspek as $item) {
            AspekNilai::create([
                'nama_aspek' => $item['nama'],
                'kategori' => $item['kategori'],
                'urutan' => $item['urutan'],
                'is_active' => true,
            ]);
        }

        // Hari Libur Nasional & Sekolah 2026/2027
        $libur = [
            ['tanggal' => '2026-08-17', 'keterangan' => 'Hari Kemerdekaan RI ke-81', 'tipe' => 'nasional_api'],
            ['tanggal' => '2026-08-25', 'keterangan' => 'Maulid Nabi Muhammad SAW', 'tipe' => 'nasional_api'],
            ['tanggal' => '2026-10-12', 'keterangan' => 'Libur Penilaian Tengah Semester Sekolah', 'tipe' => 'sekolah_manual'],
            ['tanggal' => '2026-12-25', 'keterangan' => 'Hari Raya Natal', 'tipe' => 'nasional_api'],
            ['tanggal' => '2027-01-01', 'keterangan' => 'Tahun Baru Masehi 2027', 'tipe' => 'nasional_api'],
            ['tanggal' => '2027-01-05', 'keterangan' => 'Isra Mikraj Nabi Muhammad SAW', 'tipe' => 'nasional_api'],
            ['tanggal' => '2027-02-06', 'keterangan' => 'Tahun Baru Imlek 2578', 'tipe' => 'nasional_api'],
            ['tanggal' => '2027-03-10', 'keterangan' => 'Hari Suci Nyepi Tahun Baru Saka 1949', 'tipe' => 'nasional_api'],
            ['tanggal' => '2027-03-26', 'keterangan' => 'Wafat Yesus Kristus', 'tipe' => 'nasional_api'],
        ];

        foreach ($libur as $row) {
            HariLibur::create([
                'tanggal' => $row['tanggal'],
                'keterangan' => $row['keterangan'],
                'tipe' => $row['tipe'],
                'dudi_id' => null,
            ]);
        }
    }
}
