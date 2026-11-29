<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

const props = defineProps({
    namaDesa: {
        type: String,
        required: true,
    },
    profil: {
        type: Object,
        required: true,
    },
    sambutan: {
        type: Object,
        required: true,
    },
});

const page = usePage();

const heroBackgroundSrc = computed(
    () =>
        props.profil?.hero_background_url ||
        page.props?.profil_desa?.hero_background_url ||
        '/images/hero-desa.jpg',
);
</script>

<template>
    <!-- Seksi 1: Hero Modern Profesional dengan Background Gambar Desa & Wadah Foto Pejabat Cut-out -->
    <section
        id="beranda"
        data-testid="beranda-hero"
        class="relative overflow-hidden bg-slate-900 text-white"
    >
        <!-- Gambar Background Panorama Desa -->
        <img
            :src="heroBackgroundSrc"
            :alt="`Panorama Desa ${namaDesa}`"
            data-testid="beranda-hero-bg-image"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
        />

        <!-- Overlay Gradasi agar Teks Tetap Kontras & Mudah Dibaca -->
        <div
            class="pointer-events-none absolute inset-0 bg-gradient-to-r from-slate-950/90 via-slate-900/75 to-slate-900/45"
        ></div>

        <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl space-y-6 py-14 sm:py-20 lg:py-24">
                <!-- Lokasi Administratif -->
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-300 sm:text-sm">
                    Pemerintah Desa {{ namaDesa }} &bull; Kec. {{ profil.kecamatan || 'Sindue Tobata' }}, Kab. {{ profil.kabupaten || 'Donggala' }}
                </p>

                <!-- Headline Utama -->
                <h1 class="text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                    Portal Resmi Pemerintah Desa {{ namaDesa }}
                </h1>

                <!-- Sambutan Singkat -->
                <blockquote class="border-l-4 border-blue-500 pl-4 text-sm leading-relaxed text-slate-300 sm:text-base">
                    "{{ sambutan.sambutan_kepala_desa }}"
                </blockquote>

                <!-- CTA Buttons -->
                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <a
                        href="/layanan-mandiri"
                        data-testid="cta-layanan-mandiri"
                        class="inline-flex h-11 min-h-[44px] items-center justify-center rounded-md bg-blue-700 px-5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:ring-offset-slate-900"
                    >
                        <span>Ajukan Surat &amp; Cek Bansos</span>
                    </a>

                    <Link
                        href="/unduhan"
                        data-testid="hero-link-unduhan"
                        class="inline-flex h-11 min-h-[44px] items-center justify-center gap-1.5 rounded-md px-3 text-sm font-medium text-blue-300 transition-colors hover:text-white hover:underline"
                    >
                        <span>Pusat Unduhan PPID</span>
                        <ArrowRight class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
