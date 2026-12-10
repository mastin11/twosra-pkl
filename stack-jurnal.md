# Spesifikasi Tech Stack Aplikasi Jurnal PKL

Dokumen ini mendefinisikan arsitektur teknologi, pustaka (*libraries*), dan strategi performa sistem Jurnal PKL agar aplikasi berjalan **ringan, cepat, responsif di ponsel, terintegrasi PWA (Android & iOS), dan mendukung pembaruan data secara *real-time* tanpa *page reload***.

---

## 1. Arsitektur Inti (Core Architecture)

| Layer | Teknologi | Alasan Pemilihan & Manfaat |
| :--- | :--- | :--- |
| **Backend Framework** | **Laravel 12.x** (PHP 8.3+) | Ekosistem matang, stabil, performa tinggi, fitur bawaan lengkap (Auth, Queues, Task Scheduling, Notification, WebSockets). |
| **Database** | **MySQL 8.0+** (Laragon) | Andal untuk relasi data terstruktur (Siswa, DUDI, Guru, Presensi, Jurnal), indexing cepat, dan mudah di-backup. |
| **Monolith Hybrid Adapter**| **Inertia.js v2** | Menggabungkan kemudahan routing & controller Laravel dengan reaktivitas SPA Vue 3 tanpa perlu membangun REST API terpisah. |
| **Frontend Framework** | **Vue.js 3** + **TypeScript** | Reaktif, efisien, performa virtual DOM sangat cepat, dilengkapi keamanan tipe data (*type-safety*) dan autocomplete melalui `<script setup lang="ts">`. |
| **PWA Engine** | **vite-plugin-pwa** | Memungkinkan fitur **Add to Home Screen (A2HS)** untuk smartphone Android dan iOS layaknya aplikasi native tanpa URL bar. |
| **UI Component Library** | **shadcn-vue** (Radix Vue) | Desain modern, bersih, modular (*copy-paste component*), ringan karena tidak menyertakan CSS/JS runtime berlebih. |
| **CSS Framework** | **Tailwind CSS** | Styling berbasis utilitas, purging otomatis untuk menghasilkan CSS yang sangat ramping pada build production. |
| **Realtime Engine** | **Laravel Reverb** + **Laravel Echo** | Server WebSocket resmi bawaan Laravel, ultra cepat, hemat resource, dan gratis (tanpa biaya langganan seperti Pusher). |

---

## 2. Rincian Pustaka Pendukung (Ecosystem & Libraries)

### A. Backend (PHP & Laravel Packages)
1. **Autentikasi & Scaffolding**:
   - `laravel/breeze` (Inertia + Vue + TypeScript): Starter kit autentikasi resmi yang bersih, ringan, dan menyediakan halaman login, logout, reset password, serta profil pengguna.
2. **Manajemen Role & Hak Akses**:
   - `spatie/laravel-permission`: Standar industri pengelolaan multi-role (`admin`, `koordinator`, `guru_pembimbing`, `pembimbing_dudi`, `siswa`).
3. **Realtime WebSockets**:
   - `laravel/reverb`: WebSocket server native Laravel untuk broadcast event instan (presensi masuk, pengajuan izin, dan approval).
4. **Import & Export Excel Massal**:
   - `maatwebsite/excel`: Memproses template import siswa, guru, DUDI, serta export rekap presensi dan jurnal ke format `.xlsx`.
5. **Cetak Dokumen & Sertifikat Digital (PDF & QR Code)**:
   - `barryvdh/laravel-dompdf`: Menghasilkan berkas PDF sertifikat kelulusan PKL dan transkrip nilai.
   - `simplesoftwareio/simple-qrcode`: Menghasilkan QR Code SVG/PNG unik untuk verifikasi keaslian sertifikat publik.
6. **Task Scheduling & Cron Jobs**:
   - Bawaan `php artisan schedule:run` untuk mengeksekusi penutupan presensi otomatis pukul **23:59 WIB** (menandai status `TAP` dan `A`).
7. **Penyimpanan Berkas (Storage)**:
   - Laravel Storage Local Disk (Symlink `public`) dengan struktur direktori rapi per periode PKL.

### B. Frontend (Vue 3, TypeScript, PWA, & Client Tools)
1. **Bahasa Pemrograman**:
   - **TypeScript (`.ts`, `.vue`)**: Mendefinisikan tipe data eksplisit (Interface Siswa, DUDI, Presensi, Jurnal) guna mencegah bug runtime saat pertukaran data dari controller Laravel.
2. **Fitur Mobile PWA (Add to Home Screen)**:
   - `vite-plugin-pwa`: Menghasilkan Service Worker otomatis dan `manifest.json`.
   - **Dukungan Penuh Android & iOS**: Dilengkapi ikon adaptif (192x192, 512x512, maskable) dan meta tag Apple Mobile Web App (`apple-mobile-web-app-capable`, `apple-touch-icon`).
   - Tampilan *standalone* layar penuh tanpa bilah alamat browser (*address bar*).
3. **Komponen UI & Ikon**:
   - `shadcn-vue` (Button, Dialog/Modal, Card, Table, Badge, Dropdown, Form, Sheet/Drawer untuk navigasi Mobile).
   - `lucide-vue-next`: Ikon modern, tajam, dan ringan.
4. **Kompresi Gambar Sisi Klien ($\le$ 200 KB)**:
   - `browser-image-compression`: Mengompresi foto jurnal harian dan foto visit secara otomatis di browser/HP sebelum dikirim ke server via HTTP POST/FormData.
5. **Peta & Geolocation**:
   - Browser Native Geolocation API (`navigator.geolocation`) untuk pengambilan koordinat GPS pengguna.
   - Perhitungan jarak Haversine (di frontend untuk validasi radius real-time dan divalidasi ulang di backend untuk keamanan).
6. **Realtime Client**:
   - `laravel-echo` + `pusher-js` (terhubung langsung ke Laravel Reverb server lokal).

---

## 3. Strategi Performa: "Ringan, Cepat, & Realtime Tanpa Reload"

### A. Strategi Realtime Data (Tanpa Reload Halaman)
1. **Push Update via Laravel Reverb (Event-Driven)**:
   - Ketika siswa melakukan presensi, event `StudentAttended` dibroadcast ke channel khusus DUDI. Dashboard Pembimbing DUDI dan Sekolah langsung ter-update otomatis dalam hitungan milidetik tanpa refresh.
   - Ketika siswa mengajukan izin sakit, event `PermissionRequested` langsung memunculkan notifikasi dan baris data baru pada dashboard DUDI dan Guru Pembimbing.
2. **Inertia v2 Partial Reloads & Polling Fallback**:
   - **Partial Reload**: Mengambil data yang berubah saja (`router.reload({ only: ['presensiHarian'] })`) tanpa mengunduh ulang seluruh data halaman.
   - **Polling Interval**: Menggunakan fitur bawaan `usePoll(5000)` dari Inertia v2 untuk halaman-halaman pemantauan ringkas sebagai penopang jika koneksi WebSocket terputus.

### B. Strategi Performa & Efisiensi Bandwidth
1. **Kompresi Upload Berkas Maksimal 200 KB**:
   - Setiap foto dari kamera smartphone (yang normalnya 3–8 MB) otomatis diperkecil resolusi dan kualitasnya di browser HP menjadi $\le$ 200 KB sebelum diunggah.
   - Menghilangkan latensi jaringan, menghemat kuota siswa, dan menjaga kapasitas penyimpanan server tetap awet.
2. **Optimasi Bundle & Code-Splitting**:
   - Vite sebagai build tool modern dengan lazy-loading rute halaman.
   - Purge CSS aktif agar stylesheet Tailwind yang di-load pengguna hanya berukuran beberapa puluh kilobyte.
3. **Database Indexing**:
   - Menambahkan index pada kolom pencarian harian: `[periode_id, dudi_id, tanggal]`, `[siswa_id, tanggal]`, dan `[status_presensi]` agar query rekapitulasi ratusan siswa tetap secepat kilat (< 50ms).

---

## 4. Struktur Folder Standar yang Direkomendasikan

```
jurnal-pkl/
├── app/
│   ├── Events/              # Event Broadcast WebSocket (Reverb)
│   ├── Http/Controllers/   # Controller Inertia per Role
│   ├── Models/              # Eloquent Models & Relasi
│   ├── Services/            # Business Logic (PresensiService, CertificateService)
│   └── Jobs/                # Background Jobs (Export Excel, Generate PDF)
├── database/
│   ├── migrations/          # Skema Database MySQL
│   └── seeders/             # Data Awal (Admin, Master Jurusan, Akun Demo)
├── resources/
│   ├── js/
│   │   ├── Components/      # Komponen shadcn-vue & Custom UI
│   │   ├── Composables/     # Helpers (useGeolocation, useCompressor)
│   │   ├── Layouts/         # AppLayout (Sidebar, Navbar, Mobile Bottom Nav)
│   │   ├── Pages/           # Tampilan Inertia Vue 3 (TypeScript)
│   │   │   ├── Siswa/
│   │   │   ├── Dudi/
│   │   │   ├── Guru/
│   │   │   ├── Koordinator/
│   │   │   └── Admin/
│   │   ├── types/           # Deklarasi Interface TypeScript (.d.ts)
│   │   └── app.ts           # Inisialisasi Inertia, Echo/Reverb, & PWA Register
│   └── css/
│       └── app.css          # Tailwind CSS & Theme Tokens
├── public/
│   └── icons/               # Ikon PWA (192x192, 512x512, apple-touch-icon)
└── routes/
    ├── web.php              # Rute Navigasi & Aksi
    └── channels.php         # Definisi Channel Realtime Reverb
```

---

## 5. Ringkasan Kesiapan Lingkungan Pengembangan (Development Environment)

Berdasarkan pengecekan sistem lokal saat ini:
* **PHP**: `8.3.28` (Laragon) - *Sangat kompatibel dengan Laravel 12*.
* **Composer**: `2.9.5` - *Tersedia*.
* **Node.js**: `v24.22.0` & **npm**: `11.19.1` - *Tersedia, siap untuk Vite, Vue 3 TypeScript, & Tailwind*.
* **Database**: MySQL bawaan Laragon.
