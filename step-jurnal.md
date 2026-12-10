# Roadmap & Tahapan Implementasi Sistem Jurnal PKL (step-jurnal.md)
## *Panduan Pembangunan Aplikasi Bertahap, Terstruktur, Teruji, & Bebas Halusinasi*

Dokumen ini memetakan seluruh tahapan pengembangan sistem Jurnal PKL dari inisialisasi awal hingga pengujian menyeluruh (*testing & QA*). Setiap tahap memiliki target capaian (*deliverables*), perintah eksekusi, serta kriteria selesai (*definition of done*) yang mengacu pada 5 dokumen fondasi:
1. [alur-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/alur-jurnal.md) (Logika bisnis & alur 5 role)
2. [stack-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/stack-jurnal.md) (Teknologi & pustaka)
3. [erd-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/erd-jurnal.md) (19 tabel database & relasi)
4. [desain-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/desain-jurnal.md) (Design system, antislop, token warna)
5. [UI-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/UI-jurnal.md) (Spesifikasi UI & pemetaan komponen)

---

## Ringkasan Tahapan Pengembangan (10 Steps)

```mermaid
flowchart TD
    S1["Step 1: Scaffolding Basis Laravel 12 + Breeze Inertia Vue TS"] --> S2["Step 2: Dependensi Backend, Frontend, PWA, & Shadcn-Vue"]
    S2 --> S3["Step 3: Database Migration 19 Tabel & Model Eloquent"]
    S3 --> S4["Step 4: Database Seeder Realistis (32 Siswa, 10 Guru, 4 DUDI)"]
    S4 --> S5["Step 5: Autentikasi Multi-Role & Middleware Spatie"]
    S5 --> S6["Step 6: Layout Modular & Shared UI Components"]
    S6 --> S7["Step 7: Implementasi Fitur Operasional 5 Role"]
    S7 --> S8["Step 8: Otomasi Cron Job 23:59 WIB & Notifikasi Reverb"]
    S8 --> S9["Step 9: Reporting, Export Excel, & DomPDF Generator"]
    S9 --> S10["Step 10: Pengujian Menyeluruh (Testing, QA, & Hardening)"]
```

---

## Rincian Detail Setiap Tahap

### STEP 1: Scaffolding Basis Laravel 12 & Breeze Inertia Vue TS
*Tujuan: Menyiapkan kerangka kerja modern Laravel 12 dengan Vue 3 TypeScript tanpa merusak file dokumentasi yang sudah ada.*
- **Aktivitas**:
  1. Inisialisasi Laravel 12 pada workspace `d:/laravel projek/jurnal-pkl`.
  2. Install paket autentikasi `laravel/breeze --dev`.
  3. Install Breeze stack Vue dengan TypeScript: `php artisan breeze:install vue --typescript --ssr=false`.
  4. Konfigurasi file lingkungan `.env`:
     - `APP_NAME="Jurnal PKL SMKN 2 SRAGEN"`
     - `APP_URL=http://localhost:8000`
     - Database MySQL: `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=jurnal_pkl`, `DB_USERNAME=root`, `DB_PASSWORD=` (Laragon).
- **Kriteria Selesai (DoD)**:
  - Direktori `app/`, `routes/`, `resources/js/` terbentuk dengan benar.
  - Skrip `npm run build` dan `php artisan --version` berjalan sukses tanpa error.

---

### STEP 2: Dependensi Backend, Frontend, PWA, & Konfigurasi Shadcn-Vue
*Tujuan: Memasang seluruh pustaka pihak ketiga yang disepakati di stack-jurnal.md dan mengunci styling antislop.*
- **Aktivitas**:
  1. **Composer Backend**:
     ```bash
     composer require spatie/laravel-permission maatwebsite/excel barryvdh/laravel-dompdf simplesoftwareio/simple-qrcode laravel/reverb
     php artisan reverb:install
     ```
  2. **NPM Frontend**:
     ```bash
     npm install lucide-vue-next browser-image-compression vite-plugin-pwa radix-vue clsx tailwind-merge
     ```
  3. **Setup Tailwind & Shadcn-Vue (Slate + Emerald)**:
     - Konfigurasi `tailwind.config.js` dengan palet Slate & Emerald, dark mode class-based.
     - Setup helper `lib/utils.ts` (`cn()` helper fungsi clsx + twMerge).
     - Install komponen dasar shadcn-vue (`button`, `card`, `badge`, `dialog`, `select`, `table`, `sonner`).
  4. **Konfigurasi PWA**:
     - Atur `vite-plugin-pwa` di `vite.config.ts` untuk fitur *Add to Home Screen* di mobile.
- **Kriteria Selesai (DoD)**:
  - File `package.json` dan `composer.json` memuat pustaka yang tepat tanpa dependensi berlebih.
  - Komponen dasar shadcn-vue ter-compile bersih.

---

### STEP 3: Database Migration 19 Tabel & Model Eloquent
*Tujuan: Mewujudkan seluruh skema relasional 19 tabel dari erd-jurnal.md dengan tipe data presisi, indeks, dan relasi foreign key.*
- **Aktivitas**:
  1. Buat migration berurutan:
     - `0001_01_01_000000_create_users_table.php` (tambahkan kolom `role`, `is_active`)
     - Master: `jurusan`, `kelas`, `guru`, `siswa`, `dudi`, `pembimbing_dudi`, `periode_pkl`, `koordinator_jurusan`.
     - Transaksi Magang: `ploting_pkl`, `presensi`, `jurnal_harian`, `perizinan`, `kunjungan_dudi`.
     - Evaluasi & Sertifikat: `aspek_nilai`, `nilai_pkl`, `rekap_nilai_akhir`, `sertifikat_pkl`.
     - Konfigurasi: `hari_libur`.
  2. Implementasikan atribut kunci:
     - `dudi`: `jam_masuk`, `jam_pulang`, `toleransi_menit` (default 15), `radius_meter`, `lat`, `long`.
     - `ploting_pkl`: Unique constraint `(siswa_id, periode_pkl_id)`.
     - `rekap_nilai_akhir`: `is_override` boolean flag.
  3. Buat Model Eloquent lengkap dengan `$fillable`, `$casts`, relasi (`hasMany`, `belongsTo`, `belongsToMany`), dan local scopes.
- **Kriteria Selesai (DoD)**:
  - Perintah `php artisan migrate:fresh` berjalan tanpa konflik foreign key.
  - Skema database di phpMyAdmin/MySQL Workbench 100% cocok dengan `erd-jurnal.md`.

---

### STEP 4: Database Seeder Realistis (192 Siswa, 20 Guru, 12 DUDI)
*Tujuan: Mengisi basis data dengan data riil SMK Negeri 2 Sragen untuk memudahkan pengujian seluruh fitur.*
- **Aktivitas**:
  1. **Role & Permission Seeder**: 5 role Spatie (`siswa`, `dudi`, `guru`, `koordinator`, `admin`).
  2. **User & Master Seeder**:
     - Akun Admin Hubin: `admin@smkn2sragen.sch.id`.
     - 6 Jurusan: TKJ, TITL, TP, TKR, TKP, DPIB beserta rombel kelasnya.
     - 20 Guru: Lengkap dengan NIP, kontak HP, peran pembimbing, dan penetapan Koordinator.
     - 12 Mitra DUDI: Telkom, PLN, Bank BRI, Hotel Kusuma, Toyota Solo, Kelurahan Sragen, dll.
     - 192 Siswa: 32 TKJ, 32 TITL, 32 TP, 32 TKR, 32 TKP, 32 DPIB dengan kredensial default (`NISN` / `NISN`).
  3. **Penempatan & Riwayat Awal**:
     - Ploting 192 siswa ke 12 DUDI dan 12 Guru Pembimbing.
     - Seeder hari libur nasional 2026/2027.
     - Seeder aspek penilaian seragam (5 butir indikator teknis dan 5 butir indikator non-teknis).
- **Kriteria Selesai (DoD)**:
  - Perintah `php artisan db:seed` berhasil mengeksekusi seluruh seeder tanpa error.
  - Setiap akun dapat diautentikasi dengan password default konsensus.

---

### STEP 5: Autentikasi Multi-Role & Middleware Spatie
*Tujuan: Mengatur pengalihan dashboard (*redirect*), proteksi rute, dan isolasi data per jurusan.*
- **Aktivitas**:
  1. Kustomisasi alur login Breeze:
     - Login fleksibel: Siswa (NISN), Guru (NIP), DUDI (No WhatsApp PIC), Admin (Email).
  2. Middleware Pengarah Berdasarkan Role:
     - Siswa $\rightarrow$ `/siswa/dashboard`
     - Pembimbing DUDI $\rightarrow$ `/dudi/monitoring`
     - Guru Pembimbing $\rightarrow$ `/guru/dashboard`
     - Koordinator $\rightarrow$ `/koordinator/dashboard`
     - Admin $\rightarrow$ `/admin/overview`
  3. **Scoped Query Middleware / Global Scope**:
     - Memastikan Koordinator hanya dapat membaca & memodifikasi data siswa/DUDI sesuai `jurusan_id` miliknya.
- **Kriteria Selesai (DoD)**:
  - Uji coba login dengan masing-masing dari 5 akun langsung diarahkan ke halaman yang sesuai.
  - Percobaan membuka rute role lain diblokir dengan status HTTP 403 / redirect aman.

---

### STEP 6: Layout Modular & Shared UI Components
*Tujuan: Mengonversi rancangan dari UI-jurnal.md dan test-ui.html menjadi komponen Vue 3 TypeScript.*
- **Aktivitas**:
  1. **Layouts**:
     - `SiswaMobileLayout.vue`: Frame smartphone, header dinamis, bottom navigation bar 4 tab.
     - `DudiLayout.vue`: Header instruktur, date-picker harian, quick action WA.
     - `AppLayout.vue`: Desktop responsive layout dengan Sidebar lengkap untuk Guru, Koordinator, dan Admin.
  2. **Shared Components**:
     - `StatusBadge.vue`: Render badge kode absensi `H`, `TAM`, `TAP`, `I`, `S`, `A`, `L`, `MENUNGGU_APPROVAL`.
     - `ImageCompressor.vue`: Input kamera asli (`capture="environment"`) + integrasi `browser-image-compression` $\le 200\text{ KB}$.
     - `CertificateModal.vue`: Modal sertifikat digital + QR code verifikasi.
     - `LocationPicker.vue`: Peta interaktif Leaflet OSM untuk plot koordinat & radius meter DUDI.
- **Kriteria Selesai (DoD)**:
  - Tampilan visual konsisten antara mode terang (light) dan gelap (dark).
  - Area sentuh mobile memenuhi standar $\ge 44\text{ px}$.

---

### STEP 7: Implementasi Fitur Operasional 5 Role
*Tujuan: Membangun backend Controller, Form Request, Service, dan halaman Vue untuk masing-masing role.*
- **Aktivitas**:
  1. **Role Siswa**:
     - Geofencing GPS Haversine distance calculator.
     - Logika tombol Masuk (toleransi 15 mnt $\rightarrow$ TAM) & tombol Pulang (terkunci s/d `jam_pulang`).
     - Pengisian Jurnal Harian (Auto-approved, batas H+1 23:59 WIB, foto $\le 200\text{ KB}$).
     - Pengajuan Izin rentang tanggal + upload bukti surat.
  2. **Role Pembimbing DUDI**:
     - Monitoring presensi harian siswa & filter tanggal.
     - Approval izin tingkat 1.
     - Form input nilai 10 aspek seragam (skala 0–100, kalkulasi rerata otomatis).
  3. **Role Pembimbing Sekolah (Guru)**:
     - Pelacak target minimal 3x visit DUDI (Pengantaran, Monitoring, Penjemputan) + upload foto visit.
     - Approval izin tingkat 2 (Dual-Approval sah menjadi `I`/`S`).
     - Monitoring siswa bimbingan per DUDI.
  4. **Role Koordinator Jurusan**:
     - Dashboard metrik jurusan (terisolasi data jurusan).
     - Rekap absensi bulanan (matriks tanggal 1–31).
     - Ploting siswa dan penugasan guru ke DUDI mitra.
     - **Emergency Override Penilaian**: Form penilaian aspek seragam yang identik dengan form DUDI (bukan input nilai gelondongan).
     - Penerbitan sertifikat digital ber-QR Code.
  5. **Role Admin / Hubin**:
     - CRUD Periode PKL & pengarsipan periode aman (`aktif` $\rightarrow$ `diarsipkan`).
     - CRUD DUDI + peta Leaflet + kelola mentor (maks 2 akun).
     - Master Siswa & Guru (Manual + Import Excel dengan tombol download template kosong).
     - Kalender hari libur nasional & manual.
     - Backup database 1-klik (`.sql.gz`).
- **Kriteria Selesai (DoD)**:
  - Seluruh alur kerja dari login hingga input transaksi berfungsi tanpa hambatan (*seamless*).

---

### STEP 8: Otomasi Cron Job 23:59 WIB & Notifikasi Reverb
*Tujuan: Menjalankan otomatisasi pemotongan presensi harian dan transmisi data instan.*
- **Aktivitas**:
  1. **Laravel Schedule (`routes/console.php`)**:
     - Jadwalkan task harian pukul **23:59 WIB**:
       * Siswa hanya absen masuk $\rightarrow$ ubah ke `TAP` (Tidak Absen Pulang).
       * Siswa tanpa presensi & bukan hari libur/izin $\rightarrow$ buat record `A` (Alpa).
       * Siswa izin yang pending approval $\rightarrow$ biarkan berstatus `MENUNGGU_APPROVAL` (tidak dialpakan).
       * Kunci jurnal yang melewati H+1.
  2. **Laravel Reverb & Echo**:
     - Broadcast event saat siswa presensi, izin diajukan, atau approval diberikan sehingga dashboard guru/DUDI ter-update *real-time*.
- **Kriteria Selesai (DoD)**:
  - Eksekusi `php artisan schedule:run` berhasil mengevaluasi seluruh status presensi dengan akurat.
  - Event WebSocket Reverb terkirim dan diterima di browser klien.

---

### STEP 9: Reporting, Export Excel, & DomPDF Generator
*Tujuan: Menyediakan laporan cetak resmi yang siap diserahkan ke pihak sekolah dan industri.*
- **Aktivitas**:
  1. **Export Spreadsheet (`maatwebsite/excel`)**:
     - Export Matriks Presensi Bulanan per Jurusan (Format resmi kurikulum).
     - Export Rekap Nilai Akhir Siswa per DUDI / Jurusan.
  2. **Cetak Sertifikat & Transkrip (`barryvdh/laravel-dompdf`)**:
     - Layout sertifikat dua sisi (Halaman 1: Piagam Sertifikat PKL; Halaman 2: Transkrip Nilai 10 Aspek Standar).
     - Integrasi QR Code dinamis via `simplesoftwareio/simple-qrcode` yang mengarah ke URL validasi publik: `/verifikasi-sertifikat/{uuid}`.
     - Fitur Cetak Batch ZIP untuk seluruh siswa yang nilainya sudah lengkap.
- **Kriteria Selesai (DoD)**:
  - File Excel ter-download dengan format rapi dan formula rekap yang sesuai.
  - File PDF sertifikat ter-render presisi (font tajam, tata letak proporsional A4 lanskap).

---

### STEP 10: Pengujian Menyeluruh (Testing, QA, & Hardening)
*Tujuan: Memastikan kestabilan sistem, performa, keamanan, dan ketiadaan celah sebelum siap dipakai.*
- **Aktivitas**:
  1. **Feature Testing (PHPUnit / Pest)**:
     - Test alur presensi GPS: Dalam radius vs luar radius.
     - Test cut-off jurnal H+1.
     - Test dual-approval izin (DUDI setuju $\rightarrow$ Guru setuju).
     - Test isolasi data koordinator (jurusan scoping).
     - Test emergency override penilaian oleh koordinator.
  2. **Client-Side Testing**:
     - Validasi kompresi foto kamera HP: memastikan file terunggah selalu $\le 200\text{ KB}$.
     - Uji coba PWA offline / mobile responsiveness di Chrome DevTools.
  3. **Security Hardening**:
     - CSRF protection, rate limiting pada endpoint presensi masuk/pulang.
     - Sanitasi file upload (hanya mime image valid).
- **Kriteria Selesai (DoD)**:
  - Seluruh test case lolos (`PASS`).
  - Aplikasi siap dideploy atau didemonstrasikan ke pihak sekolah.

---

## Log Progres Eksekusi

| Step | Deskripsi Tahapan | Status | Catatan / Target |
| :---: | :--- | :---: | :--- |
| **01** | Scaffolding Laravel 12 + Breeze Inertia Vue TS | `Done` | Basis framework (Laravel 13.45.0), DB `jurnal-pkl-vue`, tsconfig, path alias `@/` |
| **02** | Dependensi Backend, Frontend, PWA, & Shadcn-Vue | `Done` | Slate/Emerald theme, utils cn(), UI base, PWA, Reverb |
| **03** | Database Migration 19 Tabel & Model Eloquent | `Done` | 19 tabel + Spatie RBAC + 19 Model Eloquent terverifikasi di `jurnal-pkl-vue` |
| **04** | Database Seeder Realistis (192 Siswa, 20 Guru, 12 DUDI)| `Done` | SMKN 2 Sragen, 6 Jurusan, 192 Siswa, 20 Guru, 12 DUDI, 192 Ploting, 10 Aspek |
| **05** | Autentikasi Multi-Role & Middleware Spatie | `Done` | Login fleksibel (NISN/NIP/WA/Email), redirect 5 role, scope Koordinator, lolos 4 test |
| **06** | Layout Modular & Shared UI Components | `Done` | 3 Layouts + 4 Shared Components (`StatusBadge`, `ImageCompressor`, `CertificateModal`, `LocationPicker`) |
| **07** | Implementasi Fitur Operasional 5 Role | `Done` | 3 Services, 5 Controllers, 5 Halaman Vue, `OperationalFlowTest` & `npm run build` lolos |
| **08** | Otomasi Cron Job 23:59 WIB & Notifikasi Reverb | `Done` | `pkl:evaluasi-presensi` (23:59 WIB), Reverb events & Echo listener, test lolos |
| **09** | Reporting, Export Excel, & DomPDF Generator | `Done` | Matriks Excel, Rekap Nilai Excel, Sertifikat 2 sisi + QR + Batch ZIP, test lolos |
| **10** | Pengujian Menyeluruh (Testing, QA, & Hardening) | `Pending` | Pest/PHPUnit, validasi ukuran foto <= 200KB |

---
*Catatan: Setiap kali satu tahapan selesai dikerjakan dan diverifikasi, status pada tabel di atas akan diperbarui menjadi `Done` sebelum beralih ke tahapan berikutnya.*
