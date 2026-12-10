<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Auth\SetupPasswordController;
use App\Http\Controllers\Dudi\DudiMonitoringController;
use App\Http\Controllers\Guru\GuruDashboardController;
use App\Http\Controllers\Koordinator\KoordinatorDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\Siswa\SiswaDashboardController;
use App\Http\Middleware\EnsurePasswordChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user()) {
        return redirect()->route($request->user()->dashboardRoute());
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function (Request $request) {
    return redirect()->route($request->user()->dashboardRoute());
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/buat-password', [SetupPasswordController::class, 'show'])->name('password.setup');
    Route::post('/buat-password', [SetupPasswordController::class, 'store'])->name('password.store');
});

Route::middleware(['auth', 'role:siswa', EnsurePasswordChanged::class])->prefix('siswa')->name('siswa.')->group(function () {
    Route::get('/dashboard', [SiswaDashboardController::class, 'index'])->name('dashboard');
    Route::post('/presensi/masuk', [SiswaDashboardController::class, 'checkIn'])->name('presensi.masuk');
    Route::post('/presensi/pulang', [SiswaDashboardController::class, 'checkOut'])->name('presensi.pulang');
    Route::post('/jurnal', [SiswaDashboardController::class, 'storeJurnal'])->name('jurnal.store');
    Route::post('/izin', [SiswaDashboardController::class, 'storeIzin'])->name('izin.store');
});

Route::middleware(['auth', 'role:dudi', EnsurePasswordChanged::class])->prefix('dudi')->name('dudi.')->group(function () {
    Route::get('/monitoring', [DudiMonitoringController::class, 'index'])->name('monitoring');
    Route::post('/izin/{perizinan}/decide', [DudiMonitoringController::class, 'decideIzin'])->name('izin.decide');
    Route::post('/nilai/{ploting}', [DudiMonitoringController::class, 'storeNilai'])->name('nilai.store');
});

Route::middleware(['auth', 'role:guru', EnsurePasswordChanged::class])->prefix('guru')->name('guru.')->group(function () {
    Route::get('/dashboard', [GuruDashboardController::class, 'index'])->name('dashboard');
    Route::post('/izin/{perizinan}/decide', [GuruDashboardController::class, 'decideIzin'])->name('izin.decide');
    Route::post('/visit', [GuruDashboardController::class, 'storeVisit'])->name('visit.store');
});

Route::middleware(['auth', 'role:koordinator', 'koordinator.scope', EnsurePasswordChanged::class])->prefix('koordinator')->name('koordinator.')->group(function () {
    Route::get('/dashboard', [KoordinatorDashboardController::class, 'index'])->name('dashboard');
    Route::post('/ploting', [KoordinatorDashboardController::class, 'storePloting'])->name('ploting.store');
    Route::post('/ploting/dudi/{dudi}/sync', [KoordinatorDashboardController::class, 'syncDudiPloting'])->name('ploting.sync-dudi');
    Route::post('/izin/{perizinan}/decide', [KoordinatorDashboardController::class, 'decideIzin'])->name('izin.decide');
    Route::post('/visit', [KoordinatorDashboardController::class, 'storeVisit'])->name('visit.store');
    Route::post('/nilai/{ploting}/override', [KoordinatorDashboardController::class, 'overrideNilai'])->name('nilai.override');
    Route::post('/sertifikat/{ploting}/issue', [KoordinatorDashboardController::class, 'issueSertifikat'])->name('sertifikat.issue');
    Route::get('/export/presensi', [ReportController::class, 'exportPresensi'])->name('export.presensi');
    Route::get('/export/presensi/pdf', [ReportController::class, 'exportPresensiPdf'])->name('export.presensi.pdf');
    Route::get('/export/nilai', [ReportController::class, 'exportNilai'])->name('export.nilai');
    Route::get('/export/ploting/excel', [ReportController::class, 'exportPlotingExcel'])->name('export.ploting.excel');
    Route::get('/export/ploting/pdf', [ReportController::class, 'exportPlotingPdf'])->name('export.ploting.pdf');
    Route::get('/sertifikat/batch-zip', [ReportController::class, 'downloadBatchZip'])->name('sertifikat.batch-zip');
});

Route::get('/verifikasi-sertifikat/{hash}', [ReportController::class, 'verifyPublic'])->name('sertifikat.verify');
Route::get('/sertifikat/{ploting}/pdf', [ReportController::class, 'downloadSertifikat'])->middleware('auth')->name('sertifikat.pdf');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/overview', [AdminDashboardController::class, 'index'])->name('overview');
    Route::post('/periode', [AdminDashboardController::class, 'storePeriode'])->name('periode.store');
    Route::put('/periode/{periode}', [AdminDashboardController::class, 'updatePeriode'])->name('periode.update');
    Route::delete('/periode/{periode}', [AdminDashboardController::class, 'destroyPeriode'])->name('periode.destroy');
    Route::post('/periode/{periode}/activate', [AdminDashboardController::class, 'activatePeriode'])->name('periode.activate');
    Route::post('/periode/{periode}/archive', [AdminDashboardController::class, 'archivePeriode'])->name('periode.archive');

    Route::post('/dudi', [AdminDashboardController::class, 'storeDudi'])->name('dudi.store');
    Route::put('/dudi/{dudi}', [AdminDashboardController::class, 'updateDudi'])->name('dudi.update');
    Route::delete('/dudi/{dudi}', [AdminDashboardController::class, 'destroyDudi'])->name('dudi.destroy');
    Route::post('/dudi/bulk-delete', [AdminDashboardController::class, 'bulkDestroyDudi'])->name('dudi.bulk-destroy');
    Route::get('/dudi/template', [AdminDashboardController::class, 'downloadDudiTemplate'])->name('dudi.template');
    Route::post('/dudi/preview', [AdminDashboardController::class, 'previewDudiImport'])->name('dudi.preview');
    Route::post('/dudi/import', [AdminDashboardController::class, 'importDudi'])->name('dudi.import');
    Route::post('/dudi/{dudi}/mentor', [AdminDashboardController::class, 'addMentor'])->name('dudi.mentor');
    Route::put('/mentor/{pembimbingDudi}', [AdminDashboardController::class, 'updateMentor'])->name('mentor.update');
    Route::delete('/mentor/{pembimbingDudi}', [AdminDashboardController::class, 'destroyMentor'])->name('mentor.destroy');
    Route::post('/mentor/{pembimbingDudi}/reset-password', [AdminDashboardController::class, 'resetMentorPassword'])->name('mentor.reset-password');

    Route::post('/jurusan', [AdminDashboardController::class, 'storeJurusan'])->name('jurusan.store');
    Route::put('/jurusan/{jurusan}', [AdminDashboardController::class, 'updateJurusan'])->name('jurusan.update');
    Route::delete('/jurusan/{jurusan}', [AdminDashboardController::class, 'destroyJurusan'])->name('jurusan.destroy');

    Route::post('/kelas', [AdminDashboardController::class, 'storeKelas'])->name('kelas.store');
    Route::put('/kelas/{kelas}', [AdminDashboardController::class, 'updateKelas'])->name('kelas.update');
    Route::delete('/kelas/{kelas}', [AdminDashboardController::class, 'destroyKelas'])->name('kelas.destroy');

    Route::post('/siswa', [AdminDashboardController::class, 'storeSiswa'])->name('siswa.store');
    Route::put('/siswa/{siswa}', [AdminDashboardController::class, 'updateSiswa'])->name('siswa.update');
    Route::delete('/siswa/{siswa}', [AdminDashboardController::class, 'destroySiswa'])->name('siswa.destroy');
    Route::post('/siswa/bulk-delete', [AdminDashboardController::class, 'bulkDestroySiswa'])->name('siswa.bulk-destroy');
    Route::post('/siswa/{siswa}/reset-password', [AdminDashboardController::class, 'resetSiswaPassword'])->name('siswa.reset-password');
    Route::get('/siswa/template', [AdminDashboardController::class, 'downloadSiswaTemplate'])->name('siswa.template');
    Route::post('/siswa/preview', [AdminDashboardController::class, 'previewSiswaImport'])->name('siswa.preview');
    Route::post('/siswa/import', [AdminDashboardController::class, 'importSiswa'])->name('siswa.import');

    Route::post('/guru', [AdminDashboardController::class, 'storeGuru'])->name('guru.store');
    Route::put('/guru/{guru}', [AdminDashboardController::class, 'updateGuru'])->name('guru.update');
    Route::delete('/guru/{guru}', [AdminDashboardController::class, 'destroyGuru'])->name('guru.destroy');
    Route::post('/guru/bulk-delete', [AdminDashboardController::class, 'bulkDestroyGuru'])->name('guru.bulk-destroy');
    Route::post('/guru/{guru}/reset-password', [AdminDashboardController::class, 'resetGuruPassword'])->name('guru.reset-password');
    Route::get('/guru/template', [AdminDashboardController::class, 'downloadGuruTemplate'])->name('guru.template');
    Route::post('/guru/preview', [AdminDashboardController::class, 'previewGuruImport'])->name('guru.preview');
    Route::post('/guru/import', [AdminDashboardController::class, 'importGuru'])->name('guru.import');

    Route::post('/koordinator', [AdminDashboardController::class, 'assignKoordinator'])->name('koordinator.assign');
    Route::post('/libur', [AdminDashboardController::class, 'storeLibur'])->name('libur.store');
    Route::post('/libur/sync', [AdminDashboardController::class, 'syncLibur'])->name('libur.sync');
    Route::delete('/libur/{hariLibur}', [AdminDashboardController::class, 'destroyLibur'])->name('libur.destroy');
    Route::get('/backup/download', [AdminDashboardController::class, 'downloadBackup'])->name('backup.download');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
