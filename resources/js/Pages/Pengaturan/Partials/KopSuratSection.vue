<script setup>
import { ref } from 'vue';
import { Building2, ImagePlus } from 'lucide-vue-next';

defineProps({
    formState: {
        type: Object,
        required: true,
    },
    formErrors: {
        type: Object,
        default: () => ({}),
    },
    logoPreviewUrl: {
        type: String,
        default: null,
    },
    logoKabupatenPreviewUrl: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(['logo-change', 'logo-kabupaten-change']);

const previewLogoMode = ref('kabupaten');

function onLogoKabupatenChange(event) {
    previewLogoMode.value = 'kabupaten';
    emit('logo-kabupaten-change', event);
}

function onLogoGarudaChange(event) {
    previewLogoMode.value = 'garuda';
    emit('logo-change', event);
}
</script>

<template>
    <div
        data-testid="profil-panel-kop-pejabat"
        class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white"
    >
        <!-- Sub-blok A: Pratinjau Mini Kop Surat PDF (Live) -->
        <div class="p-6">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">
                        Pratinjau Kop Surat Resmi (PDF F4)
                    </h2>
                    <p class="text-xs text-slate-500">
                        Tampilan langsung kop surat PDF F4 (1 logo terpilih di
                        sisi kiri sesuai pilihan sebelum cetak pada surat
                        keluar, agenda, APBDes, rekap proyek, dan daftar hadir
                        bansos).
                    </p>
                </div>

                <div
                    class="inline-flex shrink-0 rounded-md border border-slate-200 bg-slate-100 p-0.5 text-xs font-medium"
                    role="tablist"
                    aria-label="Pilih pratinjau logo kop surat"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="previewLogoMode === 'kabupaten'"
                        data-testid="kop-preview-toggle-kabupaten"
                        :class="[
                            'rounded px-2.5 py-1 transition-colors',
                            previewLogoMode === 'kabupaten'
                                ? 'bg-white font-semibold text-blue-700 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900',
                        ]"
                        @click="previewLogoMode = 'kabupaten'"
                    >
                        Logo Kabupaten
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="previewLogoMode === 'garuda'"
                        data-testid="kop-preview-toggle-garuda"
                        :class="[
                            'rounded px-2.5 py-1 transition-colors',
                            previewLogoMode === 'garuda'
                                ? 'bg-white font-semibold text-blue-700 shadow-sm'
                                : 'text-slate-600 hover:text-slate-900',
                        ]"
                        @click="previewLogoMode = 'garuda'"
                    >
                        Logo Garuda
                    </button>
                </div>
            </div>

            <div
                data-testid="kop-surat-preview"
                class="rounded-lg border border-slate-200 bg-slate-50/80 p-4"
            >
                <div
                    class="mx-auto max-w-2xl rounded border border-slate-200 bg-white px-5 py-4 shadow-sm"
                >
                    <div class="flex items-center gap-4">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded bg-slate-50"
                        >
                            <template v-if="previewLogoMode === 'kabupaten'">
                                <img
                                    v-if="logoKabupatenPreviewUrl"
                                    :src="logoKabupatenPreviewUrl"
                                    alt="Pratinjau Logo Kabupaten"
                                    data-testid="kop-preview-logo-kabupaten"
                                    class="h-12 w-12 object-contain"
                                />
                                <Building2
                                    v-else
                                    class="h-7 w-7 text-slate-400"
                                />
                            </template>
                            <template v-else>
                                <img
                                    v-if="logoPreviewUrl"
                                    :src="logoPreviewUrl"
                                    alt="Pratinjau Logo Garuda"
                                    data-testid="kop-preview-logo-desa"
                                    class="h-12 w-12 object-contain"
                                />
                                <Building2
                                    v-else
                                    class="h-7 w-7 text-slate-400"
                                />
                            </template>
                        </div>
                        <div class="flex-1 text-center leading-tight">
                            <p
                                class="text-[11px] font-semibold uppercase tracking-wide text-slate-800"
                            >
                                PEMERINTAH KABUPATEN
                                {{ (formState.kabupaten || '-').toUpperCase() }}
                            </p>
                            <p
                                class="text-xs font-semibold uppercase tracking-wide text-slate-800"
                            >
                                KECAMATAN
                                {{ (formState.kecamatan || '-').toUpperCase() }}
                            </p>
                            <p
                                class="mt-0.5 text-sm font-bold uppercase tracking-wider text-slate-950"
                            >
                                DESA
                                {{ (formState.nama_desa || '-').toUpperCase() }}
                            </p>
                            <p class="mt-1 text-[11px] italic text-slate-600">
                                {{
                                    formState.alamat_kantor ||
                                    'Alamat kantor desa belum diisi'
                                }}
                            </p>
                        </div>
                        <div
                            aria-hidden="true"
                            class="h-14 w-14 shrink-0"
                        ></div>
                    </div>
                    <div class="mt-3 border-b-2 border-slate-900 pb-0.5">
                        <div class="border-b border-slate-600"></div>
                    </div>
                    <p
                        class="mt-2.5 text-center font-mono text-[11px] text-slate-500"
                    >
                        Contoh Nomor Surat: 470 / 001 /
                        {{ formState.kode_desa_surat || 'DS-TMR' }} /
                        {{ formState.tahun_anggaran_aktif }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Sub-blok B: Logo Kabupaten, Logo Garuda & Kode Nomor Surat -->
        <div class="p-6">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Logo Kabupaten (Opsi Kop Surat)
                    </label>
                    <div class="flex items-center gap-3.5">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                        >
                            <img
                                v-if="logoKabupatenPreviewUrl"
                                :src="logoKabupatenPreviewUrl"
                                alt="Logo Kabupaten"
                                class="h-12 w-12 object-contain"
                            />
                            <Building2
                                v-else
                                class="h-6 w-6 text-slate-400"
                            />
                        </div>
                        <div class="space-y-1">
                            <label
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <ImagePlus class="h-4 w-4" />
                                <span>Pilih Logo Kabupaten</span>
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    data-testid="input-logo-kabupaten"
                                    class="hidden"
                                    @change="onLogoKabupatenChange"
                                />
                            </label>
                            <p class="text-[11px] text-slate-500">
                                Maks. 3 MB — otomatis disimpan sebagai
                                <strong>PNG</strong>, tampil di sisi kiri kop
                                saat opsi Logo Kabupaten dipilih.
                            </p>
                        </div>
                    </div>
                    <p
                        v-if="formErrors.logo_kabupaten"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.logo_kabupaten }}
                    </p>
                </div>

                <div>
                    <label
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Logo Garuda / Desa (Opsi Kop Surat &amp; Portal)
                    </label>
                    <div class="flex items-center gap-3.5">
                        <div
                            class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                        >
                            <img
                                v-if="logoPreviewUrl"
                                :src="logoPreviewUrl"
                                alt="Logo Desa"
                                class="h-12 w-12 object-contain"
                            />
                            <Building2
                                v-else
                                class="h-6 w-6 text-slate-400"
                            />
                        </div>
                        <div class="space-y-1">
                            <label
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <ImagePlus class="h-4 w-4" />
                                <span>Pilih Logo Garuda</span>
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    data-testid="input-logo-desa"
                                    class="hidden"
                                    @change="onLogoGarudaChange"
                                />
                            </label>
                            <p class="text-[11px] text-slate-500">
                                Maks. 3 MB — otomatis disimpan sebagai
                                <strong>PNG</strong>, tampil di sisi kiri kop
                                saat opsi Logo Garuda dipilih serta pada Portal
                                Publik.
                            </p>
                        </div>
                    </div>
                    <p
                        v-if="formErrors.logo_desa"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.logo_desa }}
                    </p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label
                        for="kode_desa_surat"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Kode Desa pada Nomor Surat
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="kode_desa_surat"
                        v-model="formState.kode_desa_surat"
                        type="text"
                        placeholder="DS-TMR"
                        data-testid="input-kode-desa-surat"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.kode_desa_surat"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.kode_desa_surat }}
                    </p>
                    <p v-else class="mt-1 text-[11px] text-slate-500">
                        Disisipkan otomatis pada generator nomor surat keluar.
                    </p>
                </div>
            </div>
        </div>

        <!-- Sub-blok C: Pejabat Penandatangan Resmi PDF F4 -->
        <div class="p-6">
            <div class="mb-4">
                <h3 class="text-sm font-semibold text-slate-900">
                    Pejabat Penandatangan Resmi (Blok TTD PDF)
                </h3>
                <p class="text-xs text-slate-500">
                    Dicetak pada kolom tanda tangan surat keluar dan laporan
                    resmi desa. Foto profil pejabat publik dikelola di tab
                    <strong>SOTK</strong>.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label
                        for="nama_kepala_desa"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Nama Lengkap Kepala Desa
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nama_kepala_desa"
                        v-model="formState.nama_kepala_desa"
                        type="text"
                        data-testid="input-nama-kades"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.nama_kepala_desa"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.nama_kepala_desa }}
                    </p>
                </div>

                <div>
                    <label
                        for="nip_kepala_desa"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        NIP / NIAP Kepala Desa (Jika Ada)
                    </label>
                    <input
                        id="nip_kepala_desa"
                        v-model="formState.nip_kepala_desa"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <label
                        for="nama_sekdes"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Nama Lengkap Sekretaris Desa (a.n. Kades)
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nama_sekdes"
                        v-model="formState.nama_sekdes"
                        type="text"
                        data-testid="input-nama-sekdes"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.nama_sekdes"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.nama_sekdes }}
                    </p>
                </div>

                <div>
                    <label
                        for="nip_sekdes"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        NIP / NIAP Sekretaris Desa
                    </label>
                    <input
                        id="nip_sekdes"
                        v-model="formState.nip_sekdes"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
