# Jurnal PKL — SMKN 2 Sragen (`twosra-pkl`)

Sistem informasi manajemen Praktik Kerja Lapangan (PKL) terpadu untuk **SMKN 2 Sragen** yang mencakup pengelolaan periode PKL, master data DUDI/siswa/guru, ploting siswa & pembimbing, presensi geofencing, jurnal harian, pengajuan izin, monitoring kunjungan guru, penilaian, serta cetak rekap & sertifikat PDF/Excel.

<p align="center">
  <img src="bahan/dashboard_admin.png" alt="Dashboard Admin Jurnal PKL SMKN 2 Sragen" width="100%">
</p>

## Fitur Utama per Role

- **Admin (Hubin)**
  - Kelola periode PKL (`Draft`, `Aktif`, `Diarsipkan`), jurusan, rombel kelas, dan penetapan koordinator jurusan.
  - Master Mitra DUDI (koordinat geofencing, radius presensi, jam masuk/pulang, hari kerja 5/6 hari, mentor/PIC DUDI, serta import massal `.xlsx`).
  - Master Siswa & Guru (input manual, import `.xlsx` dengan validasi preview, hapus massal, dan reset password).
  - Kalender Hari Libur dengan sinkronisasi libur nasional SKB 3 Menteri (termasuk opsi cuti bersama) serta backup database.
- **Koordinator Jurusan**
  - Ploting siswa & guru pembimbing per DUDI dengan tampilan Kanban (*Drag & Drop* / klik cepat), rekap ploting `.xlsx` & `.pdf`.
  - Matriks presensi bulanan (penyesuaian hari kerja DUDI, status `H/T/P/TP/TAM/TAP/I/S/A/L`), export Excel, dan cetak rekap PDF A4 Portrait per siswa.
  - Progres kunjungan guru, override nilai 10 aspek, dan penerbitan sertifikat PKL, serta menu pembimbing apabila merangkap sebagai guru pembimbing.
- **Guru Pembimbing Sekolah**
  - Monitoring siswa bimbingan, persetujuan pengajuan izin, dan pelaporan visit/kunjungan DUDI.
- **Pembimbing DUDI**
  - Verifikasi jurnal harian siswa, persetujuan izin, dan input penilaian akhir PKL.
- **Siswa**
  - Presensi masuk & pulang berbasis lokasi (geofencing), konfirmasi pulang cepat dengan alasan, pengisian jurnal harian, dan pengajuan izin/sakit.

## Teknologi

- **Backend:** Laravel, PHP, MySQL, Laravel Reverb, Laravel Excel (`maatwebsite/excel`), DomPDF (`barryvdh/laravel-dompdf`)
- **Frontend:** Inertia.js, Vue 3 (TypeScript), Tailwind CSS, Vite, Lucide Icons, Leaflet

## Instalasi Singkat

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
```

Jalankan server pengembangan:

```bash
php artisan serve
php artisan reverb:start
```
