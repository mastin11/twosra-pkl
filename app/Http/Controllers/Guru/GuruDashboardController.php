<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\KunjunganDudi;
use App\Models\PeriodePkl;
use App\Models\Perizinan;
use App\Models\PlotingPkl;
use App\Services\IzinApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GuruDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $guru = $request->user()->guru()->firstOrFail();
        $today = now()->toDateString();
        $periodeAktif = PeriodePkl::aktif()->first();

        $plotings = PlotingPkl::with([
            'siswa.kelas',
            'dudi',
            'presensi' => fn ($q) => $q->whereDate('tanggal', $today),
            'jurnalHarian' => fn ($q) => $q->whereDate('tanggal', $today),
        ])
            ->where('guru_id', $guru->id)
            ->whereHas('periode', fn ($q) => $q->where('status', 'aktif'))
            ->get();

        $pendingIzin = Perizinan::with('plotingPkl.siswa.kelas', 'plotingPkl.dudi')
            ->where('approval_sekolah', 'pending')
            ->where('status_final', 'pending')
            ->whereHas('plotingPkl', fn ($q) => $q
                ->where('guru_id', $guru->id)
                ->whereHas('periode', fn ($p) => $p->where('status', 'aktif')))
            ->latest()
            ->get();

        $dudis = $plotings->pluck('dudi')->unique('id')->values();
        $visits = $periodeAktif
            ? KunjunganDudi::where('periode_id', $periodeAktif->id)
                ->where('guru_id', $guru->id)
                ->orderByDesc('tanggal_visit')
                ->get()
            : collect();

        return Inertia::render('Guru/Dashboard', [
            'guru' => $guru,
            'plotings' => $plotings,
            'pendingIzin' => $pendingIzin,
            'dudis' => $dudis,
            'visits' => $visits,
        ]);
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
        $periodeAktif = PeriodePkl::aktif()->firstOrFail();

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
            'periode_id' => $periodeAktif->id,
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
