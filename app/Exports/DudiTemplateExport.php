<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DudiTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'nama_perusahaan',
            'bidang_usaha',
            'alamat',
            'latitude',
            'longitude',
            'radius_meter',
            'jam_masuk',
            'jam_pulang',
            'toleransi_menit',
            'hari_kerja',
            'nama_pic',
            'kontak_pic',
        ];
    }

    public function array(): array
    {
        return [
            [
                'PT Contoh Industri Sragen',
                'Teknologi Informasi',
                'Jl. Raya Sukowati No. 100, Sragen',
                '-7.424500',
                '111.022100',
                100,
                '08:00',
                '17:00',
                15,
                5,
                'Bapak Budi',
                '081299887766',
            ],
        ];
    }
}
