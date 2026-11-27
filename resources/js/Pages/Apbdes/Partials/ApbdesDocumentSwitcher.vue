<script setup>
import { CopyPlus, Lock } from 'lucide-vue-next';
import BaseCallout from '@/Components/BaseCallout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatRupiah } from '@/Utils/formatters';

defineProps({
    tahunAnggaran: {
        type: Number,
        required: true,
    },
    selectedJenisDokumen: {
        type: String,
        required: true,
    },
    hasPerubahan: {
        type: Boolean,
        default: false,
    },
    isOperator: {
        type: Boolean,
        default: false,
    },
    isCreatingPerubahan: {
        type: Boolean,
        default: false,
    },
    isDocumentLocked: {
        type: Boolean,
        default: false,
    },
    isDirty: {
        type: Boolean,
        default: false,
    },
    dokumenMurni: {
        type: Object,
        default: null,
    },
    currentDocument: {
        type: Object,
        default: null,
    },
    liveRingkasan: {
        type: Object,
        required: true,
    },
    serverErrorList: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['switch', 'create-perubahan']);
</script>

<template>
    <div class="space-y-6">
        <!-- Bar Pemilih Jenis Dokumen (Murni vs Perubahan) & Status Kunci -->
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-slate-200 bg-white p-4"
        >
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="mr-1 text-xs font-semibold uppercase tracking-wider text-slate-500"
                >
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
                        selectedJenisDokumen === 'murni' && !hasPerubahan
                            ? 'cursor-default'
                            : 'cursor-pointer',
                    ]"
                    @click="emit('switch', 'murni')"
                >
                    <Lock v-if="dokumenMurni?.is_terkunci" class="h-3.5 w-3.5" />
                    <span>APBDes Awal (Murni)</span>
                </button>

                <!-- Tab 2A: APBDes Perubahan (Jika Sudah Ada) -->
                <button
                    v-if="hasPerubahan"
                    type="button"
                    data-testid="switch-dokumen-perubahan"
                    :aria-pressed="selectedJenisDokumen === 'perubahan'"
                    :class="[
                        'inline-flex h-9 items-center gap-2 rounded-md px-3.5 text-sm font-medium transition-colors',
                        selectedJenisDokumen === 'perubahan'
                            ? 'bg-blue-700 text-white shadow-xs'
                            : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                    ]"
                    @click="emit('switch', 'perubahan')"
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
                    @click="emit('create-perubahan')"
                >
                    <CopyPlus class="h-3.5 w-3.5" />
                    <span>Buat APBDes Perubahan (P-APBDes)</span>
                </button>

                <!-- Tab 2C: Indikator Nonaktif untuk Kepala Desa saat P-APBDes Belum Ada -->
                <span
                    v-else
                    data-testid="switch-perubahan-belum-dibuat"
                    title="Dokumen APBDes Perubahan hanya dapat dibuat oleh Sekretaris Desa atau Kaur Keuangan"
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
            Tahun Anggaran {{ tahunAnggaran }} telah memiliki dokumen
            <strong>APBDes Perubahan (P-APBDes)</strong>. Dokumen APBDes Murni
            ini disimpan sebagai arsip historis yang tidak dapat diubah kembali.
        </BaseCallout>

        <!-- Callout Keseimbangan Struktur Anggaran APBDes (Update Real-Time) -->
        <BaseCallout
            :variant="liveRingkasan.is_pagu_seimbang ? 'info' : 'warning'"
            title="Keseimbangan Struktur Anggaran APBDes"
        >
            Struktur APBDes seimbang ketika total Pendapatan ditambah Penerimaan
            Pembiayaan (SiLPA) sama dengan total Belanja ditambah Pengeluaran
            Pembiayaan.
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
                Perhatian: Terdapat kelebihan sumber dana sebesar
                {{ formatRupiah(liveRingkasan.selisih_keseimbangan_pagu) }} yang
                belum dialokasikan ke Belanja atau Pengeluaran Pembiayaan.
            </span>
            <span v-else class="mt-1 block font-semibold text-red-700">
                Perhatian: Total rencana Belanja &amp; Pengeluaran Pembiayaan
                melebihi ketersediaan dana sebesar
                {{
                    formatRupiah(
                        Math.abs(liveRingkasan.selisih_keseimbangan_pagu),
                    )
                }}
                (Defisit tak tertutup).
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
    </div>
</template>
