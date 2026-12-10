<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AspekNilai extends Model
{
    protected $table = 'aspek_nilai';

    protected $fillable = [
        'nama_aspek',
        'kategori',
        'urutan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('urutan');
    }

    public function nilaiPkl(): HasMany
    {
        return $this->hasMany(NilaiPkl::class);
    }
}
