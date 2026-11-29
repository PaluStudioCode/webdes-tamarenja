<script setup>
import { computed, onUnmounted, ref, watch } from 'vue';
import axios from 'axios';
import { Eye, Loader2, Search } from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatNumber } from '@/Utils/formatters';
import {
    DTSEN_OPTIONS,
    HUBUNGAN_OPTIONS,
    formatDtsenTableLabel,
    formatHubungan,
} from './kependudukanConstants';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    daftarDusun: {
        type: Array,
        default: () => [],
    },
    kartuKeluargaData: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close', 'select-kk']);

const individuSearchQuery = ref('');
const individuFilterDusun = ref('');
const individuFilterStatus = ref('');
const individuFilterJk = ref('');
const individuFilterDtsen = ref('');
const individuFilterHubungan = ref('');
const individuSearchResults = ref([]);
const remoteTotalCount = ref(null);
const isSearchingIndividu = ref(false);
let individuSearchTimer = null;
let activeRequestSeq = 0;
let activeAbortController = null;

const hasActiveIndividuFilter = computed(() =>
    Boolean(
        individuFilterDusun.value ||
            individuFilterStatus.value ||
            individuFilterJk.value ||
            individuFilterDtsen.value ||
            individuFilterHubungan.value,
    ),
);

const canRunIndividuSearch = computed(
    () =>
        individuSearchQuery.value.trim().length >= 2 ||
        hasActiveIndividuFilter.value,
);

function clearTimer() {
    if (individuSearchTimer) {
        clearTimeout(individuSearchTimer);
        individuSearchTimer = null;
    }
}

function cancelPendingSearch() {
    clearTimer();
    activeRequestSeq += 1;
    if (activeAbortController) {
        activeAbortController.abort();
        activeAbortController = null;
    }
}

function resetIndividuSearchFilters() {
    cancelPendingSearch();
    individuSearchQuery.value = '';
    individuFilterDusun.value = '';
    individuFilterStatus.value = '';
    individuFilterJk.value = '';
    individuFilterDtsen.value = '';
    individuFilterHubungan.value = '';
    individuSearchResults.value = [];
    remoteTotalCount.value = null;
    isSearchingIndividu.value = false;
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            resetIndividuSearchFilters();
        } else {
            cancelPendingSearch();
        }
    },
);

onUnmounted(() => {
    cancelPendingSearch();
});

function collectLocalMatchingMembers(rawQuery = individuSearchQuery.value) {
    const qLower = String(rawQuery || '')
        .trim()
        .toLowerCase();
    const filterDusun = individuFilterDusun.value;
    const filterStatus = individuFilterStatus.value;
    const filterJk = individuFilterJk.value;
    const filterDtsen = individuFilterDtsen.value;
    const filterHubungan = individuFilterHubungan.value;

    if (qLower.length < 2 && !hasActiveIndividuFilter.value) {
        return [];
    }

    const kkRows = Array.isArray(props.kartuKeluargaData)
        ? props.kartuKeluargaData
        : [];
    const matched = [];
    for (const kk of kkRows) {
        for (const m of kk.anggota || []) {
            const memberDusun = m.dusun || kk.dusun || '';
            const memberStatus = m.status_kependudukan || 'aktif';
            const memberJk = m.jenis_kelamin || '';
            const memberDtsen =
                m.status_kesejahteraan ||
                kk.status_kesejahteraan ||
                'non_prioritas';
            const memberHubungan = m.hubungan_keluarga || '';

            if (filterDusun && memberDusun !== filterDusun) continue;
            if (filterStatus && memberStatus !== filterStatus) continue;
            if (filterJk && memberJk !== filterJk) continue;
            if (filterDtsen && memberDtsen !== filterDtsen) continue;
            if (filterHubungan && memberHubungan !== filterHubungan) continue;

            if (qLower !== '') {
                const matchName = (m.nama_lengkap || '')
                    .toLowerCase()
                    .includes(qLower);
                const matchNik = String(m.nik || '')
                    .toLowerCase()
                    .includes(qLower);
                const matchKk = String(kk.nomor_kk || '')
                    .toLowerCase()
                    .includes(qLower);
                if (!matchName && !matchNik && !matchKk) continue;
            }

            matched.push({
                ...m,
                nomor_kk: m.nomor_kk || kk.nomor_kk,
                dusun: memberDusun,
                rt: m.rt || kk.rt,
                rw: m.rw || kk.rw,
                alamat: m.alamat || kk.alamat,
                status_kesejahteraan: memberDtsen,
                kartu_keluarga: kk,
            });
        }
    }
    return matched;
}

async function runIndividuSearch(rawQuery = individuSearchQuery.value) {
    clearTimer();
    const trimmed = String(rawQuery || '').trim();
    if (trimmed.length < 2 && !hasActiveIndividuFilter.value) {
        cancelPendingSearch();
        individuSearchResults.value = [];
        remoteTotalCount.value = null;
        isSearchingIndividu.value = false;
        return;
    }

    if (activeAbortController) {
        activeAbortController.abort();
    }
    const controller =
        typeof AbortController !== 'undefined' ? new AbortController() : null;
    activeAbortController = controller;
    const seq = ++activeRequestSeq;

    const localMatches = collectLocalMatchingMembers(trimmed);
    individuSearchResults.value = localMatches;
    remoteTotalCount.value = null;
    isSearchingIndividu.value = true;

    try {
        const params = {
            all_status: 1,
            limit: 50,
        };
        if (trimmed !== '') params.q = trimmed;
        if (individuFilterDusun.value) params.dusun = individuFilterDusun.value;
        if (individuFilterStatus.value)
            params.status_kependudukan = individuFilterStatus.value;
        if (individuFilterJk.value)
            params.jenis_kelamin = individuFilterJk.value;
        if (individuFilterDtsen.value)
            params.status_kesejahteraan = individuFilterDtsen.value;
        if (individuFilterHubungan.value)
            params.hubungan_keluarga = individuFilterHubungan.value;

        const response = await axios.get('/panel/kependudukan/cari-nik', {
            params,
            ...(controller ? { signal: controller.signal } : {}),
        });

        if (seq !== activeRequestSeq) {
            return;
        }

        if (Array.isArray(response?.data?.data)) {
            const remoteData = response.data.data;
            individuSearchResults.value = remoteData;
            remoteTotalCount.value = Number(
                response?.data?.meta?.total ?? remoteData.length,
            );
        }
    } catch (error) {
        if (
            seq !== activeRequestSeq ||
            error?.code === 'ERR_CANCELED' ||
            error?.name === 'CanceledError' ||
            error?.name === 'AbortError'
        ) {
            return;
        }
        // Fallback ke hasil pencocokan lokal bila request jaringan gagal
        individuSearchResults.value = localMatches;
        remoteTotalCount.value = localMatches.length;
    } finally {
        if (seq === activeRequestSeq) {
            isSearchingIndividu.value = false;
            if (activeAbortController === controller) {
                activeAbortController = null;
            }
        }
    }
}

function scheduleIndividuSearch(rawQuery = individuSearchQuery.value) {
    clearTimer();

    const trimmed = String(rawQuery || '').trim();
    if (trimmed.length < 2 && !hasActiveIndividuFilter.value) {
        cancelPendingSearch();
        individuSearchResults.value = [];
        remoteTotalCount.value = null;
        isSearchingIndividu.value = false;
        return;
    }

    individuSearchResults.value = collectLocalMatchingMembers(trimmed);
    remoteTotalCount.value = null;

    individuSearchTimer = setTimeout(() => {
        individuSearchTimer = null;
        runIndividuSearch(trimmed);
    }, 250);
}

function handleIndividuSearchInput(event) {
    const val = event.target.value;
    individuSearchQuery.value = val;
    scheduleIndividuSearch(val);
}

function handleIndividuSearchFlush() {
    runIndividuSearch(individuSearchQuery.value);
}

function handleIndividuFilterChange() {
    runIndividuSearch(individuSearchQuery.value);
}

function handleClose() {
    cancelPendingSearch();
    emit('close');
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Cari Individu"
        max-width="3xl"
        @close="handleClose"
    >
        <div data-testid="modal-search-individu" class="space-y-4">
            <!-- Input Pencarian Realtime -->
            <div class="relative">
                <Search
                    class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                />
                <input
                    :value="individuSearchQuery"
                    type="search"
                    data-testid="input-search-individu"
                    placeholder="Ketik Nama Lengkap, NIK, atau Nomor KK warga (minimal 2 karakter)..."
                    class="h-11 w-full rounded-lg border border-slate-300 bg-white pr-10 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-700 focus:ring-blue-700"
                    @input="handleIndividuSearchInput"
                    @keydown.enter.prevent="handleIndividuSearchFlush"
                    @search="handleIndividuSearchFlush"
                />
                <Loader2
                    v-if="isSearchingIndividu"
                    class="pointer-events-none absolute top-1/2 right-3.5 h-4 w-4 -translate-y-1/2 animate-spin text-blue-600"
                />
            </div>

            <!-- Opsi Filter Pencarian Individu -->
            <div
                data-testid="search-individu-filters"
                class="rounded-lg border border-slate-200 bg-slate-50/70 p-3"
            >
                <div
                    class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <select
                        v-model="individuFilterDusun"
                        data-testid="search-individu-filter-dusun"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-700 focus:ring-blue-700"
                        @change="handleIndividuFilterChange"
                    >
                        <option value="">Semua Dusun</option>
                        <option
                            v-for="d in daftarDusun || []"
                            :key="d"
                            :value="d"
                        >
                            {{ d }}
                        </option>
                    </select>

                    <select
                        v-model="individuFilterStatus"
                        data-testid="search-individu-filter-status"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-700 focus:ring-blue-700"
                        @change="handleIndividuFilterChange"
                    >
                        <option value="">Semua Status Warga</option>
                        <option value="aktif">Aktif</option>
                        <option value="pindah_keluar">Pindah Keluar</option>
                        <option value="meninggal_dunia">
                            Meninggal Dunia
                        </option>
                    </select>

                    <select
                        v-model="individuFilterJk"
                        data-testid="search-individu-filter-jk"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-700 focus:ring-blue-700"
                        @change="handleIndividuFilterChange"
                    >
                        <option value="">Semua Jenis Kelamin</option>
                        <option value="L">Laki-laki</option>
                        <option value="P">Perempuan</option>
                    </select>

                    <select
                        v-model="individuFilterDtsen"
                        data-testid="search-individu-filter-dtsen"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-700 focus:ring-blue-700"
                        @change="handleIndividuFilterChange"
                    >
                        <option value="">Semua Kategori DTSEN</option>
                        <option
                            v-for="opt in DTSEN_OPTIONS"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>

                    <select
                        v-model="individuFilterHubungan"
                        data-testid="search-individu-filter-hubungan"
                        class="h-9 rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 focus:border-blue-700 focus:ring-blue-700"
                        @change="handleIndividuFilterChange"
                    >
                        <option value="">Semua Hubungan Keluarga</option>
                        <option
                            v-for="opt in HUBUNGAN_OPTIONS"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>

                    <div class="flex items-center justify-end">
                        <button
                            v-if="
                                hasActiveIndividuFilter ||
                                individuSearchQuery.trim() !== ''
                            "
                            type="button"
                            data-testid="search-individu-reset-btn"
                            class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            @click="resetIndividuSearchFilters"
                        >
                            Reset Filter
                        </button>
                    </div>
                </div>
            </div>

            <!-- Hasil Pencarian Realtime -->
            <div
                v-if="!canRunIndividuSearch"
                class="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs text-slate-500"
            >
                Ketik minimal 2 karakter nama/NIK warga atau pilih salah satu
                opsi filter di atas untuk menampilkan data individu secara
                realtime.
            </div>

            <div
                v-else-if="
                    !isSearchingIndividu && individuSearchResults.length === 0
                "
                data-testid="search-individu-empty"
                class="rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-8 text-center text-xs text-slate-500"
            >
                Tidak ditemukan data individu yang sesuai dengan pencarian atau
                filter yang dipilih.
            </div>

            <div
                v-else-if="
                    isSearchingIndividu && individuSearchResults.length === 0
                "
                data-testid="search-individu-skeleton"
                role="status"
                aria-busy="true"
                class="divide-y divide-slate-200 overflow-hidden rounded-lg border border-slate-200 bg-white"
            >
                <span class="sr-only">Mencari data individu...</span>
                <div
                    v-for="i in 4"
                    :key="`ind-sk-${i}`"
                    class="flex flex-col justify-between gap-3 p-3.5 sm:flex-row sm:items-center"
                >
                    <div class="flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <SkeletonBlock class="h-4 w-44" />
                            <SkeletonBlock class="h-5 w-14" rounded="full" />
                            <SkeletonBlock class="h-5 w-16" rounded="full" />
                        </div>
                        <SkeletonBlock class="h-3.5 w-64 max-w-full" />
                        <SkeletonBlock class="h-3 w-56 max-w-full" />
                    </div>
                    <SkeletonBlock class="h-8 w-24 shrink-0" />
                </div>
            </div>

            <div v-else class="space-y-2">
                <div
                    v-if="individuSearchResults.length > 0"
                    data-testid="search-individu-count"
                    class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500"
                >
                    <span class="tabular-nums">
                        <template
                            v-if="
                                remoteTotalCount !== null &&
                                remoteTotalCount > individuSearchResults.length
                            "
                        >
                            Menampilkan
                            <strong class="text-slate-700">{{
                                formatNumber(individuSearchResults.length)
                            }}</strong>
                            dari
                            <strong class="text-slate-700">{{
                                formatNumber(remoteTotalCount)
                            }}</strong>
                            warga cocok. Ketik nama/NIK lebih spesifik untuk
                            mempersempit hasil.
                        </template>
                        <template v-else>
                            Ditemukan
                            <strong class="text-slate-700">{{
                                formatNumber(
                                    remoteTotalCount ??
                                        individuSearchResults.length,
                                )
                            }}</strong>
                            warga cocok.
                        </template>
                    </span>
                    <span
                        v-if="isSearchingIndividu"
                        class="inline-flex items-center gap-1 text-blue-600"
                    >
                        <Loader2 class="h-3.5 w-3.5 animate-spin" />
                        <span>Memperbarui...</span>
                    </span>
                </div>

                <div
                    data-testid="search-individu-results"
                    class="max-h-[420px] divide-y divide-slate-200 overflow-y-auto rounded-lg border border-slate-200 bg-white"
                >
                <div
                    v-for="person in individuSearchResults"
                    :key="person.id || person.nik"
                    :data-testid="`search-individu-item-${person.id}`"
                    class="flex flex-col justify-between gap-3 p-3.5 transition-colors hover:bg-slate-50/80 sm:flex-row sm:items-center"
                >
                    <div class="space-y-1 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-semibold text-slate-900">
                                {{ person.nama_lengkap }}
                            </span>
                            <StatusBadge
                                :status="person.status_kependudukan || 'aktif'"
                            />
                            <StatusBadge
                                :status="
                                    person.status_kesejahteraan ||
                                    'non_prioritas'
                                "
                                :label="
                                    formatDtsenTableLabel(
                                        person.status_kesejahteraan,
                                    )
                                "
                            />
                        </div>

                        <p class="tabular-nums text-slate-600">
                            NIK:
                            <span class="font-medium text-slate-800">
                                {{ person.nik }}
                            </span>
                            &bull;
                            {{
                                person.jenis_kelamin === 'P'
                                    ? 'Perempuan'
                                    : 'Laki-laki'
                            }}
                            &bull;
                            {{ formatHubungan(person.hubungan_keluarga) }}
                        </p>

                        <p class="text-slate-500">
                            No. KK:
                            <span
                                class="font-medium tabular-nums text-slate-700"
                            >
                                {{
                                    person.nomor_kk ||
                                    person.kartu_keluarga?.nomor_kk ||
                                    '-'
                                }}
                            </span>
                            &bull;
                            {{
                                person.dusun ||
                                person.kartu_keluarga?.dusun ||
                                '-'
                            }}
                            (RT
                            {{ person.rt || person.kartu_keluarga?.rt || '-' }}
                            / RW
                            {{
                                person.rw || person.kartu_keluarga?.rw || '-'
                            }})
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <BaseButton
                            type="button"
                            variant="primary"
                            size="sm"
                            :data-testid="`btn-lihat-kk-individu-${person.id}`"
                            @click="emit('select-kk', person)"
                        >
                            <Eye class="h-3.5 w-3.5" />
                            <span>Lihat KK</span>
                        </BaseButton>
                    </div>
                </div>
                </div>
            </div>
        </div>

        <template #footer>
            <BaseButton type="button" variant="secondary" @click="handleClose">
                Tutup
            </BaseButton>
        </template>
    </BaseModal>
</template>
