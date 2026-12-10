# Perancangan Basis Data & ERD (Entity Relationship Diagram)
## Sistem Informasi Jurnal PKL (Praktik Kerja Lapangan)

Dokumen ini mendefinisikan skema basis data relasional (**MySQL 8.0+**), tabel-tabel, tipe data, indeks, konstrain integritas, dan relasi antar entitas yang disesuaikan secara presisi dengan spesifikasi [alur-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/alur-jurnal.md) dan [stack-jurnal.md](file:///d:/laravel%20projek/jurnal-pkl/stack-jurnal.md).

---

## 1. Diagram Relasi Entitas (Mermaid ERD)

```mermaid
erDiagram
    USERS ||--o{ MODEL_HAS_ROLES : has
    ROLES ||--o{ MODEL_HAS_ROLES : defines
    
    USERS ||--o| GURU : profiles
    USERS ||--o| SISWA : profiles
    USERS ||--o| PEMBIMBING_DUDI : profiles

    JURUSAN ||--o{ KELAS : contains
    JURUSAN ||--o{ KOORDINATOR_JURUSAN : assigned
    GURU ||--o{ KOORDINATOR_JURUSAN : acts_as
    PERIODE_PKL ||--o{ KOORDINATOR_JURUSAN : spans

    KELAS ||--o{ SISWA : has

    DUDI ||--o{ PEMBIMBING_DUDI : employs
    DUDI ||--o{ PLOTING_PKL : hosts
    DUDI ||--o{ KUNJUNGAN_DUDI : visited
    DUDI ||--o{ HARI_LIBUR : specific_to

    PERIODE_PKL ||--o{ PLOTING_PKL : covers
    SISWA ||--o{ PLOTING_PKL : placed
    GURU ||--o{ PLOTING_PKL : guides_school
    PEMBIMBING_DUDI ||--o{ PLOTING_PKL : guides_dudi

    GURU ||--o{ KUNJUNGAN_DUDI : performs
    PERIODE_PKL ||--o{ KUNJUNGAN_DUDI : within

    PLOTING_PKL ||--o{ PRESENSI : records
    PLOTING_PKL ||--o{ JURNAL_HARIAN : writes
    PLOTING_PKL ||--o{ PERIZINAN : requests
    PLOTING_PKL ||--o{ NILAI_PKL : scored
    PLOTING_PKL ||--o| REKAP_NILAI_AKHIR : finalized
    PLOTING_PKL ||--o| SERTIFIKAT_PKL : awards

    ASPEK_NILAI ||--o{ NILAI_PKL : evaluated_in
```

---

## 2. Struktur Rinci Tabel Basis Data

### A. Modul Autentikasi & Pengguna (Auth & RBAC)

#### 1. Tabel `users`
Menyimpan akun login semua peran (Admin, Koordinator, Guru, Pembimbing DUDI, Siswa).
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | Identifikasi unik pengguna |
| `name` | VARCHAR(150) | NOT NULL | Nama akun / display name |
| `username` | VARCHAR(50) | NOT NULL, UNIQUE | NISN (Siswa) / NIP (Guru) / Username DUDI & Admin |
| `email` | VARCHAR(100) | NULL, UNIQUE | Alamat email (opsional untuk siswa, wajib admin/guru) |
| `password` | VARCHAR(255) | NOT NULL | Hash kata sandi (Bcrypt) |
| `no_hp` | VARCHAR(20) | NULL | Nomor WhatsApp / Telepon aktif |
| `avatar` | VARCHAR(255) | NULL | Lokasi file foto profil |
| `is_active` | BOOLEAN | DEFAULT TRUE | Status keaktifan akun pengguna |
| `remember_token` | VARCHAR(100) | NULL | Token sesi "Remember Me" |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Catatan: Tabel pendukung RBAC (`roles`, `permissions`, `model_has_roles`, dll.) dikelola otomatis oleh pustaka `spatie/laravel-permission`.*

---

### B. Modul Master Data Akademik & DUDI

#### 2. Tabel `jurusan`
Menyimpan daftar program keahlian / jurusan SMK.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Jurusan |
| `kode_jurusan` | VARCHAR(20) | NOT NULL, UNIQUE | Kode singkatan (e.g. `TKJ`, `TITL` , `TKR`, `TP`, `TKP`, `DPIB`) |
| `nama_jurusan` | VARCHAR(100) | NOT NULL | Nama lengkap program keahlian |
| `deskripsi` | TEXT | NULL | Keterangan tambahan |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 3. Tabel `kelas`
Menyimpan kelas siswa yang terikat pada jurusan tertentu.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Kelas |
| `jurusan_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `jurusan(id)` ON DELETE RESTRICT |
| `nama_kelas` | VARCHAR(50) | NOT NULL | Contoh: `XI TKJ 1`, `XI TKJ 2`, `XI TITL 1`, `XI TKR 1`, `XI TP 1`, `XI TKP 1`, `XI DPIB 1` |
| `tingkatan` | TINYINT UNSIGNED | DEFAULT 11 | Tingkat kelas (11 atau 12) atau bisa ditulis XI atau XII |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 4. Tabel `guru`
Data profil guru pembimbing sekolah.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Profil Guru |
| `user_id` | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK | Relasi ke `users(id)` ON DELETE CASCADE |
| `nip` | VARCHAR(30) | NULL, UNIQUE | NIP / NIK guru (bisa kosong untuk honorer) |
| `nama_lengkap` | VARCHAR(150) | NOT NULL | Nama lengkap beserta gelar |
| `no_hp_guru` | VARCHAR(20) | NULL | Nomor telepon / WhatsApp guru |
| `gelar_depan` | VARCHAR(20) | NULL | Gelar depan (misal: `Dr.`, `Drs.`) | Opsional |
| `gelar_belakang` | VARCHAR(30) | NULL | Gelar belakang (misal: `S.Kom.`, `M.Pd.`) | Opsional |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 5. Tabel `siswa`
Data profil lengkap siswa peserta magang.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Profil Siswa |
| `user_id` | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK | Relasi ke `users(id)` ON DELETE CASCADE |
| `kelas_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `kelas(id)` ON DELETE RESTRICT |
| `nisn` | VARCHAR(20) | NOT NULL, UNIQUE | NISN resmi siswa |
| `nama_lengkap` | VARCHAR(150) | NOT NULL | Nama lengkap siswa sesuai ijazah |
| `jenis_kelamin` | ENUM('L', 'P') | NOT NULL | Jenis kelamin (`L` = Laki-laki, `P` = Perempuan) |
| `alamat` | TEXT | NULL | Alamat tempat tinggal siswa | Opsional |
| `nama_ortu` | VARCHAR(150) | NULL | Nama orang tua / wali | Opsional |
| `no_hp_ortu` | VARCHAR(20) | NULL | Nomor kontak darurat orang tua | Opsional |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 6. Tabel `dudi` (Dunia Usaha / Dunia Industri)
Data mitra industri tempat siswa melaksanakan PKL.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Mitra DUDI |
| `nama_perusahaan`| VARCHAR(150) | NOT NULL | Nama resmi perusahaan / instansi |
| `bidang_usaha` | VARCHAR(100) | NULL | Bidang industri (IT, Otomotif, Keuangan, dll.) |
| `alamat` | TEXT | NOT NULL | Alamat fisik lengkap kantor/proyek |
| `latitude` | DECIMAL(10, 8) | NOT NULL | Titik koordinat Latitude GPS |
| `longitude` | DECIMAL(11, 8) | NOT NULL | Titik koordinat Longitude GPS |
| `radius_meter` | SMALLINT UNSIGNED | DEFAULT 100 | Batas radius absensi (toleransi GPS, 50–100m) |
| `jam_masuk` | TIME | NOT NULL, DEFAULT '08:00:00' | Jam patokan mulai kerja |
| `jam_pulang` | TIME | NOT NULL, DEFAULT '17:00:00' | Jam kerja berakhir (pembuka kunci tombol pulang) |
| `toleransi_menit` | TINYINT UNSIGNED | DEFAULT 15 | Batas toleransi terlambat masuk (menit, default 15) |
| `hari_kerja` | TINYINT UNSIGNED | DEFAULT 5 | Skema hari kerja per minggu (5 atau 6 hari kerja) |
| `nama_pic` | VARCHAR(100) | NOT NULL | Nama kontak penanggung jawab (PIC) DUDI (Sumber default akun mentor) |
| `kontak_pic` | VARCHAR(20) | NOT NULL | Nomor WhatsApp PIC (Sumber default login akun mentor) |
| `is_active` | BOOLEAN | DEFAULT TRUE | Status keaktifan kemitraan DUDI |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Catatan Otomasi:* Saat data DUDI baru disimpan, sistem secara otomatis men-generate akun pengguna pertama di `pembimbing_dudi` menggunakan data `nama_pic` dan `kontak_pic` sebagai nilai awal (default).

#### 7. Tabel `pembimbing_dudi`
Data akun instruktur/mentor industri (Maksimal 2 akun per DUDI).
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Pembimbing DUDI |
| `user_id` | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK | Relasi ke `users(id)` ON DELETE CASCADE |
| `dudi_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `dudi(id)` ON DELETE CASCADE |
| `nama_lengkap` | VARCHAR(150) | NOT NULL | Nama mentor lapangan (Default: `dudi.nama_pic`) |
| `jabatan` | VARCHAR(100) | NULL | Jabatan mentor di perusahaan (Default: `'Pembimbing Lapangan'`) |
| `no_hp` | VARCHAR(20) | NOT NULL | Kontak WhatsApp mentor (Default: `dudi.kontak_pic`, mandiri per mentor) |
| `is_pic_utama` | BOOLEAN | DEFAULT TRUE | `TRUE` jika akun utama dari PIC DUDI, `FALSE` jika mentor pendamping ke-2 |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Aturan Fleksibilitas & Batasan:*
* `INDEX (dudi_id)`
* Maksimal 2 akun pembimbing untuk 1 `dudi_id`.
* Akun ke-1 dibuat otomatis dari PIC DUDI, sedangkan akun ke-2 dapat ditambahkan secara opsional dengan nama dan nomor kontak pribadi mentor yang bersangkutan.

---

### C. Modul Periode, Ploting Penempatan, & Pengarsipan

#### 8. Tabel `periode_pkl`
Menyimpan gelombang / tahun ajaran pelaksanaan magang.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Periode PKL |
| `nama_periode` | VARCHAR(100) | NOT NULL | Contoh: `2025/2026 Gelombang 1` |
| `tanggal_mulai` | DATE | NOT NULL | Tanggal resmi dimulainya PKL |
| `tanggal_selesai`| DATE | NOT NULL | Tanggal resmi berakhirnya PKL |
| `status` | ENUM | NOT NULL, DEFAULT 'draft' | Status siklus: `'draft'`, `'aktif'`, `'diarsipkan'` |
| `diarsipkan_pada`| TIMESTAMP | NULL | Waktu ketika periode ditutup & diarsipkan |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 9. Tabel `koordinator_jurusan`
Menghubungkan guru yang ditunjuk menjadi koordinator per jurusan pada periode tertentu.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Koordinator Jurusan |
| `periode_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `periode_pkl(id)` ON DELETE CASCADE |
| `jurusan_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `jurusan(id)` ON DELETE CASCADE |
| `guru_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `guru(id)` ON DELETE RESTRICT |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Konstrain Unik:* `UNIQUE (periode_id, jurusan_id)` (Satu jurusan hanya memiliki 1 koordinator pada periode yang sama).

#### 10. Tabel `ploting_pkl` (Jantung Penempatan PKL)
Menghubungkan Siswa, DUDI, Guru Pembimbing Sekolah, dan Pembimbing DUDI pada suatu periode.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Ploting Penempatan |
| `periode_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `periode_pkl(id)` ON DELETE CASCADE |
| `siswa_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `siswa(id)` ON DELETE CASCADE |
| `dudi_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `dudi(id)` ON DELETE RESTRICT |
| `guru_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `guru(id)` (Guru Pembimbing Sekolah) |
| `pembimbing_dudi_id`| BIGINT UNSIGNED | NULL, FK | Relasi ke `pembimbing_dudi(id)` (Mentor DUDI) |
| `status` | ENUM | DEFAULT 'aktif' | Status penempatan: `'aktif'`, `'selesai'`, `'dibatalkan'` |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Konstrain Unik:* `UNIQUE (periode_id, siswa_id)` (Satu siswa hanya boleh di-plot 1 kali dalam 1 periode).
*Indeks Khusus:* `INDEX (periode_id, dudi_id)`, `INDEX (guru_id, periode_id)`.

---

### D. Modul Transaksional Harian (Presensi, Jurnal, & Izin)

#### 11. Tabel `presensi`
Mencatat presensi masuk dan pulang harian siswa.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Presensi Harian |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `tanggal` | DATE | NOT NULL | Tanggal presensi (YYYY-MM-DD) |
| `jam_masuk` | TIME | NULL | Waktu presensi masuk |
| `jam_pulang` | TIME | NULL | Waktu presensi pulang |
| `lat_masuk` | DECIMAL(10, 8) | NULL | Titik Latitude saat absen masuk |
| `long_masuk` | DECIMAL(11, 8) | NULL | Titik Longitude saat absen masuk |
| `jarak_masuk_meter`| DECIMAL(8, 2) | NULL | Jarak fisik ke titik DUDI saat absen masuk |
| `lat_pulang` | DECIMAL(10, 8) | NULL | Titik Latitude saat absen pulang |
| `long_pulang` | DECIMAL(11, 8) | NULL | Titik Longitude saat absen pulang |
| `jarak_pulang_meter`| DECIMAL(8, 2) | NULL | Jarak fisik ke titik DUDI saat absen pulang |
| `status` | ENUM | NOT NULL | Status: `'H'`, `'TAM'`, `'TAP'`, `'I'`, `'S'`, `'A'`, `'L'`, `'MENUNGGU_APPROVAL'` |
| `catatan` | VARCHAR(255) | NULL | Keterangan insidental jika ada |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Konstrain Unik:* `UNIQUE (ploting_pkl_id, tanggal)` (Satu siswa hanya punya 1 baris presensi per hari).
*Indeks Khusus:* `INDEX (tanggal, status)`, `INDEX (ploting_pkl_id, status)`.

#### 12. Tabel `jurnal_harian`
Mencatat pekerjaan dan kompetensi yang dipraktikkan siswa setiap hari.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Jurnal Harian |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `tanggal` | DATE | NOT NULL | Tanggal kegiatan (Date picker) |
| `judul_kegiatan`| VARCHAR(200) | NOT NULL | Judul ringkas pekerjaan |
| `deskripsi` | TEXT | NOT NULL | Rincian pekerjaan teknis yang dikerjakan |
| `foto_kegiatan` | VARCHAR(255) | NOT NULL | Path file foto dokumentasi (kompresi $\le$ 200 KB) |
| `status` | ENUM | DEFAULT 'approved' | Status sistem: `'approved'` (otomatis langsung approved) |
| `waktu_kirim` | TIMESTAMP | NOT NULL | Waktu siswa mengirimkan jurnal |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Konstrain Unik:* `UNIQUE (ploting_pkl_id, tanggal)` (Satu siswa hanya mengisi 1 jurnal per hari).

#### 13. Tabel `perizinan`
Mencatat pengajuan izin atau sakit dengan alur *Dual-Approval*.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Pengajuan Izin |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `jenis_izin` | ENUM('I', 'S') | NOT NULL | `'I'` = Izin keperluan, `'S'` = Sakit |
| `tanggal_mulai` | DATE | NOT NULL | Tanggal awal izin (Date picker) |
| `tanggal_selesai`| DATE | NOT NULL | Tanggal akhir izin (Date picker) |
| `keterangan` | TEXT | NOT NULL | Alasan izin / diagnosa sakit |
| `berkas_bukti` | VARCHAR(255) | NOT NULL | Path foto/PDF surat dokter (kompresi $\le$ 200 KB) |
| `approval_dudi` | ENUM | DEFAULT 'pending' | Status approval DUDI: `'pending'`, `'disetujui'`, `'ditolak'` |
| `approval_sekolah`| ENUM | DEFAULT 'pending' | Status approval Guru: `'pending'`, `'disetujui'`, `'ditolak'` |
| `catatan_dudi` | VARCHAR(255) | NULL | Komentar atau alasan penolakan DUDI |
| `catatan_sekolah`| VARCHAR(255) | NULL | Komentar atau alasan penolakan Guru |
| `status_final` | ENUM | DEFAULT 'pending' | Hasil akhir: `'pending'`, `'disetujui'`, `'ditolak'` |
| `disetujui_pada`| TIMESTAMP | NULL | Waktu saat dual-approval terpenuhi |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Indeks Khusus:* `INDEX (ploting_pkl_id, status_final)`.

---

### E. Modul Kunjungan Guru (Monitoring Visit)

#### 14. Tabel `kunjungan_dudi`
Mencatat target minimal 3 kali visit guru pembimbing ke DUDI.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Laporan Kunjungan |
| `periode_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `periode_pkl(id)` ON DELETE CASCADE |
| `guru_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `guru(id)` yang melakukan visit |
| `dudi_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `dudi(id)` yang dikunjungi |
| `tanggal_visit` | DATE | NOT NULL | Tanggal pelaksanaan kunjungan (Date picker) |
| `tahap_visit` | ENUM | NOT NULL | `'tahap_1_pengantaran'`, `'tahap_2_monitoring'`, `'tahap_3_penjemputan'`, `'insidental'` |
| `catatan_evaluasi`| TEXT | NOT NULL | Catatan perkembangan & hasil evaluasi siswa |
| `kendala` | TEXT | NULL | Catatan kendala/masalah jika ditemukan |
| `foto_visit` | VARCHAR(255) | NOT NULL | Foto bukti kunjungan bersama siswa/mentor ($\le$ 200 KB) |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Indeks Khusus:* `INDEX (periode_id, guru_id, dudi_id)`.

---

### F. Modul Penilaian Murni DUDI & Sertifikat Digital

#### 15. Tabel `aspek_nilai`
Menyimpan indikator penilaian PKL yang seragam untuk semua jurusan.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Aspek Nilai |
| `nama_aspek` | VARCHAR(150) | NOT NULL | Contoh: `Kedisiplinan & Tanggung Jawab`, `Kompetensi Keahlian Teknis` |
| `kategori` | ENUM | NOT NULL | `'non_teknis'` (Soft Skill) atau `'teknis'` (Hard Skill) |
| `urutan` | TINYINT UNSIGNED | DEFAULT 1 | Urutan tampil pada form penilaian & transkrip |
| `is_active` | BOOLEAN | DEFAULT TRUE | Status keaktifan indikator penilaian |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 16. Tabel `nilai_pkl`
Mencatat rincian nilai angka per aspek untuk setiap siswa.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Rincian Nilai |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `aspek_nilai_id` | BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `aspek_nilai(id)` ON DELETE RESTRICT |
| `nilai_angka` | DECIMAL(5, 2) | NOT NULL | Nilai angka (rentang: 0.00 – 100.00) |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Konstrain Unik:* `UNIQUE (ploting_pkl_id, aspek_nilai_id)`.

#### 17. Tabel `rekap_nilai_akhir`
Menyimpan nilai agregat akhir murni dari DUDI (atau hasil override Koordinator).
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Rekap Nilai |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `nilai_rata_rata`| DECIMAL(5, 2) | NOT NULL | Rata-rata akhir nilai PKL |
| `predikat` | VARCHAR(5) | NOT NULL | Nilai huruf / predikat (`Sangat Baik (A)`, `Baik (B)`, dll.) |
| `catatan_dudi` | TEXT | NULL | Kesan & pesan / catatan pembimbing DUDI |
| `dinilai_oleh_id`| BIGINT UNSIGNED | NOT NULL, FK | Relasi ke `users(id)` (Mentor DUDI atau Koordinator) |
| `is_override` | BOOLEAN | DEFAULT FALSE | `TRUE` jika diisi oleh Koordinator akibat DUDI terlambat |
| `waktu_penilaian`| TIMESTAMP | NOT NULL | Waktu finalisasi nilai dilakukan |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

#### 18. Tabel `sertifikat_pkl`
Menyimpan sertifikat digital resmi lengkap dengan kode hash QR Code.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Sertifikat PKL |
| `ploting_pkl_id` | BIGINT UNSIGNED | NOT NULL, UNIQUE, FK | Relasi ke `ploting_pkl(id)` ON DELETE CASCADE |
| `nomor_sertifikat`| VARCHAR(100) | NOT NULL, UNIQUE | Nomor resmi sekolah (e.g. `421.5/PKL-TKJ/2026/089`) |
| `kode_qr_hash` | VARCHAR(64) | NOT NULL, UNIQUE | Hash acak unik (e.g. SHA-256) untuk scan QR verifikasi publik |
| `file_pdf_path` | VARCHAR(255) | NULL | Lokasi simpan file PDF sertifikat yang sudah digenerate |
| `tanggal_terbit` | DATE | NOT NULL | Tanggal terbit sertifikat |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Indeks Khusus:* `INDEX (kode_qr_hash)`.

---

### G. Modul Kalender & Hari Libur

#### 19. Tabel `hari_libur`
Menyimpan gabungan data kalender libur nasional (API) dan hari libur sekolah manual.
| Field | Tipe Data | Atribut | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | BIGINT UNSIGNED | PK, Auto Increment | ID Hari Libur |
| `tanggal` | DATE | NOT NULL | Tanggal merah / libur (YYYY-MM-DD) |
| `keterangan` | VARCHAR(150) | NOT NULL | Nama hari libur (e.g. `Tahun Baru Imlek`, `Libur Ujian Sekolah`) |
| `tipe` | ENUM | NOT NULL | `'nasional_api'`, `'sekolah_manual'`, `'dudi_khusus'` |
| `dudi_id` | BIGINT UNSIGNED | NULL, FK | Relasi ke `dudi(id)` (hanya diisi jika tipe = `'dudi_khusus'`) |
| `created_at` | TIMESTAMP | NULL | Waktu dibuat |
| `updated_at` | TIMESTAMP | NULL | Waktu diperbarui |

*Indeks Khusus:* `INDEX (tanggal)`.

---

## 3. Strategi Indexing & Optimasi Query

Untuk menjamin performa aplikasi tetap cepat (< 50ms) dan ringan saat melayani ratusan siswa setiap hari:

1. **Composite Index Pencarian Presensi Real-Time**:
   - `INDEX idx_presensi_plot_tgl (ploting_pkl_id, tanggal)`: Mempercepat pengecekan apakah siswa sudah absen hari ini saat menekan tombol presensi.
   - `INDEX idx_presensi_tgl_status (tanggal, status)`: Mempercepat eksekusi background cron job pukul 23:59 WIB dalam mengubah siswa tanpa absen menjadi `A` dan `TAP`.
2. **Composite Index Monitoring Dashboard Guru & Koordinator**:
   - `INDEX idx_ploting_periode_dudi (periode_id, dudi_id)`: Mempercepat tampilan daftar siswa bimbingan per DUDI pada periode aktif.
   - `INDEX idx_kunjungan_guru_periode (periode_id, guru_id)`: Menghitung progres pemenuhan target 3x visit guru secara instan.
3. **Partitioning / Query Scoping Periode Aktif**:
   - Seluruh query dashboard harian selalu menyertakan `WHERE periode_pkl.status = 'aktif'`, sehingga data siswa pada periode yang diarsipkan (`diarsipkan`) otomatis diabaikan dari pembacaan memori aktif.
4. **Mekanisme Otomasi Akun Pembimbing DUDI (Default & Fleksibel)**:
   - **Saat Input DUDI Baru**: Admin cukup mengisi form DUDI (nama perusahaan, alamat, nama PIC, dan kontak PIC). Sistem secara otomatis:
     1. Menambahkan baris ke tabel `users` (Name: `nama_pic`, Username: `kontak_pic`, Role: `pembimbing_dudi`, Password default terenkripsi).
     2. Menambahkan baris ke tabel `pembimbing_dudi` (`is_pic_utama = TRUE`, `nama_lengkap = nama_pic`, `no_hp = kontak_pic`).
   - **Fleksibilitas Tanpa Konflik Data**:
     - Jika DUDI memiliki mentor lapangan berbeda atau ingin menambah akun mentor ke-2 (maksimal 2 akun per DUDI), Admin/Koordinator dapat mengedit atau menambahkan akun mentor tersebut dengan nama dan no_hp mandiri.
     - Nomor kontak PIC utama DUDI di tabel `dudi` tidak akan terganggu atau tertimpa oleh data kontak mentor lapangan.

---

## 4. Pemetaan Relasi Model Eloquent Laravel

```
User (1)           <--> (1) Guru / Siswa / PembimbingDudi
Jurusan (1)        <--> (M) Kelas
Kelas (1)          <--> (M) Siswa
Dudi (1)           <--> (M) PembimbingDudi (Maksimal 2 akun)
PeriodePkl (1)     <--> (M) PlotingPkl
PeriodePkl (1)     <--> (M) KoordinatorJurusan
Guru (1)           <--> (M) PlotingPkl (sebagai guru pembimbing)
Guru (1)           <--> (M) KunjunganDudi (catatan visit)
Siswa (1)          <--> (M) PlotingPkl
PlotingPkl (1)     <--> (M) Presensi
PlotingPkl (1)     <--> (M) JurnalHarian
PlotingPkl (1)     <--> (M) Perizinan
PlotingPkl (1)     <--> (M) NilaiPkl
PlotingPkl (1)     <--> (1) RekapNilaiAkhir
PlotingPkl (1)     <--> (1) SertifikatPkl
```
