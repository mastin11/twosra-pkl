# Catatan Bug & Perbaikan — Jurnal PKL SMKN 2 Sragen

Dokumen ini mencatat seluruh bug/error yang ditemukan selama pengujian awal maupun eksekusi `php artisan test`, beserta solusi dan arah perbaikannya. **Belum dieksekusi** — menunggu persetujuan sebelum perbaikan dilakukan.

---

## BUG-001: Halaman Melompat Kembali ke Overview / Dashboard Utama Setelah Simpan, Hapus, atau Refresh (`F5`)

- **Status**: `Fixed` (Sinkronisasi query URL via `useUrlParam.ts` di `Admin/Overview`, `Koordinator/Dashboard`, `Guru/Dashboard`, `Dudi/Monitoring`, dan `Siswa/Dashboard`)
- **Dampak Role**: Admin, Koordinator Jurusan, Guru Pembimbing, Pembimbing DUDI

### Gejala
1. Setelah input data, edit data, atau hapus data di sub-menu mana pun, halaman melompat kembali ke `Overview` / `Dashboard Utama`.
2. Saat menekan refresh browser (`F5`), posisi menu kembali ke `Overview` / `Dashboard Utama`.

### Penyebab
1. State menu aktif hanya disimpan di `ref()` lokal Vue (`activePage` di `resources/js/Pages/Admin/Overview.vue`, `activeMenu` di `Koordinator/Dashboard.vue` & `Guru/Dashboard.vue`, `activeTab` di `Dudi/Monitoring.vue`) tanpa disinkronkan ke query URL.
2. Request `POST` / `PUT` / `DELETE` Inertia belum memakai `preserveState: true`, sehingga redirect `back()` dari Laravel me-reset state komponen Vue ke nilai awal.

### Arah Perbaikan
1. Sinkronkan `activePage` / `activeMenu` / `masterTab` ke Query URL (`?menu=...&tab=...`) via `window.history.replaceState` dan inisialisasi `ref` dari `URLSearchParams`.
2. Tambahkan `preserveState: true` pada request `POST`/`PUT`/`DELETE` (tetap tutup modal dan reset form di `onSuccess`).

---

## BUG-002: Test `OperationalFlowTest::test_siswa_checkin_validates_geofencing_radius` Gagal Jika Dijalankan Malam Hari (`>= jam_pulang`)

- **Status**: `Deferred` (Menunggu uji coba pagi hari sesuai arahan)
- **Sumber Temuan**: `php artisan test tests/Feature/OperationalFlowTest.php` (1 failed dari 12 domain tests)

### Gejala
Test `test_siswa_checkin_validates_geofencing_radius` (baris 54) gagal saat dijalankan pukul 21:24 WIB dengan pesan:
`Waktu presensi masuk telah berakhir. Silakan lakukan Presensi Pulang (tercatat sebagai TAM).`

### Penyebab
Setelah aturan jendela waktu presensi masuk (`jam_masuk - 1 jam` s/d `< jam_pulang`) diterapkan di `SiswaDashboardController::checkIn()`, unit test masih menggunakan jam real-time (`now()`) tanpa membekukan waktu ke jam kerja, sehingga test otomatis gagal bila dijalankan di luar jam kerja DUDI.

### Arah Perbaikan
1. Gunakan `$this->travelTo(now()->setTime(8, 0))` pada test check-in di `tests/Feature/OperationalFlowTest.php`.
2. Tambahkan skenario test khusus untuk aturan presensi baru:
   - Absen `< jam_masuk - 1 jam` ditolak.
   - Absen lewat `toleransi_menit` dan `< jam_pulang` tercatat status `T` (Terlambat).
   - Absen pulang `>= jam_pulang` tanpa `jam_masuk` berhasil dan tercatat status `TAM`.

---

## BUG-003: Tanggal Default di Frontend Memakai UTC (`toISOString()`), Salah Tanggal Saat Pukul 00:00–06:59 WIB

- **Status**: `Fixed` (Diubah ke `toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' })`)
- **Lokasi**:
  - `resources/js/Pages/Siswa/Dashboard.vue` (baris 95–96: `todayIso`, `yesterdayIso`)
  - `resources/js/Pages/Guru/Dashboard.vue` (baris 98: `tanggal_visit`)
  - `resources/js/Pages/Koordinator/Dashboard.vue` (baris 326: `tanggal_visit`)

### Gejala
`new Date().toISOString().slice(0, 10)` mengonversi waktu ke UTC sebelum mengambil tanggal `YYYY-MM-DD`. Akibatnya, antara pukul **00:00 hingga 06:59 WIB**, tanggal default yang muncul pada form Jurnal Harian Siswa dan Laporan Visit Guru/Koordinator masih **tanggal kemarin**.

### Arah Perbaikan
Ganti `toISOString().slice(0, 10)` dengan pemformatan zona waktu `Asia/Jakarta`, misalnya helper:
`new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' })`.

---

## BUG-004: 19 Test Bawaan Laravel Breeze Error Karena `UserFactory` Tidak Mengisi `username` & `ExampleTest` / `RegistrationTest` Belum Disesuaikan

- **Status**: `Fixed` (`UserFactory` diisi `username`, `/register` publik dinonaktifkan, wajib ganti password siswa login pertama via `must_change_password` & tombol Reset Password Admin ke NISN)
- **Sumber Temuan**: `php artisan test` (19 errors, 2 failures bawaan Breeze dari total 37 tests)

### Gejala
1. 19 test di `AuthenticationTest`, `EmailVerificationTest`, `PasswordConfirmationTest`, `PasswordResetTest`, `PasswordUpdateTest`, dan `ProfileTest` error dengan pesan:
   `SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL constraint failed: users.username`
2. `Tests\Feature\ExampleTest::test_the_application_returns_a_successful_response` gagal (mendapat `302` redirect ke `/login`, bukan `200`).
3. `Tests\Feature\Auth\RegistrationTest::test_new_users_can_register` gagal (`The user is not authenticated`).

### Penyebab
1. Skema tabel `users` mewajibkan kolom `username` (`NOT NULL`), sedangkan `database/factories/UserFactory.php` hanya mendefinisikan `name` dan `email`.
2. Route `/` langsung me-redirect pengguna ke `/login`, sedangkan `ExampleTest` bawaan Laravel mengecek status `200`.

### Arah Perbaikan
1. Tambahkan `'username' => fake()->unique()->userName()` di `database/factories/UserFactory.php`.
2. Sesuaikan `ExampleTest.php` agar mengecek `assertRedirect('/login')` (atau status `302`).
3. Sesuaikan/hapus `RegistrationTest.php` apabila registrasi publik memang tidak digunakan pada sistem PKL sekolah (akun dibuat oleh Admin).

---

## BUG-005: Loading Lama Saat Presensi Siswa Karena Broadcast Reverb Sinkron (`ShouldBroadcastNow`)

- **Status**: `Closed (Dev Note)` (Server Reverb `php artisan reverb:start` dijalankan manual selama tahap development)
- **Lokasi**:
  - `app/Events/PresensiRecorded.php` (baris 11)
  - `app/Http/Controllers/Siswa/SiswaDashboardController.php` (`checkIn`, `checkOut`)
  - `.env` (`BROADCAST_CONNECTION=reverb`)

### Gejala
Saat siswa menekan tombol presensi masuk/pulang dan server Reverb (`php artisan reverb:start`) sedang tidak berjalan, browser menunggu beberapa detik sebelum respons selesai.

### Arah Perbaikan
1. Ubah `ShouldBroadcastNow` pada event broadcast menjadi `ShouldBroadcast` agar pengiriman event diproses di background via queue (`QUEUE_CONNECTION=database`), atau
2. Pastikan `php artisan reverb:start` & `php artisan queue:work` berjalan di production, serta gunakan `BROADCAST_CONNECTION=log` bila berjalan di mode lokal tanpa Reverb.
