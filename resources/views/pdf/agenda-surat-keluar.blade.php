<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Agenda Surat Keluar TA {{ $tahun }}</title>
    <style>
        @page {
            margin: 15mm 14mm 15mm 14mm;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 9.5pt;
            color: #0f172a;
            line-height: 1.3;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 4px double #000000;
            margin-bottom: 12px;
        }
        .kop-table td {
            padding-bottom: 6px;
            vertical-align: middle;
        }
        .kop-logo-left,
        .kop-logo-right {
            width: 96px;
        }
        .kop-logo-left {
            text-align: left;
        }
        .kop-logo-right {
            text-align: right;
        }
        .kop-logo-left img,
        .kop-logo-right img {
            height: 80px;
            width: auto;
            max-width: 86px;
        }
        .kop-text {
            text-align: center;
            vertical-align: middle;
            padding: 0 8px 6px 8px;
        }
        .kop-kab {
            font-size: 13.5pt;
            font-weight: normal;
            text-transform: uppercase;
            line-height: 1.15;
            margin: 0;
        }
        .kop-kec {
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            margin: 1px 0;
        }
        .kop-desa {
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            margin: 1px 0;
        }
        .kop-alamat {
            font-size: 9.5pt;
            font-weight: bold;
            line-height: 1.25;
            margin: 2px 0 0 0;
        }
        .judul-blok {
            text-align: center;
            margin-bottom: 10px;
        }
        .judul-blok h1 {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 2px 0;
        }
        .judul-blok p {
            font-size: 9.5pt;
            margin: 1px 0;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
            margin-bottom: 14px;
        }
        table.data th, table.data td {
            border: 1px solid #1e293b;
            padding: 4px 5px;
            vertical-align: top;
        }
        table.data th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-align: center;
            vertical-align: middle;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .ttd-table {
            width: 100%;
            margin-top: 16px;
            font-size: 9.5pt;
        }
        .ttd-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .ttd-space {
            height: 52px;
        }
    </style>
</head>
<body>
    @php
        $namaDesa = $profilDesa->nama_desa ?? 'Tamarenja';
        $kecamatan = $profilDesa->kecamatan ?? 'Sindue Tobata';
        $kabupaten = $profilDesa->kabupaten ?? 'Donggala';
        $rawAlamat = trim((string) ($profilDesa->alamat_kantor ?? ''));
        $alamatKantor = ($rawAlamat !== '' && ! str_contains($rawAlamat, 'Jl. Trans Sulawesi'))
            ? $rawAlamat
            : 'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94353';
    @endphp

    <table class="kop-table">
        <tr>
            <td class="kop-logo-left">
                @if(!empty($logoKabupatenBase64))
                    <img src="{{ $logoKabupatenBase64 }}" alt="Logo Kabupaten">
                @endif
            </td>
            <td class="kop-text">
                <p class="kop-kab">PEMERINTAH KABUPATEN {{ strtoupper($kabupaten) }}</p>
                <p class="kop-kec">KECAMATAN {{ strtoupper($kecamatan) }}</p>
                <p class="kop-desa">DESA {{ strtoupper($namaDesa) }}</p>
                <p class="kop-alamat">{{ $alamatKantor }}</p>
            </td>
            <td class="kop-logo-right">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" alt="Logo Garuda">
                @endif
            </td>
        </tr>
    </table>

    <div class="judul-blok">
        <h1>BUKU AGENDA SURAT KELUAR PEMERINTAH DESA {{ strtoupper($namaDesa) }}</h1>
        <p><strong>TAHUN ANGGARAN {{ $tahun }}</strong></p>
        <p>Periode: {{ $periodeTahun ?? "1 Januari {$tahun} s/d 31 Desember {$tahun}" }}</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 5%;">No Urut</th>
                <th style="width: 17%;">Nomor Surat Resmi</th>
                <th style="width: 9%;">Tanggal Surat</th>
                <th style="width: 15%;">Jenis Layanan Surat</th>
                <th style="width: 18%;">Pemohon / Subjek Warga (NIK)</th>
                <th style="width: 17%;">Keperluan</th>
                <th style="width: 11%;">Pejabat Penandatangan</th>
                <th style="width: 8%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($suratList as $item)
                @php
                    $jenisLabel = $item->jenis_surat instanceof \App\Enums\JenisSurat
                        ? $item->jenis_surat->label()
                        : (string) $item->jenis_surat;
                    $statusLabel = $item->status instanceof \App\Enums\StatusSuratKeluar
                        ? $item->status->label()
                        : (string) $item->status;
                @endphp
                <tr>
                    <td class="text-center font-bold">{{ str_pad((string) $item->nomor_urut, 3, '0', STR_PAD_LEFT) }}</td>
                    <td class="font-bold">{{ $item->nomor_surat }}</td>
                    <td class="text-center">{{ $item->tanggal_surat?->format('d/m/Y') }}</td>
                    <td>{{ $jenisLabel }}</td>
                    <td>
                        <div class="font-bold">{{ $item->penduduk?->nama_lengkap }}</div>
                        <div>NIK: {{ $item->penduduk?->nik }}</div>
                    </td>
                    <td>{{ $item->keperluan }}</td>
                    <td>{{ $item->nama_penandatangan }} ({{ $item->jabatan_penandatangan }})</td>
                    <td class="text-center">
                        <div>{{ $statusLabel }}</div>
                        @if($item->alasan_pembatalan)
                            <div style="font-size: 7.5pt; color: #b91c1c;">{{ $item->alasan_pembatalan }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Belum ada catatan pada Buku Agenda Surat Keluar Tahun {{ $tahun }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td>
                <p>Mengetahui,</p>
                <p><strong>Kepala Desa {{ $namaDesa }}</strong></p>
                <div class="ttd-space"></div>
                <p><strong><u>{{ $profilDesa->nama_kepala_desa ?? 'Kepala Desa' }}</u></strong></p>
            </td>
            <td>
                <p>{{ $namaDesa }}, {{ now()->translatedFormat('d F Y') }}</p>
                <p><strong>Sekretaris Desa {{ $namaDesa }}</strong></p>
                <div class="ttd-space"></div>
                <p><strong><u>{{ $profilDesa->nama_sekdes ?? 'Sekretaris Desa' }}</u></strong></p>
            </td>
        </tr>
    </table>
</body>
</html>
