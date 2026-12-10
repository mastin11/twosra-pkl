# Panduan Desain Antarmuka (UI/UX) Sistem Jurnal PKL
## *Clean, Purpose-Driven, Anti-Slop AI, & Mobile-First*

Dokumen ini memetakan rancangan tata letak (*layout*), hierarki informasi, dan wujud antarmuka (*UI*) untuk masing-masing peran (*role*). Prinsip utamanya adalah **setiap pengguna langsung tahu apa yang harus dikerjakan dalam 3 detik pertama setelah membuka aplikasi**, bebas dari dekorasi berlebih (*anti-slop*), dan sangat ringan (*ponytail style*).

---

## 1. Fondasi Sistem Desain (Design System Rules)

### A. Palet Warna (Purpose-Driven, Bebas Gradien Ungu-Biru AI)
* **Warna Dasar / Netral**:
  - Background: `bg-slate-50` (Light) / `bg-white` (Card) — bersih, kontras tinggi, dan ramah mata di luar ruangan.
  - Border: `border-slate-200` — tegas 1px, membedakan bidang tanpa bayangan tebal.
  - Teks Utama: `text-slate-900` (Heading & Angka) dan `text-slate-600` (Body / Subteks).
* **Warna Aksi & Status (Semantik)**:
  - **Aksi Utama (Primary)**: `bg-emerald-600` hover `bg-emerald-700` (melambangkan kehadiran, ketepatan, dan institusi pendidikan).
  - **Status Hadir (`H`)**: Badge Emerald (`bg-emerald-100 text-emerald-800`).
  - **Status Kelalaian (`TAM` / `TAP`)**: Badge Amber / Oranye (`bg-amber-100 text-amber-800`).
  - **Status Izin / Sakit (`I` / `S`)**: Badge Sky Blue (`bg-sky-100 text-sky-800`).
  - **Status Alpa (`A`)**: Badge Rose / Merah (`bg-rose-100 text-rose-800`).
  - **Status Pending / Menunggu**: Badge Slate / Abu-abu (`bg-slate-100 text-slate-700`).

### B. Tipografi & Skala Responsif
* Font Family: `Inter` atau `Plus Jakarta Sans` (font sistem yang tajam di layar HP resolusi rendah maupun tinggi).
* Skala Teks Mobile:
  - Header Halaman: `text-xl font-bold` (tidak oversized di ponsel).
  - Label Kartu Metrik: `text-xs font-medium uppercase tracking-wider text-slate-500`.
  - Angka Utama: `text-2xl font-bold tracking-tight text-slate-900`.
  - Body / Form Label: `text-sm font-normal text-slate-700`.

### C. Komponen & Interaksi Fisik (Touch Affordances)
* **Ukuran Tap Target Mobile**: Minimal tinggi `h-11` (44px) untuk semua tombol utama dan field input form, agar mudah ditekan jempol siswa/guru di lapangan.
* **Elevasi & Bayangan**: Menggunakan bayangan tipis `shadow-sm` untuk kartu konten. Bayangan `shadow-md` hanya digunakan untuk Modal Dialog / Sheet yang mengambang.
* **Tanpa Animasi Berlebih**: Tidak menggunakan animasi scroll yang berat, paralaks, atau partikel background. Transisi halus sebatas `transition-colors duration-150` pada tombol.

---

## 2. Rancangan Tampilan per Peran (Role UI Specifications)

---

### A. ROLE 1: SISWA (PWA Mobile-First)

Siswa membuka aplikasi di ponsel dengan 2 tujuan utama: **Presensi Masuk/Pulang** dan **Isi Jurnal**.

#### 1. Struktur Tata Letak (Single Column Mobile + Bottom Bar)
```
┌───────────────────────────────────────────┐
│ [Foto Profil] Halo, Ahmad Fauzi           │
│ XII RPL 1 • PT Telkom Digital             │
├───────────────────────────────────────────┤
│ [KARTU UTAMA 1: STATUS PRESENSI HARI INI] │
│ • Tanggal: Kamis, 27 Nov 2026             │
│ • Posisi GPS: "Dalam Radius (24m dari DUDI)"│
│ • Jam Masuk: 07:45 (Tercatat)             │
│ • Jam Pulang: 17:00 (Terkunci s/d 17:00)  │
│                                           │
│ [ TOMBOL ABSEN MASUK / PULANG ] (Besar)   │
├───────────────────────────────────────────┤
│ [KARTU UTAMA 2: JURNAL HARI INI]          │
│ Status: Belum Mengisi                     │
│ [ + Isi Jurnal Harian Sekarang ]          │
├───────────────────────────────────────────┤
│ [AKSI CEPAT: PENGAJUAN IZIN / SAKIT]      │
│ "Tidak bisa hadir hari ini? Ajukan Izin"  │
├───────────────────────────────────────────┤
│ [RINGKASAN KEHADIRAN SAYA BULAN INI]      │
│ Hadir: 20 | TAM: 1 | TAP: 0 | Sakit: 1    │
└───────────────────────────────────────────┘
│ [🏠 Home]   [📅 Presensi]   [📝 Jurnal]   [👤 Profil] │ (Bottom Nav)
```

#### 2. Rincian Elemen UI Siswa:
* **Kartu Presensi Cerdas**:
  - Mengambil koordinat GPS otomatis saat kartu dibuka, menampilkan indikator visual:
    - *Hijau*: "Anda berada di lokasi magang (jarak: 35 meter)".
    - *Merah*: "Anda berada di luar radius magang (jarak: 450 meter)".
  - Tombol Absen:
    - Pagi hari: Tombol hijau bertuliskan **"Kirim Presensi Masuk"**.
    - Setelah absen masuk: Berubah menjadi teks "Absen Masuk Berhasil: 07:45".
    - Tombol pulang: Berstatus abu-abu *disabled* bertuliskan **"Absen Pulang Aktif Pukul 17:00"** hingga jam kerja DUDI tercapai.
* **Form Pengisian Jurnal Harian**:
  - Field: Tanggal (otomatis terkunci hari ini/kemarin), Judul Kegiatan, Deskripsi Pekerjaan.
  - Komponen Upload Foto: Terdapat preview instan dan indikator ukuran file otomatis (misal: *"Foto dikompresi: 3.4 MB $\rightarrow$ 142 KB (Siap Kirim)*").
* **Halaman Riwayat & Sertifikat**:
  - Kalender mini warna-warni berdasarkan status (`H`, `TAM`, `TAP`, `I`, `S`, `A`).
  - Di akhir periode magang: Tombol besar **"Unduh Sertifikat PKL (PDF)"** dengan tampilan preview QR Code verifikasi.

---

### B. ROLE 2: PEMBIMBING DUDI (Mobile & Desktop Friendly)

Mentor industri adalah orang sibuk. Tampilan berfokus pada **"Apa yang butuh tindakan saya hari ini"**.

#### 1. Struktur Tata Letak Dashboard DUDI
```
┌─────────────────────────────────────────────────────────────┐
│ PT Barokah Tekno Mandiri                      [Mentor Budi] │
├─────────────────────────────────────────────────────────────┤
│ ⚠️ PERMINTAAN MEMBUTUHKAN TINDAKAN (ACTION REQUIRED)       │
│ • Ahmad Fauzi mengajukan Sakit (Surat Dokter Terlampir)     │
│   [Lihat Bukti]  [✓ Setujui Izin]  [✗ Tolak]                │
├─────────────────────────────────────────────────────────────┤
│ DAFTAR PRESENSI SISWA HARI INI (Total: 4 Siswa)             │
│ ┌──────────────┬─────────────┬─────────────┬──────────────┐ │
│ │ Nama Siswa   │ Masuk       │ Pulang      │ Jurnal       │ │
│ ├──────────────┼─────────────┼─────────────┼──────────────┤ │
│ │ Ahmad Fauzi  │ 07:45 (H)   │ - (Menunggu)│ [Lihat Foto] │ │
│ │ Siti Rahma   │ 08:02 (H)   │ - (Menunggu)│ [Belum Isi]  │ │
│ │ Dimas Anggara│ - (TAM)     │ -           │ [Belum Isi]  │ │
│ └──────────────┴─────────────┴─────────────┴──────────────┘ │
├─────────────────────────────────────────────────────────────┤
│ EVALUASI AKHIR PERIODE (Tampil saat H-7 selesai PKL)        │
│ [Form Input Nilai PKL 100% Murni]                           │
└─────────────────────────────────────────────────────────────┘
```

#### 2. Rincian Elemen UI DUDI:
* **Panel Notifikasi Permintaan Izin**: Diletakkan paling atas dengan latar kuning lembut. Mentor cukup menekan 1 tombol untuk menyetujui izin tanpa membuka banyak menu.
* **Tabel Monitoring Siswa Bimbingan**: Menampilkan status kehadiran hari ini dan tautan *modal popup* cepat untuk melihat apa yang dikerjakan siswa di jurnal hariannya (beserta foto pekerjaan).
* **Form Penilaian Akhir Seragam**: Form penilaian bersih dengan skor 0–100 untuk setiap aspek nilai seragam, kalkulasi rata-rata otomatis, dan kotak catatan/rekomendasi mentor.

---

### C. ROLE 3: PEMBIMBING SEKOLAH (Guru Pembimbing)

Guru pembimbing memantau siswa dari sekolah dan melaporkan kunjungan ke DUDI.

#### 1. Struktur Tata Letak Dashboard Guru
```
┌─────────────────────────────────────────────────────────────┐
│ Dashboard Guru Pembimbing: Dra. Nurhayati      [Semester 1] │
├─────────────────────────────────────────────────────────────┤
│ KARTU KEMAJUAN TARGET VISIT DUDI (Wajib Minimal 3x)         │
│ • PT Barokah Tekno    : [██████████░░░░░] 2/3 Selesai       │
│ • CV Solusi Digital   : [███████████████] 3/3 Selesai (OK)  │
│ • Bengkel Maju Motor  : [█████░░░░░░░░░░] 1/3 Selesai       │
│ [+ Buat Laporan Kunjungan Baru]                             │
├─────────────────────────────────────────────────────────────┤
│ PERSETUJUAN DUAL-APPROVAL IZIN SISWA                        │
│ • Siti Rahma - Izin Acara Keluarga (Sudah di-approve DUDI)  │
│   [✓ Setujui dari Sekolah]   [Detail]                       │
├─────────────────────────────────────────────────────────────┤
│ TAB: [Daftar Siswa Bimbingan (18)]  [Rekap Kehadiran]       │
│ (Filter berdasarkan DUDI / Status Hari Ini)                 │
└─────────────────────────────────────────────────────────────┘
```

#### 2. Rincian Elemen UI Guru:
* **Indikator Capaian Visit (Progress Bar)**: Indikator visual progres kunjungan per DUDI yang dibimbing (Tahap 1 Pengantaran, Tahap 2 Monitoring Tengah, Tahap 3 Penjemputan).
* **Form Laporan Kunjungan Singkat**:
  - Pilihan DUDI, Pilihan Tahap Kunjungan (1/2/3/Insidental), Catatan Evaluasi & Kendala, serta tombol kamera langsung (upload foto visit terkompresi $\le$ 200 KB).
* **Dual-Approval Izin**: Guru dapat melihat apakah DUDI sudah menyetujui izin tersebut, lalu memberikan paraf digital persetujuan dari sisi sekolah.

---

### D. ROLE 4: KOORDINATOR JURUSAN (Desktop / Laptop Master View)

Koordinator mengelola penempatan satu jurusan, rekapitulasi nilai, dan pencetakan sertifikat.

#### 1. Struktur Tata Letak Dashboard Koordinator
```
┌─────────────────────────────────────────────────────────────────────────────┐
│ Panel Koordinator Jurusan: Rekayasa Perangkat Lunak (RPL)                   │
├──────────────────────────────────┬──────────────────────────────────────────┤
│ METRIK UTAMA JURUSAN:            │ QUICK ACTIONS:                           │
│ • Total Siswa: 72 Siswa          │ [📥 Export Rekap Bulanan (Excel)]        │
│ • Total DUDI Mitra: 18 Perusahaan│ [🎓 Generate Sertifikat Massal]          │
│ • Kehadiran Hari Ini: 96%        │ [⚙️ Ploting Siswa & Guru ke DUDI]         │
├──────────────────────────────────┴──────────────────────────────────────────┤
│ MONITORING PROGRESS PERIODE PKL                                             │
│ [Filter Kelas: All] [Filter DUDI: All] [Status Nilai: Lengkap / Belum]      │
│                                                                             │
│ TABEL DATA SISWA & PENEMPATAN:                                              │
│ ┌─────┬──────────────┬──────────────┬─────────────┬──────────┬────────────┐ │
│ │ No  │ NISN / Nama  │ DUDI Mitra   │ Guru Pemb.  │ Nilai    │ Sertifikat │ │
│ ├─────┼──────────────┼──────────────┼─────────────┼──────────┼────────────┤ │
│ │ 1   │ Ahmad Fauzi  │ PT Telkom    │ Budi, M.Kom │ 88.5 (OK)│ [Cetak]    │ │
│ │ 2   │ Hendra Jaya  │ CV Inovasi   │ Siti, S.Pd  │ [Input]* │ [Terkunci] │ │
│ └─────┴──────────────┴──────────────┴─────────────┴──────────┴────────────┘ │
│ *Tombol [Input] Nilai Darurat (Override jika DUDI terlambat)                │
└─────────────────────────────────────────────────────────────────────────────┘
```

#### 2. Rincian Elemen UI Koordinator:
* **Matriks Ploting Siswa**: Tampilan tabel atau kartu kuota DUDI (contoh: PT Telkom: 4/5 terisi) untuk memudahkan penempatan siswa dan penunjukan guru pembimbing.
* **Fitur Override Nilai**: Tombol khusus berwarna oranye bertanda *"Input Nilai Darurat (Override)"* jika batas waktu penilaian DUDI telah lewat, agar sertifikat siswa tidak tertahan.
* **Pusat Cetak Sertifikat**: Tombol 1-klik untuk memverifikasi kelengkapan nilai seluruh siswa dan mengunduh berkas sertifikat siap cetak (*batch PDF export*).

---

### E. ROLE 5: ADMIN / HUBIN (Desktop Super-Management)

Admin memegang kendali master data, periode, integrasi libur, dan arsip data lampau.

#### 1. Struktur Tata Letak Dashboard Admin
```
┌─────────────────────────────────────────────────────────────────────────────┐
│ ADMINISTRATOR SISTEM HUBIN & PKL                                            │
├─────────────────────────────────────────────────────────────────────────────┤
│ STATUS PERIODE AKTIF: [ 2025/2026 Gelombang 1 ]  Status: AKTIF             │
│ [⚙️ Kelola Periode]   [📦 Tutup & Arsipkan Periode Ini]                      │
├─────────────────────────────────────────────────────────────────────────────┤
│ MODUL UTAMA:                                                                │
│ ┌──────────────────────┐  ┌──────────────────────┐  ┌─────────────────────┐ │
│ │ 🏢 Master Mitra DUDI │  │ 👨‍🎓 Master Siswa     │  │ 👨‍🏫 Master Guru    │ │
│ │ 42 DUDI Terdaftar    │  │ 240 Siswa Terdata    │  │ 32 Guru Pembimbing  │ │
│ │ [Kelola] [+ Tambah]  │  │ [Import Excel]       │  │ [Import Excel]      │ │
│ └──────────────────────┘  └──────────────────────┘  └─────────────────────┘ │
│ ┌──────────────────────┐  ┌──────────────────────┐  ┌─────────────────────┐ │
│ │ 📅 Kalender Libur    │  │ 🗄️ Arsip Data Lampau │  │ 💾 Backup Database  │ │
│ │ [Sync API Nasional]  │  │ [Lihat Angkatan Lalu]│  │ [Backup Sekarang]   │ │
│ └──────────────────────┘  └──────────────────────┘  └─────────────────────┘ │
└─────────────────────────────────────────────────────────────────────────────┘
```

#### 2. Rincian Elemen UI Admin:
* **Form DUDI dengan Peta Interaktif**:
  - Input nama perusahaan, nama PIC, dan kontak PIC.
  - Pin point koordinat Latitude & Longitude dengan visual lingkaran radius toleransi meter di peta.
  - Notifikasi sistem: *"Akun Pembimbing DUDI ke-1 otomatis dibuat menggunakan kontak PIC"*.
* **Modal Import Data Excel Massal**:
  - Area *drag-and-drop* file `.xlsx`.
  - Tampilan tabel validasi data sebelum disimpan: baris yang error (misal NISN duplikat) ditandai warna merah sebelum di-commit ke database.
* **Modul Sinkronisasi Hari Libur**:
  - Tombol **"Tarik Hari Libur Nasional 2026 (API)"** untuk mengisi kalender merah otomatis, dan form sederhana untuk menambah libur khusus sekolah.
* **Modul Arsip Periode**:
  - Tombol konfirmasi aman dengan dialog peringatan ganda untuk *"Tutup & Arsipkan Periode PKL"*.
  - Tab pencarian data arsip lampau per tahun ajaran untuk legalisir sertifikat alumni.

---

## 3. Implementasi Komponen Penuh Shadcn-Vue (UI Architecture)

Sesuai kesepakatan awal, seluruh antarmuka pengguna dibangun murni menggunakan **shadcn-vue** (berbasis Radix Vue primitives) dan **Tailwind CSS**. Tidak ada library CSS pihak ketiga lainnya untuk menjamin aplikasi tetap ringan, modular, dan bebas *bloatware*.

### A. Inisialisasi & Konfigurasi Tema Shadcn-Vue
* **Base Color**: `Slate` (Netral, kontras tinggi, elegan).
* **Primary Color Token**: `Emerald` (Emerald 600 untuk tombol utama & indikator aktif).
* **Radius Token**: `0.5rem` (`rounded-lg`) — proporsional, rapi, dan tidak berbentuk kapsul (*pill*) berlebihan.
* **Icon Set**: `lucide-vue-next` (Ikon SVG monokrom yang tajam dan ringan).

### B. Pemetaan Komponen Shadcn-Vue per Fitur Aplikasi

| Kategori Fitur | Komponen Shadcn-Vue yang Digunakan | Penjelasan Penerapan Teknis |
| :--- | :--- | :--- |
| **Kartu Presensi Siswa** | `Card`, `CardHeader`, `CardTitle`, `CardContent`, `Badge`, `Button` | Menampilkan kartu status GPS dengan tombol aksi besar (`h-12 w-full`) dan badge status presensi (`H`, `TAM`, `TAP`, dll.). |
| **Formulir Jurnal & Visit** | `Form`, `FormField`, `FormItem`, `FormLabel`, `FormControl`, `Input`, `Textarea`, `Button` | Pengisian judul kegiatan dan rincian pekerjaan teknis dengan validasi form terintegrasi (Zod + VeeValidate). |
| **Pilihan Status & Filter** | `Select`, `SelectTrigger`, `SelectValue`, `SelectContent`, `SelectItem` | Dropdown pemilihan DUDI, kelas, jurusan, dan filter tanggal rekapitulasi. |
| **Tabel Data & Rekapitulasi**| `Table`, `TableHeader`, `TableBody`, `TableHead`, `TableRow`, `TableCell`, `TableEmpty` | Menampilkan tabel presensi harian, jurnal, daftar penempatan, dan rekap nilai akhir. |
| **Notifikasi Real-time** | `Sonner` (Toaster) | Memunculkan notifikasi *toast* mengambang saat ada presensi baru dari Reverb atau persetujuan izin masuk. |
| **Dialog Bukti & Foto** | `Dialog`, `DialogTrigger`, `DialogContent`, `DialogHeader`, `DialogTitle` | *Modal pop-up* untuk melihat foto dokumentasi pekerjaan jurnal dan foto bukti visit pembimbing sekolah. |
| **Konfirmasi Sensitif** | `AlertDialog`, `AlertDialogAction`, `AlertDialogCancel`, `AlertDialogContent`, `AlertDialogTitle` | Dialog konfirmasi untuk penutupan/pengarsipan periode PKL, penghapusan data, dan override nilai darurat. |
| **Navigasi & Drawer Mobile** | `Sheet`, `SheetTrigger`, `SheetContent`, `SheetHeader`, `SheetTitle` | Drawer samping/bawah untuk menu navigasi di ponsel dan form cepat izin sakit. |
| **Tab Navigasi Halaman** | `Tabs`, `TabsList`, `TabsTrigger`, `TabsContent` | Pemisahan tab di dashboard Guru (*Tab Siswa Bimbingan* vs *Tab Target Kunjungan*) dan Koordinator (*Tab Ploting* vs *Tab Rekap*). |
| **Indikator Progres Visit** | `Progress` | Baris progres capaian target 3x kunjungan guru ke DUDI (0/3, 1/3, 2/3, 3/3 Selesai). |
| **State Loading Cepat** | `Skeleton` | Placeholder kerangka saat data realtime sedang dimuat pertama kali, tanpa animasi *spinner* yang mengganggu. |
| **Menu Profil & Opsi** | `DropdownMenu`, `DropdownMenuTrigger`, `DropdownMenuContent`, `DropdownMenuItem`, `DropdownMenuSeparator` | Menu pojok kanan atas untuk ubah profil, ganti kata sandi, dan tombol *Logout*. |

---

## 4. Checklist Kualitas Antislop & Performa (Delivery Gate)

1. [x] **Murni Shadcn-Vue**: Seluruh komponen UI menggunakan komponen modular resmi dari shadcn-vue tanpa library CSS tambahan.
2. [x] **Zero Slop Gradients**: Tidak ada gradien ungu-ke-biru atau efek glow berlebihan di background.
3. [x] **Lightweight First**: Tidak ada animasi berat; navigasi mobile menggunakan komponen native PWA yang langsung responsif.
4. [x] **Purpose Test**: Setiap tombol dan kartu data memiliki fungsi langsung terhadap tugas masing-masing role.
5. [x] **Mobile Tap Accessibility**: Seluruh tombol aksi di HP berukuran $\ge$ 44px dengan teks kontras tinggi (lulus standar WCAG AA).
6. [x] **Instant Client Feedback**: Validasi radius GPS dan kompresi foto ($\le$ 200 KB) memberikan feedback visual langsung di layar sebelum data terkirim.

---

## 5. Desain Sertifikat PKL Resmi (Depan & Belakang — Standar SMKN 2 Sragen)

Desain sertifikat cetak PDF (`barryvdh/laravel-dompdf`) dan pratinjau modal mengacu pada format resmi **SMK Negeri 2 Sragen** (2 halaman bolak-balik: Halaman 1 Depan & Halaman 2 Belakang, ukuran A4 Portrait/Lanskap sesuai template cetak).

### A. Halaman 1 (Depan) — Piagam Sertifikat PKL

#### 1. Struktur & Tata Letak Visual
- **Bingkai & Ornamen**: Garis bingkai tipis di tepi halaman dengan aksen geometris segitiga/poligon monokrom (slate gelap) pada sudut kanan atas dan kiri bawah, disertai garis diagonal aksen di kanan atas.
- **Header Pojok**:
  - Kanan atas (di atas garis bingkai): `SMK NEGERI 2 SRAGEN`
  - Kiri atas (di dalam bingkai): `No_Urut : {NO}`
- **Judul Utama (Rata Tengah, Bilingual ID + EN)**:
  - Tulisan bergaya kaligrafi/script: **Sertifikat**
  - Judul tegas kapital: **PRAKTEK KERJA LAPANGAN (PKL)**
  - Subjudul miring: *On The Job Training*
  - Nomor surat resmi: `Nomor : {NOMOR_SERTIFIKAT}` (contoh: `421.5/PKL-TKJ/2026/089`)

#### 2. Blok Identitas Penerima
Didahului label rata tengah `Diberikan kepada ::` (*Given to ::*), diikuti tabel 2 kolom rata kiri (label Bahasa Indonesia + sublabel Bahasa Inggris *italic* kecil di bawahnya):
1. **Nama Siswa** (*Student Name*) : `{NAMA}`
2. **Nomor Induk Siswa Nasional** (*National Student Parent Number*) : `{NISN}`
3. **Tempat /Tanggal Lahir** (*Place and Date of Birth*) : `{TTL}`
4. **Program Keahlian** (*Expertise Program*) : `{KOMPETENSI KEAHLIAN}`
5. **Asal Sekolah** (*School of Origin*) : `SMK NEGERI 2 SRAGEN`

#### 3. Blok Pernyataan Magang & Industri
Rata tengah:
- `Telah menyelesaikan kegiatan Praktek Kerja Lapangan (PKL)` (*Has successfully completed On the Job Training, from :*)
- `terhitung mulai {periode PKL}` (*starting from {periode PKL}*)
- `di Industri Dunia Kerja (IDUKA) :` (*in the World of Work Industry :*)
- **`{NAMA DUDI}`** (font tebal besar)
- `{ALAMAT DUDI}`
- `Atas Nama SMK Negeri 2 Sragen dan Industri Dunia Kerja (IDUKA)` (*On behalf of SMK Negeri 2 Sragen and the Industrial World*)
- `menerangkan yang bersangkutan :` (*explain the person concerned*)
- **`CUKUP KOMPETEN / KOMPETEN / SANGAT KOMPETEN`** *(menampilkan predikat kompetensi hasil evaluasi akhir siswa)*

#### 4. Blok Pengesahan & Pas Foto (3 Kolom Bawah)
- **Kolom Kiri (Sekolah)**:
  - `Kepala Sekolah` / `SMK Negeri 2 Sragen`
  - Ruang tanda tangan + stempel sekolah
  - Garis nama Kepala Sekolah
  - `NIP. : {NIP_KEPSEK}`
- **Kolom Tengah (Foto)**:
  - Kotak berbingkai tipis proporsi **3×4** (`foto 3X4` atau foto resmi siswa)
- **Kolom Kanan (Industri / IDUKA)**:
  - `{KOTA_TERBIT}, {TANGGAL_TERBIT}`
  - `Pimpinan / Direktur / Manager`
  - Ruang tanda tangan + stempel DUDI
  - **`{PIMPINAN}`**
- **Integrasi Verifikasi Digital**: QR Code verifikasi publik (`/verifikasi-sertifikat/{uuid}`) diletakkan rapi di area footer/sudut agar keaslian sertifikat tetap dapat dipindai tanpa mengganggu tata letak resmi 3 kolom.

---

### B. Halaman 2 (Belakang) — Penilaian Praktek Kerja Lapangan (PKL)

#### 1. Header & Identitas Ringkas
- Pojok kiri atas: `SMK NEGERI 2 SRAGEN` & `No_Urut : {NO}`
- Judul rata tengah: **PENILAIAN** / **PRAKTEK KERJA LAPANGAN (PKL)**
- Identitas ringkas rata kiri:
  - `Nama Siswa` : `{NAMA}`
  - `Nomor Induk Siswa Nasional` : `{NISN}`
  - `Tempat /Tanggal Lahir` : `{TTL}`

#### 2. Tabel Penilaian (4 Kolom)
Header tabel latar gelap (`#1e293b` / hitam) teks putih: `No` | `Komponen` | `Nilai Pencapaian` | `Predikat`

| No | Komponen | Nilai Pencapaian | Predikat |
| :---: | :--- | :---: | :---: |
| **A** | **KEPRIBADIAN** *(baris sub-header abu-abu)* | | |
| 1 | Disiplin | `{nilai}` | `{A/B/C}` |
| 2 | Kerja Sama | `{nilai}` | `{A/B/C}` |
| 3 | Inisiatif / Komunikasi | `{nilai}` | `{A/B/C}` |
| 4 | Tanggungjawab | `{nilai}` | `{A/B/C}` |
| 5 | Sikap Kerja | `{nilai}` | `{A/B/C}` |
| 6 | Penampilan | `{nilai}` | `{A/B/C}` |
| **B** | **Kompetensi** *(baris sub-header abu-abu)* | | |
| 1 | `{Kompetensi Keahlian}` | `{nilai}` | `{Cukup Kompeten / Kompeten / Sangat Kompeten}` |

#### 3. Ketentuan Predikat & Pengesahan Belakang
- **Ketentuan Predikat dan Nilai Pencapaian** (di bawah tabel):
  - **A. Predikat Kepribadian**: `A : 90 - 100` ; `B : 80 - 89` ; `C : 70 - 79`
  - **B. Predikat Kompetensi**: `Cukup Kompeten : 61 - 74` ; `Kompeten : 75 - 90` ; `Sangat Kompeten : 91 - 100`
- **Blok Tanda Tangan (Rata Kanan Bawah)**:
  - `Pimpinan / Direktur / Manager`
  - **`{NAMA DUDI}`**
  - Ruang tanda tangan
  - **`{PIMPINAN}`**
- **Ornamen**: Aksen geometris sudut kiri atas dan kanan bawah senada dengan halaman depan.

---

### C. Catatan Kebutuhan Data untuk Implementasi (Step 3 & Step 9)
- Tabel `siswa` perlu menyimpan `tempat_lahir` & `tanggal_lahir` (untuk `{TTL}`) serta `foto_path` (opsional, untuk kotak pas foto 3×4).
- Tabel `dudi` menggunakan kolom `pic` (PIC Utama DUDI) yang sudah ada untuk mengisi `{PIMPINAN}` pada blok tanda tangan sertifikat (tanpa perlu kolom tambahan baru).
- Aspek penilaian (`aspek_nilai`) dipetakan ke 6 komponen **Kepribadian** (`Disiplin`, `Kerja Sama`, `Inisiatif / Komunikasi`, `Tanggungjawab`, `Sikap Kerja`, `Penampilan`) dan 1+ komponen **Kompetensi Keahlian** agar transkrip PDF otomatis sesuai format resmi SMKN 2 Sragen.
