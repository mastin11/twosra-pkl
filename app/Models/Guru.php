<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guru extends Model
{
    protected $table = 'guru';

    protected $fillable = [
        'user_id',
        'nip',
        'nama_lengkap',
        'no_hp_guru',
        'gelar_depan',
        'gelar_belakang',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function koordinatorJurusan(): HasMany
    {
        return $this->hasMany(KoordinatorJurusan::class);
    }

    public function plotingPkl(): HasMany
    {
        return $this->hasMany(PlotingPkl::class);
    }

    public function kunjunganDudi(): HasMany
    {
        return $this->hasMany(KunjunganDudi::class);
    }
}
