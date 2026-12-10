<?php

namespace App\Http\Controllers\Siswa;

use App\Events\IzinUpdated;
use App\Events\PresensiRecorded;
use App\Http\Controllers\Controller;
use App\Models\JurnalHarian;
use App\Models\Perizinan;
use App\Models\PlotingPkl;
use App\Models\Presensi;
use App\Services\GeoService;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SiswaDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $siswa = $request->user()->siswa()->with('kelas.jurusan')->firstOrFail();

        $ploting = PlotingPkl::with([
            'periode',
            'dudi',
            'guru.user',
            'pembimbingDudi',
            'rekapNilaiAkhir',
            'nilaiPkl.aspekNilai',
            'sertifikatPkl',
        ])
            ->where('siswa_id', $siswa->id)
            ->whereHas('periode', fn ($q) => $q->where('status', 'aktif'))
            ->first();

        $isAlumni = false;
        if (! $ploting) {
            $ploting = PlotingPkl::with([
                'periode',
                'dudi',
                'guru.user',
                'pembimbingDudi',
                'rekapNilaiAkhir',
                'nilaiPkl.aspekNilai',
                'sertifikatPkl',
            ])
                ->where('siswa_id', $siswa->id)
                ->latest('id')
                ->first();
            $isAlumni = (bool) $ploting;
        }

        $today = now()->toDateString();
        $todayPresensi = $ploting
            ? Presensi::where('ploting_pkl_id', $ploting->id)->whereDate('tanggal', $today)->first()
            : null;

        $presensiHistory = $ploting
            ? Presensi::where('ploting_pkl_id', $ploting->id)->orderByDesc('tanggal')->limit(30)->get()
            : collect();

        $summary = [
            'H' => $presensiHistory->whereIn('status', ['H', 'T', 'P', 'TP', 'TAM', 'TAP'])->count(),
            'T' => $presensiHistory->where('status', 'T')->count(),
            'P' => $presensiHistory->where('status', 'P')->count(),
            'TP' => $presensiHistory->where('status', 'TP')->count(),
            'TAM' => $presensiHistory->where('status', 'TAM')->count(),
            'TAP' => $presensiHistory->where('status', 'TAP')->count(),
            'IS' => $presensiHistory->whereIn('status', ['I', 'S'])->count(),
            'A' => $presensiHistory->where('status', 'A')->count(),
        ];

        $jurnals = $ploting
            ? JurnalHarian::where('ploting_pkl_id', $ploting->id)->orderByDesc('tanggal')->limit(30)->get()
            : collect();

        $perizinan = $ploting
            ? Perizinan::where('ploting_pkl_id', $ploting->id)->orderByDesc('created_at')->limit(10)->get()
            : collect();

        return Inertia::render('Siswa/Dashboard', [
            'siswa' => $siswa,
            'ploting' => $ploting,
            'isAlumni' => $isAlumni,
            'todayPresensi' => $todayPresensi,
            'presensiHistory' => $presensiHistory,
            'summary' => $summary,
            'jurnals' => $jurnals,
            'perizinan' => $perizinan,
        ]);
    }

    public function checkIn(Request $request, GeoService $geo): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $ploting = $this->activePloting($request);
        $dudi = $ploting->dudi;
        $today = now()->toDateString();

        $existing = Presensi::where('ploting_pkl_id', $ploting->id)->whereDate('tanggal', $today)->first();
        if ($existing && ($existing->jam_masuk || $existing->jam_pulang || in_array($existing->status, ['I', 'S', 'MENUNGGU_APPROVAL']))) {
            return back()->withErrors(['gps' => 'Anda sudah melakukan presensi atau memiliki izin hari ini.']);
        }

        $jamMasuk = Carbon::parse($today.' '.$dudi->jam_masuk);
        $bukaMasuk = $jamMasuk->copy()->subHour();
        $batasToleransi = $jamMasuk->copy()->addMinutes($dudi->toleransi_menit);
        $jamPulang = Carbon::parse($today.' '.$dudi->jam_pulang);

        if (now()->lt($bukaMasuk)) {
            return back()->withErrors([
                'gps' => "Presensi masuk baru dibuka pukul {$bukaMasuk->format('H:i')} WIB (1 jam sebelum jam masuk).",
            ]);
        }

        if (now()->gte($jamPulang)) {
            return back()->withErrors([
                'gps' => 'Waktu presensi masuk telah berakhir. Silakan lakukan Presensi Pulang (tercatat sebagai TAM).',
            ]);
        }

        $distance = $geo->distanceMeters(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $dudi->latitude,
            (float) $dudi->longitude,
        );

        if ($distance > $dudi->radius_meter) {
            return back()->withErrors([
                'gps' => "Posisi Anda berjarak {$distance}m dari {$dudi->nama_perusahaan} (batas maksimal {$dudi->radius_meter}m).",
            ]);
        }

        $isLate = now()->gt($batasToleransi);
        $status = $isLate ? 'T' : 'H';
        $lateMinutes = $isLate ? (int) $batasToleransi->diffInMinutes(now()) : 0;

        if ($existing) {
            $existing->update([
                'jam_masuk' => now()->format('H:i:s'),
                'lat_masuk' => $data['latitude'],
                'long_masuk' => $data['longitude'],
                'jarak_masuk_meter' => $distance,
                'status' => $status,
                'catatan' => $isLate ? "Terlambat {$lateMinutes} menit dari batas toleransi" : null,
            ]);
        } else {
            Presensi::create([
                'ploting_pkl_id' => $ploting->id,
                'tanggal' => $today,
                'jam_masuk' => now()->format('H:i:s'),
                'lat_masuk' => $data['latitude'],
                'long_masuk' => $data['longitude'],
                'jarak_masuk_meter' => $distance,
                'status' => $status,
                'catatan' => $isLate ? "Terlambat {$lateMinutes} menit dari batas toleransi" : null,
            ]);
        }

        event(new PresensiRecorded(
            $ploting->dudi_id,
            $ploting->guru_id,
            $ploting->siswa->nama_lengkap,
            $status,
            $today,
        ));

        return back()->with('success', $isLate
            ? 'Presensi masuk tercatat sebagai Terlambat (T).'
            : 'Presensi masuk berhasil tercatat (H).');
    }

    public function checkOut(Request $request, GeoService $geo): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'alasan' => ['nullable', 'string', 'max:200'],
        ]);

        $ploting = $this->activePloting($request);
        $dudi = $ploting->dudi;
        $today = now()->toDateString();

        $presensi = Presensi::where('ploting_pkl_id', $ploting->id)->whereDate('tanggal', $today)->first();
        if ($presensi && $presensi->jam_pulang) {
            return back()->withErrors(['gps' => 'Presensi pulang hari ini sudah tercatat.']);
        }
        if ($presensi && in_array($presensi->status, ['I', 'S', 'MENUNGGU_APPROVAL'])) {
            return back()->withErrors(['gps' => 'Anda sedang dalam status izin/sakit hari ini.']);
        }

        $jamPulang = Carbon::parse($today.' '.$dudi->jam_pulang);
        $isEarly = now()->lt($jamPulang);

        if ($isEarly && (! $presensi || ! $presensi->jam_masuk)) {
            return back()->withErrors(['gps' => "Belum waktunya pulang (buka {$dudi->jam_pulang} WIB). Silakan lakukan Presensi Masuk terlebih dahulu."]);
        }

        if ($isEarly && blank($data['alasan'] ?? null)) {
            return back()->withErrors(['alasan' => 'Alasan singkat wajib diisi untuk pulang lebih cepat.']);
        }

        $distance = $geo->distanceMeters(
            (float) $data['latitude'],
            (float) $data['longitude'],
            (float) $dudi->latitude,
            (float) $dudi->longitude,
        );

        if ($distance > $dudi->radius_meter) {
            return back()->withErrors([
                'gps' => "Posisi Anda berjarak {$distance}m dari DUDI (batas {$dudi->radius_meter}m).",
            ]);
        }

        $isTam = ! $presensi || ! $presensi->jam_masuk;
        if ($presensi) {
            $newStatus = $isTam
                ? 'TAM'
                : ($isEarly ? ($presensi->status === 'T' ? 'TP' : 'P') : $presensi->status);
            $catatan = $presensi->catatan;
            if ($isTam) {
                $catatan = 'Presensi pulang tanpa absen masuk (TAM)';
            } elseif ($isEarly) {
                $note = 'Pulang cepat: '.trim((string) $data['alasan']);
                $catatan = $catatan ? "{$catatan} | {$note}" : $note;
            }

            $presensi->update([
                'jam_pulang' => now()->format('H:i:s'),
                'lat_pulang' => $data['latitude'],
                'long_pulang' => $data['longitude'],
                'jarak_pulang_meter' => $distance,
                'status' => $newStatus,
                'catatan' => $catatan,
            ]);
        } else {
            $presensi = Presensi::create([
                'ploting_pkl_id' => $ploting->id,
                'tanggal' => $today,
                'jam_pulang' => now()->format('H:i:s'),
                'lat_pulang' => $data['latitude'],
                'long_pulang' => $data['longitude'],
                'jarak_pulang_meter' => $distance,
                'status' => 'TAM',
                'catatan' => 'Presensi pulang tanpa absen masuk (TAM)',
            ]);
        }

        event(new PresensiRecorded(
            $ploting->dudi_id,
            $ploting->guru_id,
            $ploting->siswa->nama_lengkap,
            $presensi->status,
            $today,
        ));

        $msg = match ($presensi->status) {
            'TAM' => 'Presensi pulang tercatat sebagai Tidak Absen Masuk (TAM).',
            'TP' => 'Presensi pulang lebih cepat tercatat sebagai Terlambat & Pulang Cepat (TP).',
            'P' => 'Presensi pulang lebih cepat tercatat sebagai Pulang Cepat (P).',
            default => 'Presensi pulang berhasil tercatat.',
        };

        return back()->with('success', $msg);
    }

    public function storeJurnal(Request $request): RedirectResponse
    {
        $yesterday = now()->subDay()->toDateString();
        $today = now()->toDateString();

        $data = $request->validate([
            'tanggal' => ['required', 'date', "after_or_equal:{$yesterday}", "before_or_equal:{$today}"],
            'judul_kegiatan' => ['required', 'string', 'max:200'],
            'deskripsi' => ['required', 'string'],
            'foto' => ['required', 'image', 'max:200'],
        ], [
            'tanggal.after_or_equal' => 'Batas pengisian jurnal maksimal H+1 pukul 23:59 WIB.',
            'foto.max' => 'Ukuran foto wajib dikompresi maksimal 200 KB.',
        ]);

        $ploting = $this->activePloting($request);
        $path = $request->file('foto')->store('jurnal', 'public');

        JurnalHarian::updateOrCreate(
            ['ploting_pkl_id' => $ploting->id, 'tanggal' => $data['tanggal']],
            [
                'judul_kegiatan' => $data['judul_kegiatan'],
                'deskripsi' => $data['deskripsi'],
                'foto_kegiatan' => $path,
                'status' => 'approved',
                'waktu_kirim' => now(),
            ],
        );

        return back()->with('success', 'Jurnal harian berhasil dikirim (Auto-Approved).');
    }

    public function storeIzin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jenis_izin' => ['required', 'in:I,S'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['required', 'string'],
            'berkas' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:200'],
        ], [
            'berkas.max' => 'Ukuran berkas bukti maksimal 200 KB.',
        ]);

        $ploting = $this->activePloting($request);
        $path = $request->file('berkas')->store('izin', 'public');

        DB::transaction(function () use ($ploting, $data, $path) {
            Perizinan::create([
                'ploting_pkl_id' => $ploting->id,
                'jenis_izin' => $data['jenis_izin'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'keterangan' => $data['keterangan'],
                'berkas_bukti' => $path,
                'status_final' => 'pending',
            ]);

            foreach (CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']) as $date) {
                $tgl = $date->toDateString();
                $exists = Presensi::where('ploting_pkl_id', $ploting->id)->whereDate('tanggal', $tgl)->exists();
                if (! $exists) {
                    Presensi::create([
                        'ploting_pkl_id' => $ploting->id,
                        'tanggal' => $tgl,
                        'status' => 'MENUNGGU_APPROVAL',
                        'catatan' => 'Menunggu approval izin '.$data['jenis_izin'],
                    ]);
                }
            }
        });

        event(new IzinUpdated(
            $ploting->dudi_id,
            $ploting->guru_id,
            $ploting->siswa->nama_lengkap,
            'pending',
        ));

        return back()->with('success', 'Pengajuan izin dikirim dan menunggu approval DUDI & Guru.');
    }

    private function activePloting(Request $request): PlotingPkl
    {
        $siswa = $request->user()->siswa()->firstOrFail();

        return PlotingPkl::with('dudi')
            ->where('siswa_id', $siswa->id)
            ->where('status', 'aktif')
            ->whereHas('periode', fn ($q) => $q->where('status', 'aktif'))
            ->firstOrFail();
    }
}
