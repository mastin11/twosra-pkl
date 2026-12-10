<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JurnalHarian extends Model
{
    protected $table = 'jurnal_harian';

    protected $fillable = [
        'ploting_pkl_id',
        'tanggal',
        'judul_kegiatan',
        'deskripsi',
        'foto_kegiatan',
        'status',
        'waktu_kirim',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'waktu_kirim' => 'datetime',
        ];
    }

    public function plotingPkl(): BelongsTo
    {
        return $this->belongsTo(PlotingPkl::class);
    }
}
