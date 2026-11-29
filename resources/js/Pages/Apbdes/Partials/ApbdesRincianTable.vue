<script setup>
import { RotateCcw, Save } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import { formatPercentage, formatRupiah } from '@/Utils/formatters';

defineProps({
    loading: {
        type: Boolean,
        default: false,
    },
    formMetadata: {
        type: Object,
        required: true,
    },
    groupedRows: {
        type: Array,
        required: true,
    },
    serverErrors: {
        type: Object,
        default: () => ({}),
    },
    canEdit: {
        type: Boolean,
        default: false,
    },
    isDirty: {
        type: Boolean,
        default: false,
    },
    isSaving: {
        type: Boolean,
        default: false,
    },
    clientErrorCount: {
        type: Number,
        default: 0,
    },
    jenisLabel: {
        type: String,
        default: 'APBDes',
    },
    getRowValidationError: {
        type: Function,
        required: true,
    },
    getRowTotalRealisasi: {
        type: Function,
        required: true,
    },
    getRowPercentage: {
        type: Function,
        required: true,
    },
});

const emit = defineEmits(['save', 'reset']);
</script>

<template>
    <div
        v-if="loading"
        data-testid="apbdes-rincian-skeleton"
        role="status"
        aria-busy="true"
        class="space-y-6"
    >
        <span class="sr-only">Memuat rincian APBDes...</span>
        <div class="grid grid-cols-1 gap-4 rounded-lg border border-slate-200 bg-white p-5 sm:grid-cols-2">
            <div class="space-y-2">
                <SkeletonBlock class="h-4 w-44" />
                <SkeletonBlock class="h-10 w-full" />
            </div>
            <div class="space-y-2">
                <SkeletonBlock class="h-4 w-40" />
                <SkeletonBlock class="h-10 w-full" />
            </div>
        </div>
        <div
            v-for="g in 3"
            :key="`apb-grp-sk-${g}`"
            class="overflow-hidden rounded-lg border border-slate-200 bg-white"
        >
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                <SkeletonBlock class="h-4 w-52" />
            </div>
            <div class="divide-y divide-slate-100 p-4 space-y-3">
                <div
                    v-for="r in 4"
                    :key="`apb-row-sk-${g}-${r}`"
                    class="grid grid-cols-1 gap-3 pt-3 first:pt-0 sm:grid-cols-12 sm:items-center"
                >
                    <SkeletonBlock class="h-4 sm:col-span-5" />
                    <SkeletonBlock class="h-9 sm:col-span-2" />
                    <SkeletonBlock class="h-9 sm:col-span-2" />
                    <SkeletonBlock class="h-4 sm:col-span-2" />
                    <SkeletonBlock class="h-4 sm:col-span-1" />
                </div>
            </div>
        </div>
    </div>

    <form
        v-else
        data-testid="form-rincian-apbdes"
        class="space-y-6"
        @submit.prevent="emit('save')"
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
                        :disabled="!canEdit"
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
                        :disabled="!canEdit"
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
                <h3
                    class="text-sm font-bold uppercase tracking-wide text-slate-900"
                >
                    {{ group.roman }}. {{ group.title }}
                </h3>
                <p class="text-xs text-slate-500">
                    {{ group.note }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-200 bg-slate-50/60 text-xs font-medium uppercase tracking-wider text-slate-500"
                        >
                            <th class="px-4 py-3">Uraian Pos Anggaran</th>
                            <th class="px-3 py-3 text-right">
                                Pagu Anggaran (Rp)
                            </th>
                            <th class="px-3 py-3 text-right">Tahap I (Rp)</th>
                            <th class="px-3 py-3 text-right">Tahap II (Rp)</th>
                            <th class="px-3 py-3 text-right">Tahap III (Rp)</th>
                            <th class="px-4 py-3 text-right">
                                Total Realisasi
                            </th>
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
                                    :disabled="!canEdit"
                                />
                            </td>

                            <td class="w-40 px-3 py-2.5 align-middle">
                                <CurrencyInput
                                    v-model="row.realisasi_tahap_1"
                                    :disabled="!canEdit"
                                />
                            </td>

                            <td class="w-40 px-3 py-2.5 align-middle">
                                <CurrencyInput
                                    v-model="row.realisasi_tahap_2"
                                    :disabled="!canEdit"
                                />
                            </td>

                            <td class="w-40 px-3 py-2.5 align-middle">
                                <CurrencyInput
                                    v-model="row.realisasi_tahap_3"
                                    :disabled="!canEdit"
                                />
                            </td>

                            <td
                                :class="[
                                    'px-4 py-3 text-right align-middle font-semibold tabular-nums',
                                    getRowValidationError(row)
                                        ? 'text-red-700'
                                        : 'text-emerald-700',
                                ]"
                            >
                                {{ formatRupiah(getRowTotalRealisasi(row)) }}
                            </td>

                            <td
                                :class="[
                                    'px-3 py-3 text-right align-middle font-medium tabular-nums',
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
                        class="border-t-2 border-slate-200 bg-slate-50/90 font-semibold tabular-nums text-slate-900"
                    >
                        <tr :data-testid="`subtotal-${group.key}`">
                            <td
                                class="px-4 py-3 text-xs uppercase tracking-wide text-slate-700"
                            >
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

        <!-- Bar Aksi Simpan Rincian APBDes -->
        <div
            v-if="canEdit"
            class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-5 py-4"
        >
            <div class="text-xs text-slate-600">
                <span
                    v-if="clientErrorCount > 0"
                    class="font-semibold text-red-600"
                >
                    Terdapat {{ clientErrorCount }} pos yang realisasinya
                    melebihi pagu anggaran. Perbaiki sebelum menyimpan.
                </span>
                <span v-else-if="isDirty" class="font-medium text-amber-700">
                    Anda memiliki perubahan yang belum disimpan pada
                    {{ jenisLabel }}.
                </span>
                <span v-else>
                    Semua rincian {{ jenisLabel }} tersimpan sesuai data
                    terakhir.
                </span>
            </div>

            <div class="flex items-center gap-2.5">
                <BaseButton
                    v-if="isDirty"
                    type="button"
                    variant="secondary"
                    :disabled="isSaving"
                    data-testid="btn-reset-apbdes"
                    @click="emit('reset')"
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
</template>
