<script setup>
import SkeletonBlock from './SkeletonBlock.vue';

defineProps({
    preset: {
        type: String,
        default: 'dashboard',
    },
});
</script>

<template>
    <div
        role="status"
        aria-busy="true"
        aria-live="polite"
        data-testid="page-skeleton"
        :data-skeleton-preset="preset"
        class="space-y-6"
    >
        <span class="sr-only">Memuat konten halaman...</span>

        <!-- 1. Dashboard Eksekutif -->
        <template v-if="preset === 'dashboard'">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-48" />
                    <SkeletonBlock class="h-4 w-80 max-w-full" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="i in 4"
                    :key="`dash-stat-${i}`"
                    class="rounded-lg border border-slate-200 bg-white p-5"
                >
                    <div class="flex items-center justify-between">
                        <SkeletonBlock class="h-3.5 w-28" />
                        <SkeletonBlock class="h-5 w-5" rounded="md" />
                    </div>
                    <SkeletonBlock class="mt-3 h-7 w-24" />
                    <SkeletonBlock class="mt-2.5 h-3 w-36" />
                </div>
            </div>

            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
                <div class="rounded-lg border border-slate-200 bg-white p-5 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <SkeletonBlock class="h-5 w-56" />
                        <SkeletonBlock class="h-6 w-24" rounded="full" />
                    </div>
                    <SkeletonBlock class="h-72 w-full" rounded="lg" />
                </div>
                <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-5">
                    <SkeletonBlock class="h-5 w-44" />
                    <SkeletonBlock
                        v-for="i in 4"
                        :key="`dash-pdf-${i}`"
                        class="h-12 w-full"
                        rounded="lg"
                    />
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5">
                <SkeletonBlock class="mb-4 h-5 w-64" />
                <div class="space-y-3">
                    <SkeletonBlock
                        v-for="i in 4"
                        :key="`dash-row-${i}`"
                        class="h-11 w-full"
                    />
                </div>
            </div>
        </template>

        <!-- 2. Modul Tabel + 4 StatCard (Kependudukan, Pembangunan, Bansos) -->
        <template v-else-if="preset === 'table-stats'">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-64" />
                    <SkeletonBlock class="h-4 w-96 max-w-full" />
                </div>
                <div class="flex gap-2">
                    <SkeletonBlock class="h-10 w-32" />
                    <SkeletonBlock class="h-10 w-36" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div
                    v-for="i in 4"
                    :key="`ts-stat-${i}`"
                    class="rounded-lg border border-slate-200 bg-white p-5"
                >
                    <SkeletonBlock class="h-3.5 w-28" />
                    <SkeletonBlock class="mt-3 h-7 w-20" />
                    <SkeletonBlock class="mt-2 h-3 w-36" />
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <SkeletonBlock class="h-10 min-w-[220px] flex-1" />
                <SkeletonBlock class="h-10 w-40" />
                <SkeletonBlock class="h-10 w-40" />
            </div>

            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <div class="grid grid-cols-5 gap-4">
                        <SkeletonBlock v-for="c in 5" :key="`ts-h-${c}`" class="h-3.5 w-24" />
                    </div>
                </div>
                <div class="divide-y divide-slate-200 p-4 space-y-3">
                    <div
                        v-for="r in 6"
                        :key="`ts-r-${r}`"
                        class="grid grid-cols-5 gap-4 pt-3 first:pt-0"
                    >
                        <SkeletonBlock class="h-4 w-32" />
                        <SkeletonBlock class="h-4 w-40" />
                        <SkeletonBlock class="h-4 w-28" />
                        <SkeletonBlock class="h-5 w-20" rounded="full" />
                        <SkeletonBlock class="ml-auto h-7 w-24" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 3. Modul APBDes Multi-Tahun -->
        <template v-else-if="preset === 'apbdes'">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-72" />
                    <SkeletonBlock class="h-4 w-96 max-w-full" />
                </div>
                <div class="flex gap-2">
                    <SkeletonBlock class="h-10 w-36" />
                    <SkeletonBlock class="h-10 w-40" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div
                    v-for="i in 3"
                    :key="`apb-stat-${i}`"
                    class="rounded-lg border border-slate-200 bg-white p-5"
                >
                    <SkeletonBlock class="h-3.5 w-32" />
                    <SkeletonBlock class="mt-3 h-7 w-36" />
                    <SkeletonBlock class="mt-2 h-3 w-28" />
                </div>
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <SkeletonBlock class="h-9 w-64" />
                    <SkeletonBlock class="h-9 w-40" />
                </div>
                <div class="space-y-2.5">
                    <SkeletonBlock v-for="r in 8" :key="`apb-r-${r}`" class="h-10 w-full" />
                </div>
            </div>
        </template>

        <!-- 4. Modul Bertab + Tabel (Persuratan: Antrean, Surat Keluar, Surat Masuk) -->
        <template v-else-if="preset === 'table-tabs' || preset === 'settings-table'">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-60" />
                    <SkeletonBlock class="h-4 w-96 max-w-full" />
                </div>
                <SkeletonBlock class="h-10 w-36" />
            </div>

            <div class="flex gap-6 border-b border-slate-200 pb-3">
                <SkeletonBlock
                    v-for="t in preset === 'settings-table' ? 5 : 3"
                    :key="`tab-sk-${t}`"
                    class="h-5 w-28"
                />
            </div>

            <div class="flex flex-wrap gap-3">
                <SkeletonBlock class="h-10 min-w-[220px] flex-1" />
                <SkeletonBlock class="h-10 w-44" />
            </div>

            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
                <div class="border-b border-slate-200 bg-slate-50 px-4 py-3">
                    <div class="grid grid-cols-4 gap-4">
                        <SkeletonBlock v-for="c in 4" :key="`tt-h-${c}`" class="h-3.5 w-24" />
                    </div>
                </div>
                <div class="divide-y divide-slate-200 p-4 space-y-3">
                    <div
                        v-for="r in 6"
                        :key="`tt-r-${r}`"
                        class="grid grid-cols-4 gap-4 pt-3 first:pt-0"
                    >
                        <SkeletonBlock class="h-4 w-36" />
                        <SkeletonBlock class="h-4 w-44" />
                        <SkeletonBlock class="h-5 w-20" rounded="full" />
                        <SkeletonBlock class="ml-auto h-7 w-24" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 5. Modul Tabel Sederhana (Sosial Kegiatan) -->
        <template v-else-if="preset === 'table-simple'">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-60" />
                    <SkeletonBlock class="h-4 w-80 max-w-full" />
                </div>
                <SkeletonBlock class="h-10 w-36" />
            </div>

            <div class="flex flex-wrap gap-3">
                <SkeletonBlock class="h-10 min-w-[220px] flex-1" />
                <SkeletonBlock class="h-10 w-40" />
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-3">
                <SkeletonBlock v-for="r in 6" :key="`tsim-${r}`" class="h-12 w-full" />
            </div>
        </template>

        <!-- 6. Halaman Pengaturan Form Cards (Profil Desa, Akun) -->
        <template v-else-if="preset === 'form-cards'">
            <div class="space-y-2">
                <SkeletonBlock class="h-7 w-56" />
                <SkeletonBlock class="h-4 w-96 max-w-full" />
            </div>

            <div class="flex gap-6 border-b border-slate-200 pb-3">
                <SkeletonBlock v-for="t in 5" :key="`fc-tab-${t}`" class="h-5 w-24" />
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div
                    v-for="card in 2"
                    :key="`fc-card-${card}`"
                    class="rounded-lg border border-slate-200 bg-white p-6 space-y-4"
                >
                    <SkeletonBlock class="h-5 w-48" />
                    <div class="space-y-3">
                        <div v-for="f in 4" :key="`fc-f-${card}-${f}`" class="space-y-1.5">
                            <SkeletonBlock class="h-3.5 w-32" />
                            <SkeletonBlock class="h-10 w-full" />
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- 7. Halaman Bagan SOTK -->
        <template v-else-if="preset === 'sotk'">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-60" />
                    <SkeletonBlock class="h-4 w-96 max-w-full" />
                </div>
                <SkeletonBlock class="h-10 w-40" />
            </div>

            <div class="flex gap-6 border-b border-slate-200 pb-3">
                <SkeletonBlock v-for="t in 5" :key="`sotk-tab-${t}`" class="h-5 w-24" />
            </div>

            <div class="rounded-lg border border-slate-200 bg-white p-6 space-y-6">
                <div class="flex justify-center">
                    <SkeletonBlock class="h-24 w-64" rounded="lg" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <SkeletonBlock v-for="n in 8" :key="`sotk-n-${n}`" class="h-24 w-full" rounded="lg" />
                </div>
            </div>
        </template>

        <!-- 8. Portal Publik: Beranda -->
        <template v-else-if="preset === 'public-beranda'">
            <SkeletonBlock class="h-80 w-full" rounded="xl" />
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div
                    v-for="i in 3"
                    :key="`pub-b-${i}`"
                    class="rounded-xl border border-slate-200 bg-white p-5 space-y-3"
                >
                    <SkeletonBlock class="h-40 w-full" rounded="lg" />
                    <SkeletonBlock class="h-5 w-3/4" />
                    <SkeletonBlock class="h-4 w-full" />
                    <SkeletonBlock class="h-4 w-2/3" />
                </div>
            </div>
        </template>

        <!-- 9. Portal Publik: Grid Kartu (KegiatanIndex) -->
        <template v-else-if="preset === 'public-grid'">
            <div class="space-y-2">
                <SkeletonBlock class="h-8 w-64" />
                <SkeletonBlock class="h-4 w-96 max-w-full" />
            </div>

            <div class="flex flex-wrap gap-3">
                <SkeletonBlock class="h-10 min-w-[220px] flex-1" />
                <SkeletonBlock class="h-10 w-44" />
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <div
                    v-for="i in 6"
                    :key="`pg-card-${i}`"
                    class="overflow-hidden rounded-xl border border-slate-200 bg-white"
                >
                    <SkeletonBlock class="h-48 w-full" rounded="none" />
                    <div class="space-y-2.5 p-5">
                        <SkeletonBlock class="h-4 w-24" rounded="full" />
                        <SkeletonBlock class="h-5 w-4/5" />
                        <SkeletonBlock class="h-3.5 w-full" />
                        <SkeletonBlock class="h-3.5 w-2/3" />
                    </div>
                </div>
            </div>
        </template>

        <!-- 10. Portal Publik: Detail Artikel / Kegiatan -->
        <template v-else-if="preset === 'public-detail'">
            <SkeletonBlock class="h-4 w-44" />
            <div class="space-y-3">
                <SkeletonBlock class="h-5 w-28" rounded="full" />
                <SkeletonBlock class="h-9 w-3/4" />
                <SkeletonBlock class="h-4 w-64" />
            </div>
            <SkeletonBlock class="h-80 w-full" rounded="xl" />
            <div class="space-y-3">
                <SkeletonBlock class="h-4 w-full" />
                <SkeletonBlock class="h-4 w-full" />
                <SkeletonBlock class="h-4 w-5/6" />
                <SkeletonBlock class="h-4 w-3/4" />
            </div>
        </template>

        <!-- 11. Portal Publik: Daftar Dokumen (Unduhan PPID) -->
        <template v-else-if="preset === 'public-list'">
            <div class="space-y-2">
                <SkeletonBlock class="h-8 w-72" />
                <SkeletonBlock class="h-4 w-96 max-w-full" />
            </div>

            <div class="flex flex-wrap gap-3">
                <SkeletonBlock class="h-10 min-w-[220px] flex-1" />
                <SkeletonBlock class="h-10 w-44" />
                <SkeletonBlock class="h-10 w-32" />
            </div>

            <div class="space-y-3">
                <div
                    v-for="i in 5"
                    :key="`pl-row-${i}`"
                    class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="space-y-2 flex-1">
                        <SkeletonBlock class="h-5 w-2/3" />
                        <SkeletonBlock class="h-3.5 w-1/2" />
                    </div>
                    <SkeletonBlock class="h-9 w-28 shrink-0" />
                </div>
            </div>
        </template>

        <!-- 12. Portal Publik: Form Layanan Mandiri / Verifikasi Surat -->
        <template v-else-if="preset === 'public-form'">
            <div class="space-y-2">
                <SkeletonBlock class="h-8 w-64" />
                <SkeletonBlock class="h-4 w-96 max-w-full" />
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-6 space-y-5">
                <SkeletonBlock class="h-6 w-56" />
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div v-for="f in 4" :key="`pf-f-${f}`" class="space-y-1.5">
                        <SkeletonBlock class="h-3.5 w-28" />
                        <SkeletonBlock class="h-11 w-full" />
                    </div>
                </div>
                <div class="flex justify-end">
                    <SkeletonBlock class="h-11 w-44" />
                </div>
            </div>
        </template>

        <!-- 13. Auth / Login -->
        <template v-else>
            <div class="space-y-5">
                <div class="space-y-2">
                    <SkeletonBlock class="h-7 w-48" />
                    <SkeletonBlock class="h-4 w-64" />
                </div>
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <SkeletonBlock class="h-3.5 w-24" />
                        <SkeletonBlock class="h-11 w-full" />
                    </div>
                    <div class="space-y-1.5">
                        <SkeletonBlock class="h-3.5 w-28" />
                        <SkeletonBlock class="h-11 w-full" />
                    </div>
                    <SkeletonBlock class="h-11 w-full" />
                </div>
            </div>
        </template>
    </div>
</template>
