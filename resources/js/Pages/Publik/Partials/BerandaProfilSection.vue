<script setup>
import { Quote } from 'lucide-vue-next';

defineProps({
    namaDesa: {
        type: String,
        required: true,
    },
    profil: {
        type: Object,
        required: true,
    },
    statistikPenduduk: {
        type: Object,
        required: true,
    },
    indikatorDesa: {
        type: Object,
        required: true,
    },
});

const emit = defineEmits(['open-idm', 'open-sdgs']);
</script>

<template>
    <!-- Seksi 2: Profil Desa, Data Demografi & Visi-Misi -->
    <section
        id="profil"
        data-testid="beranda-profil-section"
        class="scroll-mt-24 space-y-8 scroll-reveal"
    >
        <!-- Section Header -->
        <div class="mx-auto max-w-3xl space-y-1.5 text-center">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                Profil Desa
            </p>
            <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Profil Desa {{ namaDesa }}
            </h2>
        </div>

        <!-- Narasi Wilayah & 2 Card Visi-Misi -->
        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-10">
            <!-- Kolom Kiri (7 Cols) -->
            <div class="space-y-6 lg:col-span-7">
                <div class="space-y-4 text-sm leading-relaxed text-slate-600 sm:text-base">
                    <p>
                        {{
                            profil.sejarah_singkat ||
                            `Desa ${namaDesa} merupakan desa pedalaman berbasis perkebunan yang terletak di kawasan lembah perbukitan Kecamatan ${profil.kecamatan || 'Sindue Tobata'}, Kabupaten ${profil.kabupaten || 'Donggala'}, diapit oleh dua aliran sungai besar pada ketinggian 100–300 mdpl. Diresmikan sebagai desa definitif pada tahun 1961, perekonomian desa mengalami transformasi besar sejak masuknya bibit salak pada tahun 1982 yang kemudian berkembang pesat menjadi komoditas unggulan utama daerah. Berkat kerja keras dan gotong royong warganya dalam mengelola potensi perkebunan, Desa Tamarenja berhasil meraih predikat Desa Terbaik se-Sulawesi Tengah dan Desa Percontohan Nasional Kementerian Desa pada tahun 2015.`
                        }}
                    </p>
                    <p>
                        {{
                            profil.potensi_unggulan ||
                            'Sentra perkebunan Salak Tamarenja seluas 300–350 hektare dengan cita rasa manis renyah yang dipasarkan lintas provinsi, potensi agrowisata petik salak di lembah perbukitan asri, komoditas perkebunan pisang dan kelapa, serta ketersediaan sumber air melimpah dari dua sungai besar desa.'
                        }}
                    </p>
                </div>

                <!-- Data Administratif & Demografi Terbuka -->
                <div class="space-y-6 border-t border-slate-200 pt-6">
                    <!-- Kelompok 1: Wilayah Administratif -->
                    <dl class="grid grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-3">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Kecamatan</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900 sm:text-base">
                                {{ profil.kecamatan || 'Sindue Tobata' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Kabupaten</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900 sm:text-base">
                                {{ profil.kabupaten || 'Donggala' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Wilayah Kewilayahan</dt>
                            <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 sm:text-base">
                                {{
                                    profil.daftar_dusun?.length
                                        ? `${profil.daftar_dusun.length} Dusun Terdaftar`
                                        : '3 Dusun Administratif'
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Kode Wilayah Kemendagri</dt>
                            <dd class="mt-1 font-mono text-sm font-medium tabular-nums text-slate-700 sm:text-base">
                                {{ profil.kode_wilayah || '72.03.25.2004' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Provinsi</dt>
                            <dd class="mt-1 text-sm font-semibold text-slate-900 sm:text-base">
                                {{ profil.provinsi || 'Sulawesi Tengah' }}
                            </dd>
                        </div>
                    </dl>

                    <!-- Kelompok 2: Data Demografi Warga -->
                    <div data-testid="beranda-statistik-section" class="border-t border-slate-200 pt-5">
                        <dl class="grid grid-cols-2 gap-x-6 gap-y-5 sm:grid-cols-3">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Total Penduduk</dt>
                                <dd class="mt-1 text-sm font-bold tabular-nums text-slate-900 sm:text-base">
                                    {{ Number(statistikPenduduk.total_penduduk || 0).toLocaleString('id-ID') }} <span class="text-xs font-normal text-slate-500">Jiwa</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Kepala Keluarga (KK)</dt>
                                <dd class="mt-1 text-sm font-bold tabular-nums text-slate-900 sm:text-base">
                                    {{ Number(statistikPenduduk.total_kk || 0).toLocaleString('id-ID') }} <span class="text-xs font-normal text-slate-500">KK</span>
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wider text-slate-500">Komposisi Gender</dt>
                                <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900 sm:text-base">
                                    {{ Number(statistikPenduduk.laki_laki || 0).toLocaleString('id-ID') }} L <span class="text-slate-300">/</span> {{ Number(statistikPenduduk.perempuan || 0).toLocaleString('id-ID') }} P
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (5 Cols): Visi & Misi -->
            <div class="space-y-5 lg:col-span-5">
                <!-- Card 1: Visi Utama Pemerintah Desa -->
                <div class="relative overflow-hidden rounded-lg border border-slate-800 bg-gradient-to-br from-slate-900 via-slate-900 to-blue-950 p-6 text-white shadow-sm">
                    <div class="pointer-events-none absolute -right-12 -top-12 h-36 w-36 rounded-full bg-blue-500/20 blur-2xl"></div>

                    <div class="relative space-y-3">
                        <div class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-blue-300">
                            <Quote class="h-4 w-4" />
                            <span>Visi Pemerintah Desa</span>
                        </div>
                        <blockquote class="text-base font-medium leading-snug text-white sm:text-lg">
                            "{{
                                profil.visi ||
                                `Terwujudnya Desa ${namaDesa} yang Maju, Mandiri, Sejahtera, dan Berkeadilan melalui Pelayanan Transparan.`
                            }}"
                        </blockquote>
                    </div>
                </div>

                <!-- Card 2: Misi Pembangunan Desa -->
                <div class="rounded-lg border border-slate-200 bg-white p-6">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                        Misi Pembangunan Desa
                    </h3>
                    <ol
                        v-if="profil.misi && profil.misi.length > 0"
                        class="mt-4 space-y-3"
                    >
                        <li
                            v-for="(butir, idx) in profil.misi"
                            :key="idx"
                            class="flex items-start gap-3"
                        >
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-blue-50 text-xs font-semibold tabular-nums text-blue-700">
                                {{ idx + 1 }}
                            </span>
                            <span class="text-sm leading-relaxed text-slate-700">
                                {{ butir }}
                            </span>
                        </li>
                    </ol>
                    <ol v-else class="mt-4 space-y-3">
                        <li class="flex items-start gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-blue-50 text-xs font-semibold tabular-nums text-blue-700">1</span>
                            <span class="text-sm leading-relaxed text-slate-700">Meningkatkan tata kelola pemerintahan yang bersih, melayani, dan partisipatif.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-blue-50 text-xs font-semibold tabular-nums text-blue-700">2</span>
                            <span class="text-sm leading-relaxed text-slate-700">Mendorong percepatan pembangunan infrastruktur dan fasilitas umum desa yang merata.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-blue-50 text-xs font-semibold tabular-nums text-blue-700">3</span>
                            <span class="text-sm leading-relaxed text-slate-700">Memberdayakan potensi ekonomi kerakyatan melalui pertanian, perkebunan, dan UMKM.</span>
                        </li>
                    </ol>
                </div>
            </div>
        </div>

        <!-- Bar Kompak 5 Indikator Penilaian Desa (IDM & SDGs via Modal, Prodeskel, Indeks Desa, PODES BPS) -->
        <div
            data-testid="beranda-indikator-desa"
            class="rounded-lg border border-slate-200 bg-slate-50/70 p-4 sm:px-6 sm:py-5"
        >
            <div class="flex flex-col gap-3.5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h3 class="text-base font-semibold text-slate-900">
                        Indikator Kemandirian &amp; Penilaian Desa
                    </h3>
                    <p class="text-xs text-slate-500">
                        Rujukan resmi IDM, SDGs Desa, Indeks Desa, Prodeskel Kemendagri, dan PODES BPS
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-testid="btn-open-idm-modal"
                        class="inline-flex items-center gap-1.5 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-600"
                        @click="emit('open-idm')"
                    >
                        <span>IDM: {{ indikatorDesa.idm.status }} ({{ indikatorDesa.idm.skor }})</span>
                        <span class="text-[11px] font-medium text-emerald-700 underline decoration-emerald-400 underline-offset-2">(Lihat Rincian)</span>
                    </button>

                    <button
                        type="button"
                        data-testid="btn-open-sdgs-modal"
                        class="inline-flex items-center gap-1.5 rounded-md border border-teal-200 bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-800 transition-colors hover:bg-teal-100 focus:outline-none focus:ring-2 focus:ring-teal-600"
                        @click="emit('open-sdgs')"
                    >
                        <span>SDGs Desa:</span>
                        <span data-testid="beranda-sdgs-total-score" class="tabular-nums">{{ indikatorDesa.sdgs.skor_total }}</span>
                        <span class="text-[11px] font-medium text-teal-700 underline decoration-teal-400 underline-offset-2">(Lihat 18 Tujuan)</span>
                    </button>

                    <span class="inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-800">
                        Prodeskel: {{ indikatorDesa.podeskel.tingkat_perkembangan }}
                    </span>

                    <span class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-indigo-800">
                        Indeks Desa: {{ indikatorDesa.idm.indeks_desa_skor }}
                    </span>

                    <span class="inline-flex items-center rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">
                        PODES BPS: {{ indikatorDesa.podeskel.tipologi }}
                    </span>
                </div>
            </div>
        </div>
    </section>
</template>
