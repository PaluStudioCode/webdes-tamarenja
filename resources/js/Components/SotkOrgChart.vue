<script setup>
import { computed } from 'vue';
import { Plus } from 'lucide-vue-next';
import { buildSotkHierarchy } from '@/Utils/sotkHierarchy';
import SotkNodeCard from '@/Components/Sotk/SotkNodeCard.vue';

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

const staffTiers = computed(() => [
    {
        key: 'kaur',
        title: 'Kepala Urusan (Kaur)',
        emptyText: 'Belum ada Kepala Urusan (Kaur) aktif.',
        items: kaurList.value,
        preset: {
            kelompok_sotk: 'sekretariat',
            jabatan: 'Kepala Urusan ',
        },
    },
    {
        key: 'kasi',
        title: 'Kepala Seksi (Kasi)',
        emptyText: 'Belum ada Kepala Seksi (Kasi) aktif.',
        items: kasiList.value,
        preset: {
            kelompok_sotk: 'pelaksana_teknis',
            jabatan: 'Kepala Seksi ',
        },
    },
    {
        key: 'kadus',
        title: 'Kepala Dusun (Kadus)',
        emptyText: 'Belum ada Kepala Dusun (Kadus) aktif.',
        items: kadusList.value,
        preset: {
            kelompok_sotk: 'kewilayahan_dusun',
            jabatan: 'Kepala Dusun ',
        },
    },
]);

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

function branchLineClass(idx, length) {
    if (idx === 0) return 'left-1/2 -right-0.5';
    if (idx === length - 1) return '-left-0.5 right-1/2';
    return '-left-0.5 -right-0.5';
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
                <!-- BAGIAN 1: KEPALA DESA, BPD BESERTA TURUNANNYA, & SEKDES -->
                <div class="flex items-start justify-center">
                    <div v-if="showBpdWing" class="w-72 shrink-0"></div>

                    <!-- POROS TENGAH: EKSEKUTIF UTAMA -->
                    <div class="flex flex-col items-center">
                        <SotkNodeCard
                            v-if="kades"
                            :person="kades"
                            variant="kades"
                            :interactive="interactive"
                            @select="handleCardClick"
                        />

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

                        <div
                            v-if="(kades || interactive) && hasBelowKades"
                            class="h-8 w-0.5 bg-slate-400"
                        ></div>

                        <SotkNodeCard
                            v-if="sekdes"
                            :person="sekdes"
                            variant="sekdes"
                            :interactive="interactive"
                            @select="handleCardClick"
                        />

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
                        <div class="mt-32 h-0.5 w-16 shrink-0 bg-slate-400"></div>

                        <div class="flex w-56 flex-col items-center">
                            <SotkNodeCard
                                v-if="bpdLeader"
                                :person="bpdLeader"
                                variant="bpd-leader"
                                :interactive="interactive"
                                @select="handleCardClick"
                            />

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

                            <!-- TURUNAN BPD -->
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
                                                branchLineClass(
                                                    idx,
                                                    bpdAnggotaList.length,
                                                ),
                                            ]"
                                        ></div>
                                        <div
                                            v-if="bpdAnggotaList.length > 1"
                                            class="h-4 w-0.5 bg-slate-400"
                                        ></div>

                                        <SotkNodeCard
                                            :person="anggota"
                                            variant="bpd-member"
                                            :interactive="interactive"
                                            @select="handleCardClick"
                                        />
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

                <!-- BAGIAN 2, 3, 4: KAUR, KASI, KADUS -->
                <template v-for="tier in staffTiers" :key="tier.key">
                    <div
                        v-if="tier.items.length > 0 || interactive"
                        class="relative flex flex-col items-center"
                    >
                        <div class="h-8 w-0.5 bg-slate-400"></div>
                        <div
                            class="absolute left-4 top-1/2 flex -translate-y-1/2 items-center gap-2 whitespace-nowrap"
                        >
                            <span
                                class="text-[10px] font-bold uppercase tracking-wider text-slate-400"
                            >
                                {{ tier.title }}
                            </span>
                            <button
                                v-if="interactive"
                                type="button"
                                class="inline-flex items-center gap-0.5 rounded border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-semibold text-blue-700 hover:border-blue-400 hover:bg-blue-50"
                                @click="handleAddSlot(tier.preset)"
                            >
                                <Plus class="h-2.5 w-2.5" />
                                Tambah
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="tier.items.length > 0"
                        class="flex items-start justify-center"
                    >
                        <div
                            v-for="(person, idx) in tier.items"
                            :key="person.id"
                            class="relative flex flex-col items-center px-3 sm:px-4"
                        >
                            <div
                                v-if="tier.items.length > 1"
                                :class="[
                                    'absolute top-0 h-0.5 bg-slate-400',
                                    branchLineClass(idx, tier.items.length),
                                ]"
                            ></div>
                            <div class="h-6 w-0.5 bg-slate-400"></div>

                            <SotkNodeCard
                                :person="person"
                                variant="staff-row"
                                :interactive="interactive"
                                @select="handleCardClick"
                            />
                        </div>
                    </div>
                    <div
                        v-else-if="interactive"
                        class="rounded-md border border-dashed border-slate-300 bg-white/70 px-5 py-3 text-xs text-slate-500"
                    >
                        {{ tier.emptyText }}
                    </div>
                </template>

                <!-- BAGIAN 5: STAF LAINNYA JIKA ADA -->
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
                    <SotkNodeCard
                        v-for="staf in stafLainList"
                        :key="staf.id"
                        :person="staf"
                        variant="staf-compact"
                        :interactive="interactive"
                        @select="handleCardClick"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
