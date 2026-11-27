<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Camera, ChevronLeft, ChevronRight, MapPin } from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    proyek: {
        type: Object,
        default: null,
    },
    initialSlide: {
        type: Number,
        default: 0,
    },
});

const emit = defineEmits(['close']);

const sliderStages = [
    {
        percent: '0%',
        tabLabel: 'Titik 0%',
        label: 'Titik 0% (Kondisi Awal)',
        desc: 'Kondisi lokasi sebelum pekerjaan fisik dimulai.',
        key: 'foto_0_url',
    },
    {
        percent: '50%',
        tabLabel: 'Titik 50%',
        label: 'Titik 50% (Sedang Dikerjakan)',
        desc: 'Kondisi fisik saat pengerjaan berlangsung di lapangan.',
        key: 'foto_50_url',
    },
    {
        percent: '100%',
        tabLabel: 'Titik 100%',
        label: 'Titik 100% (Hasil Selesai)',
        desc: 'Hasil akhir pembangunan setelah pekerjaan tuntas.',
        key: 'foto_100_url',
    },
];

const activeSlide = ref(0);

watch(
    () => [props.show, props.proyek, props.initialSlide],
    ([isShown]) => {
        activeSlide.value = isShown ? props.initialSlide : 0;
    },
    { immediate: true },
);

const activeStage = computed(() => sliderStages[activeSlide.value] || sliderStages[0]);

const activeSlidePhotoUrl = computed(() => {
    if (!props.proyek) {
        return null;
    }
    return props.proyek[activeStage.value.key] || null;
});

const modalSubtitle = computed(() => {
    if (!props.proyek) {
        return '';
    }
    const parts = [
        props.proyek.lokasi_dusun,
        props.proyek.tahun_anggaran ? `TA ${props.proyek.tahun_anggaran}` : null,
    ].filter(Boolean);
    return parts.join(' • ');
});

function getStatusLabel(proyek) {
    if (!proyek) {
        return '';
    }
    if (proyek.status_label) {
        return proyek.status_label;
    }
    const map = {
        rencana: 'Rencana',
        sedang_dikerjakan: 'Sedang Dikerjakan',
        selesai: 'Selesai',
        belum_dimulai: 'Belum Dimulai',
    };
    return map[proyek.status_proyek] || proyek.status_proyek || '-';
}

function nextSlide() {
    activeSlide.value = (activeSlide.value + 1) % sliderStages.length;
}

function prevSlide() {
    activeSlide.value = (activeSlide.value - 1 + sliderStages.length) % sliderStages.length;
}

function handleClose() {
    activeSlide.value = 0;
    emit('close');
}

function handleSliderKeydown(event) {
    if (!props.show) {
        return;
    }
    if (event.key === 'ArrowRight') {
        nextSlide();
    } else if (event.key === 'ArrowLeft') {
        prevSlide();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleSliderKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleSliderKeydown);
});
</script>

<template>
    <!-- Modal Slider Foto Progres Pembangunan (Titik 0%, 50%, 100%) -->
    <BaseModal
        :show="show"
        :title="proyek?.nama_kegiatan || 'Dokumentasi Foto Progres'"
        :subtitle="modalSubtitle"
        max-width="2xl"
        @close="handleClose"
    >
        <div
            v-if="proyek"
            data-testid="beranda-proyek-modal"
            class="space-y-4"
        >
            <!-- Ringkasan Status & Wilayah Dusun Proyek di Modal -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="font-semibold text-slate-900">
                        {{ getStatusLabel(proyek) }}
                    </span>
                    <span
                        v-if="proyek.lokasi_dusun"
                        class="inline-flex items-center gap-1 font-medium text-slate-600"
                    >
                        <MapPin class="h-3.5 w-3.5 text-slate-400" />
                        <span>{{ proyek.lokasi_dusun }}</span>
                    </span>
                </div>
                <div class="tabular-nums text-slate-500">
                    TA {{ proyek.tahun_anggaran }}
                    <span v-if="proyek.sumber_dana_label || proyek.sumber_dana">
                        &bull; <span>{{ proyek.sumber_dana_label || proyek.sumber_dana }}</span>
                    </span>
                </div>
            </div>

            <!-- Viewport Foto Bersih & Terang -->
            <div class="relative flex h-72 w-full items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-100 sm:h-96">
                <img
                    v-if="activeSlidePhotoUrl"
                    :src="activeSlidePhotoUrl"
                    :alt="`${proyek.nama_kegiatan} - ${activeStage.label}`"
                    data-testid="slider-active-image"
                    class="h-full w-full object-contain"
                />
                <div
                    v-else
                    data-testid="slider-empty-photo"
                    class="flex flex-col items-center justify-center space-y-2 p-6 text-center"
                >
                    <Camera class="h-8 w-8 text-slate-300" />
                    <p class="text-sm font-medium text-slate-600">
                        Foto belum didokumentasikan untuk tahap ini
                    </p>
                    <p class="text-xs text-slate-400">
                        {{ activeStage.label }}
                    </p>
                </div>
            </div>

            <!-- Kontrol Navigasi Standar: Sebelumnya / Info Tahap / Berikutnya -->
            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                <button
                    type="button"
                    aria-label="Foto Sebelumnya"
                    data-testid="slider-prev-btn"
                    class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @click="prevSlide"
                >
                    <ChevronLeft class="h-4 w-4" />
                    <span class="hidden sm:inline">Sebelumnya</span>
                </button>

                <div class="min-w-0 text-center">
                    <p
                        data-testid="slider-stage-label"
                        class="text-xs font-bold text-slate-900"
                    >
                        {{ activeStage.label }}
                    </p>
                    <p class="truncate text-[11px] text-slate-500">
                        {{ activeStage.desc }}
                    </p>
                </div>

                <button
                    type="button"
                    aria-label="Foto Berikutnya"
                    data-testid="slider-next-btn"
                    class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @click="nextSlide"
                >
                    <span class="hidden sm:inline">Berikutnya</span>
                    <ChevronRight class="h-4 w-4" />
                </button>
            </div>

            <!-- Keterangan Pelaksana & Volume -->
            <div
                v-if="proyek.pelaksana_kegiatan || proyek.volume_fisik"
                class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-xs text-slate-500"
            >
                <span v-if="proyek.pelaksana_kegiatan">
                    Pelaksana: <strong class="font-medium text-slate-700">{{ proyek.pelaksana_kegiatan }}</strong>
                </span>
                <span v-if="proyek.volume_fisik">
                    Volume: <strong class="font-medium text-slate-700">{{ proyek.volume_fisik }}</strong>
                </span>
            </div>
        </div>
    </BaseModal>
</template>
