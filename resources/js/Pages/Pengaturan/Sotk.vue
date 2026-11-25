<script setup>
import { computed, onUnmounted, ref } from 'vue';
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
    X,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SotkOrgChart from '@/Components/SotkOrgChart.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useConfirm } from '@/Composables/useConfirm';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    buildJabatanPresets,
    buildSotkHierarchyFromAll,
    predictDraftSlot,
} from '@/Utils/sotkHierarchy';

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

const pengaturanTabs = [
    {
        key: 'profil-desa',
        label: 'Profil & Kop',
        href: '/panel/pengaturan/profil-desa',
    },
    { key: 'sotk', label: 'SOTK', href: '/panel/pengaturan/sotk' },
    { key: 'ppid', label: 'Dokumen PPID', href: '/panel/pengaturan/ppid' },
    {
        key: 'pengguna',
        label: 'Pengguna',
        href: '/panel/pengaturan/pengguna',
    },
    { key: 'backup', label: 'Backup Data', href: '/panel/pengaturan/backup' },
];

const fallbackItems = computed(() => {
    if (Array.isArray(props.perangkatList)) {
        return props.perangkatList;
    }
    if (props.perangkatList && Array.isArray(props.perangkatList.data)) {
        return props.perangkatList.data;
    }
    return [];
});

// Sumber tunggal data aktif & disembunyikan (fallback ke perangkatList jika tidak dikirim di unit test)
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

const isModalOpen = ref(false);
const editingRow = ref(null);
const isSubmitting = ref(false);
const formErrors = ref({});
const fotoObjectUrl = ref(null);
const fotoInputRef = ref(null);

const formState = ref({
    nama_lengkap: '',
    jabatan: '',
    kelompok_sotk: 'sekretariat',
    nip_niap: '',
    urutan: 1,
    is_aktif: true,
    foto: null,
    hapus_foto: false,
});

function revokeFotoObjectUrl() {
    if (
        fotoObjectUrl.value &&
        typeof URL !== 'undefined' &&
        URL.revokeObjectURL
    ) {
        URL.revokeObjectURL(fotoObjectUrl.value);
    }
    fotoObjectUrl.value = null;
}

onUnmounted(() => {
    revokeFotoObjectUrl();
});

const activeFotoPreviewUrl = computed(() => {
    if (fotoObjectUrl.value) {
        return fotoObjectUrl.value;
    }
    if (formState.value.hapus_foto) {
        return null;
    }
    return editingRow.value?.foto_url || null;
});

const jabatanPresets = computed(() =>
    buildJabatanPresets(
        formState.value.kelompok_sotk,
        resolvedDaftarDusun.value,
    ),
);

const draftPrediction = computed(() =>
    predictDraftSlot(
        formState.value,
        resolvedAktifSotk.value,
        editingRow.value?.id ?? null,
    ),
);

function openCreateModal(preset = null) {
    revokeFotoObjectUrl();
    editingRow.value = null;
    formErrors.value = {};
    const hasPreset =
        preset && typeof preset === 'object' && !('target' in preset);
    formState.value = {
        nama_lengkap: '',
        jabatan: hasPreset && preset.jabatan ? preset.jabatan : '',
        kelompok_sotk:
            hasPreset && preset.kelompok_sotk
                ? preset.kelompok_sotk
                : 'sekretariat',
        nip_niap: '',
        urutan:
            hasPreset && typeof preset.urutan === 'number'
                ? preset.urutan
                : resolvedNextUrutan.value,
        is_aktif: true,
        foto: null,
        hapus_foto: false,
    };
    isModalOpen.value = true;
}

function openEditModal(row) {
    revokeFotoObjectUrl();
    editingRow.value = row;
    formErrors.value = {};
    formState.value = {
        nama_lengkap: row.nama_lengkap || '',
        jabatan: row.jabatan || '',
        kelompok_sotk: row.kelompok_sotk || 'sekretariat',
        nip_niap: row.nip_niap || '',
        urutan: Number(row.urutan ?? 1),
        is_aktif: Boolean(row.is_aktif),
        foto: null,
        hapus_foto: false,
    };
    isModalOpen.value = true;
}

function closeModal() {
    revokeFotoObjectUrl();
    isModalOpen.value = false;
    editingRow.value = null;
}

function applyJabatanPreset(label) {
    formState.value.jabatan = label;
}

function handleFotoChange(event) {
    const file = event.target?.files?.[0] || null;
    revokeFotoObjectUrl();
    formState.value.foto = file;
    formState.value.hapus_foto = false;
    if (file && typeof URL !== 'undefined' && URL.createObjectURL) {
        fotoObjectUrl.value = URL.createObjectURL(file);
    }
}

function clearOrRemoveFoto() {
    revokeFotoObjectUrl();
    if (fotoInputRef.value) {
        fotoInputRef.value.value = '';
    }
    if (formState.value.foto) {
        formState.value.foto = null;
        return;
    }
    if (editingRow.value?.foto_url) {
        formState.value.hapus_foto = true;
    }
}

function submitSotk() {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;
    formErrors.value = {};

    const payload = {
        nama_lengkap: formState.value.nama_lengkap,
        jabatan: formState.value.jabatan,
        kelompok_sotk: formState.value.kelompok_sotk,
        nip_niap: formState.value.nip_niap || '',
        urutan: Number(formState.value.urutan || 0),
        is_aktif: formState.value.is_aktif ? 1 : 0,
    };

    if (formState.value.foto) {
        payload.foto = formState.value.foto;
    } else if (editingRow.value && formState.value.hapus_foto) {
        payload.hapus_foto = 1;
    }

    const url = editingRow.value
        ? `/panel/pengaturan/sotk/${editingRow.value.id}`
        : '/panel/pengaturan/sotk';

    if (editingRow.value) {
        payload._method = 'PUT';
    }

    router.post(url, payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            closeModal();
        },
        onError: (errors) => {
            formErrors.value = errors || {};
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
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
            <SotkOrgChart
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

        <!-- MODAL TAMBAH / EDIT PERANGKAT SOTK -->
        <BaseModal
            :show="isModalOpen"
            :title="
                editingRow
                    ? 'Edit Perangkat SOTK / BPD'
                    : 'Tambah Perangkat SOTK / BPD'
            "
            max-width="lg"
            @close="closeModal"
        >
            <form
                id="sotk-form"
                class="space-y-4"
                @submit.prevent="submitSotk"
            >
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label
                            for="sotk-kelompok"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Kelompok SOTK <span class="text-red-600">*</span>
                        </label>
                        <select
                            id="sotk-kelompok"
                            v-model="formState.kelompok_sotk"
                            data-testid="sotk-select-kelompok"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        >
                            <option
                                v-for="opt in kelompokOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label
                            for="sotk-urutan"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Urutan Tampil <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="sotk-urutan"
                            v-model.number="formState.urutan"
                            type="number"
                            min="0"
                            max="999"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                </div>

                <div>
                    <label
                        for="sotk-jabatan"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Jabatan Resmi <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="sotk-jabatan"
                        v-model="formState.jabatan"
                        type="text"
                        placeholder="Contoh: Kepala Urusan Keuangan"
                        data-testid="sotk-input-jabatan"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <div
                        v-if="jabatanPresets.length > 0"
                        class="mt-1.5 flex flex-wrap items-center gap-1.5"
                    >
                        <span class="text-[11px] text-slate-500"
                            >Pilihan cepat:</span
                        >
                        <button
                            v-for="(preset, idx) in jabatanPresets"
                            :key="preset"
                            type="button"
                            :data-testid="`sotk-jabatan-preset-${idx}`"
                            :class="[
                                'rounded border px-2 py-0.5 text-[11px] font-medium transition-colors',
                                formState.jabatan === preset
                                    ? 'border-blue-600 bg-blue-50 text-blue-700'
                                    : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700',
                            ]"
                            @click="applyJabatanPreset(preset)"
                        >
                            {{ preset }}
                        </button>
                    </div>
                    <p
                        v-if="formErrors.jabatan"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.jabatan }}
                    </p>
                </div>

                <!-- Pratinjau Posisi di Bagan Publik secara Real-Time -->
                <div
                    data-testid="sotk-draft-slot-preview"
                    :class="[
                        'rounded-md border px-3 py-2 text-xs',
                        draftPrediction.conflictWarning ||
                        draftPrediction.slot.isWarning
                            ? 'border-amber-200 bg-amber-50/80 text-amber-900'
                            : 'border-slate-200 bg-slate-50 text-slate-700',
                    ]"
                >
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-medium text-slate-600"
                            >Posisi di Bagan Publik:</span
                        >
                        <StatusBadge
                            :color="draftPrediction.slot.color"
                            :label="draftPrediction.slot.label"
                        />
                        <span class="text-slate-500">
                            &mdash; {{ draftPrediction.slot.position }}
                        </span>
                    </div>
                    <p
                        v-if="draftPrediction.conflictWarning"
                        class="mt-1 flex items-start gap-1.5 text-[11px] text-amber-800"
                    >
                        <AlertTriangle
                            class="mt-0.5 h-3.5 w-3.5 shrink-0 text-amber-600"
                        />
                        <span>{{ draftPrediction.conflictWarning }}</span>
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="sotk-nama"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Nama Lengkap <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="sotk-nama"
                            v-model="formState.nama_lengkap"
                            type="text"
                            data-testid="sotk-input-nama"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.nama_lengkap"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.nama_lengkap }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="sotk-nip"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            NIP / NIAP
                        </label>
                        <input
                            id="sotk-nip"
                            v-model="formState.nip_niap"
                            type="text"
                            placeholder="Opsional"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p class="mt-1 text-[11px] text-slate-500">
                            {{
                                draftPrediction.slot.showNipOnPublic
                                    ? 'Tampil di bawah jabatan pada kartu publik jika diisi.'
                                    : 'Arsip internal (tidak ditampilkan di kartu baris publik).'
                            }}
                        </p>
                    </div>
                </div>

                <!-- Foto Perangkat dengan Pratinjau Sesuai Kartu Publik -->
                <div>
                    <label
                        for="sotk-foto"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Foto Perangkat (Maks. 3 MB JPG/PNG/WEBP)
                    </label>
                    <div class="flex items-start gap-3.5">
                        <div
                            class="relative flex h-24 w-20 shrink-0 items-end justify-center overflow-hidden rounded-md border border-slate-200 bg-gradient-to-t from-slate-100 via-slate-50 to-white px-1 pt-1.5"
                        >
                            <img
                                v-if="activeFotoPreviewUrl"
                                :src="activeFotoPreviewUrl"
                                alt="Pratinjau foto perangkat"
                                data-testid="sotk-foto-preview"
                                class="h-full w-auto object-contain object-bottom"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center"
                            >
                                <div
                                    class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                >
                                    <User class="h-5 w-5" />
                                </div>
                            </div>
                        </div>

                        <div class="min-w-0 flex-1 space-y-2">
                            <input
                                id="sotk-foto"
                                ref="fotoInputRef"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-slate-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700"
                                @change="handleFotoChange"
                            />
                            <p
                                class="text-[11px] leading-relaxed text-slate-500"
                            >
                                Disarankan foto potret setengah badan berlatar
                                transparan (PNG/WEBP) agar menyatu rapi dengan
                                kartu Bagan Publik.
                            </p>
                            <button
                                v-if="activeFotoPreviewUrl"
                                type="button"
                                data-testid="sotk-remove-foto-btn"
                                class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:text-red-700"
                                @click="clearOrRemoveFoto"
                            >
                                <X class="h-3.5 w-3.5" />
                                <span>{{
                                    formState.foto
                                        ? 'Batalkan Foto Baru'
                                        : 'Hapus Foto Saat Ini'
                                }}</span>
                            </button>
                            <p
                                v-if="formErrors.foto"
                                class="text-xs text-red-600"
                            >
                                {{ formErrors.foto }}
                            </p>
                        </div>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input
                        v-model="formState.is_aktif"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-blue-600"
                    />
                    <span
                        >Tampilkan pada Bagan Struktur Organisasi Beranda Publik
                        (/#sotk)</span
                    >
                </label>
            </form>

            <template #footer>
                <div
                    :class="[
                        'flex items-center gap-2',
                        editingRow ? 'justify-between' : 'justify-end',
                    ]"
                >
                    <button
                        v-if="editingRow"
                        type="button"
                        data-testid="delete-sotk-modal-btn"
                        class="inline-flex h-10 items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 text-sm font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700"
                        @click="handleDelete(editingRow)"
                    >
                        <Trash2 class="h-4 w-4" />
                        <span>Hapus</span>
                    </button>

                    <div class="flex items-center gap-2">
                        <BaseButton
                            type="button"
                            variant="secondary"
                            @click="closeModal"
                        >
                            Batal
                        </BaseButton>
                        <BaseButton
                            type="submit"
                            form="sotk-form"
                            variant="primary"
                            :loading="isSubmitting"
                            data-testid="submit-sotk-btn"
                        >
                            Simpan Data
                        </BaseButton>
                    </div>
                </div>
            </template>
        </BaseModal>
    </AppLayout>
</template>
