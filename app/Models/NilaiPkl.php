<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NilaiPkl extends Model
{
    protected $table = 'nilai_pkl';

    protected $fillable = [
        'ploting_pkl_id',
        'aspek_nilai_id',
        'nilai_angka',
    ];

    protected function casts(): array
    {
        return [
            'nilai_angka' => 'decimal:2',
        ];
    }

    public function plotingPkl(): BelongsTo
    {
        return $this->belongsTo(PlotingPkl::class);
    }

    public function aspekNilai(): BelongsTo
    {
        return $this->belongsTo(AspekNilai::class);
    }
}
