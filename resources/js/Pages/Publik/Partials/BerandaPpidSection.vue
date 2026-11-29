<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Download, FileText, Loader2 } from 'lucide-vue-next';
import { useFileDownload } from '@/Composables/useFileDownload';

const props = defineProps({
    dokumenPpidTerbaru: {
        type: Array,
        default: () => [],
    },
});

const { downloadFile, isDownloading } = useFileDownload();

const topDokumenPpid = computed(() =>
    (props.dokumenPpidTerbaru || []).slice(0, 4),
);

function handleDownloadPpid(dok) {
    const url = dok.download_url || `/unduhan/${dok.id}/file`;
    const safeTitle = String(dok.judul_dokumen || `dokumen-${dok.id}`).replace(
        /[^A-Za-z0-9_-]/g,
        '_',
    );
    downloadFile(url, {
        key: `beranda-ppid-${dok.id}`,
        fallbackFilename: `${safeTitle}.pdf`,
    });
}

function formatUkuranKb(kb) {
    const val = Number(kb || 0);
    if (val >= 1024) {
        return `${(val / 1024).toFixed(1)} MB`;
    }
    return `${val || 1} KB`;
}
</script>

<template>
    <!-- Seksi Dokumen Publik PPID Terbaru (#ppid) -->
    <section
        id="ppid"
        data-testid="beranda-ppid-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Keterbukaan Informasi
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Dokumen Publik PPID
            </h2>
        </div>

        <div
            v-if="topDokumenPpid.length === 0"
            class="flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-white p-8 text-center"
        >
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                <FileText class="h-5 w-5" />
            </div>
            <p class="mt-3 text-sm font-semibold text-slate-900">
                Belum Ada Dokumen PPID Publik
            </p>
        </div>

        <div
            v-else
            class="grid grid-cols-1 gap-4 md:grid-cols-2"
        >
            <article
                v-for="dok in topDokumenPpid"
                :key="dok.id"
                data-testid="beranda-ppid-card"
                class="flex flex-col justify-between gap-4 rounded-lg border border-slate-200 bg-white p-5 sm:flex-row sm:items-center"
            >
                <div class="min-w-0 flex-1 space-y-1">
                    <p class="text-xs font-medium text-slate-500">
                        <span>{{ dok.kategori_label }}</span>
                        <span v-if="dok.tahun_dokumen"> &bull; Tahun {{ dok.tahun_dokumen }}</span>
                        <span> &bull; {{ formatUkuranKb(dok.ukuran_file_kb) }}</span>
                    </p>
                    <h3 class="truncate text-base font-semibold text-slate-900" :title="dok.judul_dokumen">
                        {{ dok.judul_dokumen }}
                    </h3>
                </div>

                <div class="shrink-0">
                    <button
                        type="button"
                        :disabled="isDownloading(`beranda-ppid-${dok.id}`)"
                        :aria-busy="
                            isDownloading(`beranda-ppid-${dok.id}`) || undefined
                        "
                        data-testid="beranda-ppid-download-btn"
                        :data-download-url="
                            dok.download_url || `/unduhan/${dok.id}/file`
                        "
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900 disabled:cursor-wait disabled:opacity-60"
                        @click="handleDownloadPpid(dok)"
                    >
                        <Loader2
                            v-if="isDownloading(`beranda-ppid-${dok.id}`)"
                            data-testid="button-spinner"
                            class="h-3.5 w-3.5 animate-spin"
                        />
                        <Download v-else class="h-3.5 w-3.5" />
                        <span>{{
                            isDownloading(`beranda-ppid-${dok.id}`)
                                ? 'Mengunduh...'
                                : 'Unduh PDF'
                        }}</span>
                    </button>
                </div>
            </article>
        </div>

        <div class="flex justify-center">
            <Link
                href="/unduhan"
                data-testid="link-selengkapnya-ppid"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
            >
                <span>Lihat Semua Dokumen PPID</span>
                <ArrowRight class="h-4 w-4" />
            </Link>
        </div>
    </section>
</template>
