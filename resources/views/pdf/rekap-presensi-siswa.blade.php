<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Presensi PKL Per Siswa</title>
    <style>
        @page { margin: 14mm 14mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; }
        .page-break { page-break-after: always; }
        .header { border-bottom: 2px solid #12372A; padding-bottom: 6px; margin-bottom: 10px; }
        .header h1 { margin: 0; font-size: 13px; color: #12372A; }
        .header p { margin: 2px 0 0; font-size: 9px; color: #475569; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9px; }
        .info-table td { padding: 3px 6px; vertical-align: top; }
        .info-label { width: 115px; color: #64748b; font-weight: bold; }
        .month-box { margin-bottom: 12px; border: 1px solid #cbd5e1; border-radius: 4px; padding: 7px 9px; }
        .month-title { font-size: 10px; font-weight: bold; color: #12372A; margin: 0 0 6px; }
        .cal-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; table-layout: fixed; }
        .cal-table th, .cal-table td { border: 1px solid #cbd5e1; text-align: center; padding: 3px 1px; font-size: 8px; }
        .cal-table th { background-color: #EEF6F0; color: #12372A; font-weight: bold; }
        .sun { background-color: #fef2f2; color: #b91c1c; }
        .sat-off { background-color: #f1f5f9; color: #64748b; }
        .st-h { color: #047857; font-weight: bold; }
        .st-warn { color: #b45309; font-weight: bold; }
        .st-is { color: #0369a1; font-weight: bold; }
        .st-a { color: #be123c; font-weight: bold; }
        .summary-table { width: 100%; border-collapse: collapse; font-size: 8.5px; }
        .summary-table th, .summary-table td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: center; }
        .summary-table th { background-color: #f8fafc; color: #334155; }
        .legend { font-size: 8px; color: #64748b; margin-top: 6px; }
    </style>
</head>
<body>
    @foreach($records as $idx => $item)
        @php($p = $item['ploting'])
        <div class="{{ !$loop->last ? 'page-break' : '' }}">
            <div class="header">
                <h1>REKAPITULASI PRESENSI KEHADIRAN PKL — SMKN 2 SRAGEN</h1>
                <p>{{ $periode->nama_periode }} • Jurusan {{ $jurusan->nama_jurusan }} ({{ $jurusan->kode_jurusan }})</p>
            </div>

            <table class="info-table">
                <tr>
                    <td class="info-label">Nama Siswa</td>
                    <td>: <strong>{{ $p->siswa?->nama_lengkap ?? '-' }}</strong></td>
                    <td class="info-label">DUDI Mitra</td>
                    <td>: <strong>{{ $p->dudi?->nama_perusahaan ?? '-' }}</strong> ({{ $p->dudi?->hari_kerja ?? 5 }} HK)</td>
                </tr>
                <tr>
                    <td class="info-label">NISN / Kelas</td>
                    <td>: {{ $p->siswa?->nisn ?? '-' }} / {{ $p->siswa?->kelas?->nama_kelas ?? '-' }}</td>
                    <td class="info-label">Alamat DUDI</td>
                    <td>: {{ $p->dudi?->alamat ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="info-label">Guru Pembimbing</td>
                    <td>: {{ $p->guru?->user?->name ?? $p->guru?->nama_lengkap ?? '-' }}</td>
                    <td class="info-label">Pembimbing DUDI</td>
                    <td>: {{ $p->pembimbingDudi?->nama_lengkap ?? $p->dudi?->nama_pic ?? '-' }}</td>
                </tr>
            </table>

            @foreach($item['months'] as $m)
                <div class="month-box">
                    <p class="month-title">Bulan: {{ $m['label'] }}</p>

                    @foreach(array_chunk($m['days'], 16) as $chunk)
                        <table class="cal-table">
                            <thead>
                                <tr>
                                    @foreach($chunk as $d)
                                        <th class="{{ $d['is_holiday'] ? 'sun' : ($d['is_off'] ? 'sat-off' : '') }}">
                                            {{ $d['day'] }}<br>{{ $d['day_short'] }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    @foreach($chunk as $d)
                                        @php($st = $d['status'])
                                        <td class="{{ $d['is_holiday'] ? 'sun' : ($d['is_off'] ? 'sat-off' : '') }}">
                                            @if($st === 'H')
                                                <span class="st-h">H</span>
                                            @elseif(in_array($st, ['T', 'P', 'TP', 'TAM', 'TAP']))
                                                <span class="st-warn">{{ $st }}</span>
                                            @elseif(in_array($st, ['I', 'S']))
                                                <span class="st-is">{{ $st }}</span>
                                            @elseif($st === 'A')
                                                <span class="st-a">A</span>
                                            @else
                                                <span>{{ $st }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    @endforeach

                    <table class="summary-table">
                        <thead>
                            <tr>
                                <th>Total Hadir (H)</th>
                                <th>Telat (T)</th>
                                <th>Pulang Cepat (P)</th>
                                <th>Telat+Cepat (TP)</th>
                                <th>TAM</th>
                                <th>TAP</th>
                                <th>Izin (I)</th>
                                <th>Sakit (S)</th>
                                <th>Alpa (A)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong class="st-h">{{ $m['counts']['H_TOTAL'] }}</strong></td>
                                <td>{{ $m['counts']['T'] }}</td>
                                <td>{{ $m['counts']['P'] }}</td>
                                <td>{{ $m['counts']['TP'] }}</td>
                                <td>{{ $m['counts']['TAM'] }}</td>
                                <td>{{ $m['counts']['TAP'] }}</td>
                                <td><strong class="st-is">{{ $m['counts']['I'] }}</strong></td>
                                <td><strong class="st-is">{{ $m['counts']['S'] }}</strong></td>
                                <td><strong class="st-a">{{ $m['counts']['A'] }}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            @endforeach

            <p class="legend">
                Keterangan: <strong>Total Hadir (H)</strong> = H + T + P + TP + TAM + TAP • <strong>L</strong> = Libur (Minggu / Libur Nasional / Sabtu 5 HK).
                Dicetak pada {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
            </p>
        </div>
    @endforeach
</body>
</html>
