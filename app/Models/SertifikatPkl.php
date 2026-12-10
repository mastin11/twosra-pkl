<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SertifikatPkl extends Model
{
    protected $table = 'sertifikat_pkl';

    protected $fillable = [
        'ploting_pkl_id',
        'nomor_sertifikat',
        'kode_qr_hash',
        'file_pdf_path',
        'tanggal_terbit',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
        ];
    }

    public function plotingPkl(): BelongsTo
    {
        return $this->belongsTo(PlotingPkl::class);
    }
}
