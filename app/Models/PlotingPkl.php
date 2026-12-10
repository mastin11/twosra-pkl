<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PlotingPkl extends Model
{
    protected $table = 'ploting_pkl';

    protected $fillable = [
        'periode_id',
        'siswa_id',
        'dudi_id',
        'guru_id',
        'pembimbing_dudi_id',
        'status',
    ];

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePkl::class, 'periode_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function pembimbingDudi(): BelongsTo
    {
        return $this->belongsTo(PembimbingDudi::class);
    }

    public function presensi(): HasMany
    {
        return $this->hasMany(Presensi::class);
    }

    public function jurnalHarian(): HasMany
    {
        return $this->hasMany(JurnalHarian::class);
    }

    public function perizinan(): HasMany
    {
        return $this->hasMany(Perizinan::class);
    }

    public function nilaiPkl(): HasMany
    {
        return $this->hasMany(NilaiPkl::class);
    }

    public function rekapNilaiAkhir(): HasOne
    {
        return $this->hasOne(RekapNilaiAkhir::class);
    }

    public function sertifikatPkl(): HasOne
    {
        return $this->hasOne(SertifikatPkl::class);
    }
}
