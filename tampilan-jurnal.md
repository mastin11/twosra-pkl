# Acuan Tampilan UI — Jurnal PKL SMKN 2 Sragen (`tampilan-jurnal.md`)

> Acuan resmi hasil **Stitch UI** untuk seluruh role desktop/panel (**Admin Hubin**, **Koordinator Jurusan**, **Guru Pembimbing**, dan **Pembimbing DUDI**).  
> Menggantikan pengaturan UI lama. Semua halaman wajib mengikuti token warna, layout Bento, tipografi, tabel, modal, dan notifikasi di bawah ini.

---

## 1. Tipografi & Font

- **Font Utama**: `'Plus Jakarta Sans', system-ui, sans-serif` (dipakai seragam untuk judul, menu, isi tabel, NISN, NIP, nomor sertifikat, dan angka pagination).
- **Font Script (Khusus Cetak Sertifikat)**: `'Great Vibes', cursive` untuk judul kaligrafi *Sertifikat* pada Halaman 1 PDF/Pratinjau.
- **Skala Teks**:
  - Brand Sidebar: `text-sm font-extrabold tracking-tight`
  - Judul Halaman Topbar: `text-base sm:text-lg font-extrabold`
  - Breadcrumb & Sublabel: `text-[11px] font-semibold`
  - Hero Card Heading: `text-lg sm:text-xl font-extrabold`
  - KPI Angka Besar: `text-2xl font-extrabold`
  - Isi Tabel & Form: `text-xs` (`12px`)

---

## 2. Palet Warna Resmi (Stitch Forest + Sage + Lime Accent)

| Token Tailwind / Custom | Hex | Dark Mode | Penggunaan |
|---|---|---|---|
| **Page Background (`sage.50`)** | `#F6FAF7` | `dark:bg-slate-950` | Latar belakang utama `body` & topbar (`bg-[#F6FAF7]/95`) |
| **Sidebar & Table Header (`sage.100`)** | `#EEF6F0` | `dark:bg-slate-900` / `dark:bg-slate-800/70` | Latar sidebar kiri, track role pill, dan `<thead>` tabel |
| **Border & Divider (`sage.200`)** | `#E2EBE5` | `dark:border-slate-800` | Border kartu, sidebar, topbar, input, dan tabel |
| **Forest Dark (`forest.900`)** | `#12372A` | `dark:bg-emerald-950` | Hero card utama, logo icon box, bottom sidebar card, bar chart utama, tombol CTA utama |
| **Forest Deep (`forest.950`)** | `#0C261D` | — | Teks kontras di atas warna `limeaccent` |
| **Lime Accent (`limeaccent`)** | `#A3E635` | `dark:bg-emerald-600` (nav aktif) | Background item sidebar aktif (`bg-[#A3E635]/85 text-[#12372A]`), ikon logo, CTA di dalam Hero Card, bar chart sekunder |
| **Primary Emerald** | `bg-emerald-600 hover:bg-emerald-700` | Sama | Tombol aksi form (`Simpan`, `Tambah`, `Upload`, `Terbitkan`) |
| **Card Surface** | `bg-white rounded-2xl shadow-sm` | `dark:bg-slate-900` | Kartu KPI, chart, tabel, dan modal |

### Status Badges
- **Hadir (`H`) / Aktif / Valid**: `bg-emerald-100 text-emerald-800`
- **Draft / `TAM` / `TAP` / Override**: `bg-amber-100 text-amber-800`
- **Izin (`I`) / Sakit (`S`) / Info**: `bg-sky-100 text-sky-800`
- **Alpa (`A`) / Diarsipkan / Error / Tolak**: `bg-rose-100 text-rose-800`

---

## 3. Breakdown Layout & Komponen per Role

### A. Shell Desktop Bersama (Sidebar + Topbar)
1. **Sidebar Kiri (`w-64`, `sticky top-0 h-screen`, drawer di mobile)**:
   - Latar `bg-[#EEF6F0] border-r border-[#E2EBE5]`.
   - **Brand Header**: Kotak ikon `w-9 h-9 rounded-xl bg-[#12372A] text-[#A3E635]` + `JURNAL PKL` / `SMKN 2 Sragen`.
   - **Menu Navigasi**: `rounded-xl px-3.5 py-2.5 text-xs font-bold`. Item aktif memakai `bg-[#A3E635]/85 text-[#12372A] shadow-sm` (`dark:bg-emerald-600 dark:text-white`).
   - **Bottom Status Card**: `rounded-2xl bg-[#12372A] text-white p-3.5` berisi identitas ringkas user, periode/scope aktif, tombol toggle tema (`bg-[#A3E635] text-[#12372A]`), dan tombol keluar.
2. **Topbar Sticky (`bg-[#F6FAF7]/95 backdrop-blur border-b border-[#E2EBE5]`)**:
   - **Kiri**: Hamburger (mobile) + Breadcrumb (`Nama Role > Menu Aktif`) + Judul halaman.
   - **Kanan**: Pill status periode aktif (`bg-emerald-50 border-emerald-200 text-emerald-800`). Tidak ada tombol mode gelap/terang, pill profil akun, maupun tombol aksi duplikat (`+ Tambah DUDI`, `Backup DB`) di topbar (pengaturan tema dan akun/keluar tersedia di **Bottom Status Card** sidebar).

### B. Admin / Hubin (`Admin/Overview.vue`)
- **Overview Bento Grid**:
  - Baris atas: Hero Card `#12372A` (5 kol: status periode aktif + 4 shortcut `Kelola Periode`, `Tambah DUDI`, `Master Siswa`, `Backup DB`) + 3 KPI Cards (7 kol: Mitra DUDI + Mentor, Siswa + Terploting, Guru + Koordinator).
  - Baris tengah: Sebaran Ploting 6 Jurusan (`terploting/total`, progress bar `#12372A`) + Quick Cards Kalender Libur & Backup + Mitra DUDI Terbaru.
- **9 Menu Sidebar**: `Overview Admin`, `Manajemen Periode PKL`, `Master Mitra DUDI`, `Jurusan & Kelas`, `Master Siswa & Guru`, `Ploting Koordinator`, `Kalender Hari Libur`, `Arsip Periode Lampau`, `Backup Database`.
- **Master DUDI, Siswa, & Guru**: Search bar, filter jurusan + filter kelas (pada Siswa), tabel *sticky header*, pagination `10 / 25 / 50`, checkbox hapus massal + alert konfirmasi, serta modal tab `Input Manual` | `Import Excel (.xlsx)` dengan template, preview anti-duplikat, & progress bar.

### C. Koordinator Jurusan (`Koordinator/Dashboard.vue`)
- **Overview Bento Grid**:
  - Hero Card `#12372A` (scope jurusan aktif, nama koordinator, periode, 4 quick action: `Ploting Siswa`, `Matriks Absensi`, `Override Nilai`, `Cetak Sertifikat`) + 3 KPI Cards (Total Siswa Jurusan, DUDI Mitra + Hadir Hari Ini, Progres Nilai & Sertifikat).
- **Menu Sidebar**: `Dashboard`, `Monitoring & Nilai` (Matriks 1–31 + Override Nilai 10 Aspek Seragam + Export Excel), `Ploting Siswa & Guru`, `Progres Visit Guru`, `Sertifikat Digital` (Penerbitan + Pratinjau 2 Sisi + Batch ZIP).

### D. Guru Pembimbing (`Guru/Dashboard.vue`)
- **Overview Bento Grid**: Hero Card `#12372A` (nama guru & NIP + shortcut Laporan Visit) + 3 KPI Cards (Siswa Bimbingan, DUDI Binaan + tuntas 3x, Izin Menunggu Approval).
- **Fitur Utama**: Dual-Approval Izin Lv.2 (dengan alert konfirmasi), Search + Filter DUDI + Tabel Siswa *sticky header* + Pagination `10 / 25 / 50`, dan Progres Visit DUDI (target 3x + foto terkompresi $\le 200\text{ KB}$).

### E. Pembimbing DUDI (`Dudi/Monitoring.vue` & `DudiLayout.vue`)
- **Header Topbar**: Latar `bg-[#F6FAF7]/95 border-b border-[#E2EBE5]`, ikon perusahaan `#12372A` teks `#A3E635`, nama DUDI & jam kerja, dan tombol keluar (tanpa tombol mode gelap/terang dan pill akun di header).
- **Fitur Utama**: Tab `Monitoring Harian` (Dual-Approval Izin Lv.1 + filter tanggal + tabel presensi/jurnal *sticky header*) dan Tab `Evaluasi Akhir` (form 10 aspek seragam skala 0–100 + rata-rata otomatis).

---

## 4. Aturan Teknis Tabel, Form, & Notifikasi

1. **Sticky Table Header**: Wrapper `max-h-[480px] overflow-auto`, `<thead class="sticky top-0 z-10 bg-[#EEF6F0] shadow-sm">`.
2. **Dropdown Select**: Wajib memiliki ruang panah kanan agar teks tidak bertumpuk (`min-w-[160px] pl-3 pr-9` untuk filter, `w-20 pl-3 pr-8` untuk selector `10 / 25 / 50`).
3. **Modal & Form**: `rounded-2xl`, lebar `max-w-3xl` untuk form banyak kolom (seperti Mitra DUDI + Peta Leaflet OSM). Setiap field memiliki `<label>` teks jelas.
4. **Toast & Alert**: Toast Sonner-style di pojok kanan bawah (`fixed bottom-4 right-4 z-[60]`) untuk setiap aksi simpan, edit, hapus, & error; dialog konfirmasi wajib muncul sebelum hapus satuan, hapus massal, arsip periode, override nilai, atau approval izin.
