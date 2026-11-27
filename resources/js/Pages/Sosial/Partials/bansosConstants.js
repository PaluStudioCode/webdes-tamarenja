export const DEFAULT_OPSI_JENIS_BANTUAN = [
    {
        value: 'pkh',
        label: 'Program Keluarga Harapan (PKH)',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Rp 225.000 - Rp 750.000 / Tahap',
    },
    {
        value: 'bpnt',
        label: 'Bantuan Pangan Non-Tunai (BPNT) / Kartu Sembako',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Rp 200.000 / Bulan',
    },
    {
        value: 'blt_dd',
        label: 'BLT Dana Desa (BLT-DD)',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Rp 300.000 / Bulan',
    },
    {
        value: 'bantuan_pangan_beras',
        label: 'Bantuan Pangan Beras (CBP)',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Beras 10 Kg / Bulan',
    },
    {
        value: 'bantuan_daerah',
        label: 'Bantuan Pangan Daerah',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Paket Sembako Daerah',
    },
    {
        value: 'rtlh',
        label: 'Bantuan Rumah Tidak Layak Huni (RTLH)',
        kategori: 'per_kk',
        kategori_label: 'Bantuan Sosial Per KK',
        default_nominal: 'Material Bangunan / Rp 20.000.000',
    },
    {
        value: 'pip',
        label: 'Program Indonesia Pintar (PIP)',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Rp 450.000 - Rp 1.800.000 / Tahun',
    },
    {
        value: 'pbi_jkn',
        label: 'PBI-JK (Jaminan Kesehatan / KIS)',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Iuran BPJS Kesehatan Gratis',
    },
    {
        value: 'atensi',
        label: 'ATENSI (Asistensi Rehabilitasi Sosial)',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Alat Bantu / Sembako / Kewirausahaan',
    },
    {
        value: 'bantuan_lansia',
        label: 'Bantuan Lansia',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Uang Tunai / Paket Sembako Lansia',
    },
    {
        value: 'bantuan_disabilitas',
        label: 'Bantuan Penyandang Disabilitas',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Uang Tunai / Alat Bantu Disabilitas',
    },
    {
        value: 'bantuan_korban_bencana',
        label: 'Bantuan Korban Bencana',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Santunan / Logistik Darurat',
    },
    {
        value: 'beasiswa_daerah',
        label: 'Beasiswa Daerah',
        kategori: 'perorangan',
        kategori_label: 'Bantuan Sosial Perorangan',
        default_nominal: 'Beasiswa Pendidikan Daerah',
    },
    {
        value: 'bantuan_kelompok_tani',
        label: 'Bantuan Kelompok Tani (Poktan)',
        kategori: 'kelompok',
        kategori_label: 'Bantuan Kelompok Masyarakat',
        default_nominal: 'Bibit / Pupuk / Alsintan',
    },
    {
        value: 'bantuan_umkm',
        label: 'Bantuan UMKM / Usaha Ekonomi Produktif',
        kategori: 'kelompok',
        kategori_label: 'Bantuan Kelompok Masyarakat',
        default_nominal: 'Modal Usaha / Peralatan Produksi',
    },
    {
        value: 'bantuan_sarana_pertanian',
        label: 'Bantuan Sarana Pertanian / Perikanan',
        kategori: 'kelompok',
        kategori_label: 'Bantuan Kelompok Masyarakat',
        default_nominal: 'Pompa Air / Jaring / Sarana Produksi',
    },
];

export const OPSI_KATEGORI_BANTUAN = [
    {
        value: 'per_kk',
        label: 'Bantuan Sosial Per KK',
        shortLabel: 'Per KK',
        desc: '1 KK = 1 penerima aktif per program (PKH, BPNT, BLT-DD, CBP, RTLH)',
    },
    {
        value: 'perorangan',
        label: 'Bantuan Sosial Perorangan',
        shortLabel: 'Perorangan',
        desc: 'Berbasis individu warga (PIP, PBI-JK/KIS, ATENSI, Lansia, Disabilitas)',
    },
    {
        value: 'kelompok',
        label: 'Bantuan Kelompok Masyarakat',
        shortLabel: 'Kelompok',
        desc: 'Berbasis kelompok/usaha warga (Kelompok Tani, UMKM, Sarana Pertanian)',
    },
];

export const PRIORITAS_DESIL_VALUES = [
    'dtsen_desil_1',
    'dtsen_desil_2',
    'dtsen_desil_3',
    'dtsen_desil_4',
    'dtsen_desil_5',
];

export const PRIORITAS_DESIL_PARAM = PRIORITAS_DESIL_VALUES.join(',');

export const STANDARD_TAHAP = ['Tahap I', 'Tahap II', 'Tahap III', 'Tahap IV'];

export function resolveKategoriByJenis(jenisValue, opsiList = []) {
    const found = (opsiList || []).find((o) => o.value === jenisValue);
    if (found?.kategori) {
        return found.kategori;
    }
    if (
        [
            'pip',
            'pbi_jkn',
            'atensi',
            'bantuan_lansia',
            'bantuan_disabilitas',
            'bantuan_korban_bencana',
            'beasiswa_daerah',
        ].includes(jenisValue)
    ) {
        return 'perorangan';
    }
    if (
        [
            'bantuan_kelompok_tani',
            'bantuan_umkm',
            'bantuan_sarana_pertanian',
        ].includes(jenisValue)
    ) {
        return 'kelompok';
    }
    return 'per_kk';
}

export function resolveKategoriLabelByJenis(jenisValue, opsiList = []) {
    const kat = resolveKategoriByJenis(jenisValue, opsiList);
    const found = OPSI_KATEGORI_BANTUAN.find((k) => k.value === kat);
    return found?.label || 'Bantuan Sosial Per KK';
}
