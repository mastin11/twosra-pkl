# Jurnal PKL — SMKN 2 Sragen

Sistem informasi manajemen **Praktik Kerja Lapangan (PKL)** terpadu untuk **SMKN 2 Sragen**. Aplikasi menangani seluruh siklus PKL, mulai dari pembukaan periode, penyiapan master data (DUDI, siswa, guru), ploting penempatan, presensi harian berbasis geofencing, jurnal harian siswa, pengajuan izin berjenjang, monitoring kunjungan guru, penilaian akhir, sampai penerbitan sertifikat digital dan laporan Excel/PDF.

<p align="center">
  <img src="bahan/dashboard_admin.png" alt="Dashboard Admin — Jurnal PKL SMKN 2 Sragen" width="100%">
</p>
<p align="center"><em>Halaman utama <strong>Dashboard Admin (Hubin)</strong> — status periode aktif, ringkasan mitra DUDI, ploting siswa, dan sebaran 6 jurusan.</em></p>

---

## Daftar Isi

- [Tentang Aplikasi](#tentang-aplikasi)
- [Fitur per Role](#fitur-per-role)
- [Aturan Bisnis Kunci](#aturan-bisnis-kunci)
- [Arsitektur & Teknologi](#arsitektur--teknologi)
- [Struktur Modul & Rute](#struktur-modul--rute)
- [Model Data](#model-data)
- [Struktur Direktori](#struktur-direktori)
- [Instalasi](#instalasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Akun Default (Seeder)](#akun-default-seeder)
- [Pengujian](#pengujian)
- [Dokumentasi Proyek](#dokumentasi-proyek)

---

## Tentang Aplikasi

Jurnal PKL adalah aplikasi monolith berbasis **Laravel + Inertia.js + Vue 3 (TypeScript)** yang dipakai oleh lima peran pengguna berbeda dalam satu basis kode. Tidak ada REST API terpisah: controller Laravel mengirim props langsung ke halaman Vue, sehingga navigasi terasa seperti SPA tanpa kehilangan routing dan middleware Laravel.

Fokus desain aplikasi:

- **Mobile-first untuk siswa** — presensi dan jurnal dikerjakan dari ponsel, dengan dukungan PWA (*Add to Home Screen*).
- **Realtime tanpa reload** — presensi dan pengajuan izin disiarkan lewat WebSocket (Laravel Reverb) ke dashboard pembimbing.
- **Hemat bandwidth** — foto jurnal, bukti izin, dan foto kunjungan dikompres di sisi klien sebelum diunggah.
- **Isolasi data per jurusan** — Koordinator hanya melihat data jurusan yang menjadi tanggung jawabnya.

---

## Fitur per Role

### 1. Admin / Hubin (Superadmin)

- **Manajemen Periode PKL** dengan siklus status `Draft` -> `Aktif` -> `Diarsipkan`, termasuk proteksi periode yang sudah diarsipkan (read-only).
- **Master Mitra DUDI**: nama, alamat, bidang, jadwal kerja (`jam_masuk`, `jam_pulang`), `toleransi_menit`, `radius_meter`, dan koordinat GPS lewat peta interaktif Leaflet (OSM). Mendukung tambah/ubah/hapus, hapus massal, import massal `.xlsx` dengan pratinjau anti-duplikat, serta unduh template.
- **Manajemen akun mentor/PIC DUDI** (maksimal 2 akun per DUDI) lengkap dengan reset password.
- **Jurusan & Kelas**: CRUD 6 jurusan dan rombel kelasnya, serta penetapan **Koordinator Jurusan**.
- **Master Siswa & Guru**: CRUD, hapus massal, reset password, import `.xlsx` dengan pratinjau validasi dan template siap unduh.
- **Kalender Hari Libur**: sinkronisasi libur nasional dan penambahan libur manual sekolah.
- **Backup Database**: unduh cadangan database langsung dari panel.

### 2. Koordinator Jurusan

- Dashboard metrik yang terisolasi pada `jurusan_id` miliknya (middleware `koordinator.scope`).
- **Ploting siswa & guru pembimbing** ke DUDI mitra, termasuk sinkronisasi ploting per DUDI dan rekap ploting (Excel & PDF).
- **Matriks presensi bulanan** (tanggal 1-31) dengan status `H/TAM/TAP/I/S/A/L`, ekspor Excel, dan cetak rekap PDF per siswa.
- **Progres kunjungan guru** terhadap target minimal 3x visit per DUDI binaan.
- **Override nilai darurat** memakai 10 aspek penilaian yang identik dengan form DUDI (bukan input nilai gelondongan).
- **Penerbitan sertifikat digital** ber-QR Code, pratinjau, dan unduh batch dalam bentuk ZIP.

### 3. Guru Pembimbing Sekolah

- Monitoring presensi, keterisian jurnal, dan perkembangan siswa bimbingan pada periode aktif.
- **Approval izin tingkat 2 (dual-approval)** — izin baru sah (`I`/`S`) setelah disetujui DUDI lalu guru.
- **Pelaporan kunjungan DUDI** (tahap pengantaran, monitoring, penjemputan, plus kunjungan insidental) dengan catatan hasil koordinasi dan foto bukti.

### 4. Pembimbing DUDI

- **Monitoring harian** siswa bimbingan: jam masuk, jam pulang, status kehadiran, dan jurnal, lengkap dengan pemilih tanggal untuk meninjau riwayat.
- **Approval izin tingkat 1** dengan pratinjau lampiran surat bukti.
- **Penilaian akhir PKL** — nilai murni dari industri berdasarkan 10 aspek seragam pada skala 0-100; rata-rata dan predikat dihitung otomatis.

### 5. Siswa

- **Presensi masuk & pulang berbasis geofencing GPS** menggunakan Haversine distance, tanpa selfie.
- Konfirmasi **pulang cepat** dengan alasan yang tercatat.
- **Jurnal harian** berisi judul pekerjaan, uraian, dan satu foto dokumentasi yang dikompres otomatis di ponsel.
- **Pengajuan izin/sakit** untuk rentang tanggal dengan lampiran bukti.
- Rekap kehadiran pribadi dan unduh sertifikat digital (alumni).

---

## Aturan Bisnis Kunci

| Aturan | Implementasi |
| :--- | :--- |
| **Radius presensi** | Koordinat siswa divalidasi terhadap `lat`/`long` DUDI dengan `radius_meter` (toleransi 50-100 m) memakai formula Haversine. |
| **Toleransi keterlambatan** | `dudi.toleransi_menit` (default 15 menit). Absen masuk setelah batas tercatat `TAM`. |
| **Batas absen pulang** | Tombol pulang terkunci sampai `dudi.jam_pulang`; siswa yang tidak absen pulang sampai 23:59 WIB otomatis menjadi `TAP` lewat cron job. |
| **Tanpa keterangan** | Siswa tanpa presensi dan bukan hari libur/izin dicatat `A` (Alpa) oleh cron job. |
| **Cut-off jurnal** | Pengisian jurnal maksimal H+1 pukul 23:59 WIB; setelah itu terkunci. |
| **Auto-approved jurnal** | Jurnal langsung berstatus disetujui saat dikirim (tanpa paraf harian pembimbing). |
| **Dual-approval izin** | Izin wajib disetujui DUDI **dan** guru pembimbing sekolah; selama menunggu, status hari tersebut `MENUNGGU_APPROVAL` dan siswa tidak dialpakan. |
| **Target kunjungan guru** | Minimal 3x visit per DUDI dalam satu periode. |
| **Penilaian** | 100% dari DUDI atas 10 aspek seragam; Koordinator hanya boleh override dengan form aspek yang sama dan ditandai `is_override`. |
| **Verifikasi sertifikat** | QR Code pada sertifikat mengarah ke halaman publik `/verifikasi-sertifikat/{hash}`. |

Otomatisasi berjalan lewat `routes/console.php`:

```php
Schedule::command('pkl:evaluasi-presensi')
    ->dailyAt('23:59')
    ->timezone('Asia/Jakarta');
```

---

## Arsitektur & Teknologi

| Layer | Teknologi | Keterangan |
| :--- | :--- | :--- |
| Backend | **Laravel 13.x**, PHP **8.3+** | Routing, middleware, validasi, queue, scheduler. |
| Database | **MySQL 8** | Relasi transaksional dengan index pada kolom pencarian harian. |
| Adapter | **Inertia.js v2** | Menghubungkan controller Laravel ke komponen Vue tanpa REST API. |
| Frontend | **Vue 3 + TypeScript**, Vite | `<script setup lang="ts">` dengan type-safety. |
| UI Kit | **shadcn-vue / radix-vue**, Tailwind CSS, Lucide Icons | Design system Slate + Emerald dengan mode gelap. |
| PWA | **vite-plugin-pwa** | Manifest, service worker, ikon adaptif 192/512, mode standalone. |
| Realtime | **Laravel Reverb + Laravel Echo** | Broadcast presensi & perubahan izin ke dashboard. |
| RBAC | **spatie/laravel-permission** | 5 role: `admin`, `koordinator`, `guru`, `dudi`, `siswa`. |
| Import/Export | **maatwebsite/excel** | Template & impor siswa/guru/DUDI, ekspor presensi dan rekap nilai. |
| Dokumen | **barryvdh/laravel-dompdf**, **simple-qrcode** | Sertifikat 2 sisi (piagam + transkrip) dan QR verifikasi. |
| Peta | **Leaflet + OpenStreetMap**, Geolocation API | Penetapan titik DUDI dan pembacaan posisi siswa. |
| Kompresi Klien | **browser-image-compression** | Foto diunggah maksimal ~200 KB. |

---

## Struktur Modul & Rute

| Prefix | Guard | Controller | Halaman Vue |
| :--- | :--- | :--- | :--- |
| `/siswa` | `role:siswa` | `Siswa\SiswaDashboardController` | `Pages/Siswa/Dashboard.vue` |
| `/dudi` | `role:dudi` | `Dudi\DudiMonitoringController` | `Pages/Dudi/Monitoring.vue` |
| `/guru` | `role:guru` | `Guru\GuruDashboardController` | `Pages/Guru/Dashboard.vue` |
| `/koordinator` | `role:koordinator`, `koordinator.scope` | `Koordinator\KoordinatorDashboardController` | `Pages/Koordinator/Dashboard.vue` |
| `/admin` | `role:admin` | `Admin\AdminDashboardController` | `Pages/Admin/Overview.vue` |
| `/verifikasi-sertifikat/{hash}` | publik | `ReportController@verifyPublic` | — |

Setiap role juga dilindungi middleware `EnsurePasswordChanged`, sehingga akun hasil seeder wajib mengganti password lebih dulu melalui `/buat-password`.

Service domain yang menampung logika bisnis:

- `GeoService` — perhitungan jarak Haversine dan validasi radius.
- `IzinApprovalService` — alur persetujuan izin dua tingkat.
- `PenilaianService` — kalkulasi rata-rata dan predikat nilai.
- `ExcelImportService` — pratinjau dan impor massal `.xlsx`.
- `SertifikatPdfService` — perenderan sertifikat PDF beserta QR Code.

---

## Model Data

27 tabel (19 tabel domain + tabel infrastruktur Laravel), dikelompokkan per modul:

- **Autentikasi & RBAC**: `users`, tabel `spatie/laravel-permission`.
- **Master akademik**: `jurusan`, `kelas`, `guru`, `siswa`.
- **Master DUDI**: `dudi`, `dudi_jurusan`, `pembimbing_dudi`.
- **Periode & penempatan**: `periode_pkl`, `koordinator_jurusan`, `ploting_pkl`.
- **Transaksional harian**: `presensi`, `jurnal_harian`, `perizinan`.
- **Kunjungan**: `kunjungan_dudi`.
- **Penilaian & sertifikat**: `aspek_nilai`, `nilai_pkl`, `rekap_nilai_akhir`, `sertifikat_pkl`.
- **Kalender**: `hari_libur`.
- **Infrastruktur**: `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens`.

Relasi lengkap, tipe kolom, dan strategi indexing dijelaskan di [erd-jurnal.md](erd-jurnal.md).

---

## Struktur Direktori

```
twosra-pkl/
├── app/
│   ├── Events/                 # PresensiRecorded, IzinUpdated (broadcast Reverb)
│   ├── Exports/                # Template & rekap Excel
│   ├── Http/Controllers/       # Controller per role + ReportController
│   ├── Http/Middleware/        # EnsurePasswordChanged, scope koordinator
│   ├── Imports/                # Import .xlsx siswa/guru/DUDI
│   ├── Models/                 # 19 model Eloquent
│   └── Services/               # Geo, IzinApproval, Penilaian, SertifikatPdf, ExcelImport
├── database/
│   ├── migrations/             # Skema tabel domain & infrastruktur
│   └── seeders/                # Role, akademik, DUDI, periode & ploting, aspek nilai
├── resources/
│   ├── css/app.css
│   └── js/
│       ├── Components/         # UI kit & komponen domain
│       ├── composables/        # useTheme, useUrlParam
│       ├── Layouts/            # AppLayout, DudiLayout, SiswaMobileLayout
│       ├── Pages/              # Halaman per role
│       ├── lib/                # utils, date helper
│       └── types/              # Deklarasi tipe TypeScript
├── routes/
│   ├── web.php                 # Rute per role + verifikasi sertifikat
│   ├── channels.php            # Channel Reverb
│   └── console.php             # Scheduler evaluasi presensi
├── tests/                      # PHPUnit: auth, CRUD admin, alur operasional, reporting, cron
└── bahan/                      # Aset gambar & template import
```

---

## Instalasi

Prasyarat: **PHP 8.3+**, **Composer 2**, **Node.js 20+**, **MySQL 8**.

```bash
git clone https://github.com/aseppra/twosra-pkl.git
cd twosra-pkl

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database dan Reverb pada `.env`:

```dotenv
APP_NAME="Jurnal PKL SMKN 2 Sragen"
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jurnal_pkl
DB_USERNAME=root
DB_PASSWORD=

REVERB_APP_ID=1
REVERB_APP_KEY=local
REVERB_APP_SECRET=local
```

Migrasi, seeding, dan build aset:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
```

---

## Menjalankan Aplikasi

Cara cepat (menjalankan server, queue, Vite, dan Reverb sekaligus):

```bash
composer run dev
```

Atau jalankan setiap proses secara terpisah:

```bash
php artisan serve
php artisan reverb:start
php artisan queue:listen
npm run dev
```

Scheduler untuk evaluasi presensi harian 23:59 WIB:

```bash
php artisan schedule:work
# atau pada produksi cukup satu entri cron:
# * * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## Akun Default (Seeder)

Data seeder mencakup 1 admin, 20 guru (termasuk koordinator), 12 DUDI, 192 siswa, 192 ploting, serta 10 aspek penilaian dan kalender libur.

| Role | Username | Password |
| :--- | :--- | :--- |
| Admin / Hubin | `admin@smkn2sragen.sch.id` | `smkn2sragen` |
| Koordinator Jurusan | NIP | `smkn2sragen` |
| Guru Pembimbing | NIP | `smkn2sragen` |
| Pembimbing DUDI | No. WA PIC | `dudi1234` |
| Siswa | NISN | NISN (sama dengan username) |

Semua akun wajib mengganti password pada login pertama melalui halaman `/buat-password`.

---

## Pengujian

```bash
php artisan test
```

Cakupan test saat ini:

- `Auth/*` — login multi-role, verifikasi email, reset & update password, konfirmasi password.
- `AdminCrudTest` — CRUD master data, import, dan reset password oleh admin.
- `OperationalFlowTest` — presensi, jurnal, izin, ploting, penilaian, dan sertifikat.
- `CronEvaluasiPresensiTest` — evaluasi status presensi harian (`TAP`, `A`).
- `ReportingTest` — ekspor Excel/PDF dan verifikasi sertifikat publik.

Linter PHP:

```bash
vendor/bin/pint
```

Pemeriksaan tipe & build frontend:

```bash
npm run build   # menjalankan vue-tsc lalu vite build
```

---

## Dokumentasi Proyek

| Dokumen | Isi |
| :--- | :--- |
| [alur-jurnal.md](alur-jurnal.md) | Pemetaan role dan alur kerja operasional. |
| [stack-jurnal.md](stack-jurnal.md) | Keputusan teknologi dan pustaka pendukung. |
| [erd-jurnal.md](erd-jurnal.md) | ERD, struktur 19 tabel domain, dan strategi indexing. |
| [desain-jurnal.md](desain-jurnal.md) | Design system, token warna, dan aturan komponen. |
| [UI-jurnal.md](UI-jurnal.md) | Spesifikasi UI dan pemetaan komponen per halaman. |
| [tampilan-jurnal.md](tampilan-jurnal.md) | Acuan tampilan desktop/panel hasil Stitch UI. |
| [step-jurnal.md](step-jurnal.md) | Roadmap 10 tahap pembangunan beserta statusnya. |
| [bug-jurnal.md](bug-jurnal.md) | Catatan bug dan perbaikannya. |

---

Dikembangkan untuk kebutuhan PKL **SMKN 2 Sragen**.#   t w o s r a - p k l  
 