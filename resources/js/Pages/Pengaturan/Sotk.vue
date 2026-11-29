<script setup>
import { computed, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ExternalLink,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    Trash2,
    User,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import SotkOrgChart from '@/Components/SotkOrgChart.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { usePageLoading } from '@/Composables/usePageLoading';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PENGATURAN_TABS } from '@/Utils/pengaturanTabs';
import { buildSotkHierarchyFromAll } from '@/Utils/sotkHierarchy';
import SotkFormModal from './Partials/SotkFormModal.vue';

const props = defineProps({
    perangkatList: {
        type: [Array, Object],
        default: () => [],
    },
    allAktifSotk: {
        type: Array,
        default: null,
    },
    nonaktifSotk: {
        type: Array,
        default: null,
    },
    totalCount: {
        type: Number,
        default: null,
    },
    nonaktifCount: {
        type: Number,
        default: null,
    },
    nextUrutan: {
        type: Number,
        default: null,
    },
    daftarDusun: {
        type: Array,
        default: null,
    },
    kelompokOptions: {
        type: Array,
        default: () => [
            { value: 'pimpinan', label: 'Pimpinan Pemerintah Desa' },
            { value: 'sekretariat', label: 'Sekretariat Desa (Sekdes & Kaur)' },
            { value: 'pelaksana_teknis', label: 'Pelaksana Teknis (Kasi)' },
            {
                value: 'kewilayahan_dusun',
                label: 'Pelaksana Kewilayahan (Kepala Dusun)',
            },
            { value: 'bpd', label: 'Badan Permusyawaratan Desa (BPD)' },
        ],
    },
});

const page = usePage();
const confirm = useConfirm();
const { isInPageLoading } = usePageLoading();
const pengaturanTabs = PENGATURAN_TABS;

const fallbackItems = computed(() => {
    if (Array.isArray(props.perangkatList)) {
        return props.perangkatList;
    }
    if (props.perangkatList && Array.isArray(props.perangkatList.data)) {
        return props.perangkatList.data;
    }
    return [];
});

const resolvedAktifSotk = computed(() => {
    if (Array.isArray(props.allAktifSotk)) {
        return props.allAktifSotk;
    }
    return fallbackItems.value.filter((p) => p && p.is_aktif !== false);
});

const resolvedNonaktifSotk = computed(() => {
    if (Array.isArray(props.nonaktifSotk)) {
        return props.nonaktifSotk;
    }
    return fallbackItems.value.filter((p) => p && p.is_aktif === false);
});

const activePemerintahList = computed(() =>
    resolvedAktifSotk.value.filter((p) => p.kelompok_sotk !== 'bpd'),
);

const activeBpdList = computed(() =>
    resolvedAktifSotk.value.filter((p) => p.kelompok_sotk === 'bpd'),
);

const publicHierarchy = computed(() =>
    buildSotkHierarchyFromAll(resolvedAktifSotk.value),
);

const resolvedNextUrutan = computed(() => {
    if (typeof props.nextUrutan === 'number' && props.nextUrutan > 0) {
        return props.nextUrutan;
    }
    const combined = [...resolvedAktifSotk.value, ...resolvedNonaktifSotk.value];
    const maxUrutan = combined.reduce(
        (max, item) => Math.max(max, Number(item?.urutan ?? 0)),
        0,
    );
    return maxUrutan + 1;
});

const resolvedDaftarDusun = computed(() => {
    if (Array.isArray(props.daftarDusun) && props.daftarDusun.length > 0) {
        return props.daftarDusun;
    }
    return page.props?.profil_desa?.daftar_dusun || [];
});

const missingCoreSlots = computed(() => {
    const missing = [];
    if (!publicHierarchy.value.kades) {
        missing.push({
            key: 'kades',
            label: 'Kepala Desa',
            preset: {
                kelompok_sotk: 'pimpinan',
                jabatan: 'Kepala Desa',
                urutan: 1,
            },
        });
    }
    if (!publicHierarchy.value.sekdes) {
        missing.push({
            key: 'sekdes',
            label: 'Sekretaris Desa',
            preset: {
                kelompok_sotk: 'sekretariat',
                jabatan: 'Sekretaris Desa',
                urutan: 2,
            },
        });
    }
    return missing;
});

// Orkestrasi Modal Tambah / Edit SOTK
const isModalOpen = ref(false);
const editingRow = ref(null);
const createPreset = ref(null);

function openCreateModal(preset = null) {
    editingRow.value = null;
    createPreset.value =
        preset && typeof preset === 'object' && !('target' in preset)
            ? preset
            : null;
    isModalOpen.value = true;
}

function openEditModal(row) {
    createPreset.value = null;
    editingRow.value = row;
    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    editingRow.value = null;
    createPreset.value = null;
}

function handleToggleStatus(row) {
    router.patch(
        `/panel/pengaturan/sotk/${row.id}/status`,
        {},
        { preserveScroll: true },
    );
}

async function handleDelete(row) {
    if (!row) {
        return;
    }

    const ok = await confirm.ask({
        title: 'Hapus Perangkat SOTK?',
        message: `Data perangkat "${row.nama_lengkap}" (${row.jabatan}) akan dihapus dari bagan Struktur Organisasi Desa.`,
        confirmText: 'Ya, Hapus',
        variant: 'danger',
    });

    if (!ok) {
        return;
    }

    closeModal();
    router.delete(`/panel/pengaturan/sotk/${row.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Struktur Organisasi (SOTK & BPD)" />

        <PageHeader
            title="Pengaturan Sistem"
            description="Kelola struktur perangkat desa, kepala dusun, dan anggota BPD langsung pada pratinjau Bagan Struktur Organisasi publik."
        >
            <template #actions>
                <a
                    href="/#sotk"
                    target="_blank"
                    rel="noopener noreferrer"
                    data-testid="view-public-sotk-link"
                    class="inline-flex h-10 items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                >
                    <ExternalLink class="h-4 w-4 text-slate-500" />
                    <span>Lihat di Publik</span>
                </a>
                <BaseButton
                    variant="primary"
                    data-testid="add-sotk-btn"
                    @click="openCreateModal()"
                >
                    <Plus class="h-4 w-4" :stroke-width="2" />
                    <span>Tambah Perangkat SOTK</span>
                </BaseButton>
            </template>
        </PageHeader>

        <ContextualTabs :tabs="pengaturanTabs" />

        <!-- Baris Info & Ringkasan Ringkas -->
        <div
            class="mb-4 flex flex-col gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-xs sm:flex-row sm:items-center sm:justify-between"
        >
            <p class="text-slate-600">
                Klik kartu pejabat pada bagan untuk mengubah atau menghapus
                data, atau klik
                <strong class="text-slate-800">+ Tambah</strong> pada posisi
                yang diinginkan.
            </p>

            <div class="flex flex-wrap items-center gap-2 text-slate-600">
                <span class="tabular-nums">
                    Tayang Publik:
                    <strong class="text-slate-900">{{
                        resolvedAktifSotk.length
                    }}</strong>
                </span>
                <span class="text-slate-300">&bull;</span>
                <span class="tabular-nums">
                    Pemerintah:
                    <strong class="text-slate-900">{{
                        activePemerintahList.length
                    }}</strong>
                </span>
                <span class="text-slate-300">&bull;</span>
                <span class="tabular-nums">
                    BPD:
                    <strong class="text-slate-900">{{
                        activeBpdList.length
                    }}</strong>
                </span>
                <button
                    v-for="slot in missingCoreSlots"
                    :key="slot.key"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800 transition-colors hover:bg-amber-100"
                    @click="openCreateModal(slot.preset)"
                >
                    <AlertTriangle class="h-3 w-3 text-amber-600" />
                    <span>+ Isi {{ slot.label }}</span>
                </button>
            </div>
        </div>

        <!-- PRATINJAU BAGAN PUBLIK INTERAKTIF 1:1 -->
        <div data-testid="sotk-chart-preview-panel">
            <div
                v-if="isInPageLoading"
                data-testid="sotk-chart-skeleton"
                role="status"
                aria-busy="true"
                aria-label="Memuat bagan struktur organisasi desa"
                class="space-y-6 rounded-lg border border-slate-200 bg-white p-6 shadow-xs"
            >
                <div class="flex flex-col items-center space-y-2.5">
                    <SkeletonBlock class="h-20 w-16" rounded="lg" />
                    <SkeletonBlock class="h-4 w-40" />
                    <SkeletonBlock class="h-3 w-28" />
                </div>

                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        v-for="idx in 8"
                        :key="`sotk-sk-${idx}`"
                        class="flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50/40 p-3"
                    >
                        <SkeletonBlock
                            rounded="md"
                            class="h-14 w-11 shrink-0"
                        />
                        <div class="min-w-0 flex-1 space-y-2">
                            <SkeletonBlock class="h-3.5 w-4/5" />
                            <SkeletonBlock class="h-3 w-3/5" />
                        </div>
                    </div>
                </div>
            </div>
            <SotkOrgChart
                v-else
                :pemerintah="activePemerintahList"
                :bpd="activeBpdList"
                :interactive="true"
                @edit="openEditModal"
                @add="openCreateModal"
            />
        </div>

        <!-- DAFTAR RINGKAS PERANGKAT DISEMBUNYIKAN (Hanya tampil jika ada data nonaktif) -->
        <section
            v-if="resolvedNonaktifSotk.length > 0"
            data-testid="sotk-hidden-section"
            class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-4"
        >
            <div class="mb-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <EyeOff class="h-4 w-4 text-slate-400" />
                    <h2 class="text-sm font-semibold text-slate-800">
                        Disembunyikan dari Halaman Publik ({{
                            resolvedNonaktifSotk.length
                        }})
                    </h2>
                </div>
                <span class="text-xs text-slate-500">
                    Tidak ditampilkan pada bagan publik /#sotk
                </span>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="row in resolvedNonaktifSotk"
                    :key="row.id"
                    :data-testid="`sotk-hidden-card-${row.id}`"
                    class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3"
                >
                    <div class="flex min-w-0 items-center gap-2.5">
                        <div
                            class="flex h-11 w-9 shrink-0 items-end justify-center overflow-hidden rounded-md border border-slate-200 bg-gradient-to-t from-slate-100 via-slate-50 to-white px-0.5 pt-1"
                        >
                            <img
                                v-if="row.foto_url"
                                :src="row.foto_url"
                                :alt="row.nama_lengkap"
                                class="h-full w-auto object-contain object-bottom opacity-75"
                            />
                            <User v-else class="mb-2 h-4 w-4 text-slate-400" />
                        </div>
                        <div class="min-w-0">
                            <p
                                class="truncate text-xs font-bold text-slate-800"
                                :title="row.nama_lengkap"
                            >
                                {{ row.nama_lengkap }}
                            </p>
                            <p
                                class="truncate text-[11px] text-slate-500"
                                :title="row.jabatan"
                            >
                                {{ row.jabatan }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-1">
                        <button
                            type="button"
                            :data-testid="`toggle-sotk-btn-${row.id}`"
                            title="Tayangkan kembali ke Bagan Publik"
                            class="inline-flex h-7 items-center gap-1 rounded border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-700 hover:border-blue-300 hover:text-blue-700"
                            @click="handleToggleStatus(row)"
                        >
                            <Eye class="h-3 w-3" />
                            <span>Tayangkan</span>
                        </button>
                        <button
                            type="button"
                            :data-testid="`edit-sotk-btn-${row.id}`"
                            title="Edit"
                            class="inline-flex h-7 w-7 items-center justify-center rounded border border-slate-200 bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                            @click="openEditModal(row)"
                        >
                            <Pencil class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            :data-testid="`delete-sotk-btn-${row.id}`"
                            title="Hapus"
                            class="inline-flex h-7 w-7 items-center justify-center rounded border border-red-200 bg-white text-red-600 hover:bg-red-50 hover:text-red-700"
                            @click="handleDelete(row)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <SotkFormModal
            :show="isModalOpen"
            :editing-row="editingRow"
            :preset="createPreset"
            :kelompok-options="kelompokOptions"
            :resolved-aktif-sotk="resolvedAktifSotk"
            :resolved-daftar-dusun="resolvedDaftarDusun"
            :resolved-next-urutan="resolvedNextUrutan"
            @close="closeModal"
            @delete="handleDelete"
        />
    </AppLayout>
</template>
