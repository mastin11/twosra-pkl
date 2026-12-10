<?php

namespace App\Exports;

use App\Models\PlotingPkl;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class RekapPlotingExport implements FromArray, WithHeadings
{
    public function __construct(
        private int $jurusanId,
        private int $periodeId,
    ) {}

    public function headings(): array
    {
        return ['No', 'NISN', 'Nama Siswa', 'Kelas', 'DUDI Mitra', 'Alamat DUDI', 'Guru Pembimbing', 'Status'];
    }

    public function array(): array
    {
        $plotings = PlotingPkl::with(['siswa.kelas', 'dudi', 'guru'])
            ->where('periode_id', $this->periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $this->jurusanId))
            ->get();

        $rows = [];
        foreach ($plotings as $idx => $p) {
            $rows[] = [
                $idx + 1,
                $p->siswa?->nisn ?? '-',
                $p->siswa?->nama_lengkap ?? '-',
                $p->siswa?->kelas?->nama_kelas ?? '-',
                $p->dudi?->nama_perusahaan ?? '-',
                $p->dudi?->alamat ?? '-',
                $p->guru?->nama_lengkap ?? '-',
                strtoupper($p->status ?? 'aktif'),
            ];
        }

        return $rows;
    }
}
