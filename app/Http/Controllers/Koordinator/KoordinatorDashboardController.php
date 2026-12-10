<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\AspekNilai;
use App\Models\Dudi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Jurusan;
use App\Models\KunjunganDudi;
use App\Models\PeriodePkl;
use App\Models\Perizinan;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use App\Models\SertifikatPkl;
use App\Models\Siswa;
use App\Services\IzinApprovalService;
use App\Services\PenilaianService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class KoordinatorDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');
        $guru = $request->user()->guru()->firstOrFail();

        $jurusan = Jurusan::findOrFail($jurusanId);
        $periode = PeriodePkl::findOrFail($periodeId);
        $bulan = $request->string('bulan')->toString() ?: now()->format('Y-m');
        $monthStart = Carbon::parse($bulan.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $plotings = PlotingPkl::with([
            'siswa.kelas.jurusan',
            'dudi',
            'guru.user',
            'nilaiPkl',
            'rekapNilaiAkhir',
            'sertifikatPkl',
            'presensi' => fn ($q) => $q->whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()]),
        ])
            ->where('periode_id', $periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->get();

        $plottedSiswaIds = $plotings->pluck('siswa_id');
        $unplottedSiswa = Siswa::with('kelas')
            ->whereHas('kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->whereNotIn('id', $plottedSiswaIds)
            ->get();

        $today = now()->toDateString();
        $todayCounts = Presensi::whereIn('ploting_pkl_id', $plotings->pluck('id'))
            ->whereDate('tanggal', $today)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayCounts['H'] = (int) ($todayCounts['H'] ?? 0)
            + (int) ($todayCounts['T'] ?? 0)
            + (int) ($todayCounts['P'] ?? 0)
            + (int) ($todayCounts['TP'] ?? 0)
            + (int) ($todayCounts['TAM'] ?? 0)
            + (int) ($todayCounts['TAP'] ?? 0);

        $visitProgress = KunjunganDudi::with(['guru.user', 'dudi'])
            ->where('periode_id', $periodeId)
            ->whereIn('dudi_id', $plotings->pluck('dudi_id')->unique())
            ->whereIn('guru_id', $plotings->pluck('guru_id')->unique())
            ->selectRaw('guru_id, dudi_id, COUNT(*) as total')
            ->groupBy('guru_id', 'dudi_id')
            ->get();

        // Tren 6 minggu terakhir dari data Presensi
        $plotingIds = $plotings->pluck('id');
        $weeklyTrends = [];
        for ($w = 5; $w >= 0; $w--) {
            $wEnd = now('Asia/Jakarta')->subWeeks($w)->endOfWeek();
            $wStart = $wEnd->copy()->startOfWeek();
            $counts = $plotingIds->isNotEmpty()
                ? Presensi::whereIn('ploting_pkl_id', $plotingIds)
                    ->whereBetween('tanggal', [$wStart->toDateString(), $wEnd->toDateString()])
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                : collect();
            $hCount = (int) ($counts['H'] ?? 0) + (int) ($counts['T'] ?? 0);
            $otherCount = (int) ($counts['TAM'] ?? 0) + (int) ($counts['TAP'] ?? 0) + (int) ($counts['I'] ?? 0) + (int) ($counts['S'] ?? 0);
            $totalRec = $hCount + $otherCount;
            $weeklyTrends[] = [
                'label' => 'Minggu ' . (6 - $w),
                'hadir_pct' => $totalRec > 0 ? (int) round(($hCount / $totalRec) * 100) : 0,
                'tam_izin_pct' => $totalRec > 0 ? (int) round(($otherCount / $totalRec) * 100) : 0,
                'hadir_count' => $hCount,
                'tam_izin_count' => $otherCount,
            ];
        }

        // Data bimbingan pribadi koordinator sebagai Pembimbing Sekolah
        $myPlotings = PlotingPkl::with([
            'siswa.kelas',
            'dudi',
            'presensi' => fn ($q) => $q->whereDate('tanggal', $today),
            'jurnalHarian' => fn ($q) => $q->whereDate('tanggal', $today),
        ])
            ->where('periode_id', $periodeId)
            ->where('guru_id', $guru->id)
            ->get();

        $myPendingIzin = Perizinan::with('plotingPkl.siswa.kelas', 'plotingPkl.dudi')
            ->where('approval_sekolah', 'pending')
            ->where('status_final', 'pending')
            ->whereHas('plotingPkl', fn ($q) => $q
                ->where('periode_id', $periodeId)
                ->where('guru_id', $guru->id))
            ->latest()
            ->get();

        $myDudis = $myPlotings->pluck('dudi')->unique('id')->values();
        $myVisits = KunjunganDudi::where('periode_id', $periodeId)
            ->where('guru_id', $guru->id)
            ->orderByDesc('tanggal_visit')
            ->get();

        $hariLibur = HariLibur::whereBetween('tanggal', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get(['tanggal', 'keterangan', 'dudi_id'])
            ->map(fn ($h) => [
                'tanggal' => $h->tanggal->toDateString(),
                'keterangan' => $h->keterangan,
                'dudi_id' => $h->dudi_id,
            ]);

        return Inertia::render('Koordinator/Dashboard', [
            'jurusan' => $jurusan,
            'periode' => $periode,
            'bulan' => $bulan,
            'daysInMonth' => $monthStart->daysInMonth,
            'hariLibur' => $hariLibur,
            'plotings' => $plotings,
            'unplottedSiswa' => $unplottedSiswa,
            'todayCounts' => $todayCounts,
            'visitProgress' => $visitProgress,
            'weeklyTrends' => $weeklyTrends,
            'dudiList' => Dudi::where('is_active', true)
                ->whereHas('jurusan', fn ($q) => $q->where('jurusan.id', $jurusanId))
                ->orderBy('nama_perusahaan')
                ->get(),
            'guruList' => Guru::withCount([
                'plotingPkl as bimbingan_count' => fn ($q) => $q->where('periode_id', $periodeId),
            ])->orderBy('nama_lengkap')->get(),
            'aspekNilai' => AspekNilai::aktif()->get(),
            'myPlotings' => $myPlotings,
            'myPendingIzin' => $myPendingIzin,
            'myDudis' => $myDudis,
            'myVisits' => $myVisits,
        ]);
    }

    public function storePloting(Request $request): RedirectResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');
        $guru = $request->user()->guru()->firstOrFail();

        $data = $request->validate([
            'siswa_id' => ['required', 'exists:siswa,id'],
            'dudi_id' => ['required', 'exists:dudi,id'],
            'guru_id' => ['required', 'exists:guru,id'],
        ]);

        $siswa = Siswa::with('kelas')->findOrFail($data['siswa_id']);
        abort_unless($siswa->kelas->jurusan_id === $jurusanId, 403);

        $dudi = Dudi::with('pembimbingDudi')->findOrFail($data['dudi_id']);
        abort_unless($dudi->jurusan()->where('jurusan.id', $jurusanId)->exists(), 403, 'DUDI ini tidak terikat dengan jurusan Anda.');

        PlotingPkl::updateOrCreate(
            ['periode_id' => $periodeId, 'siswa_id' => $siswa->id],
            [
                'dudi_id' => $dudi->id,
                'guru_id' => $data['guru_id'],
                'pembimbing_dudi_id' => $dudi->pembimbingDudi->first()?->id,
                'status' => 'aktif',
            ],
        );

        return back()->with('success', "Ploting {$siswa->nama_lengkap} berhasil disimpan.");
    }

    public function syncDudiPloting(Request $request, Dudi $dudi): RedirectResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');

        abort_unless($dudi->jurusan()->where('jurusan.id', $jurusanId)->exists(), 403, 'DUDI ini tidak terikat dengan jurusan Anda.');

        $data = $request->validate([
            'siswa_ids' => ['present', 'array'],
            'siswa_ids.*' => ['integer', 'exists:siswa,id'],
            'guru_id' => ['nullable', 'integer', 'exists:guru,id'],
        ]);

        $siswaIds = collect($data['siswa_ids'])->map(fn ($id) => (int) $id)->unique()->values();
        $guruId = $data['guru_id'] ? (int) $data['guru_id'] : null;

        if ($siswaIds->isNotEmpty() && ! $guruId) {
            throw ValidationException::withMessages([
                'guru_id' => 'Pilih Guru Pembimbing Sekolah terlebih dahulu.',
            ]);
        }

        if ($siswaIds->isNotEmpty()) {
            $validCount = Siswa::whereIn('id', $siswaIds)
                ->whereHas('kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
                ->count();
            abort_unless($validCount === $siswaIds->count(), 403, 'Terdapat siswa di luar jurusan Anda.');
        }

        $picId = $dudi->pembimbingDudi()->value('id');

        DB::transaction(function () use ($periodeId, $dudi, $jurusanId, $siswaIds, $guruId, $picId) {
            $currentPlots = PlotingPkl::with('siswa')
                ->where('periode_id', $periodeId)
                ->where('dudi_id', $dudi->id)
                ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
                ->get();

            foreach ($currentPlots as $plot) {
                if (! $siswaIds->contains($plot->siswa_id)) {
                    $hasActivity = $plot->presensi()->exists()
                        || $plot->jurnalHarian()->exists()
                        || $plot->perizinan()->exists()
                        || $plot->nilaiPkl()->exists()
                        || $plot->rekapNilaiAkhir()->exists()
                        || $plot->sertifikatPkl()->exists();

                    if ($hasActivity) {
                        throw ValidationException::withMessages([
                            'ploting' => "Siswa {$plot->siswa->nama_lengkap} sudah memiliki riwayat presensi/jurnal/nilai sehingga tidak dapat dilepas. Gunakan tombol Ubah pada tabel.",
                        ]);
                    }

                    $plot->delete();
                }
            }

            foreach ($siswaIds as $siswaId) {
                PlotingPkl::updateOrCreate(
                    ['periode_id' => $periodeId, 'siswa_id' => $siswaId],
                    [
                        'dudi_id' => $dudi->id,
                        'guru_id' => $guruId,
                        'pembimbing_dudi_id' => $picId,
                        'status' => 'aktif',
                    ],
                );
            }
        });

        return back()->with('success', "Ploting {$dudi->nama_perusahaan} berhasil disimpan ({$siswaIds->count()} siswa).");
    }

    public function overrideNilai(Request $request, PlotingPkl $ploting, PenilaianService $service): RedirectResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        abort_unless($ploting->siswa->kelas->jurusan_id === $jurusanId, 403);

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan_dudi' => ['nullable', 'string'],
        ]);

        $service->saveScores($ploting, $data['scores'], $data['catatan_dudi'] ?? null, $request->user()->id, true);

        return back()->with('success', 'Override nilai per aspek berhasil disimpan.');
    }

    public function issueSertifikat(Request $request, PlotingPkl $ploting): RedirectResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        abort_unless($ploting->siswa->kelas->jurusan_id === $jurusanId, 403);

        if (! $ploting->rekapNilaiAkhir) {
            return back()->withErrors(['sertifikat' => 'Nilai akhir siswa belum tersedia.']);
        }

        $kode = $ploting->siswa->kelas->jurusan->kode_jurusan;
        $seq = str_pad((string) $ploting->id, 3, '0', STR_PAD_LEFT);
        $nomor = "421.5/PKL-{$kode}/".now()->year."/{$seq}";

        SertifikatPkl::firstOrCreate(
            ['ploting_pkl_id' => $ploting->id],
            [
                'nomor_sertifikat' => $nomor,
                'kode_qr_hash' => hash('sha256', $nomor.'|'.$ploting->siswa->nisn.'|'.now()->timestamp),
                'tanggal_terbit' => now()->toDateString(),
            ],
        );

        return back()->with('success', "Sertifikat {$nomor} berhasil diterbitkan.");
    }

    public function decideIzin(Request $request, Perizinan $perizinan, IzinApprovalService $service): RedirectResponse
    {
        $guru = $request->user()->guru()->firstOrFail();
        abort_unless($perizinan->plotingPkl->guru_id === $guru->id, 403);

        $data = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $service->applyDecision($perizinan, 'sekolah', $data['decision'], $data['catatan'] ?? null);

        return back()->with('success', 'Keputusan izin pembimbing sekolah berhasil disimpan.');
    }

    public function storeVisit(Request $request): RedirectResponse
    {
        $guru = $request->user()->guru()->firstOrFail();
        $periodeId = (int) $request->attributes->get('periode_aktif_id');

        $data = $request->validate([
            'dudi_id' => ['required', 'exists:dudi,id'],
            'tanggal_visit' => ['required', 'date'],
            'tahap_visit' => ['required', 'in:tahap_1_pengantaran,tahap_2_monitoring,tahap_3_penjemputan,insidental'],
            'catatan_evaluasi' => ['required', 'string'],
            'kendala' => ['nullable', 'string'],
            'foto' => ['required', 'image', 'max:200'],
        ]);

        $path = $request->file('foto')->store('visit', 'public');

        KunjunganDudi::create([
            'periode_id' => $periodeId,
            'guru_id' => $guru->id,
            'dudi_id' => $data['dudi_id'],
            'tanggal_visit' => $data['tanggal_visit'],
            'tahap_visit' => $data['tahap_visit'],
            'catatan_evaluasi' => $data['catatan_evaluasi'],
            'kendala' => $data['kendala'] ?? null,
            'foto_visit' => $path,
        ]);

        return back()->with('success', 'Laporan kunjungan DUDI berhasil dicatat.');
    }
}
