<?php

namespace App\Console\Commands;

use App\Models\HariLibur;
use App\Models\PeriodePkl;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Console\Command;

class EvaluasiPresensiHarian extends Command
{
    protected $signature = 'pkl:evaluasi-presensi {--date= : Tanggal evaluasi (YYYY-MM-DD)}';

    protected $description = 'Evaluasi presensi harian pukul 23:59 WIB (TAP otomatis, Alpa, & Libur)';

    public function handle(): int
    {
        $dateStr = $this->option('date') ?: now('Asia/Jakarta')->toDateString();
        $date = Carbon::parse($dateStr, 'Asia/Jakarta');

        $periodeAktif = PeriodePkl::aktif()->first();
        if (! $periodeAktif) {
            $this->info('Tidak ada periode PKL aktif.');

            return self::SUCCESS;
        }

        if ($date->lt($periodeAktif->tanggal_mulai) || $date->gt($periodeAktif->tanggal_selesai)) {
            $this->info("Tanggal {$dateStr} di luar rentang periode aktif.");

            return self::SUCCESS;
        }

        $liburGlobal = HariLibur::whereDate('tanggal', $dateStr)->whereNull('dudi_id')->exists();
        $liburDudiIds = HariLibur::whereDate('tanggal', $dateStr)->whereNotNull('dudi_id')->pluck('dudi_id')->all();

        $plotings = PlotingPkl::with('dudi')
            ->where('periode_id', $periodeAktif->id)
            ->where('status', 'aktif')
            ->get();

        $countTap = 0;
        $countAlpa = 0;
        $countLibur = 0;

        foreach ($plotings as $ploting) {
            $dudi = $ploting->dudi;
            $dow = $date->dayOfWeekIso; // 1=Mon .. 7=Sun
            $isOffDay = $dow === 7 || ($dudi->hari_kerja <= 5 && $dow === 6);
            $isHoliday = $liburGlobal || $isOffDay || in_array($dudi->id, $liburDudiIds, true);

            $presensi = Presensi::where('ploting_pkl_id', $ploting->id)
                ->whereDate('tanggal', $dateStr)
                ->first();

            if ($presensi) {
                if ($presensi->jam_masuk && ! $presensi->jam_pulang && in_array($presensi->status, ['H', 'T'], true)) {
                    $presensi->update(['status' => 'TAP']);
                    $countTap++;
                }

                continue;
            }

            Presensi::create([
                'ploting_pkl_id' => $ploting->id,
                'tanggal' => $dateStr,
                'status' => $isHoliday ? 'L' : 'A',
                'catatan' => $isHoliday ? 'Hari libur otomatis' : 'Tanpa keterangan (Cron 23:59 WIB)',
            ]);

            $isHoliday ? $countLibur++ : $countAlpa++;
        }

        $this->info("Evaluasi {$dateStr} selesai: TAP={$countTap}, Alpa={$countAlpa}, Libur={$countLibur}");

        return self::SUCCESS;
    }
}
