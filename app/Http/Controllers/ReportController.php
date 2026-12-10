<?php

namespace App\Http\Controllers;

use App\Exports\PresensiBulananExport;
use App\Exports\RekapNilaiExport;
use App\Exports\RekapPlotingExport;
use App\Models\HariLibur;
use App\Models\Jurusan;
use App\Models\PeriodePkl;
use App\Models\PlotingPkl;
use App\Models\SertifikatPkl;
use App\Services\SertifikatPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ReportController extends Controller
{
    public function exportPresensi(Request $request): BinaryFileResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');
        $bulan = $request->string('bulan')->toString() ?: now()->format('Y-m');

        return Excel::download(
            new PresensiBulananExport($jurusanId, $periodeId, $bulan),
            "presensi_bulanan_{$bulan}.xlsx",
        );
    }

    public function exportPresensiPdf(Request $request): Response
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');
        $scope = $request->string('scope')->toString() === 'semua' ? 'semua' : 'bulan';
        $bulan = $request->string('bulan')->toString() ?: now('Asia/Jakarta')->format('Y-m');
        $plotingId = $request->integer('ploting_id');

        $jurusan = Jurusan::findOrFail($jurusanId);
        $periode = PeriodePkl::findOrFail($periodeId);

        $monthsToRender = [];
        if ($scope === 'semua') {
            $period = CarbonPeriod::create(
                Carbon::parse($periode->tanggal_mulai)->startOfMonth(),
                '1 month',
                Carbon::parse($periode->tanggal_selesai)->startOfMonth(),
            );
            foreach ($period as $dt) {
                $monthsToRender[] = $dt->format('Y-m');
            }
        } else {
            $monthsToRender[] = $bulan;
        }

        $rangeStart = Carbon::parse($monthsToRender[0].'-01')->startOfMonth()->toDateString();
        $rangeEnd = Carbon::parse(end($monthsToRender).'-01')->endOfMonth()->toDateString();

        $plotings = PlotingPkl::with([
            'siswa.kelas',
            'dudi',
            'guru.user',
            'pembimbingDudi',
            'presensi' => fn ($q) => $q->whereBetween('tanggal', [$rangeStart, $rangeEnd]),
        ])
            ->where('periode_id', $periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->when($plotingId > 0, fn ($q) => $q->where('id', $plotingId))
            ->get();

        $holidays = HariLibur::whereBetween('tanggal', [$rangeStart, $rangeEnd])->get();
        $dayShortMap = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];

        $records = $plotings->map(function ($p) use ($monthsToRender, $holidays, $dayShortMap) {
            $presensiByDate = $p->presensi->keyBy(fn ($item) => Carbon::parse($item->tanggal)->timezone('Asia/Jakarta')->toDateString());
            $monthsData = [];

            foreach ($monthsToRender as $ym) {
                $mStart = Carbon::parse($ym.'-01')->startOfMonth();
                $daysInMonth = $mStart->daysInMonth;
                $days = [];
                $counts = ['H_TOTAL' => 0, 'T' => 0, 'P' => 0, 'TP' => 0, 'TAM' => 0, 'TAP' => 0, 'I' => 0, 'S' => 0, 'A' => 0];

                for ($d = 1; $d <= $daysInMonth; $d++) {
                    $dt = $mStart->copy()->day($d);
                    $iso = $dt->toDateString();
                    $dow = $dt->dayOfWeek;
                    $isHoliday = $dow === 0 || $holidays->contains(fn ($h) => $h->tanggal->toDateString() === $iso && ($h->dudi_id === null || $h->dudi_id === $p->dudi_id));
                    $isOff = ! $isHoliday && $dow === 6 && (int) ($p->dudi?->hari_kerja ?? 5) <= 5;

                    $rawStatus = $presensiByDate->get($iso)?->status;
                    $displayStatus = $rawStatus ?: (($isHoliday || $isOff) ? 'L' : '-');

                    if (in_array($rawStatus, ['H', 'T', 'P', 'TP', 'TAM', 'TAP'], true)) {
                        $counts['H_TOTAL']++;
                    }
                    if ($rawStatus && isset($counts[$rawStatus])) {
                        $counts[$rawStatus]++;
                    }

                    $days[] = [
                        'day' => $d,
                        'day_short' => $dayShortMap[$dow],
                        'is_holiday' => $isHoliday,
                        'is_off' => $isOff,
                        'status' => $displayStatus,
                    ];
                }

                $monthsData[] = [
                    'label' => $mStart->translatedFormat('F Y'),
                    'days' => $days,
                    'counts' => $counts,
                ];
            }

            return ['ploting' => $p, 'months' => $monthsData];
        });

        $filename = $plotingId > 0
            ? 'rekap_presensi_siswa_'.$plotingId.'.pdf'
            : "rekap_presensi_{$jurusan->kode_jurusan}_{$scope}.pdf";

        return Pdf::loadView('pdf.rekap-presensi-siswa', [
            'jurusan' => $jurusan,
            'periode' => $periode,
            'records' => $records,
        ])->setPaper('a4', 'portrait')->download($filename);
    }

    public function exportNilai(Request $request): BinaryFileResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');

        return Excel::download(
            new RekapNilaiExport($jurusanId, $periodeId),
            'rekap_nilai_pkl.xlsx',
        );
    }

    public function exportPlotingExcel(Request $request): BinaryFileResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');
        $kode = Jurusan::findOrFail($jurusanId)->kode_jurusan;

        return Excel::download(
            new RekapPlotingExport($jurusanId, $periodeId),
            "rekap_ploting_{$kode}.xlsx",
        );
    }

    public function exportPlotingPdf(Request $request): Response
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');

        $jurusan = Jurusan::findOrFail($jurusanId);
        $periode = PeriodePkl::findOrFail($periodeId);
        $plotings = PlotingPkl::with(['siswa.kelas', 'dudi', 'guru'])
            ->where('periode_id', $periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->get();

        $pdf = Pdf::loadView('pdf.rekap-ploting', [
            'jurusan' => $jurusan,
            'periode' => $periode,
            'plotings' => $plotings,
        ])->setPaper('a4', 'landscape');

        return $pdf->download("rekap_ploting_{$jurusan->kode_jurusan}.pdf");
    }

    public function downloadSertifikat(Request $request, PlotingPkl $ploting, SertifikatPdfService $pdfService): Response
    {
        $user = $request->user();

        if ($user->hasRole('siswa')) {
            abort_unless($ploting->siswa_id === $user->siswa?->id, 403);
        } elseif ($user->hasRole('koordinator')) {
            abort_unless($ploting->siswa->kelas->jurusan_id === $user->koordinatorJurusanId(), 403);
        } else {
            abort_unless($user->hasRole('admin'), 403);
        }

        abort_unless((bool) $ploting->sertifikatPkl, 404, 'Sertifikat belum diterbitkan.');

        $bytes = $pdfService->renderPdfBytes($ploting);
        $filename = "sertifikat_{$ploting->siswa->nisn}.pdf";

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    public function downloadBatchZip(Request $request, SertifikatPdfService $pdfService): BinaryFileResponse
    {
        $jurusanId = (int) $request->attributes->get('koordinator_jurusan_id');
        $periodeId = (int) $request->attributes->get('periode_aktif_id');

        $plotings = PlotingPkl::with(['siswa.kelas', 'sertifikatPkl'])
            ->where('periode_id', $periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $jurusanId))
            ->whereHas('sertifikatPkl')
            ->get();

        abort_if($plotings->isEmpty(), 404, 'Belum ada sertifikat yang diterbitkan.');

        $zipPath = storage_path("app/batch_sertifikat_{$jurusanId}_".now()->timestamp.'.zip');
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($plotings as $p) {
            $zip->addFromString("sertifikat_{$p->siswa->nisn}.pdf", $pdfService->renderPdfBytes($p));
        }
        $zip->close();

        return response()->download($zipPath, 'sertifikat_pkl_batch.zip')->deleteFileAfterSend(true);
    }

    public function verifyPublic(string $hash)
    {
        $sertifikat = SertifikatPkl::with('plotingPkl.siswa.kelas.jurusan', 'plotingPkl.dudi', 'plotingPkl.rekapNilaiAkhir')
            ->where('kode_qr_hash', $hash)
            ->firstOrFail();

        return view('verifikasi-sertifikat', ['sertifikat' => $sertifikat]);
    }
}
