<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { AlertTriangle, Trash2, User, X } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { buildJabatanPresets, predictDraftSlot } from '@/Utils/sotkHierarchy';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingRow: {
        type: Object,
        default: null,
    },
    preset: {
        type: Object,
        default: null,
    },
    kelompokOptions: {
        type: Array,
        default: () => [],
    },
    resolvedAktifSotk: {
        type: Array,
        default: () => [],
    },
    resolvedDaftarDusun: {
        type: Array,
        default: () => [],
    },
    resolvedNextUrutan: {
        type: Number,
        default: 1,
    },
});

const emit = defineEmits(['close', 'delete']);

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

function initializeForm() {
    revokeFotoObjectUrl();
    formErrors.value = {};
    if (props.editingRow) {
        const row = props.editingRow;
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
    } else {
        const p = props.preset;
        const hasPreset = p && typeof p === 'object' && !('target' in p);
        formState.value = {
            nama_lengkap: '',
            jabatan: hasPreset && p.jabatan ? p.jabatan : '',
            kelompok_sotk:
                hasPreset && p.kelompok_sotk ? p.kelompok_sotk : 'sekretariat',
            nip_niap: '',
            urutan:
                hasPreset && typeof p.urutan === 'number'
                    ? p.urutan
                    : props.resolvedNextUrutan,
            is_aktif: true,
            foto: null,
            hapus_foto: false,
        };
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            initializeForm();
        } else {
            revokeFotoObjectUrl();
        }
    },
    { immediate: true },
);

const activeFotoPreviewUrl = computed(() => {
    if (fotoObjectUrl.value) {
        return fotoObjectUrl.value;
    }
    if (formState.value.hapus_foto) {
        return null;
    }
    return props.editingRow?.foto_url || null;
});

const jabatanPresets = computed(() =>
    buildJabatanPresets(
        formState.value.kelompok_sotk,
        props.resolvedDaftarDusun,
    ),
);

const draftPrediction = computed(() =>
    predictDraftSlot(
        formState.value,
        props.resolvedAktifSotk,
        props.editingRow?.id ?? null,
    ),
);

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
    if (props.editingRow?.foto_url) {
        formState.value.hapus_foto = true;
    }
}

function handleClose() {
    revokeFotoObjectUrl();
    emit('close');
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
    } else if (props.editingRow && formState.value.hapus_foto) {
        payload.hapus_foto = 1;
    }

    const url = props.editingRow
        ? `/panel/pengaturan/sotk/${props.editingRow.id}`
        : '/panel/pengaturan/sotk';

    if (props.editingRow) {
        payload._method = 'PUT';
    }

    router.post(url, payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            handleClose();
        },
        onError: (errors) => {
            formErrors.value = errors || {};
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="
            editingRow
                ? 'Edit Perangkat SOTK / BPD'
                : 'Tambah Perangkat SOTK / BPD'
        "
        max-width="lg"
        @close="handleClose"
    >
        <form id="sotk-form" class="space-y-4" @submit.prevent="submitSotk">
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
                        v-for="(itemPreset, idx) in jabatanPresets"
                        :key="itemPreset"
                        type="button"
                        :data-testid="`sotk-jabatan-preset-${idx}`"
                        :class="[
                            'rounded border px-2 py-0.5 text-[11px] font-medium transition-colors',
                            formState.jabatan === itemPreset
                                ? 'border-blue-600 bg-blue-50 text-blue-700'
                                : 'border-slate-200 bg-slate-50 text-slate-600 hover:border-blue-300 hover:bg-blue-50/50 hover:text-blue-700',
                        ]"
                        @click="applyJabatanPreset(itemPreset)"
                    >
                        {{ itemPreset }}
                    </button>
                </div>
                <p v-if="formErrors.jabatan" class="mt-1 text-xs text-red-600">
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
                        <p class="text-[11px] leading-relaxed text-slate-500">
                            Disarankan foto potret setengah badan berlatar
                            transparan (PNG/WEBP) agar menyatu rapi dengan kartu
                            Bagan Publik.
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
                <span>
                    Tampilkan pada Bagan Struktur Organisasi Beranda Publik
                    (/#sotk)
                </span>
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
                    @click="emit('delete', editingRow)"
                >
                    <Trash2 class="h-4 w-4" />
                    <span>Hapus</span>
                </button>

                <div class="flex items-center gap-2">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        @click="handleClose"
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
</template>
