<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    Calendar,
    CopyPlus,
    FilePlus2,
    FileSpreadsheet,
    Printer,
    TrendingUp,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import BaseButton from '@/Components/BaseButton.vue';
import PilihLogoKopModal from '@/Components/PilihLogoKopModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useFileDownload } from '@/Composables/useFileDownload';
import { useNotification } from '@/Composables/useNotification';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import { formatPercentage, formatRupiah } from '@/Utils/formatters';
import { appendLogoKopQuery } from '@/Utils/kopSurat';
import {
    buildGroupedRows,
    calculateLiveRingkasan,
    getRowClientError,
    getRowPercentage,
    getRowTotalRealisasi,
} from './Partials/apbdesHelpers';
import ApbdesDocumentSwitcher from './Partials/ApbdesDocumentSwitcher.vue';
import ApbdesRincianTable from './Partials/ApbdesRincianTable.vue';
import ApbdesTrendComparison from './Partials/ApbdesTrendComparison.vue';

const props = defineProps({
    tahun_anggaran: {
        type: Number,
        required: true,
    },
    periode_tahun: {
        type: Object,
        default: null,
    },
    has_dokumen: {
        type: Boolean,
        default: null,
    },
    dokumen_aktif: {
        type: Object,
        default: null,
    },
    dokumen_murni: {
        type: Object,
        default: null,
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
const { downloadFile, isDownloading } = useFileDownload();
const notify = useNotification();
const { can } = usePermissions();
const { isYearReloading, isInPageLoading } = usePageLoading();
const isApbdesRefreshing = computed(
    () => isYearReloading.value || isInPageLoading.value,
);

const showPilihLogoModal = ref(false);

function handleCetakPdfApbdes() {
    if (!currentDocument.value?.id) {
        return;
    }

    showPilihLogoModal.value = true;
}

function confirmCetakPdfApbdes(logoKop) {
    if (!currentDocument.value?.id) {
        return;
    }

    showPilihLogoModal.value = false;
    downloadFile(
        appendLogoKopQuery(
            `/panel/apbdes/${currentDocument.value.id}/cetak-pdf`,
            logoKop,
        ),
        {
            key: 'cetak-pdf-apbdes',
            fallbackFilename: `Laporan_Realisasi_APBDes_TA_${props.tahun_anggaran}.pdf`,
        },
    );
}

const isOperator = computed(() => can('manage_apbdes'));
const canPrintReports = computed(() => can('print_reports'));
const activeTab = ref('rincian');

const tabs = [
    { key: 'rincian', label: 'Rincian Pos Anggaran' },
    { key: 'grafik', label: 'Grafik & Perbandingan Lintas Tahun' },
];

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
    return props.dokumen_aktif || null;
});

const hasDocument = computed(() => {
    if (props.has_dokumen !== null) {
        return Boolean(props.has_dokumen && currentDocument.value);
    }
    return Boolean(currentDocument.value);
});

const periodeTahunLengkap = computed(() => {
    if (props.periode_tahun?.periode_lengkap) {
        return props.periode_tahun.periode_lengkap;
    }
    const detail = page.props?.filter_tahun_detail;
    if (
        detail &&
        Number(detail.tahun) === props.tahun_anggaran &&
        detail.periode_lengkap
    ) {
        return detail.periode_lengkap;
    }
    return `1 Januari ${props.tahun_anggaran} s/d 31 Desember ${props.tahun_anggaran}`;
});

const isDocumentLocked = computed(() =>
    Boolean(currentDocument.value?.is_terkunci),
);

const canEditCurrentDocument = computed(
    () => isOperator.value && hasDocument.value && !isDocumentLocked.value,
);

const formMetadata = reactive({
    nomor_perdes: currentDocument.value?.nomor_perdes || '',
    tanggal_penetapan: currentDocument.value?.tanggal_penetapan || '',
});

const editableRows = ref([]);
const isSaving = ref(false);
const isCreatingPerubahan = ref(false);
const isInitializingMurni = ref(false);
const localErrors = ref({});

function syncLocalRowsFromDocument(doc) {
    formMetadata.nomor_perdes = doc?.nomor_perdes || '';
    formMetadata.tanggal_penetapan = doc?.tanggal_penetapan || '';
    editableRows.value = (doc?.rincian || []).map((row) => ({
        id: row.id,
        kode_pos: row.kode_pos,
        nama_pos: row.nama_pos,
        kelompok: row.kelompok,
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
            Number(row.pagu_anggaran || 0) !==
                Number(orig.pagu_anggaran || 0) ||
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

const serverErrors = computed(() => ({
    ...(page.props?.errors || {}),
    ...localErrors.value,
}));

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

const liveRingkasan = computed(() =>
    calculateLiveRingkasan(editableRows.value, props.ringkasan),
);

const pembiayaanNettoSubtext = computed(() => {
    const penerimaan = liveRingkasan.value.pagu_pembiayaan_penerimaan;
    const pengeluaran = liveRingkasan.value.pagu_pembiayaan_pengeluaran;
    const realisasiNetto = liveRingkasan.value.pembiayaan_netto_realisasi;

    if (penerimaan > 0 || pengeluaran > 0) {
        return `SiLPA ${formatRupiah(penerimaan)} − Keluar ${formatRupiah(pengeluaran)} • Realisasi ${formatRupiah(realisasiNetto)}`;
    }
    return `Realisasi Netto ${formatRupiah(realisasiNetto)}`;
});

const groupedRows = computed(() => buildGroupedRows(editableRows.value));

function handleInitializeMurni() {
    if (isInitializingMurni.value || !isOperator.value) {
        return;
    }

    isInitializingMurni.value = true;
    router.post(
        '/panel/apbdes',
        {
            tahun_anggaran: props.tahun_anggaran,
            jenis_dokumen: 'murni',
        },
        {
            preserveScroll: true,
            onError: (errors) => {
                localErrors.value = errors || {};
                const firstErr = Object.values(errors || {})[0];
                notify.error(
                    firstErr ||
                        'Gagal menyiapkan dokumen APBDes Awal (Murni).',
                );
            },
            onFinish: () => {
                isInitializingMurni.value = false;
            },
        },
    );
}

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
</script>

<template>
    <Head :title="`Transparansi & Realisasi APBDes TA ${tahun_anggaran}`" />

    <AppLayout>
        <div class="space-y-6">
            <PageHeader
                :title="`Anggaran & Realisasi APBDes TA ${tahun_anggaran}`"
                :subtitle="`Periode ${periodeTahunLengkap} • Pengelolaan 14 pos anggaran baku, mekanisme Clone & Freeze P-APBDes, serta grafik serapan multi-tahun.`"
            >
                <template #actions>
                    <BaseButton
                        v-if="hasDocument && canPrintReports"
                        variant="outline"
                        :loading="isDownloading('cetak-pdf-apbdes')"
                        :title="`Unduh PDF F4 untuk ${currentDocument?.jenis_label || 'APBDes'}`"
                        data-testid="btn-cetak-pdf-apbdes"
                        :data-download-url="`/panel/apbdes/${currentDocument?.id}/cetak-pdf`"
                        @click="handleCetakPdfApbdes"
                    >
                        <Printer
                            v-if="!isDownloading('cetak-pdf-apbdes')"
                            class="h-4 w-4"
                        />
                        <span>{{
                            isDownloading('cetak-pdf-apbdes')
                                ? 'Memproses PDF...'
                                : 'Cetak Realisasi F4'
                        }}</span>
                    </BaseButton>

                    <BaseButton
                        v-if="isOperator && hasDocument && !has_perubahan"
                        variant="primary"
                        :loading="isCreatingPerubahan"
                        data-testid="btn-buat-perubahan"
                        @click="handleCreatePerubahan"
                    >
                        <CopyPlus
                            v-if="!isCreatingPerubahan"
                            class="h-4 w-4"
                        />
                        <span>Buat APBDes Perubahan</span>
                    </BaseButton>
                </template>
            </PageHeader>

            <!-- 4 Kartu Ringkasan APBDes -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Total Pendapatan Desa"
                    :value="formatRupiah(liveRingkasan.total_pagu_pendapatan)"
                    :subtext="`Realisasi ${formatRupiah(liveRingkasan.total_realisasi_pendapatan)} (${formatPercentage(liveRingkasan.persentase_realisasi_pendapatan)})`"
                    :icon="FileSpreadsheet"
                    :loading="isApbdesRefreshing"
                />
                <StatCard
                    label="Total Belanja (5 Bidang)"
                    :value="formatRupiah(liveRingkasan.total_pagu_belanja)"
                    :subtext="`Realisasi ${formatRupiah(liveRingkasan.total_realisasi_belanja)} (${formatPercentage(liveRingkasan.persentase_serapan_belanja)})`"
                    :icon="TrendingUp"
                    :loading="isApbdesRefreshing"
                />
                <StatCard
                    label="Pembiayaan Netto"
                    :value="formatRupiah(liveRingkasan.pembiayaan_netto_pagu)"
                    :subtext="pembiayaanNettoSubtext"
                    :loading="isApbdesRefreshing"
                />
                <StatCard
                    label="Sisa Anggaran Belanja"
                    :value="formatRupiah(liveRingkasan.sisa_anggaran_belanja)"
                    :tone="liveRingkasan.is_pagu_seimbang ? 'emerald' : 'amber'"
                    :loading="isApbdesRefreshing"
                    :subtext="
                        liveRingkasan.is_pagu_seimbang
                            ? 'Struktur Pagu APBDes Seimbang (Selisih Rp 0)'
                            : `Selisih Keseimbangan Pagu: ${formatRupiah(liveRingkasan.selisih_keseimbangan_pagu)}`
                    "
                />
            </div>

            <ContextualTabs v-model="activeTab" :tabs="tabs" />

            <!-- TAB 1: RINCIAN POS ANGGARAN -->
            <div v-if="activeTab === 'rincian'" class="space-y-6">
                <ApbdesRincianTable
                    v-if="isApbdesRefreshing"
                    :loading="true"
                    :form-metadata="formMetadata"
                    :grouped-rows="groupedRows"
                    :get-row-validation-error="getRowValidationError"
                    :get-row-total-realisasi="getRowTotalRealisasi"
                    :get-row-percentage="getRowPercentage"
                />

                <div
                    v-else-if="!hasDocument"
                    data-testid="apbdes-empty-state"
                    class="flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-300 bg-white px-6 py-14 text-center"
                >
                    <div
                        class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-700"
                    >
                        <FilePlus2 class="h-6 w-6" />
                    </div>
                    <h2 class="mt-4 text-base font-semibold text-slate-900">
                        Dokumen APBDes TA {{ tahun_anggaran }} Belum Disiapkan
                    </h2>
                    <p
                        class="mt-1 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500"
                    >
                        <Calendar class="h-3.5 w-3.5" />
                        <span>Periode berlaku: {{ periodeTahunLengkap }}</span>
                    </p>
                    <p
                        v-if="isOperator"
                        class="mt-2 max-w-md text-sm text-slate-600"
                    >
                        Dokumen tidak dibuat otomatis saat berpindah tahun agar
                        tidak menimbulkan catatan Rp 0 kosong. Klik tombol di
                        bawah untuk menyiapkan 14 pos baku APBDes Awal (Murni).
                    </p>
                    <p v-else class="mt-2 max-w-md text-sm text-slate-600">
                        Dokumen APBDes untuk Tahun Anggaran
                        {{ tahun_anggaran }} belum disiapkan oleh Sekretaris
                        Desa atau Kaur Keuangan.
                    </p>

                    <div v-if="isOperator" class="mt-5">
                        <BaseButton
                            variant="primary"
                            :loading="isInitializingMurni"
                            data-testid="btn-init-apbdes-murni"
                            @click="handleInitializeMurni"
                        >
                            <FilePlus2 class="mr-1.5 h-4 w-4" />
                            <span>
                                Siapkan APBDes Awal (Murni) TA
                                {{ tahun_anggaran }}
                            </span>
                        </BaseButton>
                    </div>
                </div>

                <template v-else>
                    <ApbdesDocumentSwitcher
                        :tahun-anggaran="tahun_anggaran"
                        :selected-jenis-dokumen="selectedJenisDokumen"
                        :has-perubahan="has_perubahan"
                        :is-operator="isOperator"
                        :is-creating-perubahan="isCreatingPerubahan"
                        :is-document-locked="isDocumentLocked"
                        :is-dirty="isDirty"
                        :dokumen-murni="dokumen_murni"
                        :current-document="currentDocument"
                        :live-ringkasan="liveRingkasan"
                        :server-error-list="serverErrorList"
                        @switch="switchJenisDokumen"
                        @create-perubahan="handleCreatePerubahan"
                    />

                    <ApbdesRincianTable
                        :form-metadata="formMetadata"
                        :grouped-rows="groupedRows"
                        :server-errors="serverErrors"
                        :can-edit="canEditCurrentDocument"
                        :is-dirty="isDirty"
                        :is-saving="isSaving"
                        :client-error-count="clientErrorRows.length"
                        :jenis-label="currentDocument?.jenis_label || 'APBDes'"
                        :get-row-validation-error="getRowValidationError"
                        :get-row-total-realisasi="getRowTotalRealisasi"
                        :get-row-percentage="getRowPercentage"
                        @save="saveApbdesDocument"
                        @reset="resetLocalForm"
                    />
                </template>
            </div>

            <!-- TAB 2: GRAFIK & PERBANDINGAN LINTAS TAHUN -->
            <ApbdesTrendComparison
                v-else-if="activeTab === 'grafik'"
                :loading="isApbdesRefreshing"
                :tahun-anggaran="tahun_anggaran"
                :jenis-label="currentDocument?.jenis_label || 'APBDes'"
                :editable-rows="editableRows"
                :perbandingan-lintas-tahun="perbandingan_lintas_tahun"
            />
        </div>

        <PilihLogoKopModal
            :show="showPilihLogoModal"
            :subtitle="`Laporan Realisasi ${currentDocument?.jenis_label || 'APBDes'} TA ${tahun_anggaran}`"
            @close="showPilihLogoModal = false"
            @confirm="confirmCetakPdfApbdes"
        />
    </AppLayout>
</template>
