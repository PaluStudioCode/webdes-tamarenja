<script setup>
const potensiCards = [
    {
        id: 'salak',
        imgSrc: '/images/potensi-salak.jpg',
        imgAlt: 'Sentra Perkebunan Salak Tamarenja',
        categoryLabel: 'Komoditas Utama',
        categoryClass: 'text-emerald-300',
        metricPrimary: '300–350 Hektare',
        metricSecondary: 'Sejak 1982',
        title: 'Sentra Salak Tamarenja',
        description:
            'Budidaya salak yang dirintis sejak tahun 1982 telah berkembang menjadi sentra perkebunan utama dengan karakter buah manis dan renyah yang menopang ekonomi keluarga petani.',
    },
    {
        id: 'agrowisata',
        imgSrc: '/images/potensi-agrowisata.jpg',
        imgAlt: 'Kawasan Lembah & Agrowisata Kebun Salak',
        categoryLabel: 'Agrowisata & Ekologi',
        categoryClass: 'text-blue-300',
        metricPrimary: '100–300 mdpl',
        metricSecondary: 'Lembah 2 Sungai',
        title: 'Kawasan Lembah & Kebun Salak',
        description:
            'Bentang alam lembah perbukitan yang sejuk dan diapit dua aliran sungai besar dengan ketersediaan air melimpah, mendukung pengembangan kawasan agrowisata petik buah langsung dari kebun.',
    },
    {
        id: 'distribusi',
        imgSrc: '/images/potensi-distribusi.jpg',
        imgAlt: 'Distribusi Lintas Provinsi & Hasil Bumi',
        categoryLabel: 'Perdagangan & Pertanian',
        categoryClass: 'text-amber-300',
        metricPrimary: '4 Provinsi',
        metricSecondary: 'Pasar Sulawesi',
        title: 'Distribusi Lintas Provinsi',
        description:
            'Rantai pasok panen salak menjangkau pasar regional antardaerah di Pulau Sulawesi secara berkelanjutan, dilengkapi hasil bumi pendukung seperti pisang, kelapa, dan tanaman pangan.',
    },
];
</script>

<template>
    <!-- Seksi Potensi & Komoditas Desa (#potensi) -->
    <section
        id="potensi"
        data-testid="beranda-potensi-section"
        class="scroll-mt-24 space-y-8 border-t border-slate-200 pt-12 scroll-reveal"
    >
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Potensi Wilayah
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Potensi &amp; Komoditas Desa
            </h2>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <article
                v-for="card in potensiCards"
                :key="card.id"
                data-testid="beranda-potensi-card"
                class="group flex flex-col overflow-hidden rounded-lg border border-slate-200 bg-white transition-all hover:border-blue-300 hover:shadow-sm"
            >
                <!-- Visual Header Foto + Highlight Metrik -->
                <div class="relative h-52 w-full overflow-hidden bg-slate-900">
                    <img
                        :src="card.imgSrc"
                        :alt="card.imgAlt"
                        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                        loading="lazy"
                    />
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/35 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                        <p :class="['text-[11px] font-semibold uppercase tracking-wider', card.categoryClass]">
                            {{ card.categoryLabel }}
                        </p>
                        <div class="mt-0.5 flex items-baseline justify-between gap-2">
                            <span class="text-lg font-bold tracking-tight">{{ card.metricPrimary }}</span>
                            <span class="text-xs text-slate-300">{{ card.metricSecondary }}</span>
                        </div>
                    </div>
                </div>

                <!-- Konten Narasi -->
                <div class="space-y-2.5 p-5">
                    <h3 class="text-lg font-semibold text-slate-900 transition-colors group-hover:text-blue-700">
                        {{ card.title }}
                    </h3>
                    <p class="text-sm leading-relaxed text-slate-600">
                        {{ card.description }}
                    </p>
                </div>
            </article>
        </div>
    </section>
</template>
