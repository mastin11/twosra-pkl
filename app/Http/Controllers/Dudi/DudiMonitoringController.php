<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Models\AspekNilai;
use App\Models\Perizinan;
use App\Models\PlotingPkl;
use App\Services\IzinApprovalService;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DudiMonitoringController extends Controller
{
    public function index(Request $request): Response
    {
        $pembimbing = $request->user()->pembimbingDudi()->with('dudi')->firstOrFail();
        $tanggal = $request->string('tanggal')->toString() ?: now()->toDateString();

        $plotings = PlotingPkl::with([
            'siswa.kelas.jurusan',
            'presensi' => fn ($q) => $q->whereDate('tanggal', $tanggal),
            'jurnalHarian' => fn ($q) => $q->whereDate('tanggal', $tanggal),
            'nilaiPkl',
            'rekapNilaiAkhir',
        ])
            ->where('dudi_id', $pembimbing->dudi_id)
            ->whereHas('periode', fn ($q) => $q->where('status', 'aktif'))
            ->get();

        $pendingIzin = Perizinan::with('plotingPkl.siswa.kelas')
            ->where('approval_dudi', 'pending')
            ->where('status_final', 'pending')
            ->whereHas('plotingPkl', fn ($q) => $q
                ->where('dudi_id', $pembimbing->dudi_id)
                ->whereHas('periode', fn ($p) => $p->where('status', 'aktif')))
            ->latest()
            ->get();

        return Inertia::render('Dudi/Monitoring', [
            'dudi' => $pembimbing->dudi,
            'tanggal' => $tanggal,
            'plotings' => $plotings,
            'pendingIzin' => $pendingIzin,
            'aspekNilai' => AspekNilai::aktif()->get(),
        ]);
    }

    public function decideIzin(Request $request, Perizinan $perizinan, IzinApprovalService $service): RedirectResponse
    {
        $pembimbing = $request->user()->pembimbingDudi()->firstOrFail();
        abort_unless($perizinan->plotingPkl->dudi_id === $pembimbing->dudi_id, 403);

        $data = $request->validate([
            'decision' => ['required', 'in:disetujui,ditolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $service->applyDecision($perizinan, 'dudi', $data['decision'], $data['catatan'] ?? null);

        return back()->with('success', 'Keputusan izin DUDI berhasil disimpan.');
    }

    public function storeNilai(Request $request, PlotingPkl $ploting, PenilaianService $service): RedirectResponse
    {
        $pembimbing = $request->user()->pembimbingDudi()->firstOrFail();
        abort_unless($ploting->dudi_id === $pembimbing->dudi_id, 403);

        $data = $request->validate([
            'scores' => ['required', 'array'],
            'scores.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'catatan_dudi' => ['nullable', 'string'],
        ]);

        $service->saveScores($ploting, $data['scores'], $data['catatan_dudi'] ?? null, $request->user()->id, false);

        return back()->with('success', 'Nilai evaluasi akhir DUDI berhasil disimpan.');
    }
}
