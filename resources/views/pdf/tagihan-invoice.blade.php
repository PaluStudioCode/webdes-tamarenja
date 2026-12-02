<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $tagihan->nomor_invoice }}</title>
    <style>
        @page {
            margin: 18mm 18mm 18mm 18mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5pt;
            color: #000000;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #000000;
            margin-bottom: 16px;
        }
        .header-table td {
            vertical-align: bottom;
            padding-bottom: 10px;
        }
        .doc-title {
            font-size: 20pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0;
            color: #000000;
        }
        .doc-subtitle {
            font-size: 8.5pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #333333;
            margin: 2px 0 0 0;
        }
        .issuer-cell {
            text-align: right;
            font-size: 8.8pt;
            color: #222222;
        }
        .issuer-name {
            font-size: 10.5pt;
            font-weight: bold;
            color: #000000;
            margin: 0 0 2px 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .meta-table > tbody > tr > td {
            vertical-align: top;
        }
        .meta-heading {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 5px 0;
            color: #000000;
        }
        .client-name {
            font-size: 10pt;
            font-weight: bold;
            margin: 0 0 2px 0;
        }
        .client-address {
            font-size: 8.8pt;
            color: #222222;
            margin: 0;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .info-label {
            width: 36%;
            color: #222222;
        }
        .info-colon {
            width: 4%;
            text-align: center;
        }
        .info-value {
            width: 60%;
            color: #000000;
        }
        .perihal-line {
            font-size: 9pt;
            margin: 0 0 9px 0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #000000;
            padding: 7px 9px;
            vertical-align: top;
        }
        .items-table thead th {
            background-color: #efefef;
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
        }
        .items-table thead th.text-center,
        .items-table tbody td.text-center {
            text-align: center;
        }
        .items-table thead th.text-right,
        .items-table tbody td.text-right,
        .items-table tfoot td.text-right {
            text-align: right;
        }
        .items-table tbody td {
            font-size: 9pt;
        }
        .item-title {
            font-weight: bold;
            color: #000000;
        }
        .item-desc {
            font-size: 8pt;
            color: #333333;
            margin-top: 2px;
        }
        .items-table tfoot td {
            background-color: #efefef;
            font-size: 9.5pt;
            font-weight: bold;
            border-top: 1.5px solid #000000;
        }
        .terbilang-box {
            border: 1px solid #000000;
            padding: 6px 9px;
            font-size: 8.8pt;
            margin-bottom: 18px;
        }
        .bottom-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .bottom-table > tbody > tr > td {
            vertical-align: top;
        }
        .settlement-section {
            border: 1px solid #000000;
            padding: 10px 12px;
        }
        .settlement-title {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 6px 0;
        }
        .settlement-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.6pt;
            margin-bottom: 6px;
        }
        .settlement-table td {
            padding: 2px 0;
            vertical-align: top;
        }
        .settlement-note {
            font-size: 8pt;
            color: #222222;
            margin: 6px 0 0 0;
            padding-top: 6px;
            border-top: 1px solid #cccccc;
        }
        .signature-box {
            text-align: center;
            font-size: 9pt;
            padding-top: 2px;
        }
        .lunas-stamp {
            display: inline-block;
            border: 1.5px solid #000000;
            padding: 3px 14px;
            font-size: 9.5pt;
            font-weight: bold;
            letter-spacing: 2px;
            margin: 14px 0 18px 0;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
        }
        .footer-note {
            border-top: 1px solid #999999;
            padding-top: 7px;
            font-size: 7.8pt;
            color: #444444;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $namaDesa = $profilDesa?->nama_desa ?? 'Tamarenja';
        $kecamatan = $profilDesa?->kecamatan ?? 'Sindue Tobata';
        $kabupaten = $profilDesa?->kabupaten ?? 'Donggala';
        $provinsi = $profilDesa?->provinsi ?? 'Sulawesi Tengah';
        $alamatKantor = $profilDesa?->alamat_kantor ?? 'Jl. Hi. Paggaru No. 80 Tamarenja';
        $rincian = $tagihan->resolvedRincianBiaya();
        $tanggalLunas = $tagihan->dikonfirmasi_pada ?? $tagihan->tanggal_transfer ?? now();
        $namaPengelola = $subscription->nama_pengelola ?: 'PaluStudioCode';
        $namaPenandatangan = $subscription->atas_nama_rekening ?: $namaPengelola;
        $pengirimText = $tagihan->nama_pengirim ?: '-';
        if ($tagihan->nama_pengirim && $tagihan->bank_pengirim) {
            $pengirimText .= ' ('.$tagihan->bank_pengirim.')';
        }
    @endphp

    <table class="header-table">
        <tr>
            <td style="width: 50%;">
                <p class="doc-title">INVOICE</p>
                <p class="doc-subtitle">Bukti Pelunasan Layanan Website Resmi Desa</p>
            </td>
            <td style="width: 50%;" class="issuer-cell">
                <p class="issuer-name">{{ $namaPengelola }}</p>
                <p style="margin: 0;">Pengelolaan Website &amp; Sistem Informasi Desa</p>
                @if ($subscription->no_wa_pengelola)
                    <p style="margin: 2px 0 0 0;">Telp / WhatsApp: {{ $subscription->no_wa_pengelola }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tbody>
            <tr>
                <td style="width: 50%; padding-right: 16px;">
                    <p class="meta-heading">Kepada Yth.</p>
                    <p class="client-name">Pemerintah Desa {{ $namaDesa }}</p>
                    <p class="client-address">
                        Kecamatan {{ $kecamatan }}, Kabupaten {{ $kabupaten }}<br>
                        Provinsi {{ $provinsi }}<br>
                        {{ $alamatKantor }}
                    </p>
                </td>
                <td style="width: 50%; padding-left: 16px;">
                    <p class="meta-heading">Informasi Invoice</p>
                    <table class="info-table">
                        <tr>
                            <td class="info-label">No. Invoice</td>
                            <td class="info-colon">:</td>
                            <td class="info-value"><strong>{{ $tagihan->nomor_invoice }}</strong></td>
                        </tr>
                        <tr>
                            <td class="info-label">Tanggal Lunas</td>
                            <td class="info-colon">:</td>
                            <td class="info-value">{{ $tanggalLunas->translatedFormat('d F Y') }}</td>
                        </tr>
                        <tr>
                            <td class="info-label">Periode Aktif</td>
                            <td class="info-colon">:</td>
                            <td class="info-value">
                                {{ $tagihan->periode_mulai?->translatedFormat('d/m/Y') ?? '-' }} s.d. {{ $tagihan->periode_selesai?->translatedFormat('d/m/Y') ?? '-' }}
                            </td>
                        </tr>
                        <tr>
                            <td class="info-label">Status</td>
                            <td class="info-colon">:</td>
                            <td class="info-value"><strong>LUNAS</strong></td>
                        </tr>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    <p class="perihal-line">
        <strong>Perihal:</strong> {{ $tagihan->judul_tagihan }} ({{ $subscription->nama_paket }})
    </p>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 7%;" class="text-center">No.</th>
                <th style="width: 67%;">Uraian</th>
                <th style="width: 26%;" class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rincian as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <div class="item-title">{{ $item['label'] }}</div>
                        @if (! empty($item['keterangan']))
                            <div class="item-desc">{{ $item['keterangan'] }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        @if ($item['nominal'] !== null)
                            Rp {{ number_format((int) $item['nominal'], 0, ',', '.') }}
                        @else
                            Termasuk paket
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="text-right">TOTAL DIBAYAR</td>
                <td class="text-right">Rp {{ number_format((int) $tagihan->nominal, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    @if (! empty($terbilang))
        <div class="terbilang-box">
            <strong>Terbilang:</strong> <em>{{ $terbilang }}</em>
        </div>
    @endif

    <table class="bottom-table">
        <tbody>
            <tr>
                <td style="width: 60%; padding-right: 16px;">
                    <div class="settlement-section">
                        <p class="settlement-title">Rincian Pelunasan</p>
                        <table class="settlement-table">
                            <tr>
                                <td style="width: 38%;">Status Pembayaran</td>
                                <td style="width: 4%;">:</td>
                                <td style="width: 58%;"><strong>LUNAS</strong></td>
                            </tr>
                            <tr>
                                <td>Rekening Tujuan</td>
                                <td>:</td>
                                <td>{{ $subscription->nama_bank }} {{ $subscription->nomor_rekening }} (a.n. {{ $subscription->atas_nama_rekening }})</td>
                            </tr>
                            <tr>
                                <td>Pengirim</td>
                                <td>:</td>
                                <td>{{ $pengirimText }}</td>
                            </tr>
                            <tr>
                                <td>Tanggal Transfer</td>
                                <td>:</td>
                                <td>{{ $tagihan->tanggal_transfer?->translatedFormat('d F Y') ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>Tanggal Verifikasi</td>
                                <td>:</td>
                                <td>{{ $tagihan->dikonfirmasi_pada?->translatedFormat('d F Y, H:i') ?? '-' }}</td>
                            </tr>
                        </table>
                        <p class="settlement-note">
                            Pembayaran telah diterima secara penuh dan sah untuk perpanjangan layanan website sesuai periode aktif di atas.
                        </p>
                    </div>
                </td>
                <td style="width: 40%;" class="signature-box">
                    <p style="margin: 0;">Diterima oleh,</p>
                    <p style="margin: 2px 0 0 0;">{{ $namaPengelola }}</p>
                    <div><span class="lunas-stamp">LUNAS</span></div>
                    <p class="signature-name">{{ $namaPenandatangan }}</p>
                </td>
            </tr>
        </tbody>
    </table>

    <div class="footer-note">
        Dokumen ini merupakan invoice lunas resmi yang diterbitkan secara elektronik sebagai bukti pembayaran yang sah.
    </div>
</body>
</html>
