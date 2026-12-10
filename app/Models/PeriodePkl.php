<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePkl extends Model
{
    protected $table = 'periode_pkl';

    protected $fillable = [
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'diarsipkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diarsipkan_pada' => 'datetime',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function koordinatorJurusan(): HasMany
    {
        return $this->hasMany(KoordinatorJurusan::class, 'periode_id');
    }

    public function plotingPkl(): HasMany
    {
        return $this->hasMany(PlotingPkl::class, 'periode_id');
    }

    public function kunjunganDudi(): HasMany
    {
        return $this->hasMany(KunjunganDudi::class, 'periode_id');
    }
}
