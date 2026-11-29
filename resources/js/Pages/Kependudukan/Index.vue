<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertTriangle,
    Download,
    Eye,
    Plus,
    Search,
    Trash2,
    Upload,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatCard from '@/Components/StatCard.vue';
import UnifiedFilterBar from '@/Components/UnifiedFilterBar.vue';
import DataTable from '@/Components/DataTable.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useFileDownload } from '@/Composables/useFileDownload';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import { formatNumber } from '@/Utils/formatters';
import {
    DTSEN_OPTIONS,
    formatDtsenTableLabel,
} from './Partials/kependudukanConstants';
import IndividuSearchModal from './Partials/IndividuSearchModal.vue';
import KkDetailModal from './Partials/KkDetailModal.vue';
import KkFormModal from './Partials/KkFormModal.vue';
import PendudukFormModal from './Partials/PendudukFormModal.vue';
import MutasiPendudukModal from './Partials/MutasiPendudukModal.vue';
import ImportPendudukModal from './Partials/ImportPendudukModal.vue';

const props = defineProps({
    tab: {
        type: String,
        default: 'penduduk',
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    penduduk: {
        type: Object,
        default: () => ({ data: [], total: 0 }),
    },
    kartu_keluarga: {
        type: Object,
        default: () => ({ data: [], total: 0 }),
    },
    daftar_dusun: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const confirm = useConfirm();
const { can } = usePermissions();
const { isInPageLoading } = usePageLoading();

const isOperator = computed(() => can('manage_kependudukan'));

// --- State Filter ---
const searchQuery = ref(props.filters?.search || '');
const selectedDusun = ref(props.filters?.dusun || '');
const selectedStatusKesejahteraan = ref(
    props.filters?.status_kesejahteraan || '',
);

watch(
    () => props.filters,
    (next) => {
        if (!next) return;
        const nextSearch = next.search || '';
        const nextDusun = next.dusun || '';
        const nextDtsen = next.status_kesejahteraan || '';
        if (nextSearch !== searchQuery.value) {
            searchQuery.value = nextSearch;
        }
        if (nextDusun !== selectedDusun.value) {
            selectedDusun.value = nextDusun;
        }
        if (nextDtsen !== selectedStatusKesejahteraan.value) {
            selectedStatusKesejahteraan.value = nextDtsen;
        }
    },
    { deep: true },
);

const filterBarConfig = computed(() => [
    {
        key: 'dusun',
        label: 'Dusun',
        allLabel: 'Semua Dusun',
        value: selectedDusun.value,
        options: (props.daftar_dusun || []).map((d) => ({
            value: d,
            label: d,
        })),
    },
    {
        key: 'status_kesejahteraan',
        label: 'Kategori DTSEN',
        allLabel: 'Semua Desil DTSEN',
        value: selectedStatusKesejahteraan.value,
        options: DTSEN_OPTIONS,
    },
]);

const { downloadFile, isDownloading } = useFileDownload();

const exportExcelUrl = computed(() => {
    const base = '/panel/kependudukan/export-excel';
    const params = new URLSearchParams();
    if (searchQuery.value) params.set('search', searchQuery.value);
    if (selectedDusun.value) params.set('dusun', selectedDusun.value);
    if (selectedStatusKesejahteraan.value) {
        params.set('status_kesejahteraan', selectedStatusKesejahteraan.value);
    }
    const qs = params.toString();
    return qs ? `${base}?${qs}` : base;
});

function handleExportKependudukanExcel() {
    downloadFile(exportExcelUrl.value, {
        key: 'export-kependudukan-excel',
        fallbackFilename: 'Data_Kependudukan_Desa_Tamarenja.xlsx',
    });
}

function applyFilters(overrides = {}) {
    const cleanSearch = String(
        overrides.search !== undefined ? overrides.search : searchQuery.value,
    ).trim();

    const payload = {
        search: cleanSearch || undefined,
        dusun: selectedDusun.value || undefined,
        status_kesejahteraan: selectedStatusKesejahteraan.value || undefined,
        ...overrides,
    };

    if (typeof payload.search === 'string') {
        payload.search = payload.search.trim() || undefined;
    }

    Object.keys(payload).forEach((k) => {
        if (!payload[k]) {
            delete payload[k];
        }
    });

    router.get('/panel/kependudukan', payload, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function handleSearch(val) {
    const cleanVal = String(val ?? '').trim();
    searchQuery.value = val ?? '';
    applyFilters({ search: cleanVal || undefined });
}

function handleFilterUpdate({ key, value }) {
    if (key === 'dusun') selectedDusun.value = value;
    if (key === 'status_kesejahteraan')
        selectedStatusKesejahteraan.value = value;
    applyFilters();
}

function handleResetFilters() {
    searchQuery.value = '';
    selectedDusun.value = '';
    selectedStatusKesejahteraan.value = '';
    applyFilters({
        search: undefined,
        dusun: undefined,
        status_kesejahteraan: undefined,
    });
}

// --- Orkestrasi 6 Modal ---
const isSearchIndividuModalOpen = ref(false);

const isDetailKkModalOpen = ref(false);
const isLoadingDetailKk = ref(false);
const detailKkSnapshot = ref(null);
const highlightedMemberId = ref(null);

const activeDetailKk = computed(() => {
    if (!detailKkSnapshot.value) return null;
    const rows = Array.isArray(props.kartu_keluarga?.data)
        ? props.kartu_keluarga.data
        : [];
    const fresh = rows.find((r) => r.id === detailKkSnapshot.value.id);
    return fresh || detailKkSnapshot.value;
});

watch(
    () => props.kartu_keluarga,
    async () => {
        if (!isDetailKkModalOpen.value || !detailKkSnapshot.value?.id) {
            return;
        }
        const rows = Array.isArray(props.kartu_keluarga?.data)
            ? props.kartu_keluarga.data
            : [];
        const existsOnPage = rows.some(
            (r) => r.id === detailKkSnapshot.value.id,
        );
        if (!existsOnPage) {
            try {
                const res = await axios.get(
                    `/panel/kependudukan/kartu-keluarga/${detailKkSnapshot.value.id}`,
                );
                if (res?.data?.data) {
                    detailKkSnapshot.value = res.data.data;
                }
            } catch {
                // Abaikan bila gagal memuat ulang snapshot KK
            }
        }
    },
);

function openDetailKkModal(row, focusMemberId = null) {
    if (!row) return;
    isLoadingDetailKk.value = false;
    highlightedMemberId.value = focusMemberId;
    detailKkSnapshot.value = row;
    isDetailKkModalOpen.value = true;
}

function closeDetailKkModal() {
    isDetailKkModalOpen.value = false;
    isLoadingDetailKk.value = false;
    highlightedMemberId.value = null;
}

async function handleShowKkFromIndividu(person) {
    if (!person) return;
    const memberId = person.id || null;
    isSearchIndividuModalOpen.value = false;

    const kkRows = Array.isArray(props.kartu_keluarga?.data)
        ? props.kartu_keluarga.data
        : [];
    const targetKkId = person.kartu_keluarga_id || person.kartu_keluarga?.id;
    const existingKk = kkRows.find(
        (r) =>
            (targetKkId && r.id === targetKkId) ||
            (person.nomor_kk && r.nomor_kk === person.nomor_kk),
    );

    if (existingKk) {
        openDetailKkModal(existingKk, memberId);
        return;
    }

    if (
        person.kartu_keluarga &&
        Array.isArray(person.kartu_keluarga.anggota)
    ) {
        openDetailKkModal(person.kartu_keluarga, memberId);
        return;
    }

    if (targetKkId) {
        detailKkSnapshot.value = null;
        highlightedMemberId.value = memberId;
        isLoadingDetailKk.value = true;
        isDetailKkModalOpen.value = true;
        try {
            const res = await axios.get(
                `/panel/kependudukan/kartu-keluarga/${targetKkId}`,
            );
            if (res?.data?.data) {
                detailKkSnapshot.value = res.data.data;
            } else {
                isDetailKkModalOpen.value = false;
            }
        } catch {
            isDetailKkModalOpen.value = false;
        } finally {
            isLoadingDetailKk.value = false;
        }
    }
}

const isKkModalOpen = ref(false);
const editingKk = ref(null);

function openCreateKkModal() {
    editingKk.value = null;
    isKkModalOpen.value = true;
}

function openEditKkModal(kkRow) {
    editingKk.value = kkRow;
    isKkModalOpen.value = true;
}

function closeKkModal() {
    isKkModalOpen.value = false;
    editingKk.value = null;
}

const isPendudukModalOpen = ref(false);
const editingPenduduk = ref(null);
const targetKkForNewMember = ref(null);

function openCreatePendudukModal(kkRowOrId = null) {
    editingPenduduk.value = null;
    targetKkForNewMember.value =
        kkRowOrId && typeof kkRowOrId === 'object'
            ? kkRowOrId
            : (props.kartu_keluarga?.data || []).find(
                  (k) => k.id === kkRowOrId,
              ) || null;
    isPendudukModalOpen.value = true;
}

function openEditPendudukModal(row) {
    editingPenduduk.value = row;
    targetKkForNewMember.value = null;
    isPendudukModalOpen.value = true;
}

function closePendudukModal() {
    isPendudukModalOpen.value = false;
    editingPenduduk.value = null;
}

const isMutasiModalOpen = ref(false);
const mutasiTarget = ref(null);

function openMutasiModal(row) {
    mutasiTarget.value = row;
    isMutasiModalOpen.value = true;
}

function closeMutasiModal() {
    isMutasiModalOpen.value = false;
    mutasiTarget.value = null;
}

const importModalRef = ref(null);

function openImportModal() {
    importModalRef.value?.openFresh();
}

// --- Aksi Hapus KK & Penduduk ---
async function handleDeleteKk(kkRow) {
    const ok = await confirm.ask({
        title: 'Hapus Kartu Keluarga?',
        message: `Apakah Anda yakin ingin menghapus Kartu Keluarga No. ${kkRow.nomor_kk}? KK yang masih memiliki anggota keluarga tidak dapat dihapus.`,
        confirmText: 'Ya, Hapus KK',
        variant: 'danger',
    });

    if (!ok) return;

    router.delete(`/panel/kependudukan/kartu-keluarga/${kkRow.id}`, {
        preserveScroll: true,
    });
}

async function handleDeletePenduduk(row) {
    const ok = await confirm.ask({
        title: 'Hapus Data Penduduk?',
        message: `Apakah Anda yakin ingin menghapus data penduduk "${row.nama_lengkap}" (NIK: ${row.nik})? Data akan diarsipkan (soft delete) agar histori surat dan Bansos tetap terjaga.`,
        confirmText: 'Ya, Hapus Penduduk',
        variant: 'danger',
    });

    if (!ok) return;

    router.delete(`/panel/kependudukan/penduduk/${row.id}`, {
        preserveScroll: true,
    });
}

// --- Kolom & Aksi Tabel Kartu Keluarga (5 Kolom Ramping) ---
const kkColumns = [
    { key: 'nomor_kk', label: 'Nomor KK' },
    { key: 'kepala_keluarga', label: 'Kepala Keluarga' },
    { key: 'dusun', label: 'Wilayah & Alamat' },
    { key: 'status_kesejahteraan', label: 'Kategori DTSEN' },
    { key: 'jumlah_anggota', label: 'Anggota Keluarga' },
];

function getKkRowActions(row) {
    return [
        {
            key: 'detail',
            label: 'Detail',
            icon: Eye,
            operatorOnly: false,
            onClick: () => openDetailKkModal(row),
        },
        {
            key: 'hapus',
            label: 'Hapus KK',
            icon: Trash2,
            variant: 'danger',
            operatorOnly: true,
            permission: 'manage_kependudukan',
            onClick: () => handleDeleteKk(row),
        },
    ];
}
</script>

<template>
    <Head title="Master Data Kependudukan" />

    <AppLayout>
        <div class="space-y-6">
            <!-- Header Halaman & Aksi Utama (Khusus Operator Desa) -->
            <PageHeader title="Master Data Kependudukan">
                <template v-if="isOperator" #actions>
                    <BaseButton
                        variant="secondary"
                        :loading="isDownloading('export-kependudukan-excel')"
                        data-testid="btn-export-excel"
                        :data-download-url="exportExcelUrl"
                        @click="handleExportKependudukanExcel"
                    >
                        <Download
                            v-if="!isDownloading('export-kependudukan-excel')"
                            class="h-4 w-4 text-slate-500"
                        />
                        <span>{{
                            isDownloading('export-kependudukan-excel')
                                ? 'Menyiapkan Excel...'
                                : 'Export Excel'
                        }}</span>
                    </BaseButton>

                    <BaseButton
                        variant="secondary"
                        :icon="Upload"
                        data-testid="btn-open-import-modal"
                        @click="openImportModal"
                    >
                        Import Excel
                    </BaseButton>

                    <BaseButton
                        variant="primary"
                        :icon="Plus"
                        data-testid="btn-open-create-kk"
                        @click="openCreateKkModal"
                    >
                        Tambah KK
                    </BaseButton>
                </template>
            </PageHeader>

            <!-- Ringkasan Kartu Statistik -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Penduduk Aktif"
                    :value="ringkasan?.total_penduduk_aktif ?? 0"
                    :subtext="`${formatNumber(ringkasan?.total_mutasi ?? 0)} warga berstatus mutasi non-aktif`"
                />
                <StatCard
                    label="Total Kartu Keluarga"
                    :value="ringkasan?.total_kk ?? ringkasan?.total_kk_aktif ?? 0"
                    :subtext="
                        (ringkasan?.total_kk_nonaktif ?? ((ringkasan?.total_kk ?? 0) - (ringkasan?.total_kk_aktif ?? 0))) > 0
                            ? `${formatNumber(ringkasan?.total_kk_aktif ?? 0)} KK aktif • ${formatNumber(ringkasan?.total_kk_nonaktif ?? ((ringkasan?.total_kk ?? 0) - (ringkasan?.total_kk_aktif ?? 0)))} KK keluarga mutasi`
                            : 'Seluruh KK berdomisili aktif di desa'
                    "
                />
                <StatCard
                    label="Prioritas DTSEN (Desil 1–5)"
                    :value="ringkasan?.total_prioritas_dtsen_aktif ?? 0"
                    subtext="Warga aktif sasaran prioritas bantuan"
                />
                <StatCard
                    label="Pengingat Struktur KK"
                    :value="ringkasan?.jumlah_kk_perlu_update_kepala ?? 0"
                    subtext="KK dengan Kepala Keluarga non-aktif"
                />
            </div>

            <!-- Callout Pengingat Kepala Keluarga Non-Aktif -->
            <BaseCallout
                v-if="
                    (ringkasan?.jumlah_kk_perlu_update_kepala ?? 0) > 0 ||
                    page.props?.flash?.kepala_keluarga_reminder
                "
                variant="warning"
                data-testid="callout-kepala-keluarga-reminder"
                title="Pengingat Pembaruan Kepala Keluarga"
            >
                <p>
                    {{
                        page.props?.flash?.kepala_keluarga_reminder ||
                        `Terdapat ${ringkasan.jumlah_kk_perlu_update_kepala} Kartu Keluarga yang Kepala Keluarganya berstatus Meninggal Dunia atau Pindah Keluar sementara masih memiliki anggota keluarga aktif. Silakan perbarui struktur Kepala Keluarga pada KK terkait.`
                    }}
                </p>
            </BaseCallout>

            <!-- Filter Satu Baris (UnifiedFilterBar) + Aksi Cari Individu -->
            <UnifiedFilterBar
                :model-value="searchQuery"
                search-placeholder="Cari Nomor KK, Nama / NIK Warga, atau Wilayah..."
                :filters="filterBarConfig"
                @search="handleSearch"
                @update:filter="handleFilterUpdate"
                @reset="handleResetFilters"
            >
                <BaseButton
                    type="button"
                    variant="secondary"
                    data-testid="btn-open-search-individu"
                    @click="isSearchIndividuModalOpen = true"
                >
                    <Search class="h-4 w-4 text-slate-500" />
                    <span>Cari Individu</span>
                </BaseButton>
            </UnifiedFilterBar>

            <!-- TABEL KARTU KELUARGA (5 Kolom Bersih + Modal Detail KK) -->
            <div data-testid="table-kk-terpadu">
                <DataTable
                    :columns="kkColumns"
                    :rows="kartu_keluarga"
                    :row-actions="getKkRowActions"
                    :can-manage="isOperator"
                    :loading="isInPageLoading"
                    :responsive-actions="true"
                    empty-text="Belum ada data Kartu Keluarga atau Penduduk yang sesuai dengan pencarian/filter."
                    :empty-action-label="isOperator ? '+ Tambah KK' : ''"
                    @empty-action="openCreateKkModal"
                >
                    <template #cell-nomor_kk="{ row }">
                        <div class="space-y-1">
                            <button
                                type="button"
                                :data-testid="`btn-detail-kk-${row.id}`"
                                class="text-left font-semibold tabular-nums text-slate-900 transition-colors hover:text-blue-700 hover:underline"
                                @click="openDetailKkModal(row)"
                            >
                                {{ row.nomor_kk }}
                            </button>
                            <div v-if="row.perlu_update_kepala_keluarga">
                                <span
                                    data-testid="badge-kk-warning"
                                    class="inline-flex items-center gap-1 rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800"
                                >
                                    <AlertTriangle class="h-3 w-3" />
                                    <span>Perlu Update Kepala KK</span>
                                </span>
                            </div>
                        </div>
                    </template>

                    <template #cell-kepala_keluarga="{ row }">
                        <div v-if="row.kepala_keluarga" class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-medium text-slate-900">
                                    {{ row.kepala_keluarga.nama_lengkap }}
                                </span>
                                <StatusBadge
                                    v-if="
                                        row.kepala_keluarga
                                            .status_kependudukan !== 'aktif'
                                    "
                                    :status="
                                        row.kepala_keluarga.status_kependudukan
                                    "
                                />
                            </div>
                            <p class="text-xs tabular-nums text-slate-500">
                                NIK: {{ row.kepala_keluarga.nik }}
                            </p>
                        </div>
                        <span v-else class="text-xs italic text-slate-400">
                            Belum ada Kepala Keluarga
                        </span>
                    </template>

                    <template #cell-dusun="{ row }">
                        <div class="space-y-0.5">
                            <p class="font-medium text-slate-800">
                                {{ row.dusun }}
                                <span
                                    class="text-xs font-normal tabular-nums text-slate-500"
                                >
                                    (RT {{ row.rt }} / RW {{ row.rw }})
                                </span>
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ row.alamat || '-' }}
                            </p>
                        </div>
                    </template>

                    <template #cell-status_kesejahteraan="{ row }">
                        <StatusBadge
                            :status="
                                row.status_kesejahteraan || 'non_prioritas'
                            "
                            :label="
                                formatDtsenTableLabel(row.status_kesejahteraan)
                            "
                        />
                    </template>

                    <template #cell-jumlah_anggota="{ row }">
                        <div class="tabular-nums">
                            <span class="font-semibold text-slate-900">
                                {{ row.jumlah_anggota_aktif ?? 0 }} Aktif
                            </span>
                            <span class="text-xs text-slate-500">
                                / {{ row.jumlah_anggota ?? 0 }} Total Anggota
                            </span>
                        </div>
                    </template>
                </DataTable>
            </div>
        </div>

        <IndividuSearchModal
            :show="isSearchIndividuModalOpen"
            :daftar-dusun="daftar_dusun"
            :kartu-keluarga-data="kartu_keluarga?.data || []"
            @close="isSearchIndividuModalOpen = false"
            @select-kk="handleShowKkFromIndividu"
        />

        <KkDetailModal
            :show="isDetailKkModalOpen"
            :kk="activeDetailKk"
            :loading="isLoadingDetailKk"
            :is-operator="isOperator"
            :highlighted-member-id="highlightedMemberId"
            @close="closeDetailKkModal"
            @edit-kk="openEditKkModal"
            @add-member="openCreatePendudukModal"
            @edit-member="openEditPendudukModal"
            @mutate-member="openMutasiModal"
            @delete-member="handleDeletePenduduk"
        />

        <KkFormModal
            :show="isKkModalOpen"
            :editing-kk="editingKk"
            :daftar-dusun="daftar_dusun"
            @close="closeKkModal"
        />

        <PendudukFormModal
            :show="isPendudukModalOpen"
            :editing-penduduk="editingPenduduk"
            :target-kk="targetKkForNewMember"
            @close="closePendudukModal"
        />

        <MutasiPendudukModal
            :show="isMutasiModalOpen"
            :target="mutasiTarget"
            @close="closeMutasiModal"
        />

        <ImportPendudukModal ref="importModalRef" />
    </AppLayout>
</template>
