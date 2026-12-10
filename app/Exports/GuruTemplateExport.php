<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GuruTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return [
            'nip',
            'gelar_depan',
            'nama_lengkap',
            'gelar_belakang',
            'email',
            'no_hp',
        ];
    }

    public function array(): array
    {
        return [
            [
                '199001012020011001',
                '',
                'Contoh Guru Pertama',
                'S.Kom.',
                'contoh.guru@smkn2sragen.sch.id',
                '081234567899',
            ],
        ];
    }
}
