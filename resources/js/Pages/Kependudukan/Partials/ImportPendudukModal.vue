<script setup>
import { computed, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { FileSpreadsheet, Loader2 } from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import FileDropzone from '@/Components/FileDropzone.vue';
import { useFileDownload } from '@/Composables/useFileDownload';
import { formatDtsenTableLabel, formatHubungan } from './kependudukanConstants';

const props = defineProps({
    templateExcelUrl: {
        type: String,
        default: '/panel/kependudukan/template-excel',
    },
});

const page = usePage();
const { downloadFile, isDownloading } = useFileDownload();
const isOpen = ref(false);

function handleDownloadTemplate() {
    downloadFile(props.templateExcelUrl, {
        key: 'template-kependudukan',
        fallbackFilename: 'Template_Import_Kependudukan.xlsx',
    });
}
const isImportPreviewDismissed = ref(false);
const importPreviewTab = ref('all');

const importForm = useForm({
    file: null,
    mode: 'preview',
});

const importSummary = computed(() =>
    isImportPreviewDismissed.value
        ? null
        : page.props?.flash?.import_summary || null,
);

const importPreviewRows = computed(() => {
    const rows = importSummary.value?.preview_rows;
    return Array.isArray(rows) ? rows : [];
});

const isPreviewReady = computed(
    () =>
        Boolean(importSummary.value?.is_preview) &&
        importPreviewRows.value.length > 0,
);

const filteredImportPreviewRows = computed(() => {
    if (importPreviewTab.value === 'valid') {
        return importPreviewRows.value.filter((r) => r.aksi !== 'gagal');
    }
    if (importPreviewTab.value === 'error') {
        return importPreviewRows.value.filter((r) => r.aksi === 'gagal');
    }
    return importPreviewRows.value;
});

const importErrors = computed(() => {
    if (isImportPreviewDismissed.value) {
        return [];
    }
    const fromFlashErrors = page.props?.flash?.import_errors;
    if (Array.isArray(fromFlashErrors) && fromFlashErrors.length > 0) {
        return fromFlashErrors;
    }
    const fromSummary = page.props?.flash?.import_summary?.failed_rows;
    if (Array.isArray(fromSummary) && fromSummary.length > 0) {
        return fromSummary;
    }
    return [];
});

watch(
    () => [importErrors.value, importSummary.value],
    ([rows, summary]) => {
        if (
            (Array.isArray(rows) && rows.length > 0) ||
            Boolean(summary?.is_preview)
        ) {
            isImportPreviewDismissed.value = false;
            isOpen.value = true;
        }
    },
    { immediate: true },
);

function openFresh() {
    isImportPreviewDismissed.value = true;
    importPreviewTab.value = 'all';
    importForm.reset();
    importForm.clearErrors();
    isOpen.value = true;
}

function resetImportPreview() {
    isImportPreviewDismissed.value = true;
    importPreviewTab.value = 'all';
    importForm.reset();
    importForm.clearErrors();
}

function closeImportModal() {
    isOpen.value = false;
}

function submitPreviewImportExcel() {
    isImportPreviewDismissed.value = false;
    importPreviewTab.value = 'all';
    importForm.mode = 'preview';
    importForm.post('/panel/kependudukan/import-excel', {
        forceFormData: true,
        preserveState: true,
        preserveScroll: true,
    });
}

function submitCommitImportExcel() {
    isImportPreviewDismissed.value = false;
    importForm.mode = 'commit';
    importForm.post('/panel/kependudukan/import-excel', {
        forceFormData: true,
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            importForm.reset();
            if (importErrors.value.length === 0) {
                closeImportModal();
            }
        },
    });
}

function submitImportExcel() {
    if (isPreviewReady.value) {
        submitCommitImportExcel();
    } else {
        submitPreviewImportExcel();
    }
}

defineExpose({
    openFresh,
});
</script>

<template>
    <BaseModal
        :show="isOpen"
        title="Import Excel Kependudukan"
        max-width="3xl"
        @close="closeImportModal"
    >
        <form
            id="form-import-excel"
            data-testid="form-import-excel"
            class="space-y-4"
            @submit.prevent="submitImportExcel"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-blue-200 bg-blue-50/50 px-3.5 py-2.5 text-xs text-slate-700"
            >
                <span>
                    Gunakan format kolom standar Template Excel atau berkas
                    hasil Export Excel agar validasi berjalan lancar.
                </span>
                <button
                    type="button"
                    :disabled="isDownloading('template-kependudukan')"
                    :aria-busy="
                        isDownloading('template-kependudukan') || undefined
                    "
                    data-testid="link-download-template"
                    :data-download-url="templateExcelUrl"
                    class="inline-flex items-center gap-1.5 font-semibold text-blue-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                    @click="handleDownloadTemplate"
                >
                    <Loader2
                        v-if="isDownloading('template-kependudukan')"
                        data-testid="button-spinner"
                        class="h-4 w-4 animate-spin"
                    />
                    <FileSpreadsheet v-else class="h-4 w-4" />
                    <span>{{
                        isDownloading('template-kependudukan')
                            ? 'Mengunduh...'
                            : 'Unduh Template Excel'
                    }}</span>
                </button>
            </div>

            <FileDropzone
                v-if="!isPreviewReady"
                v-model="importForm.file"
                label="Berkas Excel Kependudukan"
                accept=".xlsx,.xls,.csv"
                helper-text="Format .xlsx, .xls, atau .csv • Maks. 5 MB"
                :error="importForm.errors.file"
                required
            />

            <!-- 4 Kartu Ringkasan Hasil Validasi / Pratinjau Import -->
            <div
                v-if="importSummary"
                data-testid="import-summary-cards"
                class="grid grid-cols-2 gap-2.5 sm:grid-cols-4"
            >
                <div
                    class="rounded-lg border border-emerald-200 bg-emerald-50/60 px-3 py-2"
                >
                    <p class="text-[11px] font-medium text-emerald-800">
                        Baru Ditambahkan
                    </p>
                    <p
                        class="mt-0.5 text-lg font-bold tabular-nums text-emerald-900"
                    >
                        {{ importSummary.ditambahkan ?? 0 }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-blue-200 bg-blue-50/60 px-3 py-2"
                >
                    <p class="text-[11px] font-medium text-blue-800">
                        Data Diperbarui
                    </p>
                    <p
                        class="mt-0.5 text-lg font-bold tabular-nums text-blue-900"
                    >
                        {{ importSummary.diperbarui ?? 0 }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-amber-200 bg-amber-50/60 px-3 py-2"
                >
                    <p class="text-[11px] font-medium text-amber-800">
                        Arsip Dipulihkan
                    </p>
                    <p
                        class="mt-0.5 text-lg font-bold tabular-nums text-amber-900"
                    >
                        {{ importSummary.dipulihkan ?? 0 }}
                    </p>
                </div>
                <div
                    class="rounded-lg border border-red-200 bg-red-50/60 px-3 py-2"
                >
                    <p class="text-[11px] font-medium text-red-800">
                        Baris Bermasalah
                    </p>
                    <p
                        class="mt-0.5 text-lg font-bold tabular-nums text-red-900"
                    >
                        {{ importSummary.gagal ?? importErrors.length }}
                    </p>
                </div>
            </div>

            <!-- Tabel Pratinjau Baris Sebelum Disimpan (Tahap 2) -->
            <div
                v-if="isPreviewReady"
                data-testid="import-preview-section"
                class="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50/50 p-3.5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-slate-800">
                        Pratinjau Data Sebelum Disimpan ({{
                            importPreviewRows.length
                        }}
                        Baris)
                    </p>
                    <div
                        class="inline-flex rounded-md border border-slate-200 bg-white p-0.5 text-xs"
                    >
                        <button
                            type="button"
                            :class="[
                                'rounded px-2.5 py-1 font-medium transition-colors',
                                importPreviewTab === 'all'
                                    ? 'bg-slate-900 text-white'
                                    : 'text-slate-600 hover:text-slate-900',
                            ]"
                            @click="importPreviewTab = 'all'"
                        >
                            Semua ({{ importPreviewRows.length }})
                        </button>
                        <button
                            type="button"
                            :class="[
                                'rounded px-2.5 py-1 font-medium transition-colors',
                                importPreviewTab === 'valid'
                                    ? 'bg-emerald-700 text-white'
                                    : 'text-slate-600 hover:text-slate-900',
                            ]"
                            @click="importPreviewTab = 'valid'"
                        >
                            Valid ({{ importSummary?.berhasil ?? 0 }})
                        </button>
                        <button
                            type="button"
                            :class="[
                                'rounded px-2.5 py-1 font-medium transition-colors',
                                importPreviewTab === 'error'
                                    ? 'bg-red-600 text-white'
                                    : 'text-slate-600 hover:text-slate-900',
                            ]"
                            @click="importPreviewTab = 'error'"
                        >
                            Error ({{ importSummary?.gagal ?? 0 }})
                        </button>
                    </div>
                </div>

                <div
                    class="max-h-60 overflow-y-auto rounded border border-slate-200 bg-white"
                >
                    <table
                        data-testid="import-preview-table"
                        class="min-w-full divide-y divide-slate-200 text-xs"
                    >
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Baris
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Warga &amp; NIK
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Nomor KK &amp; Dusun
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Hubungan &amp; DTSEN
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Status Review
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr
                                v-for="(pRow, idx) in filteredImportPreviewRows"
                                :key="`prev-${pRow.baris}-${idx}`"
                                :class="
                                    pRow.aksi === 'gagal' ? 'bg-red-50/40' : ''
                                "
                            >
                                <td
                                    class="px-3 py-2 font-semibold tabular-nums text-slate-900"
                                >
                                    #{{ pRow.baris }}
                                </td>
                                <td class="px-3 py-2 text-slate-700">
                                    <p class="font-medium text-slate-900">
                                        {{ pRow.nama_lengkap || '-' }}
                                    </p>
                                    <p class="tabular-nums text-slate-500">
                                        {{ pRow.nik || '-' }}
                                    </p>
                                </td>
                                <td class="px-3 py-2 text-slate-700">
                                    <p class="tabular-nums font-medium">
                                        {{ pRow.nomor_kk || '-' }}
                                    </p>
                                    <p class="text-slate-500">
                                        {{ pRow.dusun || '-' }}
                                    </p>
                                </td>
                                <td class="px-3 py-2 text-slate-700">
                                    <p class="font-medium">
                                        {{
                                            formatHubungan(
                                                pRow.hubungan_keluarga,
                                            )
                                        }}
                                    </p>
                                    <p class="text-slate-500">
                                        {{
                                            formatDtsenTableLabel(
                                                pRow.status_kesejahteraan,
                                            )
                                        }}
                                    </p>
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        v-if="pRow.aksi === 'ditambahkan'"
                                        class="inline-flex rounded bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800"
                                    >
                                        Baru Ditambahkan
                                    </span>
                                    <span
                                        v-else-if="pRow.aksi === 'diperbarui'"
                                        class="inline-flex rounded bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-800"
                                    >
                                        Akan Diperbarui
                                    </span>
                                    <span
                                        v-else-if="pRow.aksi === 'dipulihkan'"
                                        class="inline-flex rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800"
                                    >
                                        Akan Dipulihkan
                                    </span>
                                    <span
                                        v-else
                                        class="font-medium text-red-700"
                                    >
                                        {{ pRow.pesan }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Ringkasan & Tabel Baris Gagal Hasil Import -->
            <div
                v-if="importErrors.length > 0"
                data-testid="import-error-summary"
                class="space-y-2.5 rounded-lg border border-red-200 bg-red-50/40 p-3.5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-semibold text-red-800">
                        Daftar Baris Gagal Divalidasi ({{
                            importErrors.length
                        }}
                        Baris)
                    </p>
                    <span
                        v-if="importSummary"
                        class="text-xs tabular-nums text-slate-600"
                    >
                        Berhasil: {{ importSummary.berhasil ?? 0 }} &bull;
                        Gagal: {{ importSummary.gagal ?? importErrors.length }}
                    </span>
                </div>

                <div
                    class="max-h-52 overflow-y-auto rounded border border-red-200 bg-white"
                >
                    <table
                        data-testid="import-error-summary-table"
                        class="min-w-full divide-y divide-slate-200 text-xs"
                    >
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Baris
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    NIK &amp; Nama
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium text-slate-600"
                                >
                                    Penyebab Kesalahan
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            <tr
                                v-for="(errRow, idx) in importErrors"
                                :key="`err-${errRow.baris}-${idx}`"
                            >
                                <td
                                    class="px-3 py-2 font-semibold tabular-nums text-slate-900"
                                >
                                    #{{ errRow.baris }}
                                </td>
                                <td class="px-3 py-2 text-slate-700">
                                    <p class="font-medium">
                                        {{ errRow.nama_lengkap || '-' }}
                                    </p>
                                    <p class="tabular-nums text-slate-500">
                                        {{ errRow.nik || '-' }}
                                    </p>
                                </td>
                                <td class="px-3 py-2 text-red-700">
                                    {{
                                        errRow.pesan ||
                                        (errRow.errors || []).join(' ')
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </form>

        <template #footer>
            <BaseButton
                v-if="isPreviewReady"
                variant="secondary"
                data-testid="btn-reset-import-preview"
                @click="resetImportPreview"
            >
                Ganti File Excel
            </BaseButton>
            <BaseButton v-else variant="secondary" @click="closeImportModal">
                Tutup
            </BaseButton>

            <BaseButton
                type="submit"
                form="form-import-excel"
                variant="primary"
                :disabled="
                    isPreviewReady && (importSummary?.berhasil ?? 0) === 0
                "
                :loading="importForm.processing"
                data-testid="submit-import-btn"
            >
                {{
                    isPreviewReady
                        ? `Simpan ${importSummary?.berhasil ?? 0} Data Valid`
                        : 'Cek & Review Data'
                }}
            </BaseButton>
        </template>
    </BaseModal>
</template>
