<script setup>
import { computed } from 'vue';
import { Pencil, Plus, User } from 'lucide-vue-next';
import { buildSotkHierarchy } from '@/Utils/sotkHierarchy';

const props = defineProps({
    pemerintah: {
        type: Array,
        default: () => [],
    },
    bpd: {
        type: Array,
        default: () => [],
    },
    interactive: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['edit', 'add']);

const hierarchy = computed(() =>
    buildSotkHierarchy(props.pemerintah, props.bpd),
);

const kades = computed(() => hierarchy.value.kades);
const bpdLeader = computed(() => hierarchy.value.bpdLeader);
const bpdAnggotaList = computed(() => hierarchy.value.bpdAnggotaList);
const sekdes = computed(() => hierarchy.value.sekdes);
const kaurList = computed(() => hierarchy.value.kaurList);
const kasiList = computed(() => hierarchy.value.kasiList);
const kadusList = computed(() => hierarchy.value.kadusList);
const stafLainList = computed(() => hierarchy.value.stafLainList);

const hasAnyData = computed(() => hierarchy.value.hasAny);

const hasBelowKades = computed(
    () =>
        props.interactive ||
        Boolean(
            sekdes.value ||
                kaurList.value.length ||
                kasiList.value.length ||
                kadusList.value.length ||
                stafLainList.value.length,
        ),
);

const showBpdWing = computed(
    () => props.interactive || Boolean(bpdLeader.value),
);

function handleCardClick(person) {
    if (!props.interactive || !person) {
        return;
    }
    emit('edit', person);
}

function handleAddSlot(preset) {
    if (!props.interactive) {
        return;
    }
    emit('add', preset);
}
</script>

<template>
    <div
        v-if="!interactive && !hasAnyData"
        class="rounded-lg border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-500"
    >
        Belum ada data struktur organisasi pemerintahan desa yang
        dipublikasikan.
    </div>

    <div v-else class="space-y-3">
        <!-- Petunjuk Geser Horizontal di Mobile -->
        <div
            class="flex items-center justify-end gap-1.5 text-xs text-slate-500 sm:hidden"
        >
            <span>&larr; Geser untuk melihat bagan lengkap &rarr;</span>
        </div>

        <!-- Papan Kanvas SOTK -->
        <div
            data-testid="sotk-org-chart"
            class="relative overflow-x-auto rounded-lg border border-slate-200 bg-slate-100/60 p-6 sm:p-8"
        >
            <div class="mx-auto flex min-w-[960px] flex-col items-center">
                <!-- ================= BAGIAN 1: KEPALA DESA, BPD BESERTA TURUNANNYA, & SEKDES ================= -->
                <div class="flex items-start justify-center">
                    <!-- PENYEIMBANG KIRI: Ukuran simetris dengan Sayap Kanan (Garis + BPD) agar Kades & Sekdes tepat di sumbu tengah -->
                    <div v-if="showBpdWing" class="w-72 shrink-0"></div>

                    <!-- POROS TENGAH: EKSEKUTIF UTAMA (KEPALA DESA & SEKRETARIS DESA) -->
                    <div class="flex flex-col items-center">
                        <!-- KARTU KEPALA DESA (APEX) -->
                        <article
                            v-if="kades"
                            :data-testid="
                                interactive
                                    ? `sotk-chart-card-${kades.id}`
                                    : 'beranda-sotk-card'
                            "
                            :class="[
                                'group relative w-60 overflow-hidden rounded-lg border-2 border-blue-700 bg-white shadow-sm transition-all hover:shadow-md',
                                interactive
                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                    : '',
                            ]"
                            @click="handleCardClick(kades)"
                        >
                            <div
                                class="bg-blue-700 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white"
                            >
                                Kepala Desa
                            </div>
                            <span
                                v-if="interactive"
                                class="absolute left-2 top-9 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                            >
                                #{{ kades.urutan }}
                            </span>
                            <span
                                v-if="interactive"
                                class="absolute right-2 top-9 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                            >
                                <Pencil class="h-2.5 w-2.5" />
                                Edit
                            </span>
                            <div
                                class="relative flex h-48 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-3 pt-3"
                            >
                                <img
                                    v-if="kades.foto_url"
                                    :src="kades.foto_url"
                                    :alt="kades.nama_lengkap"
                                    class="h-full w-auto object-contain object-bottom drop-shadow-md transition-transform duration-300 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                >
                                    <div
                                        class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                    >
                                        <User class="h-8 w-8" />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="border-t border-slate-100 bg-white p-3.5 text-center"
                            >
                                <p
                                    class="text-sm font-bold leading-tight text-slate-900"
                                >
                                    {{ kades.nama_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 text-xs font-semibold text-blue-700"
                                >
                                    {{ kades.jabatan }}
                                </p>
                                <p
                                    v-if="kades.nip_niap"
                                    class="mt-0.5 font-mono text-[10px] text-slate-400"
                                >
                                    NIP: {{ kades.nip_niap }}
                                </p>
                            </div>
                        </article>

                        <!-- SLOT KOSONG KEPALA DESA (ADMIN INTERAKTIF) -->
                        <button
                            v-else-if="interactive"
                            type="button"
                            data-testid="sotk-add-slot-kades"
                            class="flex h-52 w-60 flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-blue-300 bg-white/80 p-4 text-center text-blue-700 transition-colors hover:border-blue-500 hover:bg-blue-50/60"
                            @click="
                                handleAddSlot({
                                    kelompok_sotk: 'pimpinan',
                                    jabatan: 'Kepala Desa',
                                    urutan: 1,
                                })
                            "
                        >
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-50"
                            >
                                <Plus class="h-5 w-5" />
                            </div>
                            <div>
                                <p class="text-xs font-bold uppercase">
                                    Kepala Desa
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    Klik untuk mengisi slot puncak
                                </p>
                            </div>
                        </button>

                        <!-- GARIS KOMANDO VERTIKAL KADES -> SEKDES -->
                        <div
                            v-if="(kades || interactive) && hasBelowKades"
                            class="h-8 w-0.5 bg-slate-400"
                        ></div>

                        <!-- KARTU SEKRETARIS DESA -->
                        <article
                            v-if="sekdes"
                            :data-testid="
                                interactive
                                    ? `sotk-chart-card-${sekdes.id}`
                                    : 'beranda-sotk-card'
                            "
                            :class="[
                                'group relative w-56 overflow-hidden rounded-lg border border-slate-300 bg-white shadow-sm transition-all hover:border-blue-400 hover:shadow-md',
                                interactive
                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                    : '',
                            ]"
                            @click="handleCardClick(sekdes)"
                        >
                            <div
                                class="bg-slate-100 py-1 text-center text-xs font-bold uppercase tracking-wider text-slate-700"
                            >
                                Sekretaris Desa
                            </div>
                            <span
                                v-if="interactive"
                                class="absolute left-2 top-8 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                            >
                                #{{ sekdes.urutan }}
                            </span>
                            <span
                                v-if="interactive"
                                class="absolute right-2 top-8 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                            >
                                <Pencil class="h-2.5 w-2.5" />
                                Edit
                            </span>
                            <div
                                class="relative flex h-40 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-2 pt-2"
                            >
                                <img
                                    v-if="sekdes.foto_url"
                                    :src="sekdes.foto_url"
                                    :alt="sekdes.nama_lengkap"
                                    class="h-full w-auto object-contain object-bottom drop-shadow-sm transition-transform duration-300 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                >
                                    <div
                                        class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                    >
                                        <User class="h-6 w-6" />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="border-t border-slate-100 bg-white p-2.5 text-center"
                            >
                                <p
                                    class="truncate text-xs font-bold text-slate-900 sm:text-sm"
                                    :title="sekdes.nama_lengkap"
                                >
                                    {{ sekdes.nama_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 text-[11px] font-semibold text-blue-700"
                                >
                                    {{ sekdes.jabatan }}
                                </p>
                                <p
                                    v-if="sekdes.nip_niap"
                                    class="mt-0.5 font-mono text-[10px] text-slate-400"
                                >
                                    NIP: {{ sekdes.nip_niap }}
                                </p>
                            </div>
                        </article>

                        <!-- SLOT KOSONG SEKRETARIS DESA (ADMIN INTERAKTIF) -->
                        <button
                            v-else-if="interactive"
                            type="button"
                            data-testid="sotk-add-slot-sekdes"
                            class="flex h-40 w-56 flex-col items-center justify-center gap-1.5 rounded-lg border-2 border-dashed border-slate-300 bg-white/80 p-3 text-center text-slate-600 transition-colors hover:border-blue-400 hover:bg-blue-50/50 hover:text-blue-700"
                            @click="
                                handleAddSlot({
                                    kelompok_sotk: 'sekretariat',
                                    jabatan: 'Sekretaris Desa',
                                    urutan: 2,
                                })
                            "
                        >
                            <Plus class="h-4 w-4" />
                            <p class="text-xs font-semibold">
                                Tambah Sekretaris Desa
                            </p>
                        </button>
                    </div>

                    <!-- SAYAP KANAN: GARIS KOORDINASI KADES - BPD & KELEMBAGAAN BPD -->
                    <div
                        v-if="showBpdWing"
                        class="flex w-72 shrink-0 items-start"
                    >
                        <!-- GARIS PENGHUBUNG SOLID TEGAS LANGSUNG MENEMPEL DI ANTARA KADES & KETUA BPD -->
                        <div class="mt-32 h-0.5 w-16 shrink-0 bg-slate-400"></div>

                        <!-- STRUKTUR BPD (KETUA & TURUNAN BPD) -->
                        <div class="flex w-56 flex-col items-center">
                            <!-- KARTU KETUA BPD -->
                            <article
                                v-if="bpdLeader"
                                :data-testid="
                                    interactive
                                        ? `sotk-chart-card-${bpdLeader.id}`
                                        : 'beranda-sotk-card'
                                "
                                :class="[
                                    'group relative w-56 overflow-hidden rounded-lg border-2 border-slate-700 bg-white shadow-sm transition-all hover:shadow-md',
                                    interactive
                                        ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                        : '',
                                ]"
                                @click="handleCardClick(bpdLeader)"
                            >
                                <div
                                    class="bg-slate-800 py-1.5 text-center text-xs font-bold uppercase tracking-wider text-white"
                                >
                                    Badan Permusyawaratan Desa
                                </div>
                                <span
                                    v-if="interactive"
                                    class="absolute left-2 top-9 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                                >
                                    #{{ bpdLeader.urutan }}
                                </span>
                                <span
                                    v-if="interactive"
                                    class="absolute right-2 top-9 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                                >
                                    <Pencil class="h-2.5 w-2.5" />
                                    Edit
                                </span>
                                <div
                                    class="relative flex h-48 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-3 pt-3"
                                >
                                    <img
                                        v-if="bpdLeader.foto_url"
                                        :src="bpdLeader.foto_url"
                                        :alt="bpdLeader.nama_lengkap"
                                        class="h-full w-auto object-contain object-bottom drop-shadow-md transition-transform duration-300 group-hover:scale-105"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-slate-300"
                                    >
                                        <div
                                            class="flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                        >
                                            <User class="h-8 w-8" />
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="border-t border-slate-100 bg-white p-3.5 text-center"
                                >
                                    <p
                                        class="text-sm font-bold leading-tight text-slate-900"
                                    >
                                        {{ bpdLeader.nama_lengkap }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-xs font-semibold text-slate-700"
                                    >
                                        {{ bpdLeader.jabatan }}
                                    </p>
                                    <p
                                        v-if="bpdLeader.nip_niap"
                                        class="mt-0.5 font-mono text-[10px] text-slate-400"
                                    >
                                        NIP: {{ bpdLeader.nip_niap }}
                                    </p>
                                </div>
                            </article>

                            <!-- SLOT KOSONG KETUA BPD (ADMIN INTERAKTIF) -->
                            <button
                                v-else-if="interactive"
                                type="button"
                                data-testid="sotk-add-slot-bpd"
                                class="flex h-52 w-56 flex-col items-center justify-center gap-2 rounded-lg border-2 border-dashed border-slate-300 bg-white/80 p-4 text-center text-slate-600 transition-colors hover:border-slate-500 hover:bg-slate-50"
                                @click="
                                    handleAddSlot({
                                        kelompok_sotk: 'bpd',
                                        jabatan: 'Ketua BPD',
                                    })
                                "
                            >
                                <div
                                    class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100"
                                >
                                    <Plus class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-xs font-bold uppercase">
                                        Ketua BPD
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        Klik untuk mengisi pimpinan BPD
                                    </p>
                                </div>
                            </button>

                            <!-- TURUNAN BPD (SEKRETARIS & ANGGOTA BPD) -->
                            <div
                                v-if="bpdAnggotaList.length > 0"
                                class="flex flex-col items-center"
                            >
                                <div class="h-6 w-0.5 bg-slate-400"></div>

                                <div class="flex items-start justify-center">
                                    <div
                                        v-for="(anggota, idx) in bpdAnggotaList"
                                        :key="anggota.id"
                                        class="relative flex flex-col items-center px-2"
                                    >
                                        <div
                                            v-if="bpdAnggotaList.length > 1"
                                            :class="[
                                                'absolute top-0 h-0.5 bg-slate-400',
                                                idx === 0
                                                    ? 'left-1/2 -right-0.5'
                                                    : '',
                                                idx ===
                                                bpdAnggotaList.length - 1
                                                    ? '-left-0.5 right-1/2'
                                                    : '',
                                                idx > 0 &&
                                                idx < bpdAnggotaList.length - 1
                                                    ? '-left-0.5 -right-0.5'
                                                    : '',
                                            ]"
                                        ></div>
                                        <div
                                            v-if="bpdAnggotaList.length > 1"
                                            class="h-4 w-0.5 bg-slate-400"
                                        ></div>

                                        <article
                                            :data-testid="
                                                interactive
                                                    ? `sotk-chart-card-${anggota.id}`
                                                    : 'beranda-sotk-card'
                                            "
                                            :class="[
                                                'group relative w-48 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition-all hover:border-blue-300 hover:shadow-md sm:w-52',
                                                interactive
                                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                                    : '',
                                            ]"
                                            @click="handleCardClick(anggota)"
                                        >
                                            <span
                                                v-if="interactive"
                                                class="absolute left-2 top-2 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                                            >
                                                #{{ anggota.urutan }}
                                            </span>
                                            <span
                                                v-if="interactive"
                                                class="absolute right-2 top-2 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                                            >
                                                <Pencil class="h-2.5 w-2.5" />
                                                Edit
                                            </span>
                                            <div
                                                class="relative flex h-36 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-2 pt-2"
                                            >
                                                <img
                                                    v-if="anggota.foto_url"
                                                    :src="anggota.foto_url"
                                                    :alt="anggota.nama_lengkap"
                                                    class="h-full w-auto object-contain object-bottom drop-shadow-sm transition-transform duration-200 group-hover:scale-105"
                                                />
                                                <div
                                                    v-else
                                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                                >
                                                    <div
                                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                                    >
                                                        <User class="h-5 w-5" />
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                class="border-t border-slate-100 p-2.5 text-center"
                                            >
                                                <p
                                                    class="truncate text-xs font-bold text-slate-900"
                                                    :title="
                                                        anggota.nama_lengkap
                                                    "
                                                >
                                                    {{ anggota.nama_lengkap }}
                                                </p>
                                                <p
                                                    class="mt-0.5 truncate text-[11px] font-medium text-slate-600"
                                                    :title="anggota.jabatan"
                                                >
                                                    {{ anggota.jabatan }}
                                                </p>
                                            </div>
                                        </article>
                                    </div>
                                </div>
                            </div>

                            <button
                                v-if="interactive && bpdLeader"
                                type="button"
                                class="mt-2 inline-flex items-center gap-1 rounded-md border border-dashed border-slate-300 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 transition-colors hover:border-blue-400 hover:text-blue-700"
                                @click="
                                    handleAddSlot({
                                        kelompok_sotk: 'bpd',
                                        jabatan: 'Anggota BPD',
                                    })
                                "
                            >
                                <Plus class="h-3 w-3" />
                                <span>Tambah Anggota BPD</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- GARIS KOMANDO VERTIKAL PENGHUBUNG SEKDES -> BATANG DISTRIBUTOR KAUR -->
                <div
                    v-if="kaurList.length > 0 || interactive"
                    class="relative flex flex-col items-center"
                >
                    <div class="h-8 w-0.5 bg-slate-400"></div>
                    <div
                        class="absolute left-4 top-1/2 flex -translate-y-1/2 items-center gap-2 whitespace-nowrap"
                    >
                        <span
                            class="text-[10px] font-bold uppercase tracking-wider text-slate-400"
                        >
                            Kepala Urusan (Kaur)
                        </span>
                        <button
                            v-if="interactive"
                            type="button"
                            class="inline-flex items-center gap-0.5 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:border-blue-400 hover:bg-blue-50"
                            @click="
                                handleAddSlot({
                                    kelompok_sotk: 'sekretariat',
                                    jabatan: 'Kepala Urusan ',
                                })
                            "
                        >
                            <Plus class="h-2.5 w-2.5" />
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- ================= BAGIAN 2: UNSUR STAF PEMBANTU (KAUR) ================= -->
                <div
                    v-if="kaurList.length > 0"
                    class="flex items-start justify-center"
                >
                    <div
                        v-for="(kaur, idx) in kaurList"
                        :key="kaur.id"
                        class="relative flex flex-col items-center px-3 sm:px-4"
                    >
                        <div
                            v-if="kaurList.length > 1"
                            :class="[
                                'absolute top-0 h-0.5 bg-slate-400',
                                idx === 0 ? 'left-1/2 -right-0.5' : '',
                                idx === kaurList.length - 1
                                    ? '-left-0.5 right-1/2'
                                    : '',
                                idx > 0 && idx < kaurList.length - 1
                                    ? '-left-0.5 -right-0.5'
                                    : '',
                            ]"
                        ></div>
                        <div class="h-6 w-0.5 bg-slate-400"></div>

                        <article
                            :data-testid="
                                interactive
                                    ? `sotk-chart-card-${kaur.id}`
                                    : 'beranda-sotk-card'
                            "
                            :class="[
                                'group relative flex h-[216px] w-48 flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition-all hover:border-blue-300 hover:shadow-md sm:w-52',
                                interactive
                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                    : '',
                            ]"
                            @click="handleCardClick(kaur)"
                        >
                            <span
                                v-if="interactive"
                                class="absolute left-2 top-2 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                            >
                                #{{ kaur.urutan }}
                            </span>
                            <span
                                v-if="interactive"
                                class="absolute right-2 top-2 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                            >
                                <Pencil class="h-2.5 w-2.5" />
                                Edit
                            </span>
                            <div
                                class="relative flex h-36 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-2 pt-2"
                            >
                                <img
                                    v-if="kaur.foto_url"
                                    :src="kaur.foto_url"
                                    :alt="kaur.nama_lengkap"
                                    class="h-full w-auto object-contain object-bottom drop-shadow-sm transition-transform duration-200 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                >
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                    >
                                        <User class="h-5 w-5" />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="border-t border-slate-100 p-2.5 text-center"
                            >
                                <p
                                    class="truncate text-xs font-bold text-slate-900"
                                    :title="kaur.nama_lengkap"
                                >
                                    {{ kaur.nama_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-[11px] font-medium text-slate-600"
                                    :title="kaur.jabatan"
                                >
                                    {{ kaur.jabatan }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
                <div
                    v-else-if="interactive"
                    class="rounded-md border border-dashed border-slate-300 bg-white/70 px-5 py-3 text-xs text-slate-500"
                >
                    Belum ada Kepala Urusan (Kaur) aktif.
                </div>

                <!-- GARIS KOMANDO VERTIKAL PENGHUBUNG KAUR -> BATANG DISTRIBUTOR KASI -->
                <div
                    v-if="kasiList.length > 0 || interactive"
                    class="relative flex flex-col items-center"
                >
                    <div class="h-8 w-0.5 bg-slate-400"></div>
                    <div
                        class="absolute left-4 top-1/2 flex -translate-y-1/2 items-center gap-2 whitespace-nowrap"
                    >
                        <span
                            class="text-[10px] font-bold uppercase tracking-wider text-slate-400"
                        >
                            Kepala Seksi (Kasi)
                        </span>
                        <button
                            v-if="interactive"
                            type="button"
                            class="inline-flex items-center gap-0.5 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:border-blue-400 hover:bg-blue-50"
                            @click="
                                handleAddSlot({
                                    kelompok_sotk: 'pelaksana_teknis',
                                    jabatan: 'Kepala Seksi ',
                                })
                            "
                        >
                            <Plus class="h-2.5 w-2.5" />
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- ================= BAGIAN 3: UNSUR PELAKSANA TEKNIS (KASI) ================= -->
                <div
                    v-if="kasiList.length > 0"
                    class="flex items-start justify-center"
                >
                    <div
                        v-for="(kasi, idx) in kasiList"
                        :key="kasi.id"
                        class="relative flex flex-col items-center px-3 sm:px-4"
                    >
                        <div
                            v-if="kasiList.length > 1"
                            :class="[
                                'absolute top-0 h-0.5 bg-slate-400',
                                idx === 0 ? 'left-1/2 -right-0.5' : '',
                                idx === kasiList.length - 1
                                    ? '-left-0.5 right-1/2'
                                    : '',
                                idx > 0 && idx < kasiList.length - 1
                                    ? '-left-0.5 -right-0.5'
                                    : '',
                            ]"
                        ></div>
                        <div class="h-6 w-0.5 bg-slate-400"></div>

                        <article
                            :data-testid="
                                interactive
                                    ? `sotk-chart-card-${kasi.id}`
                                    : 'beranda-sotk-card'
                            "
                            :class="[
                                'group relative flex h-[216px] w-48 flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition-all hover:border-blue-300 hover:shadow-md sm:w-52',
                                interactive
                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                    : '',
                            ]"
                            @click="handleCardClick(kasi)"
                        >
                            <span
                                v-if="interactive"
                                class="absolute left-2 top-2 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                            >
                                #{{ kasi.urutan }}
                            </span>
                            <span
                                v-if="interactive"
                                class="absolute right-2 top-2 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                            >
                                <Pencil class="h-2.5 w-2.5" />
                                Edit
                            </span>
                            <div
                                class="relative flex h-36 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-2 pt-2"
                            >
                                <img
                                    v-if="kasi.foto_url"
                                    :src="kasi.foto_url"
                                    :alt="kasi.nama_lengkap"
                                    class="h-full w-auto object-contain object-bottom drop-shadow-sm transition-transform duration-200 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                >
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                    >
                                        <User class="h-5 w-5" />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="border-t border-slate-100 p-2.5 text-center"
                            >
                                <p
                                    class="truncate text-xs font-bold text-slate-900"
                                    :title="kasi.nama_lengkap"
                                >
                                    {{ kasi.nama_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-[11px] font-medium text-slate-600"
                                    :title="kasi.jabatan"
                                >
                                    {{ kasi.jabatan }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
                <div
                    v-else-if="interactive"
                    class="rounded-md border border-dashed border-slate-300 bg-white/70 px-5 py-3 text-xs text-slate-500"
                >
                    Belum ada Kepala Seksi (Kasi) aktif.
                </div>

                <!-- GARIS KOMANDO VERTIKAL PENGHUBUNG KASI -> BATANG DISTRIBUTOR KADUS -->
                <div
                    v-if="kadusList.length > 0 || interactive"
                    class="relative flex flex-col items-center"
                >
                    <div class="h-8 w-0.5 bg-slate-400"></div>
                    <div
                        class="absolute left-4 top-1/2 flex -translate-y-1/2 items-center gap-2 whitespace-nowrap"
                    >
                        <span
                            class="text-[10px] font-bold uppercase tracking-wider text-slate-400"
                        >
                            Kepala Dusun (Kadus)
                        </span>
                        <button
                            v-if="interactive"
                            type="button"
                            class="inline-flex items-center gap-0.5 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:border-blue-400 hover:bg-blue-50"
                            @click="
                                handleAddSlot({
                                    kelompok_sotk: 'kewilayahan_dusun',
                                    jabatan: 'Kepala Dusun ',
                                })
                            "
                        >
                            <Plus class="h-2.5 w-2.5" />
                            Tambah
                        </button>
                    </div>
                </div>

                <!-- ================= BAGIAN 4: UNSUR PELAKSANA KEWILAYAHAN (KADUS) ================= -->
                <div
                    v-if="kadusList.length > 0"
                    class="flex items-start justify-center"
                >
                    <div
                        v-for="(kadus, idx) in kadusList"
                        :key="kadus.id"
                        class="relative flex flex-col items-center px-3 sm:px-4"
                    >
                        <div
                            v-if="kadusList.length > 1"
                            :class="[
                                'absolute top-0 h-0.5 bg-slate-400',
                                idx === 0 ? 'left-1/2 -right-0.5' : '',
                                idx === kadusList.length - 1
                                    ? '-left-0.5 right-1/2'
                                    : '',
                                idx > 0 && idx < kadusList.length - 1
                                    ? '-left-0.5 -right-0.5'
                                    : '',
                            ]"
                        ></div>
                        <div class="h-6 w-0.5 bg-slate-400"></div>

                        <article
                            :data-testid="
                                interactive
                                    ? `sotk-chart-card-${kadus.id}`
                                    : 'beranda-sotk-card'
                            "
                            :class="[
                                'group relative flex h-[216px] w-48 flex-col justify-between overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm transition-all hover:border-blue-300 hover:shadow-md sm:w-52',
                                interactive
                                    ? 'cursor-pointer hover:ring-2 hover:ring-blue-400 hover:ring-offset-1'
                                    : '',
                            ]"
                            @click="handleCardClick(kadus)"
                        >
                            <span
                                v-if="interactive"
                                class="absolute left-2 top-2 z-10 rounded bg-white/90 px-1.5 py-0.5 text-[10px] font-semibold tabular-nums text-slate-600 ring-1 ring-slate-200"
                            >
                                #{{ kadus.urutan }}
                            </span>
                            <span
                                v-if="interactive"
                                class="absolute right-2 top-2 z-10 inline-flex items-center gap-1 rounded bg-white/95 px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 opacity-0 shadow-xs ring-1 ring-slate-200 transition-opacity group-hover:opacity-100"
                            >
                                <Pencil class="h-2.5 w-2.5" />
                                Edit
                            </span>
                            <div
                                class="relative flex h-36 w-full items-end justify-center overflow-hidden bg-gradient-to-t from-slate-100 via-slate-50 to-white px-2 pt-2"
                            >
                                <img
                                    v-if="kadus.foto_url"
                                    :src="kadus.foto_url"
                                    :alt="kadus.nama_lengkap"
                                    class="h-full w-auto object-contain object-bottom drop-shadow-sm transition-transform duration-200 group-hover:scale-105"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-slate-300"
                                >
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400"
                                    >
                                        <User class="h-5 w-5" />
                                    </div>
                                </div>
                            </div>
                            <div
                                class="border-t border-slate-100 p-2.5 text-center"
                            >
                                <p
                                    class="truncate text-xs font-bold text-slate-900"
                                    :title="kadus.nama_lengkap"
                                >
                                    {{ kadus.nama_lengkap }}
                                </p>
                                <p
                                    class="mt-0.5 truncate text-[11px] font-medium text-slate-600"
                                    :title="kadus.jabatan"
                                >
                                    {{ kadus.jabatan }}
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
                <div
                    v-else-if="interactive"
                    class="rounded-md border border-dashed border-slate-300 bg-white/70 px-5 py-3 text-xs text-slate-500"
                >
                    Belum ada Kepala Dusun (Kadus) aktif.
                </div>

                <!-- ================= BAGIAN 5: STAF LAINNYA JIKA ADA ================= -->
                <div
                    v-if="stafLainList.length > 0"
                    class="relative flex flex-col items-center"
                >
                    <div class="h-8 w-0.5 bg-slate-400"></div>
                    <span
                        class="absolute left-4 top-1/2 -translate-y-1/2 whitespace-nowrap text-[10px] font-bold uppercase tracking-wider text-slate-400"
                    >
                        Staf Pendukung Administrasi
                    </span>
                </div>
                <div
                    v-if="stafLainList.length > 0"
                    class="flex flex-wrap items-center justify-center gap-4 pt-2"
                >
                    <article
                        v-for="staf in stafLainList"
                        :key="staf.id"
                        :data-testid="
                            interactive
                                ? `sotk-chart-card-${staf.id}`
                                : 'beranda-sotk-card'
                        "
                        :class="[
                            'group relative w-48 overflow-hidden rounded-lg border border-slate-200 bg-white p-3 text-center shadow-sm',
                            interactive
                                ? 'cursor-pointer border-amber-300 hover:ring-2 hover:ring-amber-400'
                                : '',
                        ]"
                        @click="handleCardClick(staf)"
                    >
                        <p class="truncate text-xs font-bold text-slate-900">
                            {{ staf.nama_lengkap }}
                        </p>
                        <p class="truncate text-[11px] text-slate-500">
                            {{ staf.jabatan }}
                        </p>
                    </article>
                </div>
            </div>
        </div>
    </div>
</template>
