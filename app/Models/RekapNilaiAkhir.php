<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekapNilaiAkhir extends Model
{
    protected $table = 'rekap_nilai_akhir';

    protected $fillable = [
        'ploting_pkl_id',
        'nilai_rata_rata',
        'predikat',
        'catatan_dudi',
        'dinilai_oleh_id',
        'is_override',
        'waktu_penilaian',
    ];

    protected function casts(): array
    {
        return [
            'nilai_rata_rata' => 'decimal:2',
            'is_override' => 'boolean',
            'waktu_penilaian' => 'datetime',
        ];
    }

    public function plotingPkl(): BelongsTo
    {
        return $this->belongsTo(PlotingPkl::class);
    }

    public function dinilaiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dinilai_oleh_id');
    }
}
