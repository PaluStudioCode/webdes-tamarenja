<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { Bar } from 'vue-chartjs';
import {
    ArrowRight,
    FileText,
    Hammer,
    HeartHandshake,
    Loader2,
    Printer,
    Users,
    Wallet,
} from 'lucide-vue-next';
import PilihLogoKopModal from '@/Components/PilihLogoKopModal.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useFileDownload } from '@/Composables/useFileDownload';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import { appendLogoKopQuery } from '@/Utils/kopSurat';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    formatNumber,
    formatPercentage,
    formatRupiah,
} from '@/Utils/formatters';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
);

const props = defineProps({
    tahun_anggaran: {
        type: Number,
        default: () => new Date().getFullYear(),
    },
    apbdes: {
        type: Object,
        default: () => ({
            id: null,
            jenis_dokumen: 'murni',
            jenis_dokumen_label: 'APBDes Awal (Murni)',
            total_pagu_belanja: 0,
            total_realisasi_belanja: 0,
            persentase_serapan_belanja: 0,
            lima_bidang: [],
        }),
    },
    pembangunan: {
        type: Object,
        default: () => ({
            total_proyek: 0,
            selesai_count: 0,
            sedang_dikerjakan_count: 0,
            rata_progres_fisik: 0,
            daftar_proyek: [],
        }),
    },
    persuratan: {
        type: Object,
        default: () => ({
            antrean_menunggu_count: 0,
            surat_keluar_terbit_count: 0,
            surat_masuk_count: 0,
        }),
    },
    sosial: {
        type: Object,
        default: () => ({
            total_penerima_bansos: 0,
            penerima_aktif_count: 0,
            kk_belum_menerima_count: 0,
            per_jenis: [],
            penduduk_aktif_count: 0,
            kk_aktif_count: 0,
        }),
    },
    loadingChart: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const { can } = usePermissions();
const { isYearReloading, isInPageLoading } = usePageLoading();
const isDashboardRefreshing = computed(
    () => isYearReloading.value || isInPageLoading.value,
);
const isChartLoading = computed(
    () => props.loadingChart || isDashboardRefreshing.value,
);

const canViewKependudukan = computed(() => can('view_kependudukan'));
const canViewApbdes = computed(() => can('view_apbdes'));
const canViewPembangunan = computed(() => can('view_pembangunan'));
const canViewPersuratan = computed(() => can('view_persuratan'));
const canViewBansos = computed(() => can('view_bansos'));
const canPrintReports = computed(() => can('print_reports'));
const showBansosStatCard = computed(
    () => canViewBansos.value && !canViewApbdes.value && !canViewPembangunan.value,
);

const statCardGridClass = computed(() => {
    const count =
        (canViewKependudukan.value ? 1 : 0) +
        (canViewApbdes.value ? 1 : 0) +
        (canViewPembangunan.value ? 1 : 0) +
        (canViewPersuratan.value ? 1 : 0) +
        (showBansosStatCard.value ? 1 : 0);

    if (count <= 2) {
        return 'grid grid-cols-1 gap-4 sm:grid-cols-2';
    }
    if (count === 3) {
        return 'grid grid-cols-1 gap-4 sm:grid-cols-3';
    }
    return 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4';
});

const tahunAnggaran = computed(() =>
    Number(
        props.tahun_anggaran ||
            page.props?.filter_tahun ||
            new Date().getFullYear(),
    ),
);

const antreanSuratCount = computed(() =>
    Number(props.persuratan?.antrean_menunggu_count || 0),
);

const suratCardHref = computed(() =>
    antreanSuratCount.value > 0
        ? '/panel/persuratan/antrean'
        : '/panel/persuratan/surat-keluar',
);

const SHORT_BIDANG_LABELS = {
    bidang_1: 'Pemerintahan',
    bidang_2: 'Pembangunan',
    bidang_3: 'Pembinaan',
    bidang_4: 'Pemberdayaan',
    bidang_5: 'Bencana',
};

const limaBidangList = computed(() =>
    Array.isArray(props.apbdes?.lima_bidang) ? props.apbdes.lima_bidang : [],
);

const hasApbdesChartData = computed(() =>
    limaBidangList.value.some(
        (b) => Number(b.pagu_anggaran || 0) > 0 || Number(b.total_realisasi || 0) > 0,
    ),
);

const chartData = computed(() => ({
    labels: limaBidangList.value.map(
        (b, idx) => SHORT_BIDANG_LABELS[b.kode] || `Bidang ${idx + 1}`,
    ),
    datasets: [
        {
            label: 'Pagu Anggaran',
            backgroundColor: '#1D4ED8',
            borderRadius: 4,
            data: limaBidangList.value.map((b) => Number(b.pagu_anggaran || 0)),
        },
        {
            label: 'Realisasi',
            backgroundColor: '#059669',
            borderRadius: 4,
            data: limaBidangList.value.map((b) =>
                Number(b.total_realisasi || 0),
            ),
        },
    ],
}));

function formatCompactRupiahTick(value) {
    const num = Number(value || 0);
    const abs = Math.abs(num);
    if (abs >= 1_000_000_000) {
        return `Rp ${(num / 1_000_000_000).toFixed(1).replace('.', ',')} M`;
    }
    if (abs >= 1_000_000) {
        return `Rp ${Math.round(num / 1_000_000)} Jt`;
    }
    return formatRupiah(num);
}

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'top',
            align: 'end',
            labels: {
                boxWidth: 12,
                usePointStyle: true,
                pointStyle: 'rectRounded',
            },
        },
        tooltip: {
            callbacks: {
                title: (items) => {
                    const idx = items?.[0]?.dataIndex ?? -1;
                    return limaBidangList.value[idx]?.nama || items?.[0]?.label || '';
                },
                label: (ctx) => {
                    const base = `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`;
                    if (ctx.datasetIndex === 1) {
                        const bidang = limaBidangList.value[ctx.dataIndex];
                        if (bidang) {
                            return `${base} (${formatPercentage(bidang.persentase_serapan || 0)})`;
                        }
                    }
                    return base;
                },
            },
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: (value) => formatCompactRupiahTick(value),
            },
        },
    },
}));

const { downloadFile, isDownloading } = useFileDownload();

const pdfShortcuts = computed(() => {
    if (!canPrintReports.value) {
        return [];
    }

    const all = [
        {
            key: 'apbdes',
            label: 'Laporan Realisasi APBDes',
            format: 'F4 Portrait',
            href: `/panel/apbdes/cetak-pdf?tahun=${tahunAnggaran.value}&jenis_dokumen=${props.apbdes?.jenis_dokumen || 'murni'}`,
            fallbackFilename: `Laporan_Realisasi_APBDes_TA_${tahunAnggaran.value}.pdf`,
            visible: canViewApbdes.value,
        },
        {
            key: 'pembangunan',
            label: 'Rekap Proyek Pembangunan',
            format: 'F4 Landscape',
            href: `/panel/pembangunan/cetak-pdf?tahun=${tahunAnggaran.value}`,
            fallbackFilename: `Rekapitulasi_Proyek_Pembangunan_TA_${tahunAnggaran.value}.pdf`,
            visible: canViewPembangunan.value,
        },
        {
            key: 'surat-keluar',
            label: 'Buku Agenda Surat Keluar',
            format: 'F4 Landscape',
            href: `/panel/persuratan/surat-keluar/cetak-agenda?tahun=${tahunAnggaran.value}`,
            fallbackFilename: `Buku_Agenda_Surat_Keluar_TA_${tahunAnggaran.value}.pdf`,
            visible: canViewPersuratan.value,
        },
        {
            key: 'surat-masuk',
            label: 'Buku Agenda Surat Masuk',
            format: 'F4 Landscape',
            href: `/panel/persuratan/surat-masuk/cetak-agenda?tahun=${tahunAnggaran.value}`,
            fallbackFilename: `Buku_Agenda_Surat_Masuk_TA_${tahunAnggaran.value}.pdf`,
            visible: canViewPersuratan.value,
        },
    ];

    return all.filter((item) => item.visible);
});

const showPilihLogoModal = ref(false);
const pendingPdfShortcut = ref(null);

function handleDownloadPdfShortcut(item) {
    if (!item?.href) {
        return;
    }

    pendingPdfShortcut.value = item;
    showPilihLogoModal.value = true;
}

function confirmDownloadPdfShortcut(logoKop) {
    const item = pendingPdfShortcut.value;
    if (!item?.href) {
        return;
    }

    showPilihLogoModal.value = false;
    downloadFile(appendLogoKopQuery(item.href, logoKop), {
        key: `pdf-shortcut-${item.key}`,
        fallbackFilename: item.fallbackFilename,
    });
}

const daftarProyekList = computed(() =>
    Array.isArray(props.pembangunan?.daftar_proyek)
        ? props.pembangunan.daftar_proyek
        : [],
);

const topProjects = computed(() => daftarProyekList.value.slice(0, 5));
</script>

<template>
    <AppLayout>
        <Head :title="`Dashboard TA ${tahunAnggaran}`" />

        <div class="space-y-6">
            <!-- Header Ringkas Dashboard -->
            <div class="flex items-center justify-between gap-2">
                <h1
                    data-testid="dashboard-title"
                    class="text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl"
                >
                    Dashboard
                </h1>
            </div>

            <!-- Baris 1: Kartu Ringkasan Statistik Utama (Adaptif Sesuai Hak Akses Role) -->
            <div
                data-testid="dashboard-stat-grid"
                :class="statCardGridClass"
            >
                <StatCard
                    v-if="canViewKependudukan"
                    label="Penduduk Aktif"
                    :value="`${formatNumber(sosial.penduduk_aktif_count || 0)} Jiwa`"
                    :subtext="`${formatNumber(sosial.kk_aktif_count || 0)} Kartu Keluarga (KK) aktif`"
                    tone="neutral"
                    :icon="Users"
                    :loading="isDashboardRefreshing"
                    href="/panel/kependudukan"
                />

                <StatCard
                    v-if="canViewApbdes"
                    label="Realisasi APBDes"
                    :value="formatRupiah(apbdes.total_realisasi_belanja || 0)"
                    :subtext="`Serapan ${formatPercentage(apbdes.persentase_serapan_belanja || 0)} dari Pagu ${formatRupiah(apbdes.total_pagu_belanja || 0)}`"
                    tone="blue"
                    :icon="Wallet"
                    :loading="isDashboardRefreshing"
                    href="/panel/apbdes"
                />

                <StatCard
                    v-if="canViewPembangunan"
                    label="Pembangunan Fisik"
                    :value="`${pembangunan.selesai_count || 0} / ${pembangunan.total_proyek || 0} Selesai`"
                    :subtext="`Rata-rata fisik ${pembangunan.rata_progres_fisik || 0}% • ${pembangunan.sedang_dikerjakan_count || 0} berjalan`"
                    tone="emerald"
                    :icon="Hammer"
                    :loading="isDashboardRefreshing"
                    href="/panel/pembangunan"
                />

                <StatCard
                    v-if="canViewPersuratan"
                    label="Layanan Surat"
                    :value="`${formatNumber(persuratan.surat_keluar_terbit_count || 0)} Terbit`"
                    :subtext="`${formatNumber(antreanSuratCount)} antrean online • ${formatNumber(persuratan.surat_masuk_count || 0)} surat masuk`"
                    :tone="antreanSuratCount > 0 ? 'amber' : 'neutral'"
                    :icon="FileText"
                    :loading="isDashboardRefreshing"
                    :href="suratCardHref"
                />

                <StatCard
                    v-if="showBansosStatCard"
                    label="Bantuan Sosial"
                    :value="`${formatNumber(sosial.penerima_aktif_count || 0)} Penerima`"
                    :subtext="`Total ${formatNumber(sosial.total_penerima_bansos || 0)} data penyaluran TA ${tahunAnggaran}`"
                    tone="emerald"
                    :icon="HeartHandshake"
                    :loading="isDashboardRefreshing"
                    href="/panel/sosial/bansos"
                />
            </div>

            <!-- Baris 2: Grafik Serapan 5 Bidang APBDes (8 Kolom) & Cetak Laporan PDF F4 (4 Kolom / Penuh) -->
            <div
                v-if="canViewApbdes || pdfShortcuts.length > 0"
                class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12"
            >
                <!-- Kolom Kiri: Grafik Serapan 5 Bidang APBDes -->
                <section
                    v-if="canViewApbdes"
                    data-testid="dashboard-apbdes-section"
                    class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs sm:p-6 lg:col-span-8"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2
                                data-testid="apbdes-chart-heading"
                                class="text-base font-semibold text-slate-900"
                            >
                                Serapan 5 Bidang APBDes
                            </h2>
                            <p
                                data-testid="apbdes-chart-subheading"
                                class="mt-0.5 text-xs text-slate-500"
                            >
                                Perbandingan Pagu vs Realisasi Belanja TA {{ tahunAnggaran }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <StatusBadge
                                :status="
                                    apbdes.jenis_dokumen === 'perubahan'
                                        ? 'perubahan'
                                        : 'aktif'
                                "
                                :label="apbdes.jenis_dokumen_label || 'APBDes Awal (Murni)'"
                            />
                            <Link
                                href="/panel/apbdes"
                                data-testid="dashboard-apbdes-link"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 transition-colors hover:text-blue-800 hover:underline"
                            >
                                <span>Kelola</span>
                                <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div
                            v-if="isChartLoading"
                            data-testid="apbdes-chart-skeleton"
                            role="status"
                            aria-busy="true"
                            class="flex h-72 w-full items-end justify-between gap-4 rounded-md border border-slate-100 bg-slate-50/60 px-6 pt-8 pb-5"
                        >
                            <div
                                v-for="(h, idx) in ['h-44', 'h-56', 'h-32', 'h-48', 'h-24']"
                                :key="`chart-sk-${idx}`"
                                class="flex flex-1 flex-col items-center gap-2"
                            >
                                <div class="flex w-full items-end justify-center gap-1.5">
                                    <SkeletonBlock :class="[h, 'w-1/2']" rounded="sm" />
                                    <SkeletonBlock :class="['h-28', 'w-1/2']" rounded="sm" />
                                </div>
                                <SkeletonBlock class="h-3 w-14" />
                            </div>
                        </div>
                        <div
                            v-else-if="!hasApbdesChartData"
                            data-testid="apbdes-chart-empty"
                            class="flex h-72 flex-col items-center justify-center rounded-md border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center"
                        >
                            <Wallet class="h-7 w-7 text-slate-300" />
                            <p class="mt-2 text-sm font-medium text-slate-700">
                                Belum ada data pagu atau realisasi APBDes TA {{ tahunAnggaran }}
                            </p>
                            <Link
                                href="/panel/apbdes"
                                class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline"
                            >
                                <span>Isi Rincian APBDes</span>
                                <ArrowRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>
                        <div
                            v-else
                            data-testid="apbdes-chart-container"
                            class="h-72 w-full"
                        >
                            <Bar :data="chartData" :options="chartOptions" />
                        </div>
                    </div>
                </section>

                <!-- Kolom Kanan: Pintasan Cetak Laporan PDF F4 -->
                <section
                    v-if="pdfShortcuts.length > 0"
                    data-testid="pdf-shortcuts-card"
                    :class="[
                        'rounded-lg border border-slate-200 bg-white p-5 shadow-xs sm:p-6',
                        canViewApbdes ? 'lg:col-span-4' : 'lg:col-span-12',
                    ]"
                >
                    <div>
                        <div class="flex items-center gap-2">
                            <Printer class="h-4 w-4 text-blue-700" />
                            <h2 class="text-base font-semibold text-slate-900">
                                Cetak Laporan PDF F4
                            </h2>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Dokumen resmi kertas F4 ber-Kop Desa TA {{ tahunAnggaran }}
                        </p>
                    </div>

                    <div
                        v-if="isDashboardRefreshing"
                        data-testid="pdf-shortcuts-skeleton"
                        role="status"
                        aria-busy="true"
                        class="mt-4 space-y-2"
                    >
                        <SkeletonBlock
                            v-for="i in pdfShortcuts.length"
                            :key="`pdf-sk-${i}`"
                            class="h-[46px] w-full"
                        />
                    </div>

                    <div v-else class="mt-4 space-y-2">
                        <button
                            v-for="item in pdfShortcuts"
                            :key="item.key"
                            type="button"
                            :disabled="isDownloading(`pdf-shortcut-${item.key}`)"
                            :aria-busy="
                                isDownloading(`pdf-shortcut-${item.key}`) ||
                                undefined
                            "
                            :data-testid="`pdf-shortcut-${item.key}`"
                            :data-download-url="item.href"
                            class="group flex min-h-[46px] w-full items-center justify-between gap-2.5 rounded-md border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-left transition-colors hover:border-blue-300 hover:bg-blue-50/60 disabled:cursor-wait disabled:opacity-75"
                            @click="handleDownloadPdfShortcut(item)"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800 group-hover:text-blue-800">
                                    {{ item.label }}
                                </p>
                                <p
                                    :class="[
                                        'text-[11px]',
                                        isDownloading(`pdf-shortcut-${item.key}`)
                                            ? 'font-medium text-blue-700'
                                            : 'text-slate-500',
                                    ]"
                                >
                                    {{
                                        isDownloading(`pdf-shortcut-${item.key}`)
                                            ? 'Menyiapkan PDF F4...'
                                            : item.format
                                    }}
                                </p>
                            </div>
                            <Loader2
                                v-if="isDownloading(`pdf-shortcut-${item.key}`)"
                                data-testid="button-spinner"
                                class="h-4 w-4 shrink-0 animate-spin text-blue-700"
                            />
                            <Printer
                                v-else
                                class="h-4 w-4 shrink-0 text-slate-400 transition-colors group-hover:text-blue-700"
                            />
                        </button>
                    </div>
                </section>
            </div>

            <!-- Baris 3: Tabel Ringkas Pembangunan Fisik (Lebar Penuh) -->
            <section
                v-if="canViewPembangunan"
                data-testid="dashboard-projects-section"
                class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Pembangunan Fisik Desa
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Ringkasan pagu anggaran dan realisasi proyek pembangunan TA {{ tahunAnggaran }}
                        </p>
                    </div>

                    <Link
                        href="/panel/pembangunan"
                        data-testid="dashboard-pembangunan-link"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 transition-colors hover:text-blue-800 hover:underline"
                    >
                        <span>Lihat Semua</span>
                        <ArrowRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <div
                    v-if="isDashboardRefreshing"
                    data-testid="dashboard-projects-skeleton"
                    role="status"
                    aria-busy="true"
                    class="divide-y divide-slate-100 p-5 sm:px-6"
                >
                    <div
                        v-for="i in 4"
                        :key="`proj-sk-${i}`"
                        class="grid grid-cols-1 gap-3 py-3 first:pt-0 last:pb-0 sm:grid-cols-12 sm:items-center"
                    >
                        <div class="space-y-1.5 sm:col-span-6">
                            <SkeletonBlock class="h-4 w-3/4" />
                            <SkeletonBlock class="h-3 w-44" />
                        </div>
                        <SkeletonBlock class="h-4 w-24 sm:col-span-2 sm:ml-auto" />
                        <SkeletonBlock class="h-4 w-24 sm:col-span-2 sm:ml-auto" />
                        <SkeletonBlock class="h-6 w-24 sm:col-span-2 sm:ml-auto" rounded="full" />
                    </div>
                </div>

                <div
                    v-else-if="topProjects.length === 0"
                    data-testid="dashboard-projects-empty"
                    class="flex flex-col items-center justify-center px-6 py-12 text-center"
                >
                    <Hammer class="h-7 w-7 text-slate-300" />
                    <p class="mt-2 text-sm font-medium text-slate-700">
                        Belum ada proyek pembangunan fisik TA {{ tahunAnggaran }}
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        Data proyek yang diinput pada modul Pembangunan akan otomatis muncul di sini.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="px-5 py-3 sm:px-6">Kegiatan &amp; Lokasi</th>
                                <th class="px-4 py-3 text-right">Pagu Anggaran</th>
                                <th class="px-4 py-3 text-right">Realisasi</th>
                                <th class="px-5 py-3 text-right sm:px-6">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="proyek in topProjects"
                                :key="proyek.id"
                                :data-testid="`dashboard-project-row-${proyek.id}`"
                                class="hover:bg-slate-50/60"
                            >
                                <td class="px-5 py-3.5 align-middle sm:px-6">
                                    <p class="font-medium text-slate-900">
                                        {{ proyek.nama_kegiatan }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ proyek.lokasi_dusun }} &bull; {{ proyek.sumber_dana_label }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-medium tabular-nums text-slate-700 align-middle">
                                    {{ formatRupiah(proyek.pagu_anggaran || 0) }}
                                </td>

                                <td class="whitespace-nowrap px-4 py-3.5 text-right font-semibold tabular-nums text-emerald-700 align-middle">
                                    {{ formatRupiah(proyek.realisasi_anggaran || 0) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5 text-right align-middle sm:px-6">
                                    <StatusBadge
                                        :status="proyek.status_proyek"
                                        :label="proyek.status_label"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="daftarProyekList.length > 5"
                    class="border-t border-slate-100 bg-slate-50/60 px-5 py-2.5 text-xs text-slate-500 sm:px-6"
                >
                    Menampilkan 5 dari {{ daftarProyekList.length }} proyek pembangunan TA {{ tahunAnggaran }}.
                </div>
            </section>
        </div>

        <PilihLogoKopModal
            :show="showPilihLogoModal"
            :subtitle="
                pendingPdfShortcut
                    ? `${pendingPdfShortcut.label} TA ${tahunAnggaran}`
                    : ''
            "
            @close="showPilihLogoModal = false"
            @confirm="confirmDownloadPdfShortcut"
        />
    </AppLayout>
</template>
