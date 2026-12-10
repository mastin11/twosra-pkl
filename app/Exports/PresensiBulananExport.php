<?php

namespace App\Exports;

use App\Models\PlotingPkl;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PresensiBulananExport implements FromArray, WithHeadings
{
    private int $daysInMonth;

    public function __construct(
        private int $jurusanId,
        private int $periodeId,
        private string $bulan,
    ) {
        $this->daysInMonth = Carbon::parse($this->bulan.'-01')->daysInMonth;
    }

    public function headings(): array
    {
        $days = range(1, $this->daysInMonth);

        return ['NISN', 'Nama Siswa', 'Kelas', 'DUDI', ...$days, 'H (Total)', 'T', 'P', 'TP', 'TAM', 'TAP', 'I/S', 'A'];
    }

    public function array(): array
    {
        $start = Carbon::parse($this->bulan.'-01')->startOfMonth()->toDateString();
        $end = Carbon::parse($this->bulan.'-01')->endOfMonth()->toDateString();

        $plotings = PlotingPkl::with([
            'siswa.kelas',
            'dudi',
            'presensi' => fn ($q) => $q->whereBetween('tanggal', [$start, $end]),
        ])
            ->where('periode_id', $this->periodeId)
            ->whereHas('siswa.kelas', fn ($q) => $q->where('jurusan_id', $this->jurusanId))
            ->get();

        $rows = [];
        foreach ($plotings as $p) {
            $byDay = $p->presensi->keyBy(fn ($item) => Carbon::parse($item->tanggal)->day);
            $dayCells = [];
            $counts = ['H' => 0, 'T' => 0, 'P' => 0, 'TP' => 0, 'TAM' => 0, 'TAP' => 0, 'IS' => 0, 'A' => 0];

            for ($d = 1; $d <= $this->daysInMonth; $d++) {
                $status = $byDay->get($d)?->status ?? '-';
                $dayCells[] = $status;
                if (in_array($status, ['H', 'T', 'P', 'TP', 'TAM', 'TAP'], true)) {
                    $counts['H']++;
                }
                if ($status === 'T') $counts['T']++;
                elseif ($status === 'P') $counts['P']++;
                elseif ($status === 'TP') $counts['TP']++;
                elseif ($status === 'TAM') $counts['TAM']++;
                elseif ($status === 'TAP') $counts['TAP']++;
                elseif (in_array($status, ['I', 'S'], true)) $counts['IS']++;
                elseif ($status === 'A') $counts['A']++;
            }

            $rows[] = [
                $p->siswa->nisn,
                $p->siswa->nama_lengkap,
                $p->siswa->kelas->nama_kelas,
                $p->dudi->nama_perusahaan,
                ...$dayCells,
                $counts['H'],
                $counts['T'],
                $counts['P'],
                $counts['TP'],
                $counts['TAM'],
                $counts['TAP'],
                $counts['IS'],
                $counts['A'],
            ];
        }

        return $rows;
    }
}
