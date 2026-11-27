<script setup>
import { Camera, Hammer } from 'lucide-vue-next';
import { formatRupiah } from '@/Utils/formatters';

defineProps({
    proyekTerbaru: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['open-slider']);
</script>

<template>
    <!-- Seksi 4: Dokumentasi Pembangunan Desa -->
    <section
        id="pembangunan"
        data-testid="beranda-proyek-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Pembangunan Fisik
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Dokumentasi Pembangunan Desa
            </h2>
        </div>

        <div
            v-if="(proyekTerbaru || []).length === 0"
            class="rounded-lg border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500"
        >
            Belum ada dokumentasi proyek pembangunan fisik yang dipublikasikan.
        </div>

        <div
            v-else
            class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="proyek in proyekTerbaru"
                :key="proyek.id"
                data-testid="beranda-proyek-card"
                class="group flex cursor-pointer flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white transition-all hover:border-blue-300 hover:shadow-sm"
                @click="emit('open-slider', proyek)"
            >
                <div>
                    <!-- Foto Sampul Proyek -->
                    <div class="relative flex h-48 w-full items-center justify-center overflow-hidden bg-slate-100">
                        <img
                            v-if="proyek.foto_100_url || proyek.foto_50_url || proyek.foto_0_url || proyek.foto_sampul_url"
                            :src="proyek.foto_100_url || proyek.foto_50_url || proyek.foto_0_url || proyek.foto_sampul_url"
                            :alt="proyek.nama_kegiatan"
                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="flex flex-col items-center justify-center gap-1.5 text-slate-400"
                        >
                            <Hammer class="h-8 w-8 text-slate-300" />
                            <span class="text-xs font-medium">Foto belum diunggah</span>
                        </div>
                    </div>

                    <!-- Isi Kartu Simpel -->
                    <div class="space-y-1.5 p-5">
                        <p class="text-xs font-medium tabular-nums text-slate-500">
                            TA {{ proyek.tahun_anggaran }}
                        </p>

                        <h3 class="text-base font-semibold leading-snug text-slate-900 transition-colors group-hover:text-blue-700">
                            {{ proyek.nama_kegiatan }}
                        </h3>
                    </div>
                </div>

                <!-- Ringkasan Anggaran, Sumber Dana & Tombol Modal Slider -->
                <div class="space-y-4 border-t border-slate-100 px-5 py-4">
                    <div class="flex items-start justify-between gap-3 text-xs">
                        <div>
                            <span class="block text-[11px] text-slate-500">Pagu Anggaran</span>
                            <span class="mt-0.5 block font-semibold tabular-nums text-slate-900">
                                {{ formatRupiah(proyek.pagu_anggaran) }}
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="block text-[11px] text-slate-500">Sumber Dana</span>
                            <span class="mt-0.5 block font-semibold text-slate-900">
                                {{ proyek.sumber_dana_label || proyek.sumber_dana || '-' }}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        data-testid="btn-lihat-foto-progres"
                        class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-md border border-blue-200 bg-blue-50 px-4 text-xs font-semibold text-blue-700 transition-colors group-hover:border-blue-700 group-hover:bg-blue-700 group-hover:text-white"
                        @click.stop="emit('open-slider', proyek)"
                    >
                        <Camera class="h-4 w-4" />
                        <span>Lihat Foto Progres (0%, 50%, 100%)</span>
                    </button>
                </div>
            </article>
        </div>
    </section>
</template>
