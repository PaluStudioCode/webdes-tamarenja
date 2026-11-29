<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { usePageLoading } from '@/Composables/usePageLoading';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PENGATURAN_TABS } from '@/Utils/pengaturanTabs';

const props = defineProps({
    tahunAnggaranList: {
        type: Array,
        default: () => [],
    },
    suggestedNextYear: {
        type: Number,
        default: () => new Date().getFullYear() + 1,
    },
});

const confirm = useConfirm();
const { isInPageLoading } = usePageLoading();

const showModal = ref(false);
const editingRow = ref(null);
const isSubmitting = ref(false);
const formErrors = ref({});
const isCustomDateTouched = ref(false);

const form = ref({
    tahun: props.suggestedNextYear,
    tanggal_mulai: `${props.suggestedNextYear}-01-01`,
    tanggal_selesai: `${props.suggestedNextYear}-12-31`,
    keterangan: '',
    is_aktif: false,
});

const isEditing = computed(() => Boolean(editingRow.value?.id));

const BULAN_LENGKAP = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

function formatDateLongId(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') {
        return '—';
    }
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some((n) => Number.isNaN(n))) {
        return isoDate;
    }
    const [yr, mo, dy] = parts;
    const bulan = BULAN_LENGKAP[mo - 1] || String(mo);
    return `${dy} ${bulan} ${yr}`;
}

const draftPeriodePreview = computed(() => {
    if (!form.value.tanggal_mulai || !form.value.tanggal_selesai) {
        return '';
    }
    return `${formatDateLongId(form.value.tanggal_mulai)} s/d ${formatDateLongId(form.value.tanggal_selesai)}`;
});

// Otomatis sesuaikan default 1 Jan – 31 Des saat tahun diubah pada mode tambah (kecuali user sudah ubah tanggal manual)
watch(
    () => form.value.tahun,
    (newTahun) => {
        if (isEditing.value || isCustomDateTouched.value) {
            return;
        }
        const yr = Number(newTahun);
        if (Number.isInteger(yr) && yr >= 2000 && yr <= 2100) {
            form.value.tanggal_mulai = `${yr}-01-01`;
            form.value.tanggal_selesai = `${yr}-12-31`;
        }
    },
);

function openCreateModal() {
    const nextYr = Number(props.suggestedNextYear || new Date().getFullYear());
    editingRow.value = null;
    isCustomDateTouched.value = false;
    formErrors.value = {};
    form.value = {
        tahun: nextYr,
        tanggal_mulai: `${nextYr}-01-01`,
        tanggal_selesai: `${nextYr}-12-31`,
        keterangan: '',
        is_aktif: false,
    };
    showModal.value = true;
}

function openEditModal(row) {
    editingRow.value = row;
    isCustomDateTouched.value = true;
    formErrors.value = {};
    form.value = {
        tahun: Number(row.tahun),
        tanggal_mulai: row.tanggal_mulai || `${row.tahun}-01-01`,
        tanggal_selesai: row.tanggal_selesai || `${row.tahun}-12-31`,
        keterangan: row.keterangan || '',
        is_aktif: Boolean(row.is_aktif),
    };
    showModal.value = true;
}

function closeModal() {
    showModal.value = false;
    formErrors.value = {};
}

function submitForm() {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;
    formErrors.value = {};

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showModal.value = false;
        },
        onError: (errors) => {
            formErrors.value = errors || {};
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    };

    if (isEditing.value && editingRow.value?.id) {
        router.put(
            `/panel/pengaturan/tahun-anggaran/${editingRow.value.id}`,
            {
                tanggal_mulai: form.value.tanggal_mulai,
                tanggal_selesai: form.value.tanggal_selesai,
                keterangan: form.value.keterangan || null,
            },
            options,
        );
        return;
    }

    router.post(
        '/panel/pengaturan/tahun-anggaran',
        {
            tahun: Number(form.value.tahun),
            tanggal_mulai: form.value.tanggal_mulai,
            tanggal_selesai: form.value.tanggal_selesai,
            keterangan: form.value.keterangan || null,
            is_aktif: Boolean(form.value.is_aktif),
        },
        options,
    );
}

async function handleActivate(row) {
    if (row.is_aktif) {
        return;
    }

    const ok = await confirm.ask({
        title: `Aktifkan Tahun Anggaran ${row.tahun}?`,
        message: `TA ${row.tahun} (${row.periode_lengkap || row.periode_label}) akan ditetapkan sebagai Tahun Anggaran Aktif bawaan pada portal publik dan seluruh panel operasional.`,
        confirmText: `Ya, Aktifkan TA ${row.tahun}`,
        cancelText: 'Batal',
        variant: 'info',
    });

    if (!ok) {
        return;
    }

    router.patch(
        `/panel/pengaturan/tahun-anggaran/${row.id}/aktifkan`,
        {},
        { preserveScroll: true },
    );
}

async function handleDelete(row) {
    if (!row.can_delete) {
        return;
    }

    const ok = await confirm.ask({
        title: `Hapus Tahun Anggaran ${row.tahun}?`,
        message: `Periode TA ${row.tahun} (${row.periode_lengkap || row.periode_label}) belum memiliki data transaksi dan akan dihapus dari daftar pilihan Tahun Anggaran.`,
        confirmText: 'Ya, Hapus',
        cancelText: 'Batal',
        variant: 'danger',
    });

    if (!ok) {
        return;
    }

    router.delete(`/panel/pengaturan/tahun-anggaran/${row.id}`, {
        preserveScroll: true,
    });
}

function getDeleteDisabledReason(row) {
    if (row.is_aktif) {
        return 'Tahun Anggaran yang sedang aktif tidak dapat dihapus.';
    }
    const total = Number(row.usage?.total || 0);
    if (total > 0) {
        return `Tidak dapat dihapus karena masih memiliki ${total} catatan data terkait.`;
    }
    return 'Hapus periode tahun anggaran';
}

function formatUsageBadges(usage) {
    if (!usage) {
        return [];
    }
    const items = [];
    if (Number(usage.apbdes || 0) > 0) {
        items.push(`${usage.apbdes} APBDes`);
    }
    if (Number(usage.proyek || 0) > 0) {
        items.push(`${usage.proyek} Proyek`);
    }
    if (Number(usage.bansos || 0) > 0) {
        items.push(`${usage.bansos} Bansos`);
    }
    const totalSurat =
        Number(usage.surat_keluar || 0) + Number(usage.surat_masuk || 0);
    if (totalSurat > 0) {
        items.push(`${totalSurat} Surat`);
    }
    return items;
}
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Tahun Anggaran" />

        <PageHeader
            title="Pengaturan Sistem"
            description="Kelola daftar master periode Tahun Anggaran (tanggal mulai, tanggal selesai, dan tahun aktif bawaan) sebagai acuan Topbar, APBDes, dan laporan PDF F4."
        >
            <template #actions>
                <BaseButton
                    variant="primary"
                    data-testid="add-tahun-anggaran-btn"
                    @click="openCreateModal"
                >
                    <Plus class="h-4 w-4" :stroke-width="2" />
                    <span>Tambah Tahun Anggaran</span>
                </BaseButton>
            </template>
        </PageHeader>

        <ContextualTabs :tabs="PENGATURAN_TABS" />

        <div
            data-testid="tahun-anggaran-table-card"
            class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs"
        >
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500"
                        >
                            <th class="px-5 py-3.5">Tahun Anggaran</th>
                            <th class="px-4 py-3.5">Periode Berlaku</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Ringkasan Data</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody
                        v-if="isInPageLoading"
                        data-testid="tahun-anggaran-skeleton"
                        role="status"
                        aria-busy="true"
                        aria-label="Memuat daftar periode tahun anggaran"
                        class="divide-y divide-slate-200"
                    >
                        <tr v-for="rowIdx in 4" :key="`ta-sk-${rowIdx}`">
                            <td class="px-5 py-4 align-middle">
                                <div class="space-y-1.5">
                                    <SkeletonBlock class="h-4 w-20" />
                                    <SkeletonBlock class="h-3 w-36" />
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="space-y-1.5">
                                    <SkeletonBlock class="h-4 w-44" />
                                    <SkeletonBlock class="h-3 w-32" />
                                </div>
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <SkeletonBlock
                                    class="h-6 w-16"
                                    rounded="full"
                                />
                            </td>
                            <td class="px-4 py-4 align-middle">
                                <div class="flex flex-wrap gap-1.5">
                                    <SkeletonBlock
                                        class="h-5 w-16"
                                        rounded="md"
                                    />
                                    <SkeletonBlock
                                        class="h-5 w-16"
                                        rounded="md"
                                    />
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right align-middle">
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <SkeletonBlock
                                        class="h-8 w-24"
                                        rounded="md"
                                    />
                                    <SkeletonBlock
                                        class="h-8 w-16"
                                        rounded="md"
                                    />
                                    <SkeletonBlock
                                        class="h-8 w-16"
                                        rounded="md"
                                    />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody v-else class="divide-y divide-slate-200">
                        <tr v-if="tahunAnggaranList.length === 0">
                            <td
                                colspan="5"
                                class="px-5 py-10 text-center text-sm text-slate-500"
                            >
                                Belum ada periode Tahun Anggaran yang terdaftar.
                            </td>
                        </tr>
                        <tr
                            v-for="row in tahunAnggaranList"
                            :key="row.id"
                            :data-testid="`tahun-row-${row.tahun}`"
                            class="hover:bg-slate-50/70"
                        >
                            <td class="px-5 py-4 align-middle">
                                <div>
                                    <p
                                        class="font-semibold tabular-nums text-slate-900"
                                    >
                                        TA {{ row.tahun }}
                                    </p>
                                    <p
                                        v-if="row.keterangan"
                                        class="text-xs text-slate-500"
                                    >
                                        {{ row.keterangan }}
                                    </p>
                                </div>
                            </td>

                            <td class="px-4 py-4 align-middle">
                                <p class="font-medium text-slate-900">
                                    {{ row.periode_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 text-xs tabular-nums text-slate-500"
                                >
                                    {{ row.tanggal_mulai }} &rarr;
                                    {{ row.tanggal_selesai }}
                                </p>
                            </td>

                            <td class="px-4 py-4 align-middle">
                                <StatusBadge
                                    :status="row.is_aktif ? 'aktif' : 'arsip'"
                                    :label="row.is_aktif ? 'Aktif' : 'Arsip'"
                                />
                            </td>

                            <td class="px-4 py-4 align-middle">
                                <div
                                    v-if="formatUsageBadges(row.usage).length > 0"
                                    class="flex flex-wrap gap-1.5"
                                >
                                    <span
                                        v-for="badge in formatUsageBadges(
                                            row.usage,
                                        )"
                                        :key="badge"
                                        class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium tabular-nums text-slate-700"
                                    >
                                        {{ badge }}
                                    </span>
                                </div>
                                <span v-else class="text-xs text-slate-400">
                                    Belum ada data transaksi
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right align-middle">
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <button
                                        v-if="!row.is_aktif"
                                        type="button"
                                        :data-testid="`activate-tahun-btn-${row.tahun}`"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50/70 px-2.5 text-xs font-semibold text-emerald-700 transition-colors hover:bg-emerald-100"
                                        @click="handleActivate(row)"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                        <span>Jadikan Aktif</span>
                                    </button>

                                    <button
                                        type="button"
                                        :data-testid="`edit-tahun-btn-${row.tahun}`"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50"
                                        @click="openEditModal(row)"
                                    >
                                        <Pencil class="h-3.5 w-3.5" />
                                        <span>Edit</span>
                                    </button>

                                    <button
                                        type="button"
                                        :disabled="!row.can_delete"
                                        :title="getDeleteDisabledReason(row)"
                                        :data-testid="`delete-tahun-btn-${row.tahun}`"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 disabled:cursor-not-allowed disabled:border-slate-200 disabled:bg-slate-50 disabled:text-slate-400"
                                        @click="handleDelete(row)"
                                    >
                                        <Trash2 class="h-3.5 w-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah / Edit Periode Tahun Anggaran -->
        <BaseModal
            :show="showModal"
            :title="
                isEditing
                    ? `Edit Periode TA ${form.tahun}`
                    : 'Tambah Periode Tahun Anggaran'
            "
            max-width="md"
            @close="closeModal"
        >
            <form
                id="tahun-anggaran-form"
                data-testid="tahun-anggaran-form"
                class="space-y-4"
                @submit.prevent="submitForm"
            >
                <div>
                    <label
                        for="ta_input_tahun"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Tahun Anggaran <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="ta_input_tahun"
                        v-model.number="form.tahun"
                        type="number"
                        min="2000"
                        max="2100"
                        required
                        :disabled="isEditing"
                        data-testid="ta-input-tahun"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500"
                    />
                    <p
                        v-if="formErrors.tahun"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.tahun }}
                    </p>
                    <p v-else-if="isEditing" class="mt-1 text-[11px] text-slate-500">
                        Angka tahun dikunci untuk menjaga relasi data lintas modul.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="ta_input_mulai"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Tanggal Mulai <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="ta_input_mulai"
                            v-model="form.tanggal_mulai"
                            type="date"
                            required
                            data-testid="ta-input-mulai"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            @input="isCustomDateTouched = true"
                        />
                        <p
                            v-if="formErrors.tanggal_mulai"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.tanggal_mulai }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="ta_input_selesai"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Tanggal Selesai <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="ta_input_selesai"
                            v-model="form.tanggal_selesai"
                            type="date"
                            required
                            data-testid="ta-input-selesai"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            @input="isCustomDateTouched = true"
                        />
                        <p
                            v-if="formErrors.tanggal_selesai"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.tanggal_selesai }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="draftPeriodePreview"
                    data-testid="ta-periode-preview"
                    class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600"
                >
                    Periode berlaku:
                    <strong class="font-semibold text-slate-900">{{
                        draftPeriodePreview
                    }}</strong>
                </div>

                <div>
                    <label
                        for="ta_input_keterangan"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Keterangan (Opsional)
                    </label>
                    <input
                        id="ta_input_keterangan"
                        v-model="form.keterangan"
                        type="text"
                        maxlength="255"
                        placeholder="Contoh: Tahun Anggaran Berjalan"
                        data-testid="ta-input-keterangan"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.keterangan"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.keterangan }}
                    </p>
                </div>

                <label
                    v-if="!isEditing"
                    class="flex cursor-pointer items-center gap-2.5 rounded-md border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-sm text-slate-700"
                >
                    <input
                        v-model="form.is_aktif"
                        type="checkbox"
                        data-testid="ta-checkbox-aktif"
                        class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                    />
                    <span>Langsung jadikan Tahun Anggaran Aktif</span>
                </label>
            </form>

            <template #footer>
                <BaseButton variant="ghost" type="button" @click="closeModal">
                    Batal
                </BaseButton>
                <BaseButton
                    variant="primary"
                    type="submit"
                    form="tahun-anggaran-form"
                    :loading="isSubmitting"
                    data-testid="ta-submit-btn"
                >
                    {{ isEditing ? 'Simpan Perubahan' : 'Simpan Periode' }}
                </BaseButton>
            </template>
        </BaseModal>
    </AppLayout>
</template>
