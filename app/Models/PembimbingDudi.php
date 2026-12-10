<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PembimbingDudi extends Model
{
    protected $table = 'pembimbing_dudi';

    protected $fillable = [
        'user_id',
        'dudi_id',
        'nama_lengkap',
        'jabatan',
        'no_hp',
        'is_pic_utama',
    ];

    protected function casts(): array
    {
        return [
            'is_pic_utama' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }

    public function plotingPkl(): HasMany
    {
        return $this->hasMany(PlotingPkl::class);
    }
}
