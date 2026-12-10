# Evaluasi & Spesifikasi Final Desain Antarmuka (UI-jurnal.md)

Dokumen ini merupakan panduan implementasi antarmuka pengguna (**UI/UX**) final yang mengintegrasikan prototipe interaktif 5 role dengan aturan bisnis ([alur-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/alur-jurnal.md)), skema basis data ([erd-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/erd-jurnal.md)), arsitektur teknis ([stack-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/stack-jurnal.md)), dan panduan desain visual ([desain-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/desain-jurnal.md)).

---

## 1. Evaluasi Menyeluruh Prototipe UI

Berdasarkan analisis terhadap berkas prototipe interaktif `prototipe_ui_sistem_informasi_jurnal_pkl_5_role_2.html`:

### Keunggulan Utama (Dipertahankan 100%)
1. **Prinsip Anti-Slop & Efisiensi Visual**:
   - Tidak ada gradien ungu-biru sintetis, efek glow/orbs berlebihan, atau animasi yang memperlambat render.
   - Menggunakan palet netral berkelas (*Slate/Zinc*) dengan aksen fungsional *Emerald* (identitas pendidikan & status positif).
2. **Mental Model Tepat Sasaran**:
   - Setiap role langsung disambut dengan kartu tindakan utama (*action-oriented*), bukan tumpukan menu berjenjang yang membingungkan.
3. **PWA Mobile-First untuk Siswa**:
   - Frame smartphone dengan *Bottom Navigation Bar*, area sentuh nyaman ($\ge 44\text{ px}$), dan feedback visual instan saat presensi.
4. **Desain Adaptif & Dukungan Dark Mode**:
   - Kontras tinggi yang nyaman di mata baik di luar ruangan (lapangan DUDI) maupun di dalam ruangan kantor/sekolah.

---

## 2. Rincian Koreksi & Penyempurnaan Final (Gap Analysis)

Berikut adalah daftar koreksi konkret yang wajib diterapkan pada implementasi kode Vue 3 agar prototipe statis menjadi aplikasi dinamis yang handal:

### A. Role 1: Siswa (Mobile PWA)
1. **Dinamisasi Jam Pulang per DUDI (Bukan Hardcoded 17:00)**:
   - *Masalah*: Di prototipe tertulis statis "Tombol pulang aktif pukul 17:00".
   - *Koreksi Final*: Jam pulang diambil dinamis dari relasi `ploting_pkl.dudi.jam_pulang` (contoh: jika DUDI menetapkan 16:00, maka pukul 16:00 tombol otomatis aktif; sebelum jam tersebut tombol berstatus disabled dengan keterangan waktu sisa).
2. **Kamera Asli HP + Kompresi Klien $\le 200\text{ KB}$**:
   - *Koreksi Final*: Gunakan atribut `<input type="file" accept="image/*" capture="environment">` sehingga browser mobile langsung membuka kamera belakang. File diproses via `browser-image-compression` secara lokal sebelum dikirim ke server.
3. **Peringatan Batas Waktu Jurnal (H+1 23:59 WIB)**:
   - *Koreksi Final*: Sediakan kartu pengingat status berwarna kuning jika hari kemarin belum diisi: *"Jurnal kemarin belum terisi! Batas waktu pengisian tersisa X jam sebelum terkunci otomatis."*
4. **Geolocation Fallback & Akurasi Radius**:
   - *Koreksi Final*: Tombol presensi menghitung jarak koordinat siswa terhadap koordinat DUDI secara *live* menggunakan rumus Haversine. Jika GPS di luar radius atau sinyal lemah ($\text{accuracy} > 50\text{ m}$), muncul pesan panduan yang jelas.

---

### B. Role 2: Pembimbing DUDI (Web/Mobile Ringan)
1. **Navigasi Riwayat Tanggal Harian (Date Picker Ringkas)**:
   - *Koreksi Final*: Berikan pemilih tanggal (*Date Picker*) ringkas pada halaman monitoring agar mentor DUDI dapat memantau presensi dan membaca jurnal hari kemarin lusa (misal saat baru sempat evaluasi di hari Sabtu/Minggu).
2. **Tombol Cepat Hubungi Siswa & Guru (WhatsApp)**:
   - *Koreksi Final*: Pada tabel/kartu siswa bimbingan, sertakan tombol ikon WhatsApp dengan link langsung `https://wa.me/62...` untuk kemudahan komunikasi instan jika terjadi kendala di tempat kerja.
3. **Alur Penilaian Praktis Berbasis Aspek Standar Seragam**:
   - *Koreksi Final*: Input skor 0–100 untuk setiap butir indikator dari tabel `aspek_nilai` (kompetensi teknis dan non-teknis) dengan kalkulasi rerata otomatis dan konversi predikat (A/B/C/D) secara instan tanpa reload halaman. Indikator aspek ini sama persis dengan form yang digunakan Koordinator saat melakukan override darurat.

---

### C. Role 3: Pembimbing Sekolah / Guru (Dashboard Kunjungan & Bimbingan)
1. **Indikator Visual Status Dual-Approval Izin**:
   - *Koreksi Final*: Tampilan status permohonan izin dibuat dengan 3 badge yang sangat eksplisit:
     - <span style="background-color:#FEF3C7;color:#92400E;padding:2px 8px;border-radius:4px;font-weight:600;">Menunggu DUDI</span> : Siswa aman dari Alpa hari ini, menunggu konfirmasi mentor industri.
     - <span style="background-color:#DBEAFE;color:#1E40AF;padding:2px 8px;border-radius:4px;font-weight:600;">DUDI Setuju • Butuh Persetujuan Guru</span> : DUDI sudah ACC, giliran guru menyetujui.
     - <span style="background-color:#D1FAE5;color:#065F46;padding:2px 8px;border-radius:4px;font-weight:600;">Dual-Approval Sah</span> : Resmi berstatus Izin/Sakit.
2. **Pelacak Target 3x Kunjungan per DUDI**:
   - *Koreksi Final*: Tampilkan *Stepper Progress* (1. Pengantaran $\rightarrow$ 2. Monitoring Tengah $\rightarrow$ 3. Penjemputan) dengan unggah bukti foto kunjungan lapangan dan ringkasan catatan pembinaan.

---

### D. Role 4: Koordinator Jurusan (Monitoring, Ploting, & Sertifikat)
1. **Multi-Tenancy Otomatis Berbasis Jurusan (Scoping)**:
   - *Koreksi Final*: Data siswa, kelas, dan penempatan difilter secara ketat di backend berdasarkan `jurusan_id` koordinator yang aktif. Koordinator tidak akan melihat data jurusan lain.
2. **Matriks Absensi Bulanan & Export Standar Excel**:
   - *Koreksi Final*: Tabel kehadiran matriks 1 s/d 31 hari per bulan dengan kode `H`, `TAM`, `TAP`, `I`, `S`, `A`, `L`, lengkap dengan tombol **"Export Excel Resmi"** yang siap dicetak untuk arsip kurikulum.
3. **Emergency Override Penilaian DUDI Berdasarkan Aspek Seragam**:
   - *Koreksi Final*: Jika masa magang berakhir namun Pembimbing DUDI berhalangan/terlambat memasukkan nilai sampai batas akhir periode, Koordinator Jurusan dapat melakukan *Emergency Override*.
   - **Aturan Form Penilaian Koordinator**: Tampilan dan proses penilaian Koordinator **wajib identik dengan form Pembimbing DUDI**, yaitu menilai setiap butir indikator dari tabel `aspek_nilai` (kompetensi teknis dan non-teknis dengan skala 0–100), **BUKAN menginput satu angka gelondongan/nilai akhir secara langsung**.
   - Sistem akan menghitung rerata nilai akhir, menentukan predikat secara otomatis, menandai flag `is_override = true`, serta mencatat alasan pembimbing berhalangan pada audit log/catatan penilaian agar transkrip nilai di halaman belakang sertifikat tetap lengkap per aspek.

---

### E. Role 5: Admin / Hubin (Master Data & Manajemen Periode)
1. **Download Template Excel Sebelum Import**:
   - *Koreksi Final*: Pada modal import siswa dan guru, sediakan tombol unduh:
     - `Unduh Template Siswa.xlsx` (kolom: NISN, Nama, Kelas, No HP, Jenis Kelamin).
     - `Unduh Template Guru.xlsx` (kolom: NIP, Nama, No HP, Email).
2. **Peta Interaktif Penentuan Titik & Radius DUDI (Leaflet OSM)**:
   - *Koreksi Final*: Gunakan peta Leaflet OpenStreetMap gratis (tanpa API Key berbayar). Admin cukup klik lokasi kantor DUDI pada peta untuk mengisi otomatis Latitude, Longitude, dan radius toleransi (meter).
3. **Tombol Pengarsipan Periode PKL Aman**:
   - *Koreksi Final*: Transisi status periode dari `aktif` $\rightarrow$ `diarsipkan` dengan dialog konfirmasi ganda (alert-dialog). Mengarsipkan periode akan membuat seluruh jurnal dan presensi menjadi *read-only* serta membersihkan dashboard aktif tanpa menghapus riwayat siswa.

---

## 3. Desain Komponen & Design System Tokens

### A. Palet Warna (Tailwind & Shadcn Token)
| Kategori Token | Kelas Tailwind | Penggunaan Utama |
| :--- | :--- | :--- |
| **Primary (Brand)** | `bg-emerald-600 text-white hover:bg-emerald-700` | Tombol aksi utama, tab aktif, indikator sukses |
| **Background App** | `bg-slate-50 dark:bg-slate-950` | Latar belakang seluruh halaman |
| **Card Surface** | `bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800` | Kontainer data, kartu ringkasan, dialog modal |
| **Text Primary** | `text-slate-900 dark:text-slate-100` | Judul, angka metrik, label utama |
| **Text Secondary** | `text-slate-600 dark:text-slate-400` | Deskripsi, label bantuan, placeholder |
| **Status Hadir (H)** | `bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-400` | Hadir tepat waktu |
| **Status TAM/TAP** | `bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-400` | Terlambat / Tidak Absen Pulang |
| **Status Izin/Sakit** | `bg-blue-100 text-blue-800 dark:bg-blue-950/50 dark:text-blue-400` | Izin & Sakit |
| **Status Alpa (A)** | `bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-400` | Alpa / Tanpa Keterangan |

### B. Aturan Ergonomi Sentuh & Tipografi
- **Ukuran Tombol Mobile**: Minimum tinggi $44\text{ px}$ (`h-11` atau `h-12`) dengan padding sentuh nyaman.
- **Tipografi**: Menggunakan font sistem modern (`Inter` atau font native sans-serif) yang terbaca jelas tanpa font dekoratif berat.

---

## 4. Pemetaan Komponen Inertia.js (Vue 3 + TypeScript)

Berikut adalah struktur file frontend modular yang bersih, bebas duplikasi, dan siap diimplementasikan:

```
resources/js/
├── Components/
│   ├── ui/                        # Komponen Resmi shadcn-vue (Radix Vue)
│   │   ├── button/
│   │   ├── card/
│   │   ├── badge/
│   │   ├── dialog/
│   │   ├── alert-dialog/
│   │   ├── sheet/
│   │   ├── table/
│   │   ├── select/
│   │   ├── progress/
│   │   └── sonner/                # Toast notifications
│   ├── Shared/
│   │   ├── StatusBadge.vue        # Render badge kode absensi: H, TAM, TAP, I, S, A, L
│   │   ├── CertificateModal.vue   # Modal pratinjau sertifikat + QR Code verifikasi
│   │   ├── ImageCompressor.vue    # Input file kamera HP + auto-compress <= 200KB
│   │   └── LocationPicker.vue     # Peta Leaflet untuk atur koordinat & radius DUDI
│   └── Layouts/
│       ├── AppLayout.vue          # Layout Desktop Admin / Koordinator / Guru (Sidebar)
│       ├── DudiLayout.vue         # Layout Fleksibel Mentor DUDI
│       └── SiswaMobileLayout.vue  # Layout Frame Smartphone PWA (Bottom Navigation)
├── Composables/
│   ├── useGeolocation.ts          # Hitung jarak Haversine GPS & validasi radius
│   ├── useImageCompressor.ts      # Logika kompresi foto klien sebelum upload
│   └── usePermissions.ts          # Helper cek role & permission Spatie di Vue
├── Pages/
│   ├── Siswa/
│   │   ├── Dashboard.vue          # Tombol Masuk/Pulang dinamis, status GPS, jurnal hari ini
│   │   ├── PresensiHistory.vue    # Matriks kehadiran bulanan & statistik
│   │   ├── JurnalList.vue         # Riwayat jurnal terkirim & form isi baru
│   │   └── Perizinan.vue          # Form izin/sakit + unggah bukti foto surat
│   ├── Dudi/
│   │   ├── Monitoring.vue         # Presensi harian siswa, filter tanggal, quick WA
│   │   ├── ApprovalIzin.vue       # List antrean izin butuh persetujuan DUDI
│   │   └── Penilaian.vue          # Form input nilai per aspek standar seragam
│   ├── Guru/
│   │   ├── Dashboard.vue          # Status kunjungan per DUDI & pending dual-approval
│   │   ├── SiswaBimbingan.vue     # Daftar siswa bimbingan per DUDI
│   │   └── LaporanVisit.vue       # Form lapor 3x kunjungan + foto bukti
│   ├── Koordinator/
│   │   ├── Dashboard.vue          # Metrik jurusan, rekap kehadiran, status nilai
│   │   ├── MonitoringPresensi.vue # Rekap absensi bulanan + Export Excel
│   │   ├── InputNilaiOverride.vue # Form input nilai aspek seragam (Darurat/Fallback DUDI)
│   │   ├── Ploting.vue            # Penempatan siswa & guru ke DUDI
│   │   └── Sertifikat.vue         # Verifikasi kelengkapan nilai & cetak batch PDF
│   └── Admin/
│       ├── Overview.vue           # Dashboard master & status periode PKL
│       ├── Periode/Index.vue      # Kelola periode PKL & tombol arsip aman
│       ├── Dudi/Index.vue         # Kelola DUDI, peta radius, mentor (maks 2 akun)
│       ├── Master/
│       │   ├── JurusanKelas.vue   # Master jurusan & rombel kelas
│       │   ├── Siswa.vue          # Master siswa + Import Excel (+ template)
│       │   └── Guru.vue           # Master guru + Import Excel (+ template)
│       ├── Libur/Index.vue        # Sinkronisasi hari libur nasional & manual
│       └── Backup/Index.vue       # 1-klik backup database MySQL
```

---

## 5. Status Validasi & Kesiapan Produksi

Dokumen ini melengkapi seluruh perancangan:
- **Alur & Bisnis**: Selesai ([alur-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/alur-jurnal.md))
- **Tech Stack**: Selesai ([stack-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/stack-jurnal.md))
- **Basis Data**: Selesai ([erd-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/erd-jurnal.md))
- **Desain UI/UX**: Selesai ([desain-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/desain-jurnal.md))
- **Spesifikasi UI Final**: Selesai ([UI-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/UI-jurnal.md))

Semua rancangan telah dikunci dan siap diwujudkan langsung dalam kode implementasi nyata.
