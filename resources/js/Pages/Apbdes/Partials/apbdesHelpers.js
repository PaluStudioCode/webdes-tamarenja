import { formatRupiah } from '@/Utils/formatters';

export const APBDES_GROUPS = [
    {
        key: 'pendapatan',
        roman: 'I',
        title: 'Pendapatan Desa (6 Pos Baku)',
        subtotalLabel: 'Jumlah Pendapatan Desa',
        note: 'Realisasi pendapatan diizinkan melampaui target pagu (> 100%).',
    },
    {
        key: 'belanja',
        roman: 'II',
        title: 'Belanja Desa (5 Bidang Utama)',
        subtotalLabel: 'Jumlah Belanja Desa',
        note: 'Akumulasi Realisasi Tahap I + II + III tidak boleh melebihi Pagu Anggaran.',
    },
    {
        key: 'pembiayaan_penerimaan',
        roman: 'III.A',
        title: 'Penerimaan Pembiayaan Desa',
        subtotalLabel: 'Jumlah Penerimaan Pembiayaan',
        note: 'SiLPA Tahun Sebelumnya dan penerimaan pembiayaan lainnya.',
    },
    {
        key: 'pembiayaan_pengeluaran',
        roman: 'III.B',
        title: 'Pengeluaran Pembiayaan Desa',
        subtotalLabel: 'Jumlah Pengeluaran Pembiayaan',
        note: 'Penyertaan Modal BUMDes tidak boleh melebihi Pagu Anggaran.',
    },
];

export function getRowTotalRealisasi(row) {
    return (
        Number(row.realisasi_tahap_1 || 0) +
        Number(row.realisasi_tahap_2 || 0) +
        Number(row.realisasi_tahap_3 || 0)
    );
}

export function getRowPercentage(row) {
    const pagu = Number(row.pagu_anggaran || 0);
    if (pagu <= 0) {
        return 0;
    }
    return Number(((getRowTotalRealisasi(row) / pagu) * 100).toFixed(1));
}

export function getRowClientError(row) {
    if (
        row.kelompok !== 'belanja' &&
        row.kelompok !== 'pembiayaan_pengeluaran'
    ) {
        return '';
    }
    const pagu = Number(row.pagu_anggaran || 0);
    const totalRealisasi = getRowTotalRealisasi(row);
    if (totalRealisasi > pagu) {
        const selisih = totalRealisasi - pagu;
        return `Total realisasi (${formatRupiah(totalRealisasi)}) melebihi Pagu Anggaran sebesar ${formatRupiah(selisih)}.`;
    }
    return '';
}

export function calculateLiveRingkasan(rows, fallbackRingkasan = {}) {
    if (!rows.length) {
        return {
            total_pagu_pendapatan: Number(
                fallbackRingkasan?.total_pagu_pendapatan || 0,
            ),
            total_realisasi_pendapatan: Number(
                fallbackRingkasan?.total_realisasi_pendapatan || 0,
            ),
            persentase_realisasi_pendapatan: Number(
                fallbackRingkasan?.persentase_realisasi_pendapatan || 0,
            ),
            total_pagu_belanja: Number(
                fallbackRingkasan?.total_pagu_belanja || 0,
            ),
            total_realisasi_belanja: Number(
                fallbackRingkasan?.total_realisasi_belanja || 0,
            ),
            sisa_anggaran_belanja: Number(
                fallbackRingkasan?.sisa_anggaran_belanja || 0,
            ),
            persentase_serapan_belanja: Number(
                fallbackRingkasan?.persentase_serapan_belanja || 0,
            ),
            pagu_pembiayaan_penerimaan: Number(
                fallbackRingkasan?.pagu_pembiayaan_penerimaan || 0,
            ),
            realisasi_pembiayaan_penerimaan: Number(
                fallbackRingkasan?.realisasi_pembiayaan_penerimaan || 0,
            ),
            pagu_pembiayaan_pengeluaran: Number(
                fallbackRingkasan?.pagu_pembiayaan_pengeluaran || 0,
            ),
            realisasi_pembiayaan_pengeluaran: Number(
                fallbackRingkasan?.realisasi_pembiayaan_pengeluaran || 0,
            ),
            pembiayaan_netto_pagu: Number(
                fallbackRingkasan?.pembiayaan_netto_pagu || 0,
            ),
            pembiayaan_netto_realisasi: Number(
                fallbackRingkasan?.pembiayaan_netto_realisasi || 0,
            ),
            selisih_keseimbangan_pagu: Number(
                fallbackRingkasan?.selisih_keseimbangan_pagu ??
                    fallbackRingkasan?.selisih_keseimbangan ??
                    0,
            ),
            is_pagu_seimbang: Boolean(
                fallbackRingkasan?.is_pagu_seimbang ??
                    fallbackRingkasan?.is_seimbang ??
                    true,
            ),
        };
    }

    const sumPagu = (kelompok) =>
        rows
            .filter((r) => r.kelompok === kelompok)
            .reduce((acc, r) => acc + Number(r.pagu_anggaran || 0), 0);

    const sumRealisasi = (kelompok) =>
        rows
            .filter((r) => r.kelompok === kelompok)
            .reduce((acc, r) => acc + getRowTotalRealisasi(r), 0);

    const totalPaguPendapatan = sumPagu('pendapatan');
    const totalRealisasiPendapatan = sumRealisasi('pendapatan');
    const totalPaguBelanja = sumPagu('belanja');
    const totalRealisasiBelanja = sumRealisasi('belanja');
    const paguPembiayaanPenerimaan = sumPagu('pembiayaan_penerimaan');
    const realisasiPembiayaanPenerimaan = sumRealisasi('pembiayaan_penerimaan');
    const paguPembiayaanPengeluaran = sumPagu('pembiayaan_pengeluaran');
    const realisasiPembiayaanPengeluaran = sumRealisasi(
        'pembiayaan_pengeluaran',
    );

    const pembiayaanNettoPagu =
        paguPembiayaanPenerimaan - paguPembiayaanPengeluaran;
    const pembiayaanNettoRealisasi =
        realisasiPembiayaanPenerimaan - realisasiPembiayaanPengeluaran;

    const ketersediaanDanaPagu =
        totalPaguPendapatan +
        paguPembiayaanPenerimaan -
        paguPembiayaanPengeluaran;
    const selisihKeseimbangan = ketersediaanDanaPagu - totalPaguBelanja;
    const isSeimbang = selisihKeseimbangan === 0;

    const sisaAnggaranBelanja = totalPaguBelanja - totalRealisasiBelanja;
    const persentaseSerapanBelanja =
        totalPaguBelanja > 0
            ? Number(
                  ((totalRealisasiBelanja / totalPaguBelanja) * 100).toFixed(2),
              )
            : 0;
    const persentaseRealisasiPendapatan =
        totalPaguPendapatan > 0
            ? Number(
                  (
                      (totalRealisasiPendapatan / totalPaguPendapatan) *
                      100
                  ).toFixed(2),
              )
            : 0;

    return {
        total_pagu_pendapatan: totalPaguPendapatan,
        total_realisasi_pendapatan: totalRealisasiPendapatan,
        persentase_realisasi_pendapatan: persentaseRealisasiPendapatan,
        total_pagu_belanja: totalPaguBelanja,
        total_realisasi_belanja: totalRealisasiBelanja,
        sisa_anggaran_belanja: sisaAnggaranBelanja,
        persentase_serapan_belanja: persentaseSerapanBelanja,
        pagu_pembiayaan_penerimaan: paguPembiayaanPenerimaan,
        realisasi_pembiayaan_penerimaan: realisasiPembiayaanPenerimaan,
        pagu_pembiayaan_pengeluaran: paguPembiayaanPengeluaran,
        realisasi_pembiayaan_pengeluaran: realisasiPembiayaanPengeluaran,
        pembiayaan_netto_pagu: pembiayaanNettoPagu,
        pembiayaan_netto_realisasi: pembiayaanNettoRealisasi,
        ketersediaan_dana_pagu: ketersediaanDanaPagu,
        selisih_keseimbangan: selisihKeseimbangan,
        selisih_keseimbangan_pagu: selisihKeseimbangan,
        is_seimbang: isSeimbang,
        is_pagu_seimbang: isSeimbang,
    };
}

export function buildGroupedRows(rows) {
    return APBDES_GROUPS.map((g) => {
        const groupRows = rows.filter((r) => r.kelompok === g.key);
        const totalPagu = groupRows.reduce(
            (sum, r) => sum + Number(r.pagu_anggaran || 0),
            0,
        );
        const totalTahap1 = groupRows.reduce(
            (sum, r) => sum + Number(r.realisasi_tahap_1 || 0),
            0,
        );
        const totalTahap2 = groupRows.reduce(
            (sum, r) => sum + Number(r.realisasi_tahap_2 || 0),
            0,
        );
        const totalTahap3 = groupRows.reduce(
            (sum, r) => sum + Number(r.realisasi_tahap_3 || 0),
            0,
        );
        const totalRealisasi = totalTahap1 + totalTahap2 + totalTahap3;
        const persentase =
            totalPagu > 0
                ? Number(((totalRealisasi / totalPagu) * 100).toFixed(1))
                : 0;

        return {
            ...g,
            rows: groupRows,
            totalPagu,
            totalTahap1,
            totalTahap2,
            totalTahap3,
            totalRealisasi,
            persentase,
        };
    });
}
