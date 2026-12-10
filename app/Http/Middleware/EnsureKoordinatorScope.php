<?php

namespace App\Http\Middleware;

use App\Models\KoordinatorJurusan;
use App\Models\PeriodePkl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureKoordinatorScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $guruId = $user?->guru?->id;
        $periodeAktif = PeriodePkl::aktif()->first();

        if (! $guruId || ! $periodeAktif) {
            abort(403, 'Akses Koordinator membutuhkan periode PKL aktif dan profil guru yang valid.');
        }

        $koordinator = KoordinatorJurusan::where('periode_id', $periodeAktif->id)
            ->where('guru_id', $guruId)
            ->first();

        if (! $koordinator) {
            abort(403, 'Anda tidak ditugaskan sebagai Koordinator Jurusan pada periode aktif.');
        }

        $request->attributes->set('koordinator_jurusan_id', $koordinator->jurusan_id);
        $request->attributes->set('periode_aktif_id', $periodeAktif->id);

        return $next($request);
    }
}
