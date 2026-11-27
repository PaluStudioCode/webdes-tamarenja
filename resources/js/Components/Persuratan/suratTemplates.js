export const DEFAULT_OPSI_JENIS_SURAT = [
    {
        value: 'sku',
        label: 'Surat Keterangan Usaha (SKU)',
        default_kode: '500',
        allowed_kode: ['500'],
    },
    {
        value: 'domisili',
        label: 'Surat Keterangan Domisili',
        default_kode: '470',
        allowed_kode: ['470'],
    },
    {
        value: 'sktm',
        label: 'Surat Keterangan Tidak Mampu (SKTM)',
        default_kode: '400',
        allowed_kode: ['400', '460'],
    },
    {
        value: 'pengantar_skck',
        label: 'Surat Pengantar Catatan Kepolisian (SKCK)',
        default_kode: '300',
        allowed_kode: ['300'],
    },
    {
        value: 'kematian',
        label: 'Surat Keterangan Kematian',
        default_kode: '472.12',
        allowed_kode: ['472.12'],
    },
    {
        value: 'kelahiran',
        label: 'Surat Keterangan Kelahiran',
        default_kode: '472.11',
        allowed_kode: ['472.11'],
    },
    {
        value: 'belum_menikah',
        label: 'Surat Keterangan Belum Menikah',
        default_kode: '474.2',
        allowed_kode: ['474.2'],
    },
    {
        value: 'janda_duda',
        label: 'Surat Keterangan Janda / Duda',
        default_kode: '474.2',
        allowed_kode: ['474.2'],
    },
    {
        value: 'kehilangan',
        label: 'Surat Pengantar Kehilangan Barang',
        default_kode: '300',
        allowed_kode: ['300'],
    },
    {
        value: 'keterangan_umum',
        label: 'Surat Keterangan Umum / Lain-lain',
        default_kode: '140',
        allowed_kode: ['140', '000'],
    },
];

export const DEFAULT_PEJABAT_PENANDATANGAN = [
    {
        value: 'kepala_desa',
        label: 'Kepala Desa',
        nama: 'Kepala Desa',
        jabatan: 'Kepala Desa',
    },
    {
        value: 'sekdes_an',
        label: 'a.n. Kepala Desa - Sekretaris Desa',
        nama: 'Sekretaris Desa',
        jabatan: 'a.n. Kepala Desa - Sekretaris Desa',
    },
];

export function createLoketDefaultDataKhusus(tanggalHariIni = '') {
    return {
        // 1. SKU
        nama_usaha: '',
        jenis_usaha: '',
        bidang_usaha: '',
        lama_usaha: '',
        alamat_usaha: '',
        // 2. Domisili
        sejak_tahun: '',
        status_tempat_tinggal: 'Milik Sendiri',
        // 3. SKTM
        penghasilan_rata_rata: 0,
        jumlah_tanggungan: 1,
        nama_tanggungan: '',
        // 4. Pengantar SKCK
        catatan_kelakuan:
            'Berkelakuan baik dalam kehidupan bermasyarakat dan tidak pernah terlibat perkara pidana.',
        tujuan_skck: '',
        // 5. Kematian
        hari_meninggal: '',
        tanggal_meninggal: tanggalHariIni,
        jam_meninggal: '',
        tempat_meninggal: '',
        penyebab_meninggal: '',
        lokasi_makam: 'TPU Desa Tamarenja',
        nama_pelapor: '',
        nik_pelapor: '',
        hubungan_pelapor: '',
        // 6. Kelahiran
        nama_bayi: '',
        jenis_kelamin_bayi: 'L',
        hari_lahir_bayi: '',
        tanggal_lahir_bayi: tanggalHariIni,
        jam_lahir_bayi: '',
        tempat_lahir_bayi: '',
        anak_ke: 1,
        nama_ayah: '',
        nik_ayah: '',
        nama_ibu: '',
        nik_ibu: '',
        // 7. Belum Menikah
        pernyataan_belum_menikah:
            'Belum pernah menikah secara adat, agama, maupun negara hingga surat keterangan ini diterbitkan.',
        // 8. Janda / Duda
        status_cerai: 'cerai_mati',
        nama_mantan_pasangan: '',
        sejak_tanggal_tahun: '',
        // 9. Kehilangan
        barang_hilang: '',
        waktu_kehilangan: '',
        lokasi_kehilangan: '',
        // 10. Keterangan Umum
        judul_keterangan: '',
        isi_keterangan: '',
    };
}

export function createMandiriDefaultDataKhusus(jenis) {
    switch (jenis) {
        case 'sku':
            return {
                nama_usaha: '',
                jenis_usaha: '',
                bidang_usaha: '',
                lama_usaha: '',
                alamat_usaha: '',
            };
        case 'domisili':
            return {
                sejak_tahun: '',
                status_tempat_tinggal: 'Milik Sendiri',
            };
        case 'sktm':
            return {
                penghasilan_rata_rata: 0,
                jumlah_tanggungan: 1,
                nama_tanggungan: '',
            };
        case 'pengantar_skck':
            return {
                catatan_kelakuan:
                    'Baik dan tidak pernah terlibat perkara pidana',
                tujuan_skck: '',
            };
        case 'kematian':
            return {
                hari_meninggal: '',
                tanggal_meninggal: '',
                jam_meninggal: '',
                tempat_meninggal: '',
                penyebab_meninggal: '',
                lokasi_makam: '',
                nama_pelapor: '',
                nik_pelapor: '',
                hubungan_pelapor: '',
            };
        case 'kelahiran':
            return {
                nama_bayi: '',
                jenis_kelamin_bayi: 'L',
                hari_lahir_bayi: '',
                tanggal_lahir_bayi: '',
                jam_lahir_bayi: '',
                tempat_lahir_bayi: '',
                anak_ke: 1,
                nama_ayah: '',
                nik_ayah: '',
                nama_ibu: '',
                nik_ibu: '',
            };
        case 'belum_menikah':
            return {
                pernyataan_belum_menikah:
                    'Belum pernah menikah secara adat maupun negara',
            };
        case 'janda_duda':
            return {
                status_cerai: 'cerai_mati',
                nama_mantan_pasangan: '',
                sejak_tanggal_tahun: '',
            };
        case 'kehilangan':
            return {
                barang_hilang: '',
                waktu_kehilangan: '',
                lokasi_kehilangan: '',
            };
        case 'keterangan_umum':
        default:
            return {
                judul_keterangan: '',
                isi_keterangan: '',
            };
    }
}
