<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  @page { size: A4 portrait; margin: 14mm; }
  body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 10.5pt; margin: 0; }
  .page { border: 1.5pt solid #1e293b; padding: 14mm 12mm; min-height: 242mm; position: relative; box-sizing: border-box; }
  .page-break { page-break-after: always; }
  .top-meta { width: 100%; font-size: 8.5pt; font-weight: bold; margin-bottom: 8mm; }
  .top-meta td.right { text-align: right; }
  .title-script { font-family: DejaVu Serif, serif; font-style: italic; font-size: 26pt; font-weight: bold; text-align: center; margin: 0; }
  .title-main { font-size: 14pt; font-weight: bold; text-align: center; margin: 2px 0; letter-spacing: 0.5px; }
  .subtitle-en { font-size: 9pt; font-style: italic; text-align: center; color: #475569; margin: 0 0 4px 0; }
  .nomor { text-align: center; font-size: 9.5pt; font-weight: bold; margin-bottom: 6mm; }
  .given-to { text-align: center; font-size: 9.5pt; margin-bottom: 4mm; }
  .id-table { width: 88%; margin: 0 auto 6mm auto; border-collapse: collapse; font-size: 9.5pt; }
  .id-table td { padding: 2.5px 4px; vertical-align: top; }
  .id-table .en { display: block; font-size: 7.5pt; font-style: italic; color: #64748b; }
  .statement { text-align: center; font-size: 9.5pt; line-height: 1.45; margin-bottom: 7mm; }
  .dudi-name { font-size: 13pt; font-weight: bold; text-transform: uppercase; margin: 4px 0 2px 0; }
  .predikat-box { font-size: 11pt; font-weight: bold; text-transform: uppercase; margin-top: 4px; color: #065f46; }
  .sign-table { width: 100%; margin-top: 8mm; text-align: center; font-size: 9pt; }
  .sign-table td { width: 33.3%; vertical-align: bottom; }
  .foto-box { width: 28mm; height: 36mm; border: 1pt solid #64748b; margin: 0 auto; line-height: 36mm; font-size: 8pt; color: #94a3b8; }
  .qr-corner { position: absolute; right: 12mm; bottom: 8mm; text-align: center; font-size: 6.5pt; color: #64748b; }
  .score-table { width: 100%; border-collapse: collapse; margin-top: 5mm; font-size: 9pt; }
  .score-table th { background: #1e293b; color: #ffffff; padding: 6px; border: 1pt solid #1e293b; }
  .score-table td { border: 1pt solid #1e293b; padding: 4.5px 6px; }
  .score-table tr.section td { background: #e2e8f0; font-weight: bold; }
  .rules { font-size: 7.5pt; color: #334155; margin-top: 4mm; line-height: 1.4; }
  .sign-back { text-align: right; margin-top: 10mm; font-size: 9.5pt; }
</style>
</head>
<body>

{{-- HALAMAN 1: DEPAN --}}
<div class="page page-break">
  <table class="top-meta">
    <tr>
      <td>No_Urut : {{ str_pad((string) $ploting->id, 3, '0', STR_PAD_LEFT) }}</td>
      <td class="right">SMK NEGERI 2 SRAGEN</td>
    </tr>
  </table>

  <p class="title-script">Sertifikat</p>
  <p class="title-main">PRAKTEK KERJA LAPANGAN (PKL)</p>
  <p class="subtitle-en">On The Job Training</p>
  <p class="nomor">Nomor : {{ $sertifikat->nomor_sertifikat }}</p>

  <p class="given-to">Diberikan kepada :: <span class="subtitle-en" style="display:inline;">Given to ::</span></p>

  <table class="id-table">
    <tr>
      <td style="width: 44%;"><strong>Nama Siswa</strong><span class="en">Student Name</span></td>
      <td style="width: 4%;">:</td>
      <td><strong>{{ $ploting->siswa->nama_lengkap }}</strong></td>
    </tr>
    <tr>
      <td><strong>Nomor Induk Siswa Nasional</strong><span class="en">National Student Number</span></td>
      <td>:</td>
      <td><strong>{{ $ploting->siswa->nisn }}</strong></td>
    </tr>
    <tr>
      <td><strong>Tempat / Tanggal Lahir</strong><span class="en">Place and Date of Birth</span></td>
      <td>:</td>
      <td>{{ $ploting->siswa->tempat_lahir ?? 'Sragen' }}, {{ $ploting->siswa->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td>
    </tr>
    <tr>
      <td><strong>Program Keahlian</strong><span class="en">Expertise Program</span></td>
      <td>:</td>
      <td><strong>{{ $ploting->siswa->kelas->jurusan->nama_jurusan }}</strong></td>
    </tr>
    <tr>
      <td><strong>Asal Sekolah</strong><span class="en">School of Origin</span></td>
      <td>:</td>
      <td><strong>SMK NEGERI 2 SRAGEN</strong></td>
    </tr>
  </table>

  <div class="statement">
    Telah menyelesaikan kegiatan Praktek Kerja Lapangan (PKL)<br>
    <span class="subtitle-en">Has successfully completed On the Job Training</span><br>
    terhitung mulai <strong>{{ $ploting->periode->tanggal_mulai->format('d M Y') }} s/d {{ $ploting->periode->tanggal_selesai->format('d M Y') }}</strong><br>
    di Industri Dunia Kerja (IDUKA) :
    <div class="dudi-name">{{ $ploting->dudi->nama_perusahaan }}</div>
    <div style="font-size: 8.5pt; color: #475569;">{{ $ploting->dudi->alamat }}</div>
    <br>
    Atas Nama SMK Negeri 2 Sragen dan Industri Dunia Kerja (IDUKA)<br>
    menerangkan yang bersangkutan :
    <div class="predikat-box">{{ $ploting->rekapNilaiAkhir->predikat }}</div>
  </div>

  <table class="sign-table">
    <tr>
      <td>
        Kepala Sekolah<br>SMK Negeri 2 Sragen<br><br><br><br>
        ___________________________<br>
        NIP. : .............................
      </td>
      <td>
        <div class="foto-box">foto 3X4</div>
      </td>
      <td>
        Sragen, {{ $sertifikat->tanggal_terbit->format('d M Y') }}<br>
        Pimpinan / Direktur / Manager<br><br><br><br>
        <strong>{{ $ploting->dudi->nama_pic }}</strong>
      </td>
    </tr>
  </table>

  <div class="qr-corner">
    <img src="data:image/svg+xml;base64,{{ $qrBase64 }}" width="52" height="52" alt="QR"><br>
    Verifikasi Digital
  </div>
</div>

{{-- HALAMAN 2: BELAKANG --}}
<div class="page">
  <table class="top-meta">
    <tr>
      <td>SMK NEGERI 2 SRAGEN</td>
      <td class="right">No_Urut : {{ str_pad((string) $ploting->id, 3, '0', STR_PAD_LEFT) }}</td>
    </tr>
  </table>

  <p class="title-main" style="margin-bottom: 5mm;">PENILAIAN<br>PRAKTEK KERJA LAPANGAN (PKL)</p>

  <table style="font-size: 9pt; margin-bottom: 3mm;">
    <tr><td style="width: 45mm;">Nama Siswa</td><td>: <strong>{{ $ploting->siswa->nama_lengkap }}</strong></td></tr>
    <tr><td>NISN</td><td>: <strong>{{ $ploting->siswa->nisn }}</strong></td></tr>
    <tr><td>Tempat / Tanggal Lahir</td><td>: {{ $ploting->siswa->tempat_lahir ?? 'Sragen' }}, {{ $ploting->siswa->tanggal_lahir?->format('d-m-Y') ?? '-' }}</td></tr>
  </table>

  <table class="score-table">
    <thead>
      <tr>
        <th style="width: 10mm;">No</th>
        <th>Komponen</th>
        <th style="width: 30mm;">Nilai Pencapaian</th>
        <th style="width: 32mm;">Predikat</th>
      </tr>
    </thead>
    <tbody>
      <tr class="section"><td style="text-align:center;">A</td><td colspan="3">KEPRIBADIAN</td></tr>
      @foreach ($kepribadian as $idx => $item)
      <tr>
        <td style="text-align:center;">{{ $idx + 1 }}</td>
        <td>{{ $item['nama'] }}</td>
        <td style="text-align:center;">{{ $item['nilai'] }}</td>
        <td style="text-align:center; font-weight:bold;">{{ $item['predikat'] }}</td>
      </tr>
      @endforeach
      <tr class="section"><td style="text-align:center;">B</td><td colspan="3">Kompetensi</td></tr>
      <tr>
        <td style="text-align:center;">1</td>
        <td><strong>{{ $ploting->siswa->kelas->jurusan->nama_jurusan }}</strong></td>
        <td style="text-align:center; font-weight:bold;">{{ $ploting->rekapNilaiAkhir->nilai_rata_rata }}</td>
        <td style="text-align:center; font-weight:bold;">{{ $ploting->rekapNilaiAkhir->predikat }}</td>
      </tr>
    </tbody>
  </table>

  <div class="rules">
    <strong>Ketentuan Predikat dan Nilai Pencapaian :</strong><br>
    A. Predikat Kepribadian (A : 90 - 100 ; B : 80 - 89 ; C : 70 - 79)<br>
    B. Predikat Kompetensi (Cukup Kompeten : 61 - 74 ; Kompeten : 75 - 90 ; Sangat Kompeten : 91 - 100)
  </div>

  <div class="sign-back">
    Pimpinan / Direktur / Manager<br>
    <strong>{{ $ploting->dudi->nama_perusahaan }}</strong><br><br><br><br>
    <strong>{{ $ploting->dudi->nama_pic }}</strong>
  </div>
</div>

</body>
</html>
