<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Sertifikat PKL — SMKN 2 Sragen</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 24px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; max-width: 480px; width: 100%; padding: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
        .badge { display: inline-block; background: #d1fae5; color: #065f46; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 6px; }
        h1 { font-size: 18px; margin: 12px 0 4px 0; }
        p.sub { font-size: 12px; color: #64748b; margin: 0 0 16px 0; }
        .row { display: flex; justify-content: space-between; border-top: 1px solid #f1f5f9; padding: 8px 0; font-size: 13px; }
        .label { color: #64748b; }
        .val { font-weight: 700; text-align: right; }
    </style>
</head>
<body>
<div class="card">
    <span class="badge">TERVERIFIKASI ASLI • SMKN 2 SRAGEN</span>
    <h1>Sertifikat PKL Valid</h1>
    <p class="sub">Nomor: {{ $sertifikat->nomor_sertifikat }}</p>

    <div class="row"><span class="label">Nama Siswa</span><span class="val">{{ $sertifikat->plotingPkl->siswa->nama_lengkap }}</span></div>
    <div class="row"><span class="label">NISN</span><span class="val">{{ $sertifikat->plotingPkl->siswa->nisn }}</span></div>
    <div class="row"><span class="label">Jurusan</span><span class="val">{{ $sertifikat->plotingPkl->siswa->kelas->jurusan->nama_jurusan }}</span></div>
    <div class="row"><span class="label">DUDI Mitra</span><span class="val">{{ $sertifikat->plotingPkl->dudi->nama_perusahaan }}</span></div>
    <div class="row"><span class="label">Predikat</span><span class="val">{{ $sertifikat->plotingPkl->rekapNilaiAkhir->predikat ?? '-' }}</span></div>
    <div class="row"><span class="label">Tanggal Terbit</span><span class="val">{{ $sertifikat->tanggal_terbit->format('d M Y') }}</span></div>
</div>
</body>
</html>
