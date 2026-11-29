<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    MessageCircle,
    Plus,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import UnifiedFilterBar from '@/Components/UnifiedFilterBar.vue';
import DataTable from '@/Components/DataTable.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BuatSuratLoketModal from '@/Components/BuatSuratLoketModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import VerifikasiSuratModal from './Partials/VerifikasiSuratModal.vue';
import TolakSuratModal from './Partials/TolakSuratModal.vue';

const props = defineProps({
    antrean: {
        type: Array,
        default: () => [],
    },
    jumlah_menunggu: {
        type: Number,
        default: 0,
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    opsi_jenis_surat: {
        type: Array,
        default: () => [],
    },
    pejabat_penandatangan: {
        type: Array,
        default: () => [],
    },
    tanggal_hari_ini: {
        type: String,
        default: () => new Date().toISOString().slice(0, 10),
    },
    residents: {
        type: Array,
        default: null,
    },
});

const confirm = useConfirm();
const { can } = usePermissions();
const { isInPageLoading } = usePageLoading();
const showBuatModal = ref(false);

const isOperator = computed(() => can('manage_persuratan'));

const persuratanTabs = computed(() => [
    {
        key: 'antrean',
        label: 'Antrean Online',
        href: '/panel/persuratan/antrean',
        badge: props.jumlah_menunggu,
        active: true,
    },
    {
        key: 'surat-keluar',
        label: 'Buku Agenda Surat Keluar',
        href: '/panel/persuratan/surat-keluar',
        active: false,
    },
    {
        key: 'surat-masuk',
        label: 'Buku Agenda Surat Masuk',
        href: '/panel/persuratan/surat-masuk',
        active: false,
    },
]);

const searchQuery = ref(props.filters?.search || '');
const selectedStatus = ref(props.filters?.status || '');

const hasActiveFilters = computed(() =>
    Boolean(searchQuery.value || selectedStatus.value),
);

const filteredAntrean = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return (props.antrean || []).filter((item) => {
        if (q) {
            const matchName = String(item.nama_pemohon || '')
                .toLowerCase()
                .includes(q);
            const matchNik = String(item.nik_pemohon || '').includes(q);
            const matchNo = String(item.nomor_surat || '')
                .toLowerCase()
                .includes(q);
            if (!matchName && !matchNik && !matchNo) {
                return false;
            }
        }

        if (selectedStatus.value && item.status !== selectedStatus.value) {
            return false;
        }

        return true;
    });
});

function resetFilters() {
    searchQuery.value = '';
    selectedStatus.value = '';
}

const columns = [
    { key: 'pemohon', label: 'Pemohon & NIK' },
    { key: 'jenis_surat', label: 'Jenis Surat & Keperluan' },
    { key: 'kontak', label: 'Waktu Pengajuan' },
    { key: 'status', label: 'Status' },
    {
        key: 'actions',
        label: 'Aksi',
        align: 'right',
        class: 'whitespace-nowrap',
        cellClass: 'whitespace-nowrap',
    },
];

function buildWaPickupUrl(row) {
    if (row.wa_pickup_url) {
        return row.wa_pickup_url;
    }
    if (!row.no_wa_pemohon) {
        return '';
    }
    const cleanPhone = String(row.no_wa_pemohon).replace(/\D/g, '');
    const normalizedPhone = cleanPhone.startsWith('08')
        ? `62${cleanPhone.slice(1)}`
        : cleanPhone;
    const message = `Halo Bpk/Ibu ${row.nama_pemohon}, Surat ${row.jenis_surat_label} Anda sudah selesai dicetak dan ditandatangani. Silakan diambil di Kantor Desa dengan membawa KTP/KK asli.`;
    return `https://wa.me/${normalizedPhone}?text=${encodeURIComponent(message)}`;
}

// Orkestrasi Modal Verifikasi & Tolak
const showVerifikasiModal = ref(false);
const activeAntrean = ref(null);

function openVerifikasiModal(item) {
    activeAntrean.value = item;
    showVerifikasiModal.value = true;
}

const showTolakModal = ref(false);
const tolakTarget = ref(null);

function openTolakModal(item) {
    tolakTarget.value = item;
    showTolakModal.value = true;
}

function handleSwitchToTolak(item) {
    showVerifikasiModal.value = false;
    if (item) {
        openTolakModal(item);
    }
}

async function handleDeleteAntrean(item) {
    const ok = await confirm.ask({
        title: 'Hapus Antrean Permohonan?',
        message: `Apakah Anda yakin ingin menghapus data permohonan dari ${item.nama_pemohon}?`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) {
        return;
    }

    router.delete(`/panel/persuratan/surat-keluar/${item.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Antrean Permohonan Surat Online" />

    <AppLayout>
        <div class="space-y-6">
            <PageHeader
                title="Persuratan & Buku Agenda Desa"
                subtitle="Pelayanan permohonan surat online warga, layanan kilat loket 10 template, dan pengarsipan Buku Agenda Surat."
            >
                <template #actions>
                    <BaseButton
                        v-if="isOperator"
                        variant="primary"
                        data-testid="btn-buat-surat-loket"
                        @click="showBuatModal = true"
                    >
                        <Plus class="mr-1.5 h-4 w-4" />
                        <span>Buat Surat</span>
                    </BaseButton>
                </template>
            </PageHeader>

            <!-- Navigasi 3 Tab Grup Persuratan -->
            <ContextualTabs :tabs="persuratanTabs" />

            <!-- Filter Bar -->
            <UnifiedFilterBar
                v-model="searchQuery"
                search-placeholder="Cari nama pemohon, NIK, atau nomor surat..."
                :has-active-filters="hasActiveFilters"
                @reset="resetFilters"
            >
                <template #filters>
                    <select
                        v-model="selectedStatus"
                        aria-label="Filter Status Antrean"
                        data-testid="filter-status-antrean"
                        class="h-10 rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-700 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    >
                        <option value="">Semua Status</option>
                        <option value="menunggu_verifikasi">
                            Menunggu Verifikasi
                        </option>
                        <option value="terbit">Terbit / Dicetak</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </template>
            </UnifiedFilterBar>

            <!-- Tabel Antrean Permohonan Surat Online -->
            <DataTable
                :columns="columns"
                :rows="filteredAntrean"
                :loading="isInPageLoading"
                empty-title="Belum ada permohonan surat online dari warga"
                empty-description="Permohonan yang diajukan melalui halaman Layanan Mandiri Warga akan otomatis tampil di daftar antrean ini."
            >
                <template #cell-pemohon="{ row }">
                    <div>
                        <p class="font-semibold text-slate-900">
                            {{ row.nama_pemohon }}
                        </p>
                        <p class="text-xs tabular-nums text-slate-500">
                            NIK: {{ row.nik_pemohon }}
                            <span v-if="row.dusun_pemohon">
                                &bull; {{ row.dusun_pemohon }}
                            </span>
                        </p>
                    </div>
                </template>

                <template #cell-jenis_surat="{ row }">
                    <div>
                        <p class="font-medium text-slate-900">
                            {{ row.jenis_surat_label }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Keperluan: {{ row.keperluan }}
                        </p>
                    </div>
                </template>

                <template #cell-kontak="{ row }">
                    <div class="text-xs tabular-nums text-slate-700">
                        <p>{{ row.created_at || '—' }}</p>
                    </div>
                </template>

                <template #cell-status="{ row }">
                    <div class="space-y-1">
                        <StatusBadge
                            :status="row.status"
                            :label="row.status_label"
                        />
                        <p
                            v-if="row.alasan_penolakan"
                            class="text-xs text-red-600"
                        >
                            Alasan: {{ row.alasan_penolakan }}
                        </p>
                    </div>
                </template>

                <template #cell-actions="{ row }">
                    <div
                        class="flex items-center justify-end gap-1.5 whitespace-nowrap"
                    >
                        <!-- Aksi saat Menunggu Verifikasi (Khusus Operator) -->
                        <template
                            v-if="
                                row.status === 'menunggu_verifikasi' &&
                                isOperator
                            "
                        >
                            <button
                                type="button"
                                :data-testid="`btn-verifikasi-antrean-${row.id}`"
                                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-2.5 text-xs font-medium text-blue-700 shadow-xs transition-colors hover:bg-blue-100 hover:text-blue-800"
                                @click="openVerifikasiModal(row)"
                            >
                                <CheckCircle2 class="h-3.5 w-3.5" />
                                <span>Verifikasi</span>
                            </button>

                            <button
                                type="button"
                                :data-testid="`btn-tolak-antrean-${row.id}`"
                                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 shadow-xs transition-colors hover:bg-red-50 hover:text-red-700"
                                @click="openTolakModal(row)"
                            >
                                <XCircle class="h-3.5 w-3.5" />
                                <span>Tolak</span>
                            </button>
                        </template>

                        <!-- Aksi saat sudah Terbit (Kabari Warga via WA) -->
                        <template v-else-if="row.status === 'terbit'">
                            <a
                                v-if="row.no_wa_pemohon"
                                :href="buildWaPickupUrl(row)"
                                target="_blank"
                                rel="noopener noreferrer"
                                :data-testid="`btn-wa-pickup-${row.id}`"
                                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md bg-emerald-600 px-2.5 text-xs font-medium text-white shadow-xs transition-colors hover:bg-emerald-700"
                            >
                                <MessageCircle class="h-3.5 w-3.5" />
                                <span>Whatsapp</span>
                            </a>
                        </template>

                        <!-- Hapus Antrean jika Ditolak -->
                        <button
                            v-if="row.status === 'ditolak' && isOperator"
                            type="button"
                            :data-testid="`btn-delete-antrean-${row.id}`"
                            class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 shadow-xs transition-colors hover:bg-red-50 hover:text-red-700"
                            @click="handleDeleteAntrean(row)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                            <span>Hapus</span>
                        </button>
                    </div>
                </template>
            </DataTable>
        </div>

        <VerifikasiSuratModal
            :show="showVerifikasiModal"
            :antrean="activeAntrean"
            :pejabat-penandatangan="pejabat_penandatangan"
            :is-operator="isOperator"
            @close="showVerifikasiModal = false"
            @reject="handleSwitchToTolak"
        />

        <TolakSuratModal
            :show="showTolakModal"
            :target="tolakTarget"
            @close="showTolakModal = false"
        />

        <BuatSuratLoketModal
            :show="showBuatModal"
            :opsi_jenis_surat="opsi_jenis_surat"
            :pejabat_penandatangan="pejabat_penandatangan"
            :tanggal_hari_ini="tanggal_hari_ini"
            :residents="residents"
            @close="showBuatModal = false"
        />
    </AppLayout>
</template>
