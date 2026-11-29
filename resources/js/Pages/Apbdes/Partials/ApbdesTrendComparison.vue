<script setup>
import { computed } from 'vue';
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
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatPercentage, formatRupiah } from '@/Utils/formatters';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
);

const props = defineProps({
    loading: {
        type: Boolean,
        default: false,
    },
    tahunAnggaran: {
        type: Number,
        required: true,
    },
    jenisLabel: {
        type: String,
        default: 'APBDes',
    },
    editableRows: {
        type: Array,
        default: () => [],
    },
    perbandinganLintasTahun: {
        type: Array,
        default: () => [],
    },
});

function getRowTotalRealisasi(row) {
    return (
        Number(row.realisasi_tahap_1 || 0) +
        Number(row.realisasi_tahap_2 || 0) +
        Number(row.realisasi_tahap_3 || 0)
    );
}

const bidangBelanjaChartData = computed(() => {
    const belanjaRows = props.editableRows.filter(
        (r) => r.kelompok === 'belanja',
    );
    const byKode = new Map(belanjaRows.map((r) => [r.kode_pos, r]));

    const hasStandardCodes =
        byKode.has('bidang_1') ||
        byKode.has('bidang_2_fisik') ||
        byKode.has('bidang_2_non_fisik');

    if (hasStandardCodes) {
        const b1 = byKode.get('bidang_1');
        const b2Fisik = byKode.get('bidang_2_fisik');
        const b2NonFisik = byKode.get('bidang_2_non_fisik');
        const b3 = byKode.get('bidang_3');
        const b4 = byKode.get('bidang_4');
        const b5 = byKode.get('bidang_5');

        const bidangList = [
            {
                label: 'Bidang 1: Pemerintahan',
                pagu: Number(b1?.pagu_anggaran || 0),
                realisasi: b1 ? getRowTotalRealisasi(b1) : 0,
            },
            {
                label: 'Bidang 2: Pembangunan',
                pagu:
                    Number(b2Fisik?.pagu_anggaran || 0) +
                    Number(b2NonFisik?.pagu_anggaran || 0),
                realisasi:
                    (b2Fisik ? getRowTotalRealisasi(b2Fisik) : 0) +
                    (b2NonFisik ? getRowTotalRealisasi(b2NonFisik) : 0),
            },
            {
                label: 'Bidang 3: Pembinaan',
                pagu: Number(b3?.pagu_anggaran || 0),
                realisasi: b3 ? getRowTotalRealisasi(b3) : 0,
            },
            {
                label: 'Bidang 4: Pemberdayaan',
                pagu: Number(b4?.pagu_anggaran || 0),
                realisasi: b4 ? getRowTotalRealisasi(b4) : 0,
            },
            {
                label: 'Bidang 5: Bencana & Mendesak',
                pagu: Number(b5?.pagu_anggaran || 0),
                realisasi: b5 ? getRowTotalRealisasi(b5) : 0,
            },
        ];

        return {
            labels: bidangList.map((b) => b.label),
            datasets: [
                {
                    label: 'Pagu Anggaran (Rp)',
                    backgroundColor: '#1d4ed8',
                    borderRadius: 4,
                    data: bidangList.map((b) => b.pagu),
                },
                {
                    label: 'Total Realisasi (Rp)',
                    backgroundColor: '#059669',
                    borderRadius: 4,
                    data: bidangList.map((b) => b.realisasi),
                },
            ],
        };
    }

    return {
        labels: belanjaRows.map((b) =>
            String(b.nama_pos || '').replace(/^Bidang \d+:\s*/i, ''),
        ),
        datasets: [
            {
                label: 'Pagu Anggaran (Rp)',
                backgroundColor: '#1d4ed8',
                borderRadius: 4,
                data: belanjaRows.map((b) => Number(b.pagu_anggaran || 0)),
            },
            {
                label: 'Total Realisasi (Rp)',
                backgroundColor: '#059669',
                borderRadius: 4,
                data: belanjaRows.map((b) => getRowTotalRealisasi(b)),
            },
        ],
    };
});

const multiYearChartData = computed(() => {
    const items = props.perbandinganLintasTahun || [];
    return {
        labels: items.map(
            (i) =>
                `TA ${i.tahun_anggaran} (${i.jenis_dokumen === 'perubahan' ? 'Perubahan' : 'Murni'})`,
        ),
        datasets: [
            {
                label: 'Total Pagu Belanja (Rp)',
                backgroundColor: '#1d4ed8',
                borderRadius: 4,
                data: items.map((i) => Number(i.total_pagu_belanja || 0)),
            },
            {
                label: 'Total Realisasi Belanja (Rp)',
                backgroundColor: '#059669',
                borderRadius: 4,
                data: items.map((i) => Number(i.total_realisasi_belanja || 0)),
            },
        ],
    };
});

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

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'top',
        },
        tooltip: {
            callbacks: {
                label: (ctx) =>
                    `${ctx.dataset.label}: ${formatRupiah(ctx.parsed.y)}`,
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
};
</script>

<template>
    <div
        v-if="loading"
        data-testid="apbdes-trend-skeleton"
        role="status"
        aria-busy="true"
        class="space-y-6"
    >
        <span class="sr-only">Memuat grafik perbandingan APBDes...</span>
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div
                v-for="c in 2"
                :key="`trend-chart-sk-${c}`"
                class="rounded-lg border border-slate-200 bg-white p-6 space-y-4"
            >
                <SkeletonBlock class="h-5 w-60" />
                <SkeletonBlock class="h-3.5 w-72 max-w-full" />
                <SkeletonBlock class="h-72 w-full" rounded="lg" />
            </div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-3">
            <SkeletonBlock class="h-4 w-64" />
            <SkeletonBlock v-for="r in 3" :key="`trend-row-sk-${r}`" class="h-10 w-full" />
        </div>
    </div>

    <div v-else class="space-y-6">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">
                    Serapan 5 Bidang Belanja Desa TA {{ tahunAnggaran }}
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Perbandingan Pagu Anggaran dan Realisasi pada dokumen
                    {{ jenisLabel }}.
                </p>
                <div class="mt-4 h-72">
                    <Bar
                        :data="bidangBelanjaChartData"
                        :options="chartOptions"
                    />
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">
                    Perbandingan Belanja APBDes Lintas Tahun
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Tren Pagu dan Realisasi Belanja Desa antar-tahun anggaran
                    aktif publik.
                </p>
                <div class="mt-4 h-72">
                    <Bar :data="multiYearChartData" :options="chartOptions" />
                </div>
            </div>
        </div>

        <!-- Tabel Ringkasan Perbandingan Lintas Tahun -->
        <div
            class="overflow-hidden rounded-lg border border-slate-200 bg-white"
        >
            <div class="border-b border-slate-200 bg-slate-50 px-5 py-3.5">
                <h3 class="text-sm font-semibold text-slate-900">
                    Tabel Rekapitulasi APBDes Lintas Tahun Anggaran
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr
                            class="border-b border-slate-200 text-xs font-medium uppercase tracking-wider text-slate-500"
                        >
                            <th class="px-4 py-3">Tahun Anggaran</th>
                            <th class="px-4 py-3">Dokumen Aktif</th>
                            <th class="px-4 py-3 text-right">
                                Pagu Pendapatan
                            </th>
                            <th class="px-4 py-3 text-right">
                                Realisasi Pendapatan
                            </th>
                            <th class="px-4 py-3 text-right">Pagu Belanja</th>
                            <th class="px-4 py-3 text-right">
                                Realisasi Belanja
                            </th>
                            <th class="px-4 py-3 text-right">
                                Serapan Belanja
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 tabular-nums">
                        <tr
                            v-if="(perbandinganLintasTahun || []).length === 0"
                        >
                            <td
                                colspan="7"
                                class="px-4 py-8 text-center text-sm text-slate-500"
                            >
                                Belum ada data perbandingan lintas tahun
                                anggaran yang tersedia.
                            </td>
                        </tr>
                        <tr
                            v-for="item in perbandinganLintasTahun"
                            :key="item.id"
                            class="hover:bg-slate-50"
                        >
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                TA {{ item.tahun_anggaran }}
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge
                                    :status="
                                        item.jenis_dokumen === 'perubahan'
                                            ? 'apbdes_perubahan'
                                            : 'aktif'
                                    "
                                    :label="
                                        item.jenis_dokumen === 'perubahan'
                                            ? 'APBDes Perubahan'
                                            : 'APBDes Murni'
                                    "
                                />
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700">
                                {{ formatRupiah(item.total_pagu_pendapatan) }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-medium text-emerald-700"
                            >
                                {{
                                    formatRupiah(
                                        item.total_realisasi_pendapatan,
                                    )
                                }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700">
                                {{ formatRupiah(item.total_pagu_belanja) }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-medium text-emerald-700"
                            >
                                {{
                                    formatRupiah(item.total_realisasi_belanja)
                                }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-semibold text-blue-700"
                            >
                                {{
                                    formatPercentage(
                                        item.persentase_serapan_belanja,
                                    )
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
