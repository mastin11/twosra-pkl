<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Ploting PKL</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 2px solid #12372A; padding-bottom: 8px; margin-bottom: 12px; }
        .header h1 { margin: 0; font-size: 15px; color: #12372A; }
        .header p { margin: 2px 0 0; font-size: 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background-color: #EEF6F0; color: #12372A; font-weight: bold; text-align: left; padding: 6px 8px; border: 1px solid #cbd5e1; font-size: 9px; text-transform: uppercase; }
        td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .footer { margin-top: 12px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <h1>REKAP PLOTING SISWA &amp; GURU PEMBIMBING PKL — SMKN 2 SRAGEN</h1>
        <p>
            Jurusan: <strong>{{ $jurusan->nama_jurusan }} ({{ $jurusan->kode_jurusan }})</strong>
            &nbsp;|&nbsp;
            Periode: <strong>{{ $periode->nama_periode }}</strong>
            &nbsp;|&nbsp;
            Total Terploting: <strong>{{ $plotings->count() }} Siswa</strong>
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 28px;">No</th>
                <th style="width: 85px;">NISN</th>
                <th>Nama Siswa</th>
                <th style="width: 80px;">Kelas</th>
                <th>DUDI Mitra</th>
                <th>Guru Pembimbing</th>
                <th class="text-center" style="width: 55px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($plotings as $i => $p)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $p->siswa?->nisn ?? '-' }}</td>
                    <td><strong>{{ $p->siswa?->nama_lengkap ?? '-' }}</strong></td>
                    <td>{{ $p->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                    <td>{{ $p->dudi?->nama_perusahaan ?? '-' }}</td>
                    <td>{{ $p->guru?->nama_lengkap ?? '-' }}</td>
                    <td class="text-center">{{ strtoupper($p->status ?? 'aktif') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Belum ada siswa yang terploting pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Dicetak pada {{ now()->format('d/m/Y H:i') }} WIB
    </div>
</body>
</html>
