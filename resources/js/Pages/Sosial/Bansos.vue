<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Download,
    HeartHandshake,
    Pencil,
    Plus,
    Printer,
    Trash2,
    Upload,
    UserCheck,
    Users,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import UnifiedFilterBar from '@/Components/UnifiedFilterBar.vue';
import DataTable from '@/Components/DataTable.vue';
import BaseButton from '@/Components/BaseButton.vue';
import PilihLogoKopModal from '@/Components/PilihLogoKopModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useFileDownload } from '@/Composables/useFileDownload';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import { appendLogoKopQuery } from '@/Utils/kopSurat';
import {
    DEFAULT_OPSI_JENIS_BANTUAN,
    OPSI_KATEGORI_BANTUAN,
    STANDARD_TAHAP,
    resolveKategoriByJenis,
    resolveKategoriLabelByJenis,
} from './Partials/bansosConstants';
import BansosFormModal from './Partials/BansosFormModal.vue';
import BansosImportModal from './Partials/BansosImportModal.vue';

const props = defineProps({
    tahun_anggaran: {
        type: Number,
        default: 2026,
    },
    penerima_bansos: {
        type: Array,
        default: () => [],
    },
    pemerataan_kk: {
        type: Array,
        default: () => [],
    },
    pemerataan_individu: {
        type: Array,
        default: () => [],
    },
    mode_pemerataan: {
        type: String,
        default: 'per_kk',
    },
    ringkasan: {
        type: Object,
        default: () => ({
            total_penerima: 0,
            total_per_kk: 0,
            total_perorangan: 0,
            total_kelompok: 0,
            jumlah_kk_belum_terima: 0,
            jumlah_individu_belum_terima: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    daftar_dusun: {
        type: Array,
        default: () => ['Dusun I', 'Dusun II', 'Dusun III'],
    },
    opsi_jenis_bantuan: {
        type: Array,
        default: () => DEFAULT_OPSI_JENIS_BANTUAN,
    },
    opsi_tahap: {
        type: Array,
        default: () => STANDARD_TAHAP,
    },
    residents: {
        type: Array,
        default: null,
    },
});

const confirm = useConfirm();
const { downloadFile, isDownloading } = useFileDownload();
const { can } = usePermissions();
const { isYearReloading, isInPageLoading } = usePageLoading();
const isBansosRefreshing = computed(
    () => isYearReloading.value || isInPageLoading.value,
);

const isOperator = computed(() => can('manage_bansos'));
const canPrintReports = computed(() => can('print_reports'));

const searchQuery = ref(props.filters?.search || '');
const selectedKategori = ref(props.filters?.kategori_bantuan || '');
const selectedJenis = ref(props.filters?.jenis_bantuan || '');
const selectedTahap = ref(props.filters?.tahap_penyaluran || '');

const filteredOpsiJenisFilter = computed(() => {
    if (!selectedKategori.value) {
        return props.opsi_jenis_bantuan || [];
    }
    return (props.opsi_jenis_bantuan || []).filter(
        (opt) =>
            (opt.kategori ||
                resolveKategoriByJenis(opt.value, props.opsi_jenis_bantuan)) ===
            selectedKategori.value,
    );
});

watch(selectedKategori, (newKat) => {
    if (newKat && selectedJenis.value) {
        const currentKat = resolveKategoriByJenis(
            selectedJenis.value,
            props.opsi_jenis_bantuan,
        );
        if (currentKat !== newKat) {
            selectedJenis.value = '';
        }
    }
});

const hasActiveFilters = computed(() =>
    Boolean(
        searchQuery.value ||
            selectedKategori.value ||
            selectedJenis.value ||
            selectedTahap.value,
    ),
);

function resetFilters() {
    searchQuery.value = '';
    selectedKategori.value = '';
    selectedJenis.value = '';
    selectedTahap.value = '';
}

const filteredPenerima = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.penerima_bansos || []).filter((item) => {
        if (q) {
            const matchNama = String(item.nama_lengkap || '')
                .toLowerCase()
                .includes(q);
            const matchNik = String(item.nik || '').includes(q);
            const matchKk = String(item.nomor_kk || '').includes(q);
            const matchKelompok = String(item.nama_kelompok || '')
                .toLowerCase()
                .includes(q);
            if (!matchNama && !matchNik && !matchKk && !matchKelompok) {
                return false;
            }
        }
        if (selectedKategori.value) {
            const itemKat =
                item.kategori_bantuan ||
                resolveKategoriByJenis(
                    item.jenis_bantuan,
                    props.opsi_jenis_bantuan,
                );
            if (itemKat !== selectedKategori.value) {
                return false;
            }
        }
        if (selectedJenis.value && item.jenis_bantuan !== selectedJenis.value) {
            return false;
        }
        if (
            selectedTahap.value &&
            item.tahap_penyaluran !== selectedTahap.value
        ) {
            return false;
        }
        return true;
    });
});

const penerimaColumns = [
    { key: 'penerima', label: 'Penerima Bantuan' },
    { key: 'dusun', label: 'Wilayah' },
    { key: 'program', label: 'Program & Kategori' },
    { key: 'nominal', label: 'Bentuk Bantuan' },
    { key: 'tahap', label: 'Tahap & Tahun Anggaran' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

function buildFilterQueryParams() {
    const params = new URLSearchParams({
        tahun: String(props.tahun_anggaran),
    });
    if (selectedKategori.value) {
        params.set('kategori_bantuan', selectedKategori.value);
    }
    if (selectedJenis.value) {
        params.set('jenis_bantuan', selectedJenis.value);
    }
    if (selectedTahap.value) {
        params.set('tahap_penyaluran', selectedTahap.value);
    }
    return params.toString();
}

const cetakPdfUrl = computed(
    () => `/panel/sosial/bansos/cetak-pdf?${buildFilterQueryParams()}`,
);

const exportExcelUrl = computed(
    () => `/panel/sosial/bansos/export-excel?${buildFilterQueryParams()}`,
);

const showPilihLogoModal = ref(false);

function handleCetakDaftarHadir() {
    showPilihLogoModal.value = true;
}

function confirmCetakDaftarHadir(logoKop) {
    showPilihLogoModal.value = false;
    downloadFile(appendLogoKopQuery(cetakPdfUrl.value, logoKop), {
        key: 'cetak-bansos-f4',
        fallbackFilename: `Daftar_Hadir_Bansos_TA_${props.tahun_anggaran}.pdf`,
    });
}

function handleExportBansosExcel() {
    downloadFile(exportExcelUrl.value, {
        key: 'export-bansos-excel',
        fallbackFilename: `Data_Penerima_Bansos_TA_${props.tahun_anggaran}.xlsx`,
    });
}

// Orkestrasi Modal Form & Import
const showFormModal = ref(false);
const editingItem = ref(null);
const prefillResident = ref(null);
const showImportModal = ref(false);
const bansosFormModalRef = ref(null);

function handleSelectResident(resident) {
    bansosFormModalRef.value?.handleSelectResident(resident);
}

defineExpose({
    handleSelectResident,
});

function openCreateModal(resident = null) {
    editingItem.value = null;
    prefillResident.value = resident?.id ? resident : null;
    showFormModal.value = true;
}

function openEditModal(item) {
    prefillResident.value = null;
    editingItem.value = item;
    showFormModal.value = true;
}

function closeFormModal() {
    showFormModal.value = false;
    editingItem.value = null;
    prefillResident.value = null;
}

async function handleDeleteBansos(item) {
    const ok = await confirm.ask({
        title: 'Hapus Catatan Penerima Bansos?',
        message: `Data bantuan "${item.jenis_bantuan_label}" untuk ${item.nama_lengkap} (${item.tahap_penyaluran}) akan dihapus dari daftar aktif.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) {
        return;
    }

    router.delete(`/panel/sosial/bansos/${item.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Data Penerima Bantuan Sosial TA ${tahun_anggaran}`" />

    <AppLayout>
        <div class="space-y-6">
            <!-- Header Halaman dengan PageHeader -->
            <PageHeader
                title="Data Penerima Bantuan Sosial (Bansos)"
                :description="`Pencatatan penerima bantuan sosial keluarga (Per KK), perorangan, dan kelompok masyarakat Tahun Anggaran ${tahun_anggaran}.`"
            >
                <template #actions>
                    <BaseButton
                        v-if="canPrintReports"
                        variant="outline"
                        :loading="isDownloading('cetak-bansos-f4')"
                        data-testid="btn-cetak-bansos-f4"
                        :data-download-url="cetakPdfUrl"
                        @click="handleCetakDaftarHadir"
                    >
                        <Printer
                            v-if="!isDownloading('cetak-bansos-f4')"
                            class="h-4 w-4"
                        />
                        <span>{{
                            isDownloading('cetak-bansos-f4')
                                ? 'Memproses PDF...'
                                : 'Cetak Daftar Hadir F4'
                        }}</span>
                    </BaseButton>

                    <template v-if="isOperator">
                        <BaseButton
                            variant="outline"
                            :loading="isDownloading('export-bansos-excel')"
                            data-testid="btn-export-bansos"
                            :data-download-url="exportExcelUrl"
                            @click="handleExportBansosExcel"
                        >
                            <Download
                                v-if="!isDownloading('export-bansos-excel')"
                                class="h-4 w-4"
                            />
                            <span>{{
                                isDownloading('export-bansos-excel')
                                    ? 'Menyiapkan Excel...'
                                    : 'Export Excel'
                            }}</span>
                        </BaseButton>

                        <BaseButton
                            variant="outline"
                            data-testid="btn-open-import-bansos"
                            @click="showImportModal = true"
                        >
                            <Upload class="h-4 w-4" />
                            <span>Import Excel</span>
                        </BaseButton>

                        <BaseButton
                            variant="primary"
                            data-testid="btn-tambah-bansos"
                            @click="openCreateModal()"
                        >
                            <Plus class="h-4 w-4" />
                            <span>Tambah Penerima</span>
                        </BaseButton>
                    </template>
                </template>
            </PageHeader>

            <!-- 4 StatCard Ringkasan -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Total Penerima Bansos"
                    :value="ringkasan?.total_penerima ?? penerima_bansos.length"
                    :subtext="`Tercatat di TA ${tahun_anggaran}`"
                    tone="blue"
                    :icon="Users"
                    :loading="isBansosRefreshing"
                />
                <StatCard
                    label="Bansos Per KK (KPM)"
                    :value="ringkasan?.total_per_kk ?? 0"
                    subtext="PKH, BPNT, BLT-DD, CBP, RTLH"
                    tone="emerald"
                    :icon="CheckCircle2"
                    :loading="isBansosRefreshing"
                />
                <StatCard
                    label="Bansos Perorangan"
                    :value="ringkasan?.total_perorangan ?? 0"
                    subtext="PIP, PBI-JK, Lansia, Disabilitas"
                    tone="amber"
                    :icon="UserCheck"
                    :loading="isBansosRefreshing"
                />
                <StatCard
                    label="Bantuan Kelompok Masyarakat"
                    :value="ringkasan?.total_kelompok ?? 0"
                    subtext="Kelompok Tani, UMKM, Sarana Tani"
                    tone="neutral"
                    :icon="HeartHandshake"
                    :loading="isBansosRefreshing"
                />
            </div>

            <!-- UnifiedFilterBar -->
            <UnifiedFilterBar
                v-model="searchQuery"
                search-placeholder="Cari nama penerima, NIK, Nomor KK, atau nama kelompok..."
                :has-custom-active-filter="hasActiveFilters"
                @reset="resetFilters"
            >
                <template #filters>
                    <select
                        v-model="selectedKategori"
                        aria-label="Filter Kategori Bantuan"
                        data-testid="filter-kategori-bansos"
                        class="h-10 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700"
                    >
                        <option value="">Semua Kategori Bantuan</option>
                        <option
                            v-for="kat in OPSI_KATEGORI_BANTUAN"
                            :key="kat.value"
                            :value="kat.value"
                        >
                            {{ kat.label }}
                        </option>
                    </select>

                    <select
                        v-model="selectedJenis"
                        aria-label="Filter Jenis Bantuan"
                        data-testid="filter-jenis-bansos"
                        class="h-10 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700"
                    >
                        <option value="">Semua Program Bantuan</option>
                        <option
                            v-for="opt in filteredOpsiJenisFilter"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>

                    <select
                        v-model="selectedTahap"
                        aria-label="Filter Tahap Penyaluran"
                        data-testid="filter-tahap-bansos"
                        class="h-10 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700"
                    >
                        <option value="">Semua Tahap</option>
                        <option
                            v-for="thp in opsi_tahap"
                            :key="thp"
                            :value="thp"
                        >
                            {{ thp }}
                        </option>
                    </select>
                </template>
            </UnifiedFilterBar>

            <!-- Daftar Penerima Bansos (DataTable) -->
            <div data-testid="section-daftar-penerima">
                <DataTable
                    :columns="penerimaColumns"
                    :rows="filteredPenerima"
                    :loading="isBansosRefreshing"
                    :empty-title="`Belum ada data penerima bantuan sosial pada Tahun Anggaran ${tahun_anggaran}`"
                    empty-description="Tambahkan penerima secara manual atau impor daftar NIK penerima melalui berkas Excel."
                >
                    <template #cell-penerima="{ row }">
                        <div class="py-0.5">
                            <p class="font-semibold text-slate-900">
                                {{ row.nama_lengkap }}
                            </p>
                            <p
                                class="mt-0.5 text-xs tabular-nums text-slate-500"
                            >
                                NIK: {{ row.nik }}
                            </p>
                            <p
                                v-if="row.nama_kelompok"
                                class="mt-0.5 text-xs font-medium text-amber-700"
                            >
                                {{ row.nama_kelompok }}
                            </p>
                        </div>
                    </template>

                    <template #cell-dusun="{ row }">
                        <div class="py-0.5">
                            <p class="font-medium text-slate-800">
                                {{ row.dusun }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                RT {{ row.rt || '001' }} / RW
                                {{ row.rw || '001' }}
                            </p>
                        </div>
                    </template>

                    <template #cell-program="{ row }">
                        <div class="py-0.5">
                            <p class="font-medium text-slate-900">
                                {{ row.jenis_bantuan_label }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">
                                {{
                                    row.kategori_bantuan_label ||
                                    resolveKategoriLabelByJenis(
                                        row.jenis_bantuan,
                                        opsi_jenis_bantuan,
                                    )
                                }}
                            </p>
                        </div>
                    </template>

                    <template #cell-nominal="{ row }">
                        <div class="py-0.5">
                            <p class="font-semibold text-slate-900">
                                {{ row.bentuk_nominal }}
                            </p>
                            <p
                                v-if="row.keterangan"
                                class="mt-0.5 text-xs text-slate-500"
                            >
                                {{ row.keterangan }}
                            </p>
                        </div>
                    </template>

                    <template #cell-tahap="{ row }">
                        <div class="py-0.5">
                            <p class="font-medium text-slate-800">
                                {{ row.tahap_penyaluran }}
                            </p>
                            <p
                                class="mt-0.5 text-xs tabular-nums text-slate-500"
                            >
                                TA {{ row.tahun_anggaran }}
                            </p>
                        </div>
                    </template>

                    <template #cell-actions="{ row }">
                        <div
                            v-if="isOperator"
                            class="flex items-center justify-end gap-1.5"
                        >
                            <button
                                type="button"
                                :data-testid="`btn-edit-bansos-${row.id}`"
                                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                                @click="openEditModal(row)"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                                <span>Edit</span>
                            </button>

                            <button
                                type="button"
                                :data-testid="`btn-delete-bansos-${row.id}`"
                                class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 shadow-xs transition-colors hover:bg-red-50 hover:text-red-700"
                                @click="handleDeleteBansos(row)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span>Hapus</span>
                            </button>
                        </div>
                        <span v-else class="text-xs text-slate-400">
                            Read-Only
                        </span>
                    </template>
                </DataTable>
            </div>
        </div>

        <BansosFormModal
            ref="bansosFormModalRef"
            :show="showFormModal"
            :editing-item="editingItem"
            :prefill-resident="prefillResident"
            :tahun-anggaran="tahun_anggaran"
            :penerima-bansos="penerima_bansos"
            :opsi-jenis-bantuan="opsi_jenis_bantuan"
            :residents="residents"
            @close="closeFormModal"
        />

        <BansosImportModal
            :show="showImportModal"
            :tahun-anggaran="tahun_anggaran"
            @close="showImportModal = false"
        />

        <PilihLogoKopModal
            :show="showPilihLogoModal"
            :subtitle="`Daftar Hadir & Tanda Terima Penyaluran Bansos TA ${tahun_anggaran}`"
            @close="showPilihLogoModal = false"
            @confirm="confirmCetakDaftarHadir"
        />
    </AppLayout>
</template>
