<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunjunganDudi extends Model
{
    protected $table = 'kunjungan_dudi';

    protected $fillable = [
        'periode_id',
        'guru_id',
        'dudi_id',
        'tanggal_visit',
        'tahap_visit',
        'catatan_evaluasi',
        'kendala',
        'foto_visit',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_visit' => 'date',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodePkl::class, 'periode_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    public function dudi(): BelongsTo
    {
        return $this->belongsTo(Dudi::class);
    }
}
