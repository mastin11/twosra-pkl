<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DudiTemplateExport;
use App\Exports\GuruTemplateExport;
use App\Exports\SiswaTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\Dudi;
use App\Services\ExcelImportService;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Jurusan;
use App\Models\JurnalHarian;
use App\Models\Kelas;
use App\Models\KoordinatorJurusan;
use App\Models\PembimbingDudi;
use App\Models\PeriodePkl;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use App\Models\SertifikatPkl;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function index(): Response
    {
        $periodeAktif = PeriodePkl::aktif()->first();

        $today = now()->toDateString();

        $jurusanList = Jurusan::with(['kelas' => fn ($q) => $q->withCount('siswa')->orderBy('nama_kelas')])
            ->orderBy('kode_jurusan')
            ->get()
            ->map(function ($j) use ($periodeAktif, $today) {
                $totalSiswa = $j->kelas->sum('siswa_count');
                $plotingIds = $periodeAktif
                    ? PlotingPkl::where('periode_id', $periodeAktif->id)
                        ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $j->id))
                        ->pluck('id')
                    : collect();
                $terploting = $plotingIds->count();
                $hadirCount = $terploting > 0
                    ? Presensi::whereIn('ploting_pkl_id', $plotingIds)
                        ->whereDate('tanggal', $today)
                        ->whereIn('status', ['H', 'T', 'TAM', 'TAP'])
                        ->distinct('ploting_pkl_id')
                        ->count('ploting_pkl_id')
                    : 0;
                $jurnalCount = $terploting > 0
                    ? JurnalHarian::whereIn('ploting_pkl_id', $plotingIds)
                        ->whereDate('tanggal', $today)
                        ->distinct('ploting_pkl_id')
                        ->count('ploting_pkl_id')
                    : 0;
                $koor = $periodeAktif
                    ? KoordinatorJurusan::with('guru.user')->where('periode_id', $periodeAktif->id)->where('jurusan_id', $j->id)->first()
                    : null;

                return [
                    'id' => $j->id,
                    'kode_jurusan' => $j->kode_jurusan,
                    'nama_jurusan' => $j->nama_jurusan,
                    'deskripsi' => $j->deskripsi,
                    'kelas' => $j->kelas,
                    'total_siswa' => $totalSiswa,
                    'terploting' => $terploting,
                    'kehadiran_pct' => $terploting > 0 ? (int) round(($hadirCount / $terploting) * 100) : 0,
                    'jurnal_pct' => $terploting > 0 ? (int) round(($jurnalCount / $terploting) * 100) : 0,
                    'koordinator_nama' => $koor?->guru?->user?->name ?? $koor?->guru?->nama_lengkap ?? 'Belum Ditetapkan',
                ];
            });

        $siswaTotal = Siswa::count();
        $siswaAktif = Siswa::whereHas('user', fn ($q) => $q->where('is_active', true))->count();
        $dudiTotal = Dudi::count();
        $dudiGps = Dudi::whereNotNull('latitude')->whereNotNull('longitude')->count();
        $mentorTotal = PembimbingDudi::count();
        $totalChecks = $siswaTotal + $dudiTotal;
        $validChecks = $siswaAktif + $dudiGps;
        $overallPct = $totalChecks > 0 ? (int) round(($validChecks / $totalChecks) * 100) : 100;

        $recentLogs = collect();
        Presensi::with('plotingPkl.siswa')->latest('updated_at')->limit(3)->get()->each(function ($p) use ($recentLogs) {
            $recentLogs->push([
                'waktu' => $p->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'ts' => $p->updated_at?->timestamp ?? 0,
                'aktor' => 'Presensi GPS',
                'keterangan' => ($p->plotingPkl?->siswa?->nama_lengkap ?? 'Siswa')." tercatat {$p->status}",
            ]);
        });
        JurnalHarian::with('plotingPkl.siswa')->latest('waktu_kirim')->limit(2)->get()->each(function ($j) use ($recentLogs) {
            $recentLogs->push([
                'waktu' => $j->waktu_kirim?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'ts' => $j->waktu_kirim?->timestamp ?? 0,
                'aktor' => 'Jurnal Harian',
                'keterangan' => ($j->plotingPkl?->siswa?->nama_lengkap ?? 'Siswa').": {$j->judul_kegiatan}",
            ]);
        });
        Dudi::latest('created_at')->limit(2)->get()->each(function ($d) use ($recentLogs) {
            $recentLogs->push([
                'waktu' => $d->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'ts' => $d->created_at?->timestamp ?? 0,
                'aktor' => 'Admin',
                'keterangan' => "Mitra DUDI terdaftar: {$d->nama_perusahaan}",
            ]);
        });

        return Inertia::render('Admin/Overview', [
            'periodeAktif' => $periodeAktif,
            'periodeList' => PeriodePkl::withCount('plotingPkl')->orderByDesc('id')->get(),
            'dudiList' => Dudi::with(['pembimbingDudi', 'jurusan'])->orderBy('nama_perusahaan')->get(),
            'jurusanList' => $jurusanList,
            'kelasList' => Kelas::with('jurusan')->withCount('siswa')->orderBy('nama_kelas')->get(),
            'siswaList' => Siswa::with(['kelas.jurusan', 'user'])->orderBy('nisn')->get(),
            'guruList' => Guru::with('user')->orderBy('nama_lengkap')->get(),
            'koordinatorList' => $periodeAktif
                ? KoordinatorJurusan::with(['jurusan', 'guru.user'])->where('periode_id', $periodeAktif->id)->get()
                : collect(),
            'hariLibur' => HariLibur::orderBy('tanggal')->get(),
            'stats' => [
                'siswa' => $siswaTotal,
                'guru' => Guru::count(),
                'dudi' => Dudi::where('is_active', true)->count(),
                'mentor' => $mentorTotal,
                'koordinator' => $periodeAktif ? KoordinatorJurusan::where('periode_id', $periodeAktif->id)->count() : 0,
                'ploting' => $periodeAktif ? PlotingPkl::where('periode_id', $periodeAktif->id)->count() : 0,
            ],
            'validationStats' => [
                'siswa_total' => $siswaTotal,
                'siswa_aktif' => $siswaAktif,
                'mentor_total' => $mentorTotal,
                'dudi_total' => $dudiTotal,
                'dudi_gps' => $dudiGps,
                'overall_pct' => $overallPct,
            ],
            'recentLogs' => $recentLogs->sortByDesc('ts')->take(5)->values(),
        ]);
    }

    // --- PERIODE PKL ---
    public function storePeriode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_periode' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ]);

        PeriodePkl::create([...$data, 'status' => 'draft']);

        return back()->with('success', 'Periode PKL baru berhasil ditambahkan.');
    }

    public function updatePeriode(Request $request, PeriodePkl $periode): RedirectResponse
    {
        $data = $request->validate([
            'nama_periode' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
        ]);

        $periode->update($data);

        return back()->with('success', "Periode {$periode->nama_periode} berhasil diperbarui.");
    }

    public function destroyPeriode(PeriodePkl $periode): RedirectResponse
    {
        if ($periode->status === 'aktif') {
            return back()->withErrors(['periode' => 'Periode aktif tidak dapat dihapus. Arsipkan terlebih dahulu.']);
        }
        $periode->delete();

        return back()->with('success', 'Periode PKL berhasil dihapus.');
    }

    public function activatePeriode(PeriodePkl $periode): RedirectResponse
    {
        DB::transaction(function () use ($periode) {
            PeriodePkl::where('status', 'aktif')->update(['status' => 'draft']);
            $periode->update(['status' => 'aktif']);
        });

        return back()->with('success', "Periode {$periode->nama_periode} diaktifkan.");
    }

    public function archivePeriode(PeriodePkl $periode): RedirectResponse
    {
        DB::transaction(function () use ($periode) {
            $periode->update(['status' => 'diarsipkan', 'diarsipkan_pada' => now()]);
            PlotingPkl::where('periode_id', $periode->id)->where('status', 'aktif')->update(['status' => 'selesai']);
        });

        return back()->with('success', "Periode {$periode->nama_periode} berhasil diarsipkan.");
    }

    // --- MASTER DUDI ---
    public function storeDudi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'bidang_usaha' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'min:20', 'max:1000'],
            'jam_masuk' => ['required', 'string'],
            'jam_pulang' => ['required', 'string'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:120'],
            'hari_kerja' => ['required', 'integer', 'in:5,6'],
            'nama_pic' => ['required', 'string', 'max:100'],
            'kontak_pic' => ['required', 'string', 'max:20', 'unique:users,username'],
            'jurusan_ids' => ['nullable', 'array'],
            'jurusan_ids.*' => ['integer', 'exists:jurusan,id'],
        ]);

        DB::transaction(function () use ($data) {
            $dudi = Dudi::create(collect($data)->except('jurusan_ids')->all());
            $dudi->jurusan()->sync($data['jurusan_ids'] ?? []);

            $user = User::create([
                'name' => $data['nama_pic'],
                'username' => $data['kontak_pic'],
                'password' => Hash::make('dudi1234'),
                'no_hp' => $data['kontak_pic'],
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole('dudi');

            PembimbingDudi::create([
                'user_id' => $user->id,
                'dudi_id' => $dudi->id,
                'nama_lengkap' => $data['nama_pic'],
                'jabatan' => 'Pimpinan (PIC Utama)',
                'no_hp' => $data['kontak_pic'],
                'is_pic_utama' => true,
            ]);
        });

        return back()->with('success', 'DUDI & akun PIC Pembimbing berhasil dibuat.');
    }

    public function updateDudi(Request $request, Dudi $dudi): RedirectResponse
    {
        $data = $request->validate([
            'nama_perusahaan' => ['required', 'string', 'max:150'],
            'bidang_usaha' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meter' => ['required', 'integer', 'min:20', 'max:1000'],
            'jam_masuk' => ['required', 'string'],
            'jam_pulang' => ['required', 'string'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:120'],
            'hari_kerja' => ['required', 'integer', 'in:5,6'],
            'nama_pic' => ['required', 'string', 'max:100'],
            'kontak_pic' => ['required', 'string', 'max:20'],
            'jurusan_ids' => ['nullable', 'array'],
            'jurusan_ids.*' => ['integer', 'exists:jurusan,id'],
        ]);

        $dudi->update(collect($data)->except('jurusan_ids')->all());
        $dudi->jurusan()->sync($data['jurusan_ids'] ?? []);

        return back()->with('success', "Data DUDI {$dudi->nama_perusahaan} berhasil diperbarui.");
    }

    public function destroyDudi(Dudi $dudi): RedirectResponse
    {
        if ($dudi->plotingPkl()->exists()) {
            return back()->withErrors(['dudi' => 'DUDI masih memiliki riwayat ploting siswa dan tidak dapat dihapus.']);
        }

        DB::transaction(function () use ($dudi) {
            foreach ($dudi->pembimbingDudi as $mentor) {
                $mentor->user?->delete();
            }
            $dudi->delete();
        });

        return back()->with('success', 'Data DUDI berhasil dihapus.');
    }

    public function bulkDestroyDudi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:dudi,id'],
        ]);

        $protected = Dudi::whereIn('id', $data['ids'])->has('plotingPkl')->count();
        if ($protected > 0) {
            return back()->withErrors(['dudi' => "{$protected} DUDI masih memiliki riwayat ploting siswa dan tidak dapat dihapus massal."]);
        }

        DB::transaction(function () use ($data) {
            $dudis = Dudi::with('pembimbingDudi.user')->whereIn('id', $data['ids'])->get();
            foreach ($dudis as $dudi) {
                foreach ($dudi->pembimbingDudi as $mentor) {
                    $mentor->user?->delete();
                }
                $dudi->delete();
            }
        });

        return back()->with('success', count($data['ids']).' data DUDI berhasil dihapus massal.');
    }

    public function downloadDudiTemplate(): BinaryFileResponse
    {
        return Excel::download(new DudiTemplateExport, 'template_import_dudi.xlsx');
    }

    public function previewDudiImport(Request $request, ExcelImportService $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        $res = $importer->preview('dudi', $request->file('file'));

        return response()->json([
            'valid_count' => $res['valid_count'],
            'error_count' => $res['error_count'],
            'rows' => $res['rows'],
        ]);
    }

    public function importDudi(Request $request, ExcelImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
        ]);

        try {
            $count = $importer->import('dudi', $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', "Import DUDI berhasil: {$count} mitra DUDI ditambahkan.");
    }

    public function downloadSiswaTemplate(): BinaryFileResponse
    {
        return Excel::download(new SiswaTemplateExport, 'template_import_siswa.xlsx');
    }

    public function previewSiswaImport(Request $request, ExcelImportService $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);
        $res = $importer->preview('siswa', $request->file('file'));

        return response()->json([
            'valid_count' => $res['valid_count'],
            'error_count' => $res['error_count'],
            'rows' => $res['rows'],
        ]);
    }

    public function importSiswa(Request $request, ExcelImportService $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        try {
            $count = $importer->import('siswa', $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', "Import Siswa berhasil: {$count} siswa ditambahkan.");
    }

    public function downloadGuruTemplate(): BinaryFileResponse
    {
        return Excel::download(new GuruTemplateExport, 'template_import_guru.xlsx');
    }

    public function previewGuruImport(Request $request, ExcelImportService $importer)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);
        $res = $importer->preview('guru', $request->file('file'));

        return response()->json([
            'valid_count' => $res['valid_count'],
            'error_count' => $res['error_count'],
            'rows' => $res['rows'],
        ]);
    }

    public function importGuru(Request $request, ExcelImportService $importer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048']]);

        try {
            $count = $importer->import('guru', $request->file('file'));
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('success', "Import Guru berhasil: {$count} guru ditambahkan.");
    }

    public function addMentor(Request $request, Dudi $dudi): RedirectResponse
    {
        if ($dudi->pembimbingDudi()->count() >= 2) {
            return back()->withErrors(['mentor' => 'Maksimal 2 akun pembimbing per DUDI.']);
        }

        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', 'unique:users,username'],
        ]);

        DB::transaction(function () use ($dudi, $data) {
            $user = User::create([
                'name' => $data['nama_lengkap'],
                'username' => $data['no_hp'],
                'password' => Hash::make('dudi1234'),
                'no_hp' => $data['no_hp'],
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole('dudi');

            PembimbingDudi::create([
                'user_id' => $user->id,
                'dudi_id' => $dudi->id,
                'nama_lengkap' => $data['nama_lengkap'],
                'jabatan' => $data['jabatan'] ?? 'Mentor Pendamping',
                'no_hp' => $data['no_hp'],
                'is_pic_utama' => false,
            ]);
        });

        return back()->with('success', 'Akun mentor pendamping DUDI ditambahkan.');
    }

    public function resetMentorPassword(PembimbingDudi $pembimbingDudi): RedirectResponse
    {
        $pembimbingDudi->user?->update([
            'password' => Hash::make('dudi1234'),
            'must_change_password' => true,
        ]);

        return back()->with('success', "Password mentor {$pembimbingDudi->nama_lengkap} direset ke default (dudi1234).");
    }

    public function updateMentor(Request $request, PembimbingDudi $pembimbingDudi): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:20', "unique:users,username,{$pembimbingDudi->user_id}"],
        ]);

        DB::transaction(function () use ($pembimbingDudi, $data) {
            $pembimbingDudi->update([
                'nama_lengkap' => $data['nama_lengkap'],
                'jabatan' => $data['jabatan'] ?: $pembimbingDudi->jabatan,
                'no_hp' => $data['no_hp'],
            ]);

            $pembimbingDudi->user?->update([
                'name' => $data['nama_lengkap'],
                'username' => $data['no_hp'],
                'no_hp' => $data['no_hp'],
            ]);

            if ($pembimbingDudi->is_pic_utama) {
                $pembimbingDudi->dudi?->update([
                    'nama_pic' => $data['nama_lengkap'],
                    'kontak_pic' => $data['no_hp'],
                ]);
            }
        });

        return back()->with('success', "Data mentor {$data['nama_lengkap']} berhasil diperbarui.");
    }

    public function destroyMentor(PembimbingDudi $pembimbingDudi): RedirectResponse
    {
        if ($pembimbingDudi->is_pic_utama) {
            return back()->withErrors(['mentor' => 'PIC Utama tidak dapat dihapus (gunakan Edit untuk mengubah data PIC Utama).']);
        }

        DB::transaction(function () use ($pembimbingDudi) {
            $picUtamaId = PembimbingDudi::where('dudi_id', $pembimbingDudi->dudi_id)
                ->where('is_pic_utama', true)
                ->value('id');
            PlotingPkl::where('pembimbing_dudi_id', $pembimbingDudi->id)
                ->update(['pembimbing_dudi_id' => $picUtamaId]);
            $pembimbingDudi->user?->delete();
        });

        return back()->with('success', "Mentor {$pembimbingDudi->nama_lengkap} berhasil dihapus.");
    }

    // --- JURUSAN & KELAS (ROMBEL) ---
    public function storeJurusan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_jurusan' => ['required', 'string', 'max:20', 'unique:jurusan,kode_jurusan'],
            'nama_jurusan' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        Jurusan::create($data);

        return back()->with('success', 'Jurusan baru berhasil ditambahkan.');
    }

    public function updateJurusan(Request $request, Jurusan $jurusan): RedirectResponse
    {
        $data = $request->validate([
            'kode_jurusan' => ['required', 'string', 'max:20', "unique:jurusan,kode_jurusan,{$jurusan->id}"],
            'nama_jurusan' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        $jurusan->update($data);

        return back()->with('success', 'Data jurusan berhasil diperbarui.');
    }

    public function destroyJurusan(Jurusan $jurusan): RedirectResponse
    {
        if ($jurusan->kelas()->exists()) {
            return back()->withErrors(['jurusan' => 'Jurusan masih memiliki kelas/rombel aktif.']);
        }
        $jurusan->delete();

        return back()->with('success', 'Jurusan berhasil dihapus.');
    }

    public function storeKelas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jurusan_id' => ['required', 'exists:jurusan,id'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'tingkatan' => ['required', 'integer', 'in:10,11,12'],
        ]);

        Kelas::create($data);

        return back()->with('success', 'Kelas / Rombel berhasil ditambahkan.');
    }

    public function updateKelas(Request $request, Kelas $kelas): RedirectResponse
    {
        $data = $request->validate([
            'jurusan_id' => ['required', 'exists:jurusan,id'],
            'nama_kelas' => ['required', 'string', 'max:50'],
            'tingkatan' => ['required', 'integer', 'in:10,11,12'],
        ]);

        $kelas->update($data);

        return back()->with('success', 'Kelas / Rombel berhasil diperbarui.');
    }

    public function destroyKelas(Kelas $kelas): RedirectResponse
    {
        if ($kelas->siswa()->exists()) {
            return back()->withErrors(['kelas' => 'Kelas masih memiliki siswa terdaftar.']);
        }
        $kelas->delete();

        return back()->with('success', 'Kelas / Rombel berhasil dihapus.');
    }

    // --- MASTER SISWA ---
    public function storeSiswa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', 'unique:siswa,nisn', 'unique:users,username'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['nama_lengkap'],
                'username' => $data['nisn'],
                'no_hp' => $data['no_hp'] ?? null,
                'password' => Hash::make($data['nisn']),
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole('siswa');

            Siswa::create([
                'user_id' => $user->id,
                'kelas_id' => $data['kelas_id'],
                'nisn' => $data['nisn'],
                'nama_lengkap' => $data['nama_lengkap'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
            ]);
        });

        return back()->with('success', 'Data siswa baru berhasil ditambahkan.');
    }

    public function updateSiswa(Request $request, Siswa $siswa): RedirectResponse
    {
        $data = $request->validate([
            'nisn' => ['required', 'string', 'max:20', "unique:siswa,nisn,{$siswa->id}", "unique:users,username,{$siswa->user_id}"],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'no_hp' => ['nullable', 'string', 'max:20'],
        ]);

        DB::transaction(function () use ($siswa, $data) {
            $siswa->update(collect($data)->except('no_hp')->all());
            $siswa->user?->update([
                'name' => $data['nama_lengkap'],
                'username' => $data['nisn'],
                'no_hp' => $data['no_hp'] ?? null,
            ]);
        });

        return back()->with('success', "Data siswa {$siswa->nama_lengkap} berhasil diperbarui.");
    }

    public function destroySiswa(Siswa $siswa): RedirectResponse
    {
        $siswa->user?->delete();

        return back()->with('success', 'Data siswa berhasil dihapus.');
    }

    public function bulkDestroySiswa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:siswa,id'],
        ]);

        $userIds = Siswa::whereIn('id', $data['ids'])->pluck('user_id');
        User::whereIn('id', $userIds)->delete();

        return back()->with('success', count($data['ids']).' data siswa berhasil dihapus massal.');
    }

    public function resetSiswaPassword(Siswa $siswa): RedirectResponse
    {
        $siswa->user?->update([
            'password' => Hash::make($siswa->nisn),
            'must_change_password' => true,
        ]);

        return back()->with('success', "Password {$siswa->nama_lengkap} direset ke NISN ({$siswa->nisn}).");
    }

    // --- MASTER GURU ---
    public function storeGuru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', 'unique:guru,nip'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:20'],
            'gelar_belakang' => ['nullable', 'string', 'max:30'],
            'no_hp_guru' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
        ]);

        $username = $data['nip'] ?: $data['email'];
        if (User::where('username', $username)->exists()) {
            return back()->withErrors(['nip' => 'NIP atau Email sudah digunakan akun lain.']);
        }

        DB::transaction(function () use ($data, $username) {
            $depan = $data['gelar_depan'] ?? null;
            $belakang = $data['gelar_belakang'] ?? null;
            $fullName = trim(($depan ? $depan.' ' : '').$data['nama_lengkap'].($belakang ? ', '.$belakang : ''));
            $user = User::create([
                'name' => $fullName,
                'username' => $username,
                'email' => $data['email'],
                'no_hp' => $data['no_hp_guru'] ?? null,
                'password' => Hash::make('smkn2sragen'),
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $user->assignRole('guru');

            Guru::create([
                'user_id' => $user->id,
                'nip' => $data['nip'] ?? null,
                'nama_lengkap' => $data['nama_lengkap'],
                'gelar_depan' => $depan,
                'gelar_belakang' => $belakang,
                'no_hp_guru' => $data['no_hp_guru'] ?? null,
            ]);
        });

        return back()->with('success', 'Data guru baru berhasil ditambahkan.');
    }

    public function updateGuru(Request $request, Guru $guru): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['nullable', 'string', 'max:30', "unique:guru,nip,{$guru->id}"],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:20'],
            'gelar_belakang' => ['nullable', 'string', 'max:30'],
            'no_hp_guru' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:100', "unique:users,email,{$guru->user_id}"],
        ]);

        DB::transaction(function () use ($guru, $data) {
            $depan = $data['gelar_depan'] ?? null;
            $belakang = $data['gelar_belakang'] ?? null;
            $guru->update([
                'nip' => $data['nip'] ?? null,
                'nama_lengkap' => $data['nama_lengkap'],
                'gelar_depan' => $depan,
                'gelar_belakang' => $belakang,
                'no_hp_guru' => $data['no_hp_guru'] ?? null,
            ]);
            $fullName = trim(($depan ? $depan.' ' : '').$data['nama_lengkap'].($belakang ? ', '.$belakang : ''));
            $guru->user?->update([
                'name' => $fullName,
                'username' => $data['nip'] ?: $data['email'],
                'email' => $data['email'],
                'no_hp' => $data['no_hp_guru'] ?? null,
            ]);
        });

        return back()->with('success', "Data guru {$guru->nama_lengkap} berhasil diperbarui.");
    }

    public function destroyGuru(Guru $guru): RedirectResponse
    {
        if ($guru->plotingPkl()->exists() || $guru->koordinatorJurusan()->exists()) {
            return back()->withErrors(['guru' => 'Guru masih terikat ploting bimbingan atau koordinator jurusan.']);
        }
        $guru->user?->delete();

        return back()->with('success', 'Data guru berhasil dihapus.');
    }

    public function bulkDestroyGuru(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:guru,id'],
        ]);

        $protected = Guru::whereIn('id', $data['ids'])
            ->where(fn ($q) => $q->has('plotingPkl')->orHas('koordinatorJurusan'))
            ->count();

        if ($protected > 0) {
            return back()->withErrors(['guru' => "{$protected} guru masih terikat ploting/koordinator sehingga tidak dapat dihapus massal."]);
        }

        $userIds = Guru::whereIn('id', $data['ids'])->pluck('user_id');
        User::whereIn('id', $userIds)->delete();

        return back()->with('success', count($data['ids']).' data guru berhasil dihapus massal.');
    }

    public function resetGuruPassword(Guru $guru): RedirectResponse
    {
        $guru->user?->update([
            'password' => Hash::make('smkn2sragen'),
            'must_change_password' => true,
        ]);

        return back()->with('success', "Password {$guru->nama_lengkap} direset ke default (smkn2sragen).");
    }

    public function assignKoordinator(Request $request): RedirectResponse
    {
        $periodeAktif = PeriodePkl::aktif()->firstOrFail();

        $data = $request->validate([
            'jurusan_id' => ['required', 'exists:jurusan,id'],
            'guru_id' => ['required', 'exists:guru,id'],
        ]);

        $guru = Guru::with('user')->findOrFail($data['guru_id']);
        $guru->user->assignRole('koordinator');

        KoordinatorJurusan::updateOrCreate(
            ['periode_id' => $periodeAktif->id, 'jurusan_id' => $data['jurusan_id']],
            ['guru_id' => $guru->id],
        );

        return back()->with('success', 'Koordinator jurusan berhasil ditetapkan.');
    }

    public function storeLibur(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:150'],
            'tipe' => ['required', 'in:nasional_api,sekolah_manual,dudi_khusus'],
        ]);

        HariLibur::create($data);

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function syncLibur(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:2010', 'max:2100'],
            'include_cuti_bersama' => ['nullable', 'boolean'],
        ]);

        $year = (int) $data['year'];
        $includeCuti = (bool) ($data['include_cuti_bersama'] ?? false);
        $allowedTypes = $includeCuti ? ['libur_nasional', 'cuti_bersama'] : ['libur_nasional'];

        try {
            $response = Http::timeout(15)->acceptJson()->get('https://app.opica.id/api-libur/api', ['year' => $year]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal terhubung ke API libur nasional: ' . $e->getMessage());
        }

        if (! $response->successful() || data_get($response->json(), 'status') !== 'success') {
            return back()->with('error', 'API libur nasional mengembalikan respons tidak valid.');
        }

        $items = collect($response->json('data', []))
            ->filter(fn ($row) => in_array($row['holiday_type'] ?? '', $allowedTypes, true))
            ->filter(fn ($row) => ! empty($row['holiday_date']) && ! empty($row['description']));

        $created = 0;
        $updated = 0;

        foreach ($items as $row) {
            $tanggal = (string) $row['holiday_date'];
            $keterangan = mb_substr(trim((string) $row['description']), 0, 150);

            $existing = HariLibur::whereDate('tanggal', $tanggal)->whereNull('dudi_id')->first();
            if ($existing) {
                // Jangan timpa libur manual sekolah yang diinput admin
                if ($existing->tipe === 'nasional_api' && $existing->keterangan !== $keterangan) {
                    $existing->update(['keterangan' => $keterangan]);
                    $updated++;
                }
                continue;
            }

            HariLibur::create([
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
                'tipe' => 'nasional_api',
                'dudi_id' => null,
            ]);
            $created++;
        }

        return back()->with('success', "Sinkronisasi libur {$year} selesai: {$created} ditambahkan, {$updated} diperbarui.");
    }

    public function destroyLibur(HariLibur $hariLibur): RedirectResponse
    {
        $hariLibur->delete();

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }

    public function downloadBackup(): StreamedResponse
    {
        $filename = 'backup_jurnal_pkl_'.now()->format('Ymd_His').'.json.gz';
        $payload = gzencode(json_encode([
            'exported_at' => now()->toIso8601String(),
            'periode_pkl' => PeriodePkl::all(),
            'jurusan' => Jurusan::all(),
            'dudi' => Dudi::all(),
            'siswa' => Siswa::all(),
            'guru' => Guru::all(),
        ], JSON_PRETTY_PRINT));

        return response()->streamDownload(function () use ($payload) {
            echo $payload;
        }, $filename, ['Content-Type' => 'application/gzip']);
    }
}
