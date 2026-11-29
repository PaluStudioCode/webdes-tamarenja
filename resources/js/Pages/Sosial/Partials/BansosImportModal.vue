<script setup>
import { computed, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { FileSpreadsheet, Loader2 } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import FileDropzone from '@/Components/FileDropzone.vue';
import { useFileDownload } from '@/Composables/useFileDownload';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    tahunAnggaran: {
        type: Number,
        default: 2026,
    },
});

const emit = defineEmits(['close']);

const page = usePage();
const { downloadFile, isDownloading } = useFileDownload();
const importFile = ref(null);
const isImporting = ref(false);
const importErrors = computed(() => page.props?.flash?.import_errors || []);

function handleDownloadTemplate() {
    downloadFile('/panel/sosial/bansos/template-excel', {
        key: 'template-bansos',
        fallbackFilename: 'Template_Import_Bansos.xlsx',
    });
}

function submitImportExcel() {
    if (!importFile.value || isImporting.value) {
        return;
    }

    isImporting.value = true;
    router.post(
        '/panel/sosial/bansos/import-excel',
        {
            file: importFile.value,
            tahun_anggaran: props.tahunAnggaran,
        },
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                importFile.value = null;
                if (!page.props?.flash?.import_errors?.length) {
                    emit('close');
                }
            },
            onFinish: () => {
                isImporting.value = false;
            },
        },
    );
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Import Data Penerima Bansos dari Excel"
        max-width="lg"
        @close="emit('close')"
    >
        <form
            data-testid="form-import-bansos"
            class="space-y-4"
            @submit.prevent="submitImportExcel"
        >
            <div
                class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs"
            >
                <span class="text-slate-600">
                    Gunakan format kolom standar (`nik`, `jenis_bantuan`,
                    `bentuk_nominal`, `tahun_anggaran`, `tahap_penyaluran`).
                </span>
                <button
                    type="button"
                    :disabled="isDownloading('template-bansos')"
                    :aria-busy="isDownloading('template-bansos') || undefined"
                    data-testid="link-template-bansos"
                    data-download-url="/panel/sosial/bansos/template-excel"
                    class="inline-flex shrink-0 items-center gap-1 font-semibold text-blue-700 hover:underline disabled:cursor-wait disabled:opacity-60"
                    @click="handleDownloadTemplate"
                >
                    <Loader2
                        v-if="isDownloading('template-bansos')"
                        data-testid="button-spinner"
                        class="h-3.5 w-3.5 animate-spin"
                    />
                    <FileSpreadsheet v-else class="h-3.5 w-3.5" />
                    <span>{{
                        isDownloading('template-bansos')
                            ? 'Mengunduh...'
                            : 'Unduh Template'
                    }}</span>
                </button>
            </div>

            <FileDropzone
                v-model="importFile"
                label="Pilih Berkas Excel / CSV Penerima Bansos"
                accept=".xlsx,.xls,.csv"
                helper-text="Format .xlsx, .xls, atau .csv • Maks. 5 MB"
                required
            />

            <!-- Tabel Ringkasan Error Baris Import -->
            <div
                v-if="importErrors.length > 0"
                data-testid="import-bansos-errors"
                class="max-h-48 overflow-y-auto rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-800"
            >
                <p class="font-semibold">
                    Daftar Baris Gagal Divalidasi ({{ importErrors.length }}
                    baris):
                </p>
                <ul class="mt-1.5 list-disc space-y-1 pl-4">
                    <li v-for="(err, idx) in importErrors" :key="idx">
                        <strong>Baris #{{ err.baris }}</strong> (NIK:
                        {{ err.nik }}): {{ err.pesan }}
                    </li>
                </ul>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <BaseButton
                    variant="outline"
                    type="button"
                    @click="emit('close')"
                >
                    Tutup
                </BaseButton>
                <BaseButton
                    variant="primary"
                    type="submit"
                    :loading="isImporting"
                    data-testid="btn-submit-import-bansos"
                >
                    Proses Import Excel
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
