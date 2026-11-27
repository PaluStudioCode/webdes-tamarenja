<script setup>
import BaseModal from '@/Components/BaseModal.vue';

defineProps({
    showIdm: {
        type: Boolean,
        default: false,
    },
    showSdgs: {
        type: Boolean,
        default: false,
    },
    namaDesa: {
        type: String,
        required: true,
    },
    indikatorDesa: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['close-idm', 'close-sdgs']);
</script>

<template>
    <!-- Modal Rincian 3 Pilar IDM (IKS, IKE, IKL) -->
    <BaseModal
        :show="showIdm"
        :title="`Rincian Indeks Desa Membangun (IDM) Desa ${namaDesa}`"
        :subtitle="`Status: ${indikatorDesa.idm.status} • Skor Komposit IDM: ${indikatorDesa.idm.skor}`"
        max-width="2xl"
        @close="emit('close-idm')"
    >
        <div
            data-testid="beranda-idm-modal"
            class="space-y-3.5"
        >
            <!-- Pilar 1: Indeks Ketahanan Sosial (IKS) -->
            <div class="rounded-md border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Ketahanan Sosial (IKS)</span>
                    <span class="text-xs font-bold tabular-nums text-emerald-700">Skor {{ indikatorDesa.idm.iks }}</span>
                </div>
                <div class="mt-1 text-sm font-semibold text-slate-900">
                    Fasilitas Dasar &amp; Modal Sosial
                </div>
                <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>Layanan: {{ indikatorDesa.podeskel.fasilitas_kesehatan }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>Pendidikan: {{ indikatorDesa.podeskel.fasilitas_pendidikan }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>Prestasi: {{ indikatorDesa.podeskel.modal_sosial }}</span>
                    </li>
                </ul>
            </div>

            <!-- Pilar 2: Indeks Ketahanan Ekonomi (IKE) -->
            <div class="rounded-md border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Ketahanan Ekonomi (IKE)</span>
                    <span class="text-xs font-bold tabular-nums text-emerald-700">Skor {{ indikatorDesa.idm.ike }}</span>
                </div>
                <div class="mt-1 text-sm font-semibold text-slate-900">
                    Sentra Salak &amp; Agribisnis
                </div>
                <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.komoditas_utama }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.akses_pasar }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.potensi_ekonomi }}</span>
                    </li>
                </ul>
            </div>

            <!-- Pilar 3: Ketahanan Lingkungan & Sarpras (IKL) -->
            <div class="rounded-md border border-slate-200 bg-slate-50/70 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">Lingkungan &amp; Sarpras (IKL)</span>
                    <span class="text-xs font-bold tabular-nums text-emerald-700">Skor {{ indikatorDesa.idm.ikl }}</span>
                </div>
                <div class="mt-1 text-sm font-semibold text-slate-900">
                    Lembah Perbukitan &amp; Dua Sungai
                </div>
                <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.topografi }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.sumber_air }}</span>
                    </li>
                    <li class="flex items-start gap-1.5">
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ indikatorDesa.podeskel.akses_wilayah }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </BaseModal>

    <!-- Modal Ringkas Rincian 18 Tujuan SDGs Desa -->
    <BaseModal
        :show="showSdgs"
        :title="`Capaian 18 Tujuan SDGs Desa ${namaDesa}`"
        :subtitle="`Skor Rata-Rata SDGs Desa: ${indikatorDesa.sdgs.skor_total} / 100 (Permendesa PDTT No. 21/2020)`"
        max-width="2xl"
        @close="emit('close-sdgs')"
    >
        <div
            data-testid="beranda-sdgs-modal"
            class="grid grid-cols-1 gap-2 sm:grid-cols-2"
        >
            <div
                v-for="goal in indikatorDesa.sdgs.goals"
                :key="`sdgs-${goal.nomor}`"
                data-testid="beranda-sdgs-card"
                class="flex items-center justify-between gap-2.5 rounded-md border border-slate-200 bg-slate-50/70 px-3 py-2"
            >
                <div class="flex min-w-0 items-center gap-2.5">
                    <span
                        :class="[
                            'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded text-[11px] font-bold tabular-nums',
                            goal.badgeClass,
                        ]"
                    >
                        {{ String(goal.nomor).padStart(2, '0') }}
                    </span>
                    <span class="truncate text-xs font-medium text-slate-800" :title="goal.judul">
                        {{ goal.judul }}
                    </span>
                </div>
                <span class="shrink-0 text-xs font-bold tabular-nums text-slate-900">
                    {{ goal.skor }}
                </span>
            </div>
        </div>
    </BaseModal>
</template>
