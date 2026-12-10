<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $table = 'jurusan';

    protected $fillable = [
        'kode_jurusan',
        'nama_jurusan',
        'deskripsi',
    ];

    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public function koordinatorJurusan(): HasMany
    {
        return $this->hasMany(KoordinatorJurusan::class);
    }

    public function dudi(): BelongsToMany
    {
        return $this->belongsToMany(Dudi::class, 'dudi_jurusan')->withTimestamps();
    }
}
