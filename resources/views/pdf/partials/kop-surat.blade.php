@php
    $resolvedKabupaten = $kabupaten ?? ($profilDesa?->kabupaten ?? 'Donggala');
    $resolvedKecamatan = $kecamatan ?? ($profilDesa?->kecamatan ?? 'Sindue Tobata');
    $resolvedNamaDesa = $namaDesa ?? ($profilDesa?->nama_desa ?? 'Tamarenja');
    $rawAlamatKop = trim((string) ($profilDesa?->alamat_kantor ?? ''));
    $resolvedAlamatKantor = $alamatKantor ?? (
        ($rawAlamatKop !== '' && ! str_contains($rawAlamatKop, 'Jl. Trans Sulawesi'))
            ? $rawAlamatKop
            : 'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94353'
    );

    $opsiKopValue = (string) ($opsiLogoKop ?? 'kabupaten');
    $isGarudaKop = $opsiKopValue === 'garuda';
    $kopLogoSrc = $isGarudaKop
        ? ($logoBase64 ?? null)
        : ($logoKabupatenBase64 ?? null);
    $kopLogoAlt = $isGarudaKop ? 'Logo Garuda' : 'Logo Kabupaten';
@endphp

<table class="kop-table">
    <tr>
        <td class="kop-logo-left">
            @if(!empty($kopLogoSrc))
                <img src="{{ $kopLogoSrc }}" alt="{{ $kopLogoAlt }}">
            @endif
        </td>
        <td class="kop-text">
            <p class="kop-kab">PEMERINTAH KABUPATEN {{ strtoupper($resolvedKabupaten) }}</p>
            <p class="kop-kec">KECAMATAN {{ strtoupper($resolvedKecamatan) }}</p>
            <p class="kop-desa">DESA {{ strtoupper($resolvedNamaDesa) }}</p>
            <p class="kop-alamat">{{ $resolvedAlamatKantor }}</p>
        </td>
        <td class="kop-logo-right"></td>
    </tr>
</table>
