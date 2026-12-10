<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Presensi extends Model
{
    protected $table = 'presensi';

    protected $fillable = [
        'ploting_pkl_id',
        'tanggal',
        'jam_masuk',
        'jam_pulang',
        'lat_masuk',
        'long_masuk',
        'jarak_masuk_meter',
        'lat_pulang',
        'long_pulang',
        'jarak_pulang_meter',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'lat_masuk' => 'decimal:8',
            'long_masuk' => 'decimal:8',
            'jarak_masuk_meter' => 'decimal:2',
            'lat_pulang' => 'decimal:8',
            'long_pulang' => 'decimal:8',
            'jarak_pulang_meter' => 'decimal:2',
        ];
    }

    public function plotingPkl(): BelongsTo
    {
        return $this->belongsTo(PlotingPkl::class);
    }
}
