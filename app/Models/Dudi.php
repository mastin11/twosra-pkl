<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dudi extends Model
{
    protected $table = 'dudi';

    protected $fillable = [
        'nama_perusahaan',
        'bidang_usaha',
        'alamat',
        'latitude',
        'longitude',
        'radius_meter',
        'jam_masuk',
        'jam_pulang',
        'toleransi_menit',
        'hari_kerja',
        'nama_pic',
        'kontak_pic',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'is_active' => 'boolean',
        ];
    }

    public function pembimbingDudi(): HasMany
    {
        return $this->hasMany(PembimbingDudi::class);
    }

    public function plotingPkl(): HasMany
    {
        return $this->hasMany(PlotingPkl::class);
    }

    public function jurusan(): BelongsToMany
    {
        return $this->belongsToMany(Jurusan::class, 'dudi_jurusan')->withTimestamps();
    }

    public function kunjunganDudi(): HasMany
    {
        return $this->hasMany(KunjunganDudi::class);
    }

    public function hariLibur(): HasMany
    {
        return $this->hasMany(HariLibur::class);
    }
}
