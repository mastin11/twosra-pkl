<?php

namespace App\Services;

use App\Events\IzinUpdated;
use App\Models\Perizinan;
use App\Models\Presensi;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class IzinApprovalService
{
    public function applyDecision(Perizinan $izin, string $actor, string $decision, ?string $catatan = null): void
    {
        DB::transaction(function () use ($izin, $actor, $decision, $catatan) {
            if ($actor === 'dudi') {
                $izin->approval_dudi = $decision;
                $izin->catatan_dudi = $catatan;
            } else {
                $izin->approval_sekolah = $decision;
                $izin->catatan_sekolah = $catatan;
            }

            if ($izin->approval_dudi === 'ditolak' || $izin->approval_sekolah === 'ditolak') {
                $izin->status_final = 'ditolak';
                $izin->save();

                // Hapus placeholder MENUNGGU_APPROVAL agar dievaluasi ulang jika perlu
                Presensi::where('ploting_pkl_id', $izin->ploting_pkl_id)
                    ->whereBetween('tanggal', [$izin->tanggal_mulai->toDateString(), $izin->tanggal_selesai->toDateString()])
                    ->where('status', 'MENUNGGU_APPROVAL')
                    ->delete();

                return;
            }

            if ($izin->approval_dudi === 'disetujui' && $izin->approval_sekolah === 'disetujui') {
                $izin->status_final = 'disetujui';
                $izin->disetujui_pada = now();
                $izin->save();

                $period = CarbonPeriod::create($izin->tanggal_mulai, $izin->tanggal_selesai);
                foreach ($period as $date) {
                    $tgl = $date->toDateString();
                    $presensi = Presensi::where('ploting_pkl_id', $izin->ploting_pkl_id)
                        ->whereDate('tanggal', $tgl)
                        ->first();

                    if ($presensi) {
                        $presensi->update([
                            'status' => $izin->jenis_izin,
                            'catatan' => 'Disetujui DUDI & Sekolah: '.$izin->keterangan,
                        ]);
                    } else {
                        Presensi::create([
                            'ploting_pkl_id' => $izin->ploting_pkl_id,
                            'tanggal' => $tgl,
                            'status' => $izin->jenis_izin,
                            'catatan' => 'Disetujui DUDI & Sekolah: '.$izin->keterangan,
                        ]);
                    }
                }

                return;
            }

            $izin->save();
        });

        $ploting = $izin->plotingPkl;
        if ($ploting) {
            event(new IzinUpdated(
                $ploting->dudi_id,
                $ploting->guru_id,
                $ploting->siswa->nama_lengkap,
                $izin->status_final,
            ));
        }
    }
}
