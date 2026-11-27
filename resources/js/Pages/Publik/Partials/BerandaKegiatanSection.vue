<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Calendar, ImageIcon } from 'lucide-vue-next';
import { formatDateId } from '@/Utils/formatters';

const props = defineProps({
    kegiatanTerbaru: {
        type: Array,
        default: () => [],
    },
});

const topKegiatan = computed(() => (props.kegiatanTerbaru || []).slice(0, 3));
</script>

<template>
    <!-- Seksi 5: Kabar & Kegiatan Desa Terkini -->
    <section
        id="kegiatan"
        data-testid="beranda-kegiatan-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Kabar Desa
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Kegiatan &amp; Informasi Desa
            </h2>
        </div>

        <!-- Keadaan Kosong (Empty State) -->
        <div
            v-if="topKegiatan.length === 0"
            class="flex flex-col items-center justify-center rounded-lg border border-dashed border-slate-200 bg-white p-8 text-center"
        >
            <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-slate-100 text-slate-400">
                <Calendar class="h-5 w-5" />
            </div>
            <p class="mt-3 text-sm font-semibold text-slate-900">
                Belum Ada Publikasi Kegiatan
            </p>
        </div>

        <!-- Grid 3 Kolom Kartu Warta -->
        <div
            v-else
            class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="item in topKegiatan"
                :key="item.id"
                data-testid="beranda-kegiatan-card"
                class="group flex flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white transition-all hover:border-blue-300 hover:shadow-sm"
            >
                <div>
                    <!-- Foto Sampul Kegiatan -->
                    <div class="h-48 w-full overflow-hidden bg-slate-100">
                        <img
                            v-if="item.foto_sampul_url"
                            :src="item.foto_sampul_url"
                            :alt="item.judul"
                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                            loading="lazy"
                        />
                        <div
                            v-else
                            class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-slate-400"
                        >
                            <ImageIcon class="h-8 w-8 text-slate-300" />
                            <span class="text-xs font-medium">Dokumentasi Foto</span>
                        </div>
                    </div>

                    <!-- Konten Kartu -->
                    <div class="space-y-2.5 p-5">
                        <!-- Tanggal Kegiatan -->
                        <div
                            v-if="item.tanggal_kegiatan"
                            class="text-xs text-slate-500"
                        >
                            <span class="inline-flex items-center gap-1.5 font-medium tabular-nums">
                                <Calendar class="h-3.5 w-3.5 text-slate-400" />
                                {{ formatDateId(item.tanggal_kegiatan) }}
                            </span>
                        </div>

                        <!-- Judul Kegiatan -->
                        <h3 class="text-base font-semibold leading-snug text-slate-900 transition-colors group-hover:text-blue-700">
                            <Link
                                :href="`/kegiatan/${item.slug}`"
                                class="line-clamp-2 focus:outline-none"
                                :title="item.judul"
                            >
                                {{ item.judul }}
                            </Link>
                        </h3>

                        <!-- Ringkasan / Snippet Uraian -->
                        <p
                            v-if="item.ringkasan"
                            class="line-clamp-2 text-xs leading-relaxed text-slate-600 sm:text-sm"
                        >
                            {{ item.ringkasan }}
                        </p>
                    </div>
                </div>

                <!-- Footer Kartu: Tautan Baca Selengkapnya -->
                <div class="border-t border-slate-100 bg-slate-50 px-5 py-3.5">
                    <Link
                        :href="`/kegiatan/${item.slug}`"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 transition-colors hover:text-blue-800"
                    >
                        <span>Baca Dokumentasi Lengkap</span>
                        <ArrowRight class="h-3.5 w-3.5 transition-transform group-hover:translate-x-0.5" />
                    </Link>
                </div>
            </article>
        </div>

        <div class="flex justify-center">
            <Link
                href="/kegiatan"
                data-testid="link-selengkapnya-kegiatan"
                class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
            >
                <span>Lihat Semua Kegiatan</span>
                <ArrowRight class="h-4 w-4" />
            </Link>
        </div>
    </section>
</template>
