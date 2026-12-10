<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SiswaTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'nisn',
            'nama_lengkap',
            'kelas',
            'jenis_kelamin',
            'tempat_lahir',
            'tanggal_lahir',
            'no_hp',
        ];
    }

    public function array(): array
    {
        return [
            [
                '0084990001',
                'Contoh Siswa Pertama',
                'XI TKJ 1',
                'L',
                'Sragen',
                '2009-05-14',
                '081234567890',
            ],
        ];
    }
}
