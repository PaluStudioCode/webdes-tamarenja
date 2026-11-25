<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { Bar } from 'vue-chartjs';
import {
    CopyPlus,
    FileSpreadsheet,
    Lock,
    Printer,
    RotateCcw,
    Save,
    TrendingUp,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import BaseButton from '@/Components/BaseButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useNotification } from '@/Composables/useNotification';
import { formatPercentage, formatRupiah } from '@/Utils/formatters';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
);

const props = defineProps({
    tahun_anggaran: {
        type: Number,
        required: true,
    },
    dokumen_aktif: {
        type: Object,
        required: true,
    },
    dokumen_murni: {
        type: Object,
        required: true,
    },
    dokumen_perubahan: {
        type: Object,
        default: null,
    },
    has_perubahan: {
        type: Boolean,
        default: false,
    },
    ringkasan: {
        type: Object,
        required: true,
    },
    perbandingan_lintas_tahun: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const confirm = useConfirm();
const notify = useNotification();

const isOperator = computed(
    () => page.props?.auth?.user?.role === 'operator',
);

const activeTab = ref('rincian');

const tabs = [
    { key: 'rincian', label: 'Rincian Pos Anggaran' },
    { key: 'grafik', label: 'Grafik & Perbandingan Lintas Tahun' },
];

// Pilihan jenis dokumen yang sedang ditampilkan di layar (murni vs perubahan)
const selectedJenisDokumen = ref(
    props.dokumen_aktif?.jenis_dokumen || 'murni',
);

watch(
    () => [
        props.tahun_anggaran,
        props.dokumen_aktif?.id,
        props.dokumen_aktif?.jenis_dokumen,
    ],
    ([, , newJenis]) => {
        if (newJenis) {
            selectedJenisDokumen.value = newJenis;
        }
    },
);

const currentDocument = computed(() => {
    if (
        selectedJenisDokumen.value === 'perubahan' &&
        props.dokumen_perubahan
    ) {
        return props.dokumen_perubahan;
    }
    if (selectedJenisDokumen.value === 'murni' && props.dokumen_murni) {
        return props.dokumen_murni;
    }
    return props.dokumen_aktif;
});

const isDocumentLocked = computed(() =>
    Boolean(currentDocument.value?.is_terkunci),
);

const canEditCurrentDocument = computed(
    () => isOperator.value && !isDocumentLocked.value,
);

// State lokal form rincian pos anggaran agar dapat diedit secara responsif
const formMetadata = reactive({
    nomor_perdes: currentDocument.value?.nomor_perdes || '',
    tanggal_penetapan: currentDocument.value?.tanggal_penetapan || '',
});

const editableRows = ref([]);
const isSaving = ref(false);
const isCreatingPerubahan = ref(false);
const localErrors = ref({});

function syncLocalRowsFromDocument(doc) {
    formMetadata.nomor_perdes = doc?.nomor_perdes || '';
    formMetadata.tanggal_penetapan = doc?.tanggal_penetapan || '';
    editableRows.value = (doc?.rincian || []).map((row) => ({
        id: row.id,
        kode_pos: row.kode_pos,
        nama_pos: row.nama_pos,
        kelompok: row.kelompok,
        is_otomatis_modul_1: Boolean(row.is_otomatis_modul_1),
        pagu_anggaran: Number(row.pagu_anggaran || 0),
        realisasi_tahap_1: Number(row.realisasi_tahap_1 || 0),
        realisasi_tahap_2: Number(row.realisasi_tahap_2 || 0),
        realisasi_tahap_3: Number(row.realisasi_tahap_3 || 0),
    }));
    localErrors.value = {};
}

syncLocalRowsFromDocument(currentDocument.value);

watch(
    currentDocument,
    (newDoc) => {
        syncLocalRowsFromDocument(newDoc);
    },
    { deep: true },
);

const isDirty = computed(() => {
    if (!canEditCurrentDocument.value || !currentDocument.value) {
        return false;
    }

    const origPerdes = currentDocument.value.nomor_perdes || '';
    const origTanggal = currentDocument.value.tanggal_penetapan || '';
    if (
        (formMetadata.nomor_perdes || '') !== origPerdes ||
        (formMetadata.tanggal_penetapan || '') !== origTanggal
    ) {
        return true;
    }

    const origRows = currentDocument.value.rincian || [];
    if (editableRows.value.length !== origRows.length) {
        return true;
    }

    return editableRows.value.some((row, idx) => {
        const orig = origRows[idx];
        if (!orig) return true;
        return (
            Number(row.pagu_anggaran || 0) !== Number(orig.pagu_anggaran || 0) ||
            Number(row.realisasi_tahap_1 || 0) !==
                Number(orig.realisasi_tahap_1 || 0) ||
            Number(row.realisasi_tahap_2 || 0) !==
                Number(orig.realisasi_tahap_2 || 0) ||
            Number(row.realisasi_tahap_3 || 0) !==
                Number(orig.realisasi_tahap_3 || 0)
        );
    });
});

function resetLocalForm() {
    syncLocalRowsFromDocument(currentDocument.value);
    notify.info('Perubahan yang belum disimpan telah dibatalkan.');
}

async function switchJenisDokumen(jenis) {
    if (jenis === selectedJenisDokumen.value) {
        return;
    }
    if (jenis === 'perubahan' && !props.has_perubahan) {
        return;
    }

    if (isDirty.value) {
        const ok = await confirm.ask({
            title: 'Buang Perubahan yang Belum Disimpan?',
            message:
                'Anda memiliki perubahan angka atau metadata yang belum disimpan pada dokumen ini. Beralih dokumen akan membatalkan perubahan tersebut.',
            confirmText: 'Ya, Beralih Dokumen',
            cancelText: 'Tetap di Sini',
            variant: 'warning',
        });

        if (!ok) {
            return;
        }
    }

    selectedJenisDokumen.value = jenis;
}

function getRowTotalRealisasi(row) {
    return (
        Number(row.realisasi_tahap_1 || 0) +
        Number(row.realisasi_tahap_2 || 0) +
        Number(row.realisasi_tahap_3 || 0)
    );
}

function getRowPercentage(row) {
    const pagu = Number(row.pagu_anggaran || 0);
    if (pagu <= 0) {
        return 0;
    }
    return Number(((getRowTotalRealisasi(row) / pagu) * 100).toFixed(1));
}

function isRowReadOnly() {
    return !canEditCurrentDocument.value;
}

// Gabungan error validasi dari respons Inertia dan onError callback
const serverErrors = computed(() => ({
    ...(page.props?.errors || {}),
    ...localErrors.value,
}));

// Validasi client-side langsung per baris untuk kelompok Belanja & Pengeluaran Pembiayaan
function getRowClientError(row) {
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

function getRowValidationError(row) {
    return (
        getRowClientError(row) ||
        serverErrors.value[`rincian.${row.kode_pos}`] ||
        ''
    );
}

const clientErrorRows = computed(() =>
    editableRows.value
        .map((row) => ({
            kode_pos: row.kode_pos,
            nama_pos: row.nama_pos,
            message: getRowClientError(row),
        }))
        .filter((item) => Boolean(item.message)),
);

const serverErrorList = computed(() => {
    const seen = new Set();
    return Object.values(serverErrors.value)
        .filter(Boolean)
        .filter((msg) => {
            if (seen.has(msg)) return false;
            seen.add(msg);
            return true;
        });
});

// Ringkasan kalkulasi real-time dari dokumen & baris yang sedang aktif (Murni/Perubahan + edit langsung)
const liveRingkasan = computed(() => {
    const rows = editableRows.value;
    if (!rows.length) {
        return {
            total_pagu_pendapatan: Number(
                props.ringkasan?.total_pagu_pendapatan || 0,
            ),
            total_realisasi_pendapatan: Number(
                props.ringkasan?.total_realisasi_pendapatan || 0,
            ),
            persentase_realisasi_pendapatan: Number(
                props.ringkasan?.persentase_realisasi_pendapatan || 0,
            ),
            total_pagu_belanja: Number(
                props.ringkasan?.total_pagu_belanja || 0,
            ),
            total_realisasi_belanja: Number(
                props.ringkasan?.total_realisasi_belanja || 0,
            ),
            sisa_anggaran_belanja: Number(
                props.ringkasan?.sisa_anggaran_belanja || 0,
            ),
            persentase_serapan_belanja: Number(
                props.ringkasan?.persentase_serapan_belanja || 0,
            ),
            pagu_pembiayaan_penerimaan: Number(
                props.ringkasan?.pagu_pembiayaan_penerimaan || 0,
            ),
            realisasi_pembiayaan_penerimaan: Number(
                props.ringkasan?.realisasi_pembiayaan_penerimaan || 0,
            ),
            pagu_pembiayaan_pengeluaran: Number(
                props.ringkasan?.pagu_pembiayaan_pengeluaran || 0,
            ),
            realisasi_pembiayaan_pengeluaran: Number(
                props.ringkasan?.realisasi_pembiayaan_pengeluaran || 0,
            ),
            pembiayaan_netto_pagu: Number(
                props.ringkasan?.pembiayaan_netto_pagu || 0,
            ),
            pembiayaan_netto_realisasi: Number(
                props.ringkasan?.pembiayaan_netto_realisasi || 0,
            ),
            selisih_keseimbangan_pagu: Number(
                props.ringkasan?.selisih_keseimbangan_pagu ??
                    props.ringkasan?.selisih_keseimbangan ??
                    0,
            ),
            is_pagu_seimbang: Boolean(
                props.ringkasan?.is_pagu_seimbang ??
                    props.ringkasan?.is_seimbang ??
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
});

const pembiayaanNettoSubtext = computed(() => {
    const penerimaan = liveRingkasan.value.pagu_pembiayaan_penerimaan;
    const pengeluaran = liveRingkasan.value.pagu_pembiayaan_pengeluaran;
    const realisasiNetto = liveRingkasan.value.pembiayaan_netto_realisasi;

    if (penerimaan > 0 || pengeluaran > 0) {
        return `SiLPA ${formatRupiah(penerimaan)} − Keluar ${formatRupiah(pengeluaran)} • Realisasi ${formatRupiah(realisasiNetto)}`;
    }
    return `Realisasi Netto ${formatRupiah(realisasiNetto)}`;
});

const groupedRows = computed(() => {
    const groups = [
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

    return groups.map((g) => {
        const rows = editableRows.value.filter((r) => r.kelompok === g.key);
        const totalPagu = rows.reduce(
            (sum, r) => sum + Number(r.pagu_anggaran || 0),
            0,
        );
        const totalTahap1 = rows.reduce(
            (sum, r) => sum + Number(r.realisasi_tahap_1 || 0),
            0,
        );
        const totalTahap2 = rows.reduce(
            (sum, r) => sum + Number(r.realisasi_tahap_2 || 0),
            0,
        );
        const totalTahap3 = rows.reduce(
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
            rows,
            totalPagu,
            totalTahap1,
            totalTahap2,
            totalTahap3,
            totalRealisasi,
            persentase,
        };
    });
});

async function handleCreatePerubahan() {
    if (isCreatingPerubahan.value) {
        return;
    }

    if (isDirty.value) {
        notify.warning(
            'Simpan perubahan pada APBDes Murni terlebih dahulu sebelum membuat APBDes Perubahan (P-APBDes) agar seluruh angka terbaru ikut tersalin.',
        );
        return;
    }

    const ok = await confirm.ask({
        title: `Buat APBDes Perubahan TA ${props.tahun_anggaran}?`,
        message: `Seluruh rincian pagu dan realisasi dari APBDes Murni TA ${props.tahun_anggaran} akan disalin ke dokumen P-APBDes (Perubahan), dan dokumen APBDes Murni akan dikunci permanen sebagai arsip (Clone & Freeze).`,
        confirmText: 'Ya, Buat P-APBDes & Kunci Murni',
        cancelText: 'Batal',
        variant: 'warning',
    });

    if (!ok) {
        return;
    }

    isCreatingPerubahan.value = true;
    router.post(
        '/panel/apbdes/buat-perubahan',
        {
            tahun_anggaran: props.tahun_anggaran,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                selectedJenisDokumen.value = 'perubahan';
                activeTab.value = 'rincian';
            },
            onError: (errors) => {
                localErrors.value = errors || {};
                const firstErr = Object.values(errors || {})[0];
                notify.error(
                    firstErr ||
                        'Gagal membuat dokumen APBDes Perubahan (P-APBDes).',
                );
            },
            onFinish: () => {
                isCreatingPerubahan.value = false;
            },
        },
    );
}

function saveApbdesDocument() {
    if (!canEditCurrentDocument.value || !currentDocument.value?.id) {
        return;
    }

    if (clientErrorRows.value.length > 0) {
        const firstInvalid = clientErrorRows.value[0];
        notify.error(
            `Gagal menyimpan: ${firstInvalid.nama_pos} — ${firstInvalid.message}`,
        );
        const invalidEl = document.querySelector(
            `[data-testid="row-pos-${firstInvalid.kode_pos}"]`,
        );
        invalidEl?.scrollIntoView?.({ behavior: 'smooth', block: 'center' });
        return;
    }

    isSaving.value = true;
    localErrors.value = {};
    const payloadRincian = editableRows.value.map((r) => ({
        id: r.id,
        kode_pos: r.kode_pos,
        pagu_anggaran: Number(r.pagu_anggaran || 0),
        realisasi_tahap_1: Number(r.realisasi_tahap_1 || 0),
        realisasi_tahap_2: Number(r.realisasi_tahap_2 || 0),
        realisasi_tahap_3: Number(r.realisasi_tahap_3 || 0),
    }));

    router.put(
        `/panel/apbdes/${currentDocument.value.id}`,
        {
            nomor_perdes: formMetadata.nomor_perdes || null,
            tanggal_penetapan: formMetadata.tanggal_penetapan || null,
            rincian: payloadRincian,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                localErrors.value = {};
            },
            onError: (errors) => {
                localErrors.value = errors || {};
                const firstMsg = Object.values(errors || {})[0];
                notify.error(
                    firstMsg ||
                        'Gagal menyimpan rincian APBDes. Periksa kembali isian yang ditandai merah.',
                );
            },
            onFinish: () => {
                isSaving.value = false;
            },
        },
    );
}

// Konfigurasi Grafik 5 Bidang Belanja (Tab 2) — Menggabungkan Bidang 2 Fisik & Non-Fisik
const bidangBelanjaChartData = computed(() => {
    const belanjaRows = editableRows.value.filter(
        (r) => r.kelompok === 'belanja',
    );
    const byKode = new Map(belanjaRows.map((r) => [r.kode_pos, r]));

    const hasStandardCodes =
        byKode.has('bidang_1') ||
        byKode.has('bidang_2_fisik') ||
        byKode.has('bidang_2_non_fisik');

    if (hasStandardCodes) {
        const b1 = byKode.get('bidang_1');
        const b2Fisik = byKode.get('bidang_2_fisik');
        const b2NonFisik = byKode.get('bidang_2_non_fisik');
        const b3 = byKode.get('bidang_3');
        const b4 = byKode.get('bidang_4');
        const b5 = byKode.get('bidang_5');

        const bidangList = [
            {
                label: 'Bidang 1: Pemerintahan',
                pagu: Number(b1?.pagu_anggaran || 0),
                realisasi: b1 ? getRowTotalRealisasi(b1) : 0,
            },
            {
                label: 'Bidang 2: Pembangunan',
                pagu:
                    Number(b2Fisik?.pagu_anggaran || 0) +
                    Number(b2NonFisik?.pagu_anggaran || 0),
                realisasi:
                    (b2Fisik ? getRowTotalRealisasi(b2Fisik) : 0) +
                    (b2NonFisik ? getRowTotalRealisasi(b2NonFisik) : 0),
            },
            {
                label: 'Bidang 3: Pembinaan',
                pagu: Number(b3?.pagu_anggaran || 0),
                realisasi: b3 ? getRowTotalRealisasi(b3) : 0,
            },
            {
                label: 'Bidang 4: Pemberdayaan',
                pagu: Number(b4?.pagu_anggaran || 0),
                realisasi: b4 ? getRowTotalRealisasi(b4) : 0,
            },
            {
                label: 'Bidang 5: Bencana & Mendesak',
                pagu: Number(b5?.pagu_anggaran || 0),
                realisasi: b5 ? getRowTotalRealisasi(b5) : 0,
            },
        ];

        return {
            labels: bidangList.map((b) => b.label),
            datasets: [
                {
                    label: 'Pagu Anggaran (Rp)',
                    backgroundColor: '#1d4ed8',
                    borderRadius: 4,
                    data: bidangList.map((b) => b.pagu),
                },
                {
                    label: 'Total Realisasi (Rp)',
                    backgroundColor: '#059669',
                    borderRadius: 4,
                    data: bidangList.map((b) => b.realisasi),
                },
            ],
        };
    }

    return {
        labels: belanjaRows.map((b) =>
            String(b.nama_pos || '').replace(/^Bidang \d+:\s*/i, ''),
        ),
        datasets: [
            {
                label: 'Pagu Anggaran (Rp)',
                backgroundColor: '#1d4ed8',
                borderRadius: 4,
                data: belanjaRows.map((b) => Number(b.pagu_anggaran || 0)),
            },
            {
                label: 'Total Realisasi (Rp)',
                backgroundColor: '#059669',
                borderRadius: 4,
                data: belanjaRows.map((b) => getRowTotalRealisasi(b)),
            },
        ],
    };
});

// Konfigurasi Grafik Perbandingan Lintas Tahun (Tab 2)
const multiYearChartData = computed(() => {
    const items = props.perbandingan_lintas_tahun || [];
    return {
        labels: items.map(
            (i) =>
                `TA ${i.tahun_anggaran} (${i.jenis_dokumen === 'perubahan' ? 'Perubahan' : 'Murni'})`,
        ),
        datasets: [
            {
                label: 'Total Pagu Belanja (Rp)',
                backgroundColor: '#1d4ed8',
                borderRadius: 4,
                data: items.map((i) => Number(i.total_pagu_belanja || 0)),
            },
            {
                label: 'Total Realisasi Belanja (Rp)',
                backgroundColor: '#059669',
                borderRadius: 4,
                data: items.map((i) => Number(i.total_realisasi_belanja || 0)),
            },
        ],
    };
});

function formatCompactRupiahTick(value) {
    const num = Number(value || 0);
    const abs = Math.abs(num);
    if (abs >= 1_000_000_000) {
        return `Rp ${(num / 1_000_000_000).toFixed(1).replace('.', ',')} M`;
    }
    if (abs >= 1_000_000) {
        return `Rp ${Math.round(num / 1_000_000)} Jt`;
    }
    return formatRupiah(num);
}

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'top',
        },
        tooltip: {
            callbacks: {
                label: (ctx) =>
                    `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
            },
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: (value) => formatCompactRupiahTick(value),
            },
        },
    },
};
</script>

<template>
    <Head :title="`Transparansi & Realisasi APBDes TA ${tahun_anggaran}`" />

    <AppLayout>
        <div class="space-y-6">
            <PageHeader
                :title="`Anggaran & Realisasi APBDes TA ${tahun_anggaran}`"
                subtitle="Pengelolaan 14 pos anggaran baku, mekanisme Clone & Freeze P-APBDes, serta grafik serapan multi-tahun."
            >
                <template #actions>
                    <a
                        :href="`/panel/apbdes/${currentDocument?.id}/cetak-pdf`"
                        :title="`Unduh PDF F4 untuk ${currentDocument?.jenis_label || 'APBDes'}`"
                        data-testid="btn-cetak-pdf-apbdes"
                        class="inline-flex h-10 items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50"
                    >
                        <Printer class="mr-1.5 h-4 w-4" />
                        <span>Cetak Realisasi F4</span>
                    </a>

                    <BaseButton
                        v-if="isOperator && !has_perubahan"
                        variant="primary"
                        :loading="isCreatingPerubahan"
                        data-testid="btn-buat-perubahan"
                        @click="handleCreatePerubahan"
                    >
                        <CopyPlus class="mr-1.5 h-4 w-4" />
                        <span>Buat APBDes Perubahan</span>
                    </BaseButton>
                </template>
            </PageHeader>

            <!-- 4 Kartu Ringkasan APBDes (Sinkron Real-Time dengan Dokumen Terpilih & Edit Form) -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Total Pendapatan Desa"
                    :value="formatRupiah(liveRingkasan.total_pagu_pendapatan)"
                    :subtext="`Realisasi ${formatRupiah(liveRingkasan.total_realisasi_pendapatan)} (${formatPercentage(liveRingkasan.persentase_realisasi_pendapatan)})`"
                    :icon="FileSpreadsheet"
                />
                <StatCard
                    label="Total Belanja (5 Bidang)"
                    :value="formatRupiah(liveRingkasan.total_pagu_belanja)"
                    :subtext="`Realisasi ${formatRupiah(liveRingkasan.total_realisasi_belanja)} (${formatPercentage(liveRingkasan.persentase_serapan_belanja)})`"
                    :icon="TrendingUp"
                />
                <StatCard
                    label="Pembiayaan Netto"
                    :value="formatRupiah(liveRingkasan.pembiayaan_netto_pagu)"
                    :subtext="pembiayaanNettoSubtext"
                />
                <StatCard
                    label="Sisa Anggaran Belanja"
                    :value="formatRupiah(liveRingkasan.sisa_anggaran_belanja)"
                    :tone="liveRingkasan.is_pagu_seimbang ? 'emerald' : 'amber'"
                    :subtext="
                        liveRingkasan.is_pagu_seimbang
                            ? 'Struktur Pagu APBDes Seimbang (Selisih Rp 0)'
                            : `Selisih Keseimbangan Pagu: ${formatRupiah(liveRingkasan.selisih_keseimbangan_pagu)}`
                    "
                />
            </div>

            <!-- Navigasi 2 Tab Kontekstual -->
            <ContextualTabs v-model="activeTab" :tabs="tabs" />

            <!-- TAB 1: RINCIAN POS ANGGARAN (14 POS BAKU) -->
            <div v-if="activeTab === 'rincian'" class="space-y-6">
                <!-- Bar Pemilih Jenis Dokumen (Murni vs Perubahan) & Status Kunci -->
                <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-white p-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Dokumen:
                        </span>

                        <!-- Tab 1: APBDes Awal (Murni) -->
                        <button
                            type="button"
                            data-testid="switch-dokumen-murni"
                            :aria-pressed="selectedJenisDokumen === 'murni'"
                            :class="[
                                'inline-flex h-9 items-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors',
                                selectedJenisDokumen === 'murni'
                                    ? 'bg-blue-700 text-white shadow-xs'
                                    : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                                selectedJenisDokumen === 'murni' && !has_perubahan
                                    ? 'cursor-default'
                                    : 'cursor-pointer',
                            ]"
                            @click="switchJenisDokumen('murni')"
                        >
                            <Lock
                                v-if="dokumen_murni?.is_terkunci"
                                class="h-3.5 w-3.5"
                            />
                            <span>APBDes Awal (Murni)</span>
                        </button>

                        <!-- Tab 2A: APBDes Perubahan (Jika Sudah Ada) -->
                        <button
                            v-if="has_perubahan"
                            type="button"
                            data-testid="switch-dokumen-perubahan"
                            :aria-pressed="selectedJenisDokumen === 'perubahan'"
                            :class="[
                                'inline-flex h-9 items-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors',
                                selectedJenisDokumen === 'perubahan'
                                    ? 'bg-blue-700 text-white shadow-xs'
                                    : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                            ]"
                            @click="switchJenisDokumen('perubahan')"
                        >
                            <span>APBDes Perubahan (P-APBDes)</span>
                        </button>

                        <!-- Tab 2B: Aksi Langsung Buat P-APBDes (Khusus Operator saat Belum Ada P-APBDes) -->
                        <button
                            v-else-if="isOperator"
                            type="button"
                            data-testid="switch-buat-perubahan"
                            :disabled="isCreatingPerubahan"
                            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-dashed border-blue-400 bg-blue-50/70 px-3.5 text-sm font-medium text-blue-700 transition-colors hover:border-blue-600 hover:bg-blue-100 disabled:cursor-not-allowed disabled:opacity-60"
                            @click="handleCreatePerubahan"
                        >
                            <CopyPlus class="h-3.5 w-3.5" />
                            <span>Buat APBDes Perubahan (P-APBDes)</span>
                        </button>

                        <!-- Tab 2C: Indikator Nonaktif untuk Kepala Desa saat P-APBDes Belum Ada -->
                        <span
                            v-else
                            data-testid="switch-perubahan-belum-dibuat"
                            title="Dokumen APBDes Perubahan hanya dapat dibuat oleh Operator Desa"
                            class="inline-flex h-9 cursor-not-allowed items-center rounded-md border border-dashed border-slate-200 bg-slate-50 px-3.5 text-xs font-medium text-slate-400"
                        >
                            APBDes Perubahan (Belum Dibuat)
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="isDirty"
                            data-testid="badge-unsaved-changes"
                            class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800"
                        >
                            Ada perubahan belum disimpan
                        </span>

                        <StatusBadge
                            v-if="isDocumentLocked"
                            status="apbdes_murni_terkunci"
                            label="APBDes Murni - Arsip Terkunci"
                        />
                        <StatusBadge
                            v-else-if="currentDocument?.jenis_dokumen === 'perubahan'"
                            status="apbdes_perubahan"
                            label="APBDes Perubahan Aktif"
                        />
                        <StatusBadge
                            v-else
                            status="aktif"
                            label="APBDes Murni Aktif"
                        />
                    </div>
                </div>

                <!-- Callout Kontekstual: Dokumen Murni Terkunci -->
                <BaseCallout
                    v-if="isDocumentLocked"
                    variant="warning"
                    title="Dokumen APBDes Murni Telah Dikunci Permanen (Clone & Freeze)"
                >
                    Tahun Anggaran {{ tahun_anggaran }} telah memiliki dokumen
                    <strong>APBDes Perubahan (P-APBDes)</strong>. Dokumen APBDes Murni ini disimpan sebagai arsip historis yang tidak dapat diubah kembali.
                </BaseCallout>

                <!-- Callout Keseimbangan Struktur Anggaran APBDes (Update Real-Time) -->
                <BaseCallout
                    :variant="liveRingkasan.is_pagu_seimbang ? 'info' : 'warning'"
                    title="Keseimbangan Struktur Anggaran APBDes"
                >
                    Struktur APBDes seimbang ketika total Pendapatan ditambah Penerimaan Pembiayaan (SiLPA) sama dengan total Belanja ditambah Pengeluaran Pembiayaan.
                    <span
                        v-if="liveRingkasan.is_pagu_seimbang"
                        class="mt-1 block font-semibold text-emerald-700"
                    >
                        Status: Struktur Pagu APBDes Seimbang (Selisih Rp 0).
                    </span>
                    <span
                        v-else-if="liveRingkasan.selisih_keseimbangan_pagu > 0"
                        class="mt-1 block font-semibold text-amber-800"
                    >
                        Perhatian: Terdapat kelebihan sumber dana sebesar {{ formatRupiah(liveRingkasan.selisih_keseimbangan_pagu) }} yang belum dialokasikan ke Belanja atau Pengeluaran Pembiayaan.
                    </span>
                    <span
                        v-else
                        class="mt-1 block font-semibold text-red-700"
                    >
                        Perhatian: Total rencana Belanja &amp; Pengeluaran Pembiayaan melebihi ketersediaan dana sebesar {{ formatRupiah(Math.abs(liveRingkasan.selisih_keseimbangan_pagu)) }} (Defisit tak tertutup).
                    </span>
                </BaseCallout>

                <!-- Callout Ringkasan Error Validasi Server / Client -->
                <BaseCallout
                    v-if="serverErrorList.length > 0"
                    variant="danger"
                    title="Gagal Menyimpan Rincian APBDes"
                    data-testid="apbdes-validation-errors"
                >
                    <ul class="list-disc space-y-1 pl-4">
                        <li
                            v-for="(errMsg, idx) in serverErrorList"
                            :key="`err-${idx}`"
                        >
                            {{ errMsg }}
                        </li>
                    </ul>
                </BaseCallout>

                <!-- Form Metadata Perdes & Tabel 14 Pos Baku -->
                <form
                    data-testid="form-rincian-apbdes"
                    class="space-y-6"
                    @submit.prevent="saveApbdesDocument"
                >
                    <div class="rounded-lg border border-slate-200 bg-white p-5">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label
                                    for="nomor_perdes"
                                    class="block text-sm font-medium text-slate-700"
                                >
                                    Nomor Peraturan Desa (Perdes)
                                </label>
                                <input
                                    id="nomor_perdes"
                                    v-model="formMetadata.nomor_perdes"
                                    type="text"
                                    data-testid="input-nomor-perdes"
                                    placeholder="Contoh: Perdes Nomor 03 Tahun 2026"
                                    :disabled="!canEditCurrentDocument"
                                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                />
                                <p
                                    v-if="serverErrors.nomor_perdes"
                                    class="text-xs font-medium text-red-600"
                                >
                                    {{ serverErrors.nomor_perdes }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <label
                                    for="tanggal_penetapan"
                                    class="block text-sm font-medium text-slate-700"
                                >
                                    Tanggal Penetapan Perdes
                                </label>
                                <input
                                    id="tanggal_penetapan"
                                    v-model="formMetadata.tanggal_penetapan"
                                    type="date"
                                    data-testid="input-tanggal-penetapan"
                                    :disabled="!canEditCurrentDocument"
                                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                                />
                                <p
                                    v-if="serverErrors.tanggal_penetapan"
                                    class="text-xs font-medium text-red-600"
                                >
                                    {{ serverErrors.tanggal_penetapan }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Tabel 14 Pos Baku per Kelompok dengan Baris Subtotal -->
                    <div
                        v-for="group in groupedRows"
                        :key="group.key"
                        class="overflow-hidden rounded-lg border border-slate-200 bg-white"
                    >
                        <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                            <h3 class="text-sm font-bold uppercase tracking-wide text-slate-900">
                                {{ group.roman }}. {{ group.title }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                {{ group.note }}
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-slate-50/60 text-xs font-medium uppercase tracking-wider text-slate-500">
                                        <th class="px-4 py-3">Uraian Pos Anggaran</th>
                                        <th class="px-3 py-3 text-right">Pagu Anggaran (Rp)</th>
                                        <th class="px-3 py-3 text-right">Tahap I (Rp)</th>
                                        <th class="px-3 py-3 text-right">Tahap II (Rp)</th>
                                        <th class="px-3 py-3 text-right">Tahap III (Rp)</th>
                                        <th class="px-4 py-3 text-right">Total Realisasi</th>
                                        <th class="px-3 py-3 text-right">%</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <tr
                                        v-for="row in group.rows"
                                        :key="row.kode_pos"
                                        :data-testid="`row-pos-${row.kode_pos}`"
                                        :class="[
                                            getRowValidationError(row)
                                                ? 'bg-red-50/70'
                                                : 'hover:bg-slate-50/60',
                                        ]"
                                    >
                                        <td class="px-4 py-3 align-middle">
                                            <div class="font-medium text-slate-900">
                                                {{ row.nama_pos }}
                                            </div>
                                            <p
                                                v-if="getRowValidationError(row)"
                                                :data-testid="`error-pos-${row.kode_pos}`"
                                                class="mt-1 text-xs font-medium text-red-600"
                                            >
                                                {{ getRowValidationError(row) }}
                                            </p>
                                        </td>

                                        <td class="w-44 px-3 py-2.5 align-middle">
                                            <CurrencyInput
                                                v-model="row.pagu_anggaran"
                                                :disabled="isRowReadOnly(row)"
                                            />
                                        </td>

                                        <td class="w-40 px-3 py-2.5 align-middle">
                                            <CurrencyInput
                                                v-model="row.realisasi_tahap_1"
                                                :disabled="isRowReadOnly(row)"
                                            />
                                        </td>

                                        <td class="w-40 px-3 py-2.5 align-middle">
                                            <CurrencyInput
                                                v-model="row.realisasi_tahap_2"
                                                :disabled="isRowReadOnly(row)"
                                            />
                                        </td>

                                        <td class="w-40 px-3 py-2.5 align-middle">
                                            <CurrencyInput
                                                v-model="row.realisasi_tahap_3"
                                                :disabled="isRowReadOnly(row)"
                                            />
                                        </td>

                                        <td
                                            :class="[
                                                'px-4 py-3 text-right font-semibold tabular-nums align-middle',
                                                getRowValidationError(row)
                                                    ? 'text-red-700'
                                                    : 'text-emerald-700',
                                            ]"
                                        >
                                            {{ formatRupiah(getRowTotalRealisasi(row)) }}
                                        </td>

                                        <td
                                            :class="[
                                                'px-3 py-3 text-right font-medium tabular-nums align-middle',
                                                getRowValidationError(row)
                                                    ? 'text-red-700'
                                                    : 'text-slate-700',
                                            ]"
                                        >
                                            {{ formatPercentage(getRowPercentage(row)) }}
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot
                                    v-if="group.rows.length > 0"
                                    class="border-t-2 border-slate-200 bg-slate-50/90 font-semibold text-slate-900 tabular-nums"
                                >
                                    <tr :data-testid="`subtotal-${group.key}`">
                                        <td class="px-4 py-3 text-xs uppercase tracking-wide text-slate-700">
                                            {{ group.subtotalLabel }}
                                        </td>
                                        <td class="px-3 py-3 text-right">
                                            {{ formatRupiah(group.totalPagu) }}
                                        </td>
                                        <td class="px-3 py-3 text-right text-slate-700">
                                            {{ formatRupiah(group.totalTahap1) }}
                                        </td>
                                        <td class="px-3 py-3 text-right text-slate-700">
                                            {{ formatRupiah(group.totalTahap2) }}
                                        </td>
                                        <td class="px-3 py-3 text-right text-slate-700">
                                            {{ formatRupiah(group.totalTahap3) }}
                                        </td>
                                        <td class="px-4 py-3 text-right text-emerald-700">
                                            {{ formatRupiah(group.totalRealisasi) }}
                                        </td>
                                        <td class="px-3 py-3 text-right text-blue-700">
                                            {{ formatPercentage(group.persentase) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- Bar Aksi Simpan Rincian APBDes (Hanya Tampil bagi Operator & Dokumen Tidak Terkunci) -->
                    <div
                        v-if="canEditCurrentDocument"
                        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-5 py-4"
                    >
                        <div class="text-xs text-slate-600">
                            <span v-if="clientErrorRows.length > 0" class="font-semibold text-red-600">
                                Terdapat {{ clientErrorRows.length }} pos yang realisasinya melebihi pagu anggaran. Perbaiki sebelum menyimpan.
                            </span>
                            <span v-else-if="isDirty" class="font-medium text-amber-700">
                                Anda memiliki perubahan yang belum disimpan pada {{ currentDocument?.jenis_label }}.
                            </span>
                            <span v-else>
                                Semua rincian {{ currentDocument?.jenis_label }} tersimpan sesuai data terakhir.
                            </span>
                        </div>

                        <div class="flex items-center gap-2.5">
                            <BaseButton
                                v-if="isDirty"
                                type="button"
                                variant="secondary"
                                :disabled="isSaving"
                                data-testid="btn-reset-apbdes"
                                @click="resetLocalForm"
                            >
                                <RotateCcw class="mr-1.5 h-4 w-4" />
                                <span>Batalkan Perubahan</span>
                            </BaseButton>

                            <BaseButton
                                type="submit"
                                variant="primary"
                                :loading="isSaving"
                                data-testid="btn-save-apbdes"
                            >
                                <Save class="mr-1.5 h-4 w-4" />
                                <span>Simpan Rincian APBDes</span>
                            </BaseButton>
                        </div>
                    </div>
                </form>
            </div>

            <!-- TAB 2: GRAFIK & PERBANDINGAN LINTAS TAHUN -->
            <div v-else-if="activeTab === 'grafik'" class="space-y-6">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <div class="rounded-lg border border-slate-200 bg-white p-6">
                        <h2 class="text-base font-semibold text-slate-900">
                            Serapan 5 Bidang Belanja Desa TA {{ tahun_anggaran }}
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Perbandingan Pagu Anggaran dan Realisasi pada dokumen {{ currentDocument?.jenis_label }}.
                        </p>
                        <div class="mt-4 h-72">
                            <Bar
                                :data="bidangBelanjaChartData"
                                :options="chartOptions"
                            />
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-white p-6">
                        <h2 class="text-base font-semibold text-slate-900">
                            Perbandingan Belanja APBDes Lintas Tahun
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Tren Pagu dan Realisasi Belanja Desa antar-tahun anggaran aktif publik.
                        </p>
                        <div class="mt-4 h-72">
                            <Bar
                                :data="multiYearChartData"
                                :options="chartOptions"
                            />
                        </div>
                    </div>
                </div>

                <!-- Tabel Ringkasan Perbandingan Lintas Tahun -->
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                        <h3 class="text-sm font-semibold text-slate-900">
                            Tabel Rekapitulasi APBDes Lintas Tahun Anggaran
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-200 text-xs font-medium uppercase tracking-wider text-slate-500">
                                    <th class="px-4 py-3">Tahun Anggaran</th>
                                    <th class="px-4 py-3">Dokumen Aktif</th>
                                    <th class="px-4 py-3 text-right">Pagu Pendapatan</th>
                                    <th class="px-4 py-3 text-right">Realisasi Pendapatan</th>
                                    <th class="px-4 py-3 text-right">Pagu Belanja</th>
                                    <th class="px-4 py-3 text-right">Realisasi Belanja</th>
                                    <th class="px-4 py-3 text-right">Serapan Belanja</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 tabular-nums">
                                <tr
                                    v-if="(perbandingan_lintas_tahun || []).length === 0"
                                >
                                    <td
                                        colspan="7"
                                        class="px-4 py-8 text-center text-sm text-slate-500"
                                    >
                                        Belum ada data perbandingan lintas tahun anggaran yang tersedia.
                                    </td>
                                </tr>
                                <tr
                                    v-for="item in perbandingan_lintas_tahun"
                                    :key="item.id"
                                    class="hover:bg-slate-50"
                                >
                                    <td class="px-4 py-3 font-semibold text-slate-900">
                                        TA {{ item.tahun_anggaran }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <StatusBadge
                                            :status="item.jenis_dokumen === 'perubahan' ? 'apbdes_perubahan' : 'aktif'"
                                            :label="item.jenis_dokumen === 'perubahan' ? 'APBDes Perubahan' : 'APBDes Murni'"
                                        />
                                    </td>
                                    <td class="px-4 py-3 text-right text-slate-700">
                                        {{ formatRupiah(item.total_pagu_pendapatan) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-emerald-700">
                                        {{ formatRupiah(item.total_realisasi_pendapatan) }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-slate-700">
                                        {{ formatRupiah(item.total_pagu_belanja) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-emerald-700">
                                        {{ formatRupiah(item.total_realisasi_belanja) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-blue-700">
                                        {{ formatPercentage(item.persentase_serapan_belanja) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
