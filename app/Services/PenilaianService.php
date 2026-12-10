<?php

namespace App\Services;

use App\Models\AspekNilai;
use App\Models\NilaiPkl;
use App\Models\PlotingPkl;
use App\Models\RekapNilaiAkhir;
use Illuminate\Support\Facades\DB;

class PenilaianService
{
    /**
     * Simpan nilai 10 aspek seragam & hitung rekap akhir (dipakai DUDI maupun Override Koordinator).
     *
     * @param  array<int|string, float|int>  $scores  Map [aspek_nilai_id => nilai_angka]
     */
    public function saveScores(
        PlotingPkl $ploting,
        array $scores,
        ?string $catatan,
        int $evaluatorUserId,
        bool $isOverride = false,
    ): RekapNilaiAkhir {
        $activeAspectIds = AspekNilai::aktif()->pluck('id');

        return DB::transaction(function () use ($ploting, $scores, $catatan, $evaluatorUserId, $isOverride, $activeAspectIds) {
            $total = 0;
            $count = 0;

            foreach ($activeAspectIds as $aspekId) {
                $nilai = (float) ($scores[$aspekId] ?? 0);
                NilaiPkl::updateOrCreate(
                    [
                        'ploting_pkl_id' => $ploting->id,
                        'aspek_nilai_id' => $aspekId,
                    ],
                    ['nilai_angka' => $nilai],
                );
                $total += $nilai;
                $count++;
            }

            $avg = $count > 0 ? round($total / $count, 2) : 0;

            return RekapNilaiAkhir::updateOrCreate(
                ['ploting_pkl_id' => $ploting->id],
                [
                    'nilai_rata_rata' => $avg,
                    'predikat' => $this->predikatFromAverage($avg),
                    'catatan_dudi' => $catatan,
                    'dinilai_oleh_id' => $evaluatorUserId,
                    'is_override' => $isOverride,
                    'waktu_penilaian' => now(),
                ],
            );
        });
    }

    public function predikatFromAverage(float $avg): string
    {
        return match (true) {
            $avg >= 91 => 'Sangat Kompeten',
            $avg >= 75 => 'Kompeten',
            default => 'Cukup Kompeten',
        };
    }
}
