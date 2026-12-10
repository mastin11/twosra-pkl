<?php

namespace App\Exports;

use App\Models\AspekNilai;
use App\Models\PlotingPkl;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RekapNilaiExport implements FromArray, WithHeadings
{
    public function __construct(
        private int $jurusanId,
        private int $periodeId,
    ) {}

    public function headings(): array
    {
        $aspekNames = AspekNilai::aktif()->pluck('nama_aspek')->all();

        return ['NISN', 'Nama Siswa', 'Kelas', 'DUDI', ...$aspekNames, 'Rata-Rata', 'Predikat', 'Override'];
    }

    public function array(): array
    {
        $aspekIds = AspekNilai::aktif()->pluck('id')->all();

        $plotings = PlotingPkl::with(['siswa.kelas', 'dudi', 'nilaiPkl', 'rekapNilaiAkhir'])
            ->where('periode_id', $this->periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $this->jurusanId))
            ->get();

        $rows = [];
        foreach ($plotings as $p) {
            $nilaiMap = $p->nilaiPkl->keyBy('aspek_nilai_id');
            $scores = array_map(fn ($id) => $nilaiMap->get($id)?->nilai_angka ?? '-', $aspekIds);

            $rows[] = [
                $p->siswa->nisn,
                $p->siswa->nama_lengkap,
                $p->siswa->kelas->nama_kelas,
                $p->dudi->nama_perusahaan,
                ...$scores,
                $p->rekapNilaiAkhir?->nilai_rata_rata ?? '-',
                $p->rekapNilaiAkhir?->predikat ?? '-',
                $p->rekapNilaiAkhir?->is_override ? 'Ya' : 'Tidak',
            ];
        }

        return $rows;
    }
}
