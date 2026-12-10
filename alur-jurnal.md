# Rancangan Alur Sistem Jurnal PKL (Praktik Kerja Lapangan)

Dokumen ini memetakan seluruh peran (role), hak akses, alur kerja operasional, serta aturan bisnis yang telah disesuaikan dengan hasil evaluasi dan revisi terbaru.

---

## 1. Pemetaan Role & Hak Akses (User Persona)

| Role | Tanggung Jawab Utama | Akses Perangkat |
| :--- | :--- | :--- |
| **Siswa** | Presensi harian (Geofencing GPS tanpa selfie), pengisian jurnal harian (kompresi foto ≤ 200 KB, cut-off H+1), pengajuan izin/sakit (unggah bukti), melihat rekap kehadiran, mengunduh sertifikat digital (alumni). | Smartphone (PWA Mobile-First) |
| **Pembimbing DUDI** | Monitoring presensi & jurnal harian siswa, approval pengajuan izin/sakit, penilaian akhir siswa (100% murni DUDI berbasis aspek seragam). | Smartphone / Laptop |
| **Pembimbing Sekolah** | Monitoring presensi & jurnal siswa bimbingan, approval bertingkat (dual-approval) izin/sakit, pelaporan kunjungan DUDI (minimal 3x visit per DUDI). | Smartphone / Laptop / PC |
| **Koordinator Jurusan** | Ploting siswa & guru ke DUDI, monitoring progres jurusan aktif & progres visit guru, rekapitulasi data (status H/TAM/TAP/I/S/A) & export, override nilai darurat (berdasarkan aspek nilai seragam), generate sertifikat ber-QR Code, penutupan & verifikasi pengarsipan periode. | PC / Laptop |
| **Admin** | Manajemen master data (periode, jurusan, kelas, siswa, guru, DUDI, akun DUDI maks 2), kalender libur (API & manual), ploting koordinator, manajemen arsip periode lampau, backup database. | PC / Laptop |

---

## 2. Alur Kerja Operasional Tiap Peran

### A. Siswa (Mobile-First Experience)
1.  **Presensi Harian (GPS Geofencing)**:
    *   **Masuk**:
        *   Siswa membuka aplikasi di smartphone (PWA).
        *   Sistem memvalidasi lokasi GPS siswa terhadap titik koordinat kantor DUDI penempatan (radius toleransi 50–100 meter).
        *   Jika berada di dalam radius, tombol **Presensi Masuk** aktif. Siswa menekan tombol tanpa perlu mengambil foto selfie.
        *   Status kehadiran default: `H` (Hadir).
        *   Jika presensi masuk melewati batas toleransi 15 menit dari `dudi.jam_masuk`, status otomatis tercatat sebagai `TAM` (Terlambat / Tidak Absen Masuk).
    *   **Pulang**:
        *   Tombol **Presensi Pulang** terkunci secara dinamis hingga waktu pulang DUDI (`dudi.jam_pulang`).
        *   Setelah jam pulang tercapai dan siswa masih dalam radius geofencing, siswa menekan tombol pulang.
        *   Jika siswa tidak melakukan absen pulang hingga pukul 23:59 WIB, sistem (cron job) otomatis mengubah statusnya menjadi `TAP` (Tidak Absen Pulang).
2.  **Pengisian Jurnal Harian**:
    *   Siswa mengisi jurnal kegiatan: judul pekerjaan teknis, deskripsi rincian pekerjaan, dan mengunggah 1 foto dokumentasi kerja menggunakan kamera HP asli (`capture="environment"`).
    *   **Kompresi Otomatis di Klien**: Foto dikompresi di browser/HP siswa menggunakan pustaka `browser-image-compression` hingga berukuran ≤ 200 KB sebelum dikirim ke server.
    *   **Auto-Approved**: Jurnal langsung berstatus disetujui (Approved) begitu dikirim, tanpa memerlukan tombol paraf/tanda tangan manual harian dari pembimbing.
    *   **Batas Waktu Pengisian (Cut-Off)**: Jurnal maksimal diisi H+1 pukul 23:59 WIB. Lewat dari batas waktu tersebut, pengisian untuk hari bersangkutan terkunci permanen.
3.  **Pengajuan Izin / Sakit**:
    *   Siswa memilih jenis: `S` (Sakit) atau `I` (Izin), mengisi alasan, dan rentang `tanggal_mulai` s/d `tanggal_selesai`.
    *   Mengunggah foto bukti surat dokter atau surat izin orang tua (terkompresi ≤ 200 KB).
    *   Status presensi pada hari tersebut seketika menjadi `MENUNGGU_APPROVAL` (siswa aman dari status Alpa pada hari tersebut).

---

### B. Pembimbing DUDI (Instruktur Lapangan)
1.  **Monitoring Harian**:
    *   Melihat daftar siswa bimbingan di perusahaannya beserta jam masuk, jam pulang, dan status kehadiran hari ini.
    *   Disediakan pemilih tanggal (*Date Picker*) ringkas untuk meninjau riwayat hari-hari sebelumnya.
    *   Tersedia tombol aksi cepat WhatsApp ke nomor siswa atau guru pendamping sekolah.
2.  **Approval Izin/Sakit**:
    *   Menerima permohonan izin/sakit siswa, melihat lampiran surat bukti.
    *   Memberikan keputusan: **Disetujui** atau **Ditolak**.
3.  **Evaluasi & Penilaian Akhir**:
    *   Pada akhir masa PKL, pembimbing DUDI menginput nilai akhir siswa.
    *   **100% Murni DUDI**: Nilai murni berasal dari industri tanpa pembobotan tambahan dari sekolah.
    *   **Standar Aspek Nilai**: Menilai butir-butir indikator teknis dan non-teknis seragam berskala 0–100 dari tabel `aspek_nilai`. Rerata dan predikat (A/B/C/D) terhitung otomatis.

---

### C. Pembimbing Sekolah (Guru Pembimbing)
1.  **Monitoring Bimbingan**: Memantau status kehadiran harian, keterisian jurnal, dan perkembangan siswa bimbingannya pada periode aktif.
2.  **Dual-Approval Izin**:
    *   Guru menerima notifikasi izin yang telah disetujui oleh DUDI.
    *   Setelah guru menyetujui, status kehadiran siswa resmi berubah menjadi `S` (Sakit Sah) atau `I` (Izin Sah).
3.  **Pelaporan Kunjungan (Visit DUDI)**:
    *   Setiap guru memiliki kewajiban **minimal 3 kali kunjungan** ke setiap DUDI binaan dalam satu periode (Tahap 1: Pengantaran, Tahap 2: Monitoring Tengah, Tahap 3: Penjemputan) + opsional kunjungan insidental.
    *   Guru menginput tanggal visit, catatan hasil koordinasi dengan DUDI, dan mengunggah foto bukti kunjungan (≤ 200 KB).

---

### D. Koordinator Jurusan (Manajemen Jurusan)
1.  **Scoping Akses Data**: Data yang ditampilkan terisolasi ketat sesuai `jurusan_id` koordinator yang aktif.
2.  **Ploting Siswa & Guru**: Memasukkan siswa ke DUDI mitra sesuai kuota dan menugaskan guru pembimbing sekolah.
3.  **Monitoring Kehadiran & Matriks Bulanan**:
    *   Meninjau matriks absensi harian tanggal 1–31 untuk setiap bulan berjalan.
    *   Export rekapitulasi presensi bulanan ke format Excel resmi kurikulum.
4.  **Monitoring Progres Visit Guru**: Memantau apakah guru pembimbing telah memenuhi target minimal 3x kunjungan ke DUDI binaannya.
5.  **Fallback Penilaian (Emergency Override)**:
    *   Jika masa magang berakhir namun Pembimbing DUDI berhalangan/terlambat menginput nilai sampai batas akhir periode, Koordinator dapat melakukan *Emergency Override*.
    *   Form override wajib menggunakan aspek penilaian seragam yang sama persis dengan form DUDI (bukan input nilai gelondongan).
    *   Sistem menandai `is_override = true` dan mencatat alasan pada log audit.
6.  **Generate Sertifikat Digital**:
    *   Menghasilkan e-sertifikat PKL resmi setelah nilai terisi lengkap.
    *   Dilengkapi transkrip nilai per butir aspek di halaman belakang dan **QR Code verifikasi keaslian**.

---

### E. Admin / Hubin (Superadmin)
1.  **Manajemen Periode PKL**: Mengatur siklus gelombang PKL (`draft` $\rightarrow$ `aktif` $\rightarrow$ `diarsipkan`).
2.  **Manajemen Master DUDI & Mentor**:
    *   Mengatur nama perusahaan, alamat, jadwal kerja, toleransi radius meter, dan koordinat GPS via peta interaktif Leaflet OSM.
    *   Mengelola akun mentor DUDI (maksimal 2 akun per DUDI; mentor #1 otomatis digenerate dari PIC utama).
3.  **Manajemen Master Siswa & Guru**: Input manual atau Import file Excel massal (lengkap dengan tombol unduh template `.xlsx` kosong).
4.  **Kalender Hari Libur**: Sinkronisasi hari libur nasional via API gratis dan penambahan libur manual sekolah.
5.  **Pengarsipan & Backup**: Menutup periode aktif secara aman (data menjadi read-only) dan backup database MySQL 1-klik (`.sql.gz`).

---

## 3. Aturan Tambahan & Standar Sistem (Final Konsensus)

*   **Kredensial Default Login Awal**:
    - **Siswa**: Username = `NISN`, Password = `NISN`.
    - **Guru / Koordinator**: Username = `NIP` (atau email sekolah), Password = `smkn1solo` (dapat diubah mandiri atau di-reset Admin).
    - **Pembimbing DUDI**: Username = `No WhatsApp PIC`, Password = `dudi1234`.
    - **Admin / Hubin**: Default akun via seeder `admin@smkn1solo.sch.id`.
*   **Jam Operasional & Shift**: Tidak ada shift malam (aturan ketenagakerjaan peserta didik SMK). Jadwal magang normal pagi–sore, sehingga cut-off cron job **23:59 WIB** berlaku mutlak.
*   **Toleransi Keterlambatan Masuk**: Diberikan batas toleransi **15 menit** dari `jam_masuk` DUDI (contoh: jadwal 08:00, absen s/d 08:15 tetap berstatus `H`, lewat 08:15 berstatus `TAM`).
*   **Pengajuan Izin Rentang Tanggal**: Siswa mengajukan 1 kali form izin untuk rentang `tanggal_mulai` s/d `tanggal_selesai` (misal 3 hari sakit) dengan 1 lampiran surat dokter/izin yang mencakup seluruh rentang hari tersebut.
