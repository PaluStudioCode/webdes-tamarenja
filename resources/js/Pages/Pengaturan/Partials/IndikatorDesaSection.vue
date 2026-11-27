<script setup>
import { ref } from 'vue';
import { ChevronDown, ChevronUp } from 'lucide-vue-next';

defineProps({
    formState: {
        type: Object,
        required: true,
    },
});

const showIdmDetails = ref(false);
const showSdgsGoals = ref(false);
</script>

<template>
    <div
        data-testid="pengaturan-indikator-desa-section"
        class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white"
    >
        <!-- Sub-blok A: Ringkasan 5 Penilaian Desa -->
        <div class="p-6">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900">
                    Indikator Penilaian &amp; Kemandirian Desa
                </h2>
                <p class="text-xs text-slate-500">
                    Diperbarui berkala (tahunan) sesuai rilis data Kemendes
                    PDTT, Kemendagri, dan BPS yang tampil pada kartu indikator
                    Beranda Publik.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label
                        for="idm_status"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Status IDM
                    </label>
                    <select
                        id="idm_status"
                        v-model="formState.indikator_desa.idm.status"
                        data-testid="input-idm-status"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    >
                        <option value="Desa Mandiri">Desa Mandiri</option>
                        <option value="Desa Maju">Desa Maju</option>
                        <option value="Desa Berkembang">
                            Desa Berkembang
                        </option>
                        <option value="Desa Tertinggal">
                            Desa Tertinggal
                        </option>
                        <option value="Desa Sangat Tertinggal">
                            Desa Sangat Tertinggal
                        </option>
                    </select>
                </div>

                <div>
                    <label
                        for="idm_skor"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Skor Komposit IDM
                    </label>
                    <input
                        id="idm_skor"
                        v-model="formState.indikator_desa.idm.skor"
                        type="text"
                        placeholder="0,7143"
                        data-testid="input-idm-skor"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="podeskel_tingkat"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Status Prodeskel
                    </label>
                    <select
                        id="podeskel_tingkat"
                        v-model="
                            formState.indikator_desa.podeskel
                                .tingkat_perkembangan
                        "
                        data-testid="input-podeskel-tingkat"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    >
                        <option value="Desa Swasembada">Desa Swasembada</option>
                        <option value="Desa Swakarya">Desa Swakarya</option>
                        <option value="Desa Swadaya">Desa Swadaya</option>
                    </select>
                </div>

                <div>
                    <label
                        for="indeks_desa_skor"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Skor Indeks Desa (0–100)
                    </label>
                    <input
                        id="indeks_desa_skor"
                        v-model="formState.indikator_desa.idm.indeks_desa_skor"
                        type="text"
                        placeholder="74,20"
                        data-testid="input-indeks-desa-skor"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="podeskel_tipologi"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Tipologi PODES BPS
                    </label>
                    <input
                        id="podeskel_tipologi"
                        v-model="formState.indikator_desa.podeskel.tipologi"
                        type="text"
                        placeholder="Perkebunan & Irigasi"
                        data-testid="input-podeskel-tipologi"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="sdgs_skor_total"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Skor Rata-Rata SDGs Desa
                    </label>
                    <input
                        id="sdgs_skor_total"
                        v-model="formState.indikator_desa.sdgs.skor_total"
                        type="text"
                        placeholder="64,85"
                        data-testid="input-sdgs-skor-total"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>
            </div>
        </div>

        <!-- Sub-blok B: 3 Pilar IDM (IKS, IKE, IKL) & Rincian -->
        <div class="p-6">
            <div
                class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">
                        3 Pilar Indeks Desa Membangun (IKS, IKE &amp; IKL)
                    </h3>
                    <p class="text-xs text-slate-500">
                        Skor dimensi serta uraian fasilitas &amp; potensi pada
                        modal rincian IDM publik.
                    </p>
                </div>
                <button
                    type="button"
                    data-testid="toggle-idm-details-btn"
                    class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    @click="showIdmDetails = !showIdmDetails"
                >
                    <span>{{
                        showIdmDetails
                            ? 'Sembunyikan Rincian Pilar'
                            : 'Atur Rincian 3 Pilar'
                    }}</span>
                    <ChevronUp v-if="showIdmDetails" class="h-3.5 w-3.5" />
                    <ChevronDown v-else class="h-3.5 w-3.5" />
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label
                        for="idm_iks"
                        class="mb-1.5 block text-xs font-medium text-slate-600"
                    >
                        Skor Ketahanan Sosial (IKS)
                    </label>
                    <input
                        id="idm_iks"
                        v-model="formState.indikator_desa.idm.iks"
                        type="text"
                        placeholder="0,8214"
                        data-testid="input-idm-iks"
                        class="h-9 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="idm_ike"
                        class="mb-1.5 block text-xs font-medium text-slate-600"
                    >
                        Skor Ketahanan Ekonomi (IKE)
                    </label>
                    <input
                        id="idm_ike"
                        v-model="formState.indikator_desa.idm.ike"
                        type="text"
                        placeholder="0,7550"
                        data-testid="input-idm-ike"
                        class="h-9 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="idm_ikl"
                        class="mb-1.5 block text-xs font-medium text-slate-600"
                    >
                        Skor Lingkungan &amp; Sarpras (IKL)
                    </label>
                    <input
                        id="idm_ikl"
                        v-model="formState.indikator_desa.idm.ikl"
                        type="text"
                        placeholder="0,5667"
                        data-testid="input-idm-ikl"
                        class="h-9 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>
            </div>

            <div
                v-show="showIdmDetails"
                class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3"
            >
                <!-- Pilar 1: Ketahanan Sosial (IKS) -->
                <div
                    class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4"
                >
                    <h4 class="text-xs font-semibold text-slate-900">
                        1. Rincian Pilar Sosial (IKS)
                    </h4>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Fasilitas Kesehatan
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel
                                    .fasilitas_kesehatan
                            "
                            type="text"
                            data-testid="input-podeskel-kesehatan"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Fasilitas Pendidikan
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel
                                    .fasilitas_pendidikan
                            "
                            type="text"
                            data-testid="input-podeskel-pendidikan"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Modal Sosial / Prestasi
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel.modal_sosial
                            "
                            type="text"
                            data-testid="input-podeskel-modal-sosial"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Pilar 2: Ketahanan Ekonomi (IKE) -->
                <div
                    class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4"
                >
                    <h4 class="text-xs font-semibold text-slate-900">
                        2. Rincian Pilar Ekonomi (IKE)
                    </h4>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Komoditas &amp; Lahan Utama
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel
                                    .komoditas_utama
                            "
                            type="text"
                            data-testid="input-podeskel-komoditas"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Jangkauan Pasar &amp; Distribusi
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel.akses_pasar
                            "
                            type="text"
                            data-testid="input-podeskel-pasar"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Potensi Pengembangan Ekonomi
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel
                                    .potensi_ekonomi
                            "
                            type="text"
                            data-testid="input-podeskel-potensi-ekonomi"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                </div>

                <!-- Pilar 3: Lingkungan & Sarpras (IKL) -->
                <div
                    class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4"
                >
                    <h4 class="text-xs font-semibold text-slate-900">
                        3. Rincian Lingkungan &amp; Sarpras (IKL)
                    </h4>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Topografi &amp; Geografis
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel.topografi
                            "
                            type="text"
                            data-testid="input-podeskel-topografi"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Sumber Air &amp; Jaringan Irigasi
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel.sumber_air
                            "
                            type="text"
                            data-testid="input-podeskel-sumber-air"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label
                            class="mb-1 block text-xs font-medium text-slate-600"
                        >
                            Cakupan &amp; Akses Dusun
                        </label>
                        <input
                            v-model="
                                formState.indikator_desa.podeskel.akses_wilayah
                            "
                            type="text"
                            data-testid="input-podeskel-akses-wilayah"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- Sub-blok C: Rincian 18 Tujuan SDGs Desa -->
        <div class="p-6">
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">
                        Rincian 18 Tujuan SDGs Desa
                    </h3>
                    <p class="text-xs text-slate-500">
                        Skor masing-masing tujuan pembangunan berkelanjutan desa
                        (tampil pada modal SDGs publik).
                    </p>
                </div>
                <button
                    type="button"
                    data-testid="toggle-sdgs-goals-btn"
                    class="inline-flex h-9 shrink-0 items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                    @click="showSdgsGoals = !showSdgsGoals"
                >
                    <span>{{
                        showSdgsGoals
                            ? 'Sembunyikan 18 Tujuan'
                            : 'Atur Rincian 18 Tujuan'
                    }}</span>
                    <ChevronUp v-if="showSdgsGoals" class="h-3.5 w-3.5" />
                    <ChevronDown v-else class="h-3.5 w-3.5" />
                </button>
            </div>

            <div
                v-show="showSdgsGoals"
                class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3"
            >
                <div
                    v-for="(goal, idx) in formState.indikator_desa.sdgs.goals"
                    :key="`sdgs-goal-${goal.nomor}`"
                    class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-slate-50/70 px-2.5 py-2"
                >
                    <div class="flex min-w-0 items-center gap-2">
                        <span
                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-slate-800 text-[11px] font-bold tabular-nums text-white"
                        >
                            {{ String(goal.nomor).padStart(2, '0') }}
                        </span>
                        <span
                            class="truncate text-xs font-medium text-slate-700"
                            :title="goal.judul"
                        >
                            {{ goal.judul }}
                        </span>
                    </div>

                    <input
                        v-model="goal.skor"
                        type="text"
                        :data-testid="`input-sdgs-goal-${idx}`"
                        class="h-8 w-20 shrink-0 rounded border border-slate-300 bg-white px-2 text-right text-xs font-semibold tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
