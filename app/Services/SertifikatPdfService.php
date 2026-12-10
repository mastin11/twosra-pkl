<?php

namespace App\Services;

use App\Models\PlotingPkl;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class SertifikatPdfService
{
    public function renderPdfBytes(PlotingPkl $ploting): string
    {
        $ploting->loadMissing([
            'siswa.kelas.jurusan',
            'dudi',
            'periode',
            'nilaiPkl.aspekNilai',
            'rekapNilaiAkhir',
            'sertifikatPkl',
        ]);

        $sertifikat = $ploting->sertifikatPkl;
        $verifyUrl = url("/verifikasi-sertifikat/{$sertifikat->kode_qr_hash}");
        $qrSvg = QrCode::format('svg')->size(90)->margin(0)->generate($verifyUrl);
        $qrBase64 = base64_encode($qrSvg);

        $kepribadian = $ploting->nilaiPkl
            ->filter(fn ($n) => $n->aspekNilai?->kategori === 'non_teknis')
            ->values()
            ->map(function ($n) {
                $val = (float) $n->nilai_angka;

                return [
                    'nama' => $n->aspekNilai->nama_aspek,
                    'nilai' => number_format($val, 0),
                    'predikat' => $val >= 90 ? 'A' : ($val >= 80 ? 'B' : 'C'),
                ];
            });

        return Pdf::loadView('pdf.sertifikat', [
            'ploting' => $ploting,
            'sertifikat' => $sertifikat,
            'kepribadian' => $kepribadian,
            'qrBase64' => $qrBase64,
        ])->setPaper('a4', 'portrait')->output();
    }
}
