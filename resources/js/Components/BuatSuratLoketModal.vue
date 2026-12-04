<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { FileCheck2, Printer, UserPlus } from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import NikSearchAutocomplete from '@/Components/NikSearchAutocomplete.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import LogoKopSelector from '@/Components/Persuratan/LogoKopSelector.vue';
import SuratDynamicFields from '@/Components/Persuratan/SuratDynamicFields.vue';
import {
    DEFAULT_OPSI_JENIS_SURAT,
    DEFAULT_PEJABAT_PENANDATANGAN,
    createLoketDefaultDataKhusus,
} from '@/Components/Persuratan/suratTemplates';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    opsi_jenis_surat: {
        type: Array,
        default: () => DEFAULT_OPSI_JENIS_SURAT,
    },
    pejabat_penandatangan: {
        type: Array,
        default: () => DEFAULT_PEJABAT_PENANDATANGAN,
    },
    tanggal_hari_ini: {
        type: String,
        default: () => new Date().toISOString().slice(0, 10),
    },
    residents: {
        type: Array,
        default: null,
    },
});

const emit = defineEmits(['close']);

const page = usePage();
const errors = computed(() => page.props?.errors || {});

const form = reactive({
    jenis_surat: 'sku',
    kode_klasifikasi: '500',
    penduduk_id: null,
    tanggal_surat: props.tanggal_hari_ini,
    opsi_penandatangan: 'kepala_desa',
    opsi_logo_kop: 'kabupaten',
    keperluan: '',
    data_khusus: createLoketDefaultDataKhusus(props.tanggal_hari_ini),
});

const selectedResident = ref(null);
const isSubmitting = ref(false);
const isLoadingBansos = ref(false);
const bansosKkHistory = ref(null);

const currentJenisMeta = computed(() => {
    return (
        props.opsi_jenis_surat.find((item) => item.value === form.jenis_surat) ||
        props.opsi_jenis_surat[0]
    );
});

const nikSearchParams = computed(() => {
    if (form.jenis_surat === 'kematian') {
        return { include_meninggal: 1 };
    }
    return {};
});

const nikSearchLabel = computed(() => {
    if (form.jenis_surat === 'kelahiran') {
        return 'Cari NIK / Nama Orang Tua Pemohon (Ibu atau Ayah)';
    }
    if (form.jenis_surat === 'kematian') {
        return 'Cari NIK / Nama Warga (Subjek Almarhum/Almarhumah)';
    }
    return 'Cari NIK / Nama Warga Pemohon';
});

async function fetchBansosKkHistory(pendudukId) {
    if (!pendudukId) {
        bansosKkHistory.value = null;
        return;
    }

    isLoadingBansos.value = true;
    try {
        const res = await axios.get(
            `/panel/persuratan/cek-bansos-kk/${pendudukId}`,
        );
        bansosKkHistory.value = res.data;
    } catch {
        bansosKkHistory.value = null;
    } finally {
        isLoadingBansos.value = false;
    }
}

watch(
    () => form.jenis_surat,
    (newJenis) => {
        const meta = props.opsi_jenis_surat.find((i) => i.value === newJenis);
        if (meta) {
            form.kode_klasifikasi = meta.default_kode;
        }

        if (newJenis === 'sktm' && form.penduduk_id) {
            fetchBansosKkHistory(form.penduduk_id);
        }
    },
);

function handleSelectResident(resident) {
    selectedResident.value = resident;
    form.penduduk_id = resident?.id || null;

    if (resident && form.jenis_surat === 'kelahiran') {
        if (resident.jenis_kelamin === 'P' && !form.data_khusus.nama_ibu) {
            form.data_khusus.nama_ibu = resident.nama_lengkap || '';
            form.data_khusus.nik_ibu = resident.nik || '';
        } else if (
            resident.jenis_kelamin === 'L' &&
            !form.data_khusus.nama_ayah
        ) {
            form.data_khusus.nama_ayah = resident.nama_lengkap || '';
            form.data_khusus.nik_ayah = resident.nik || '';
        }
    }

    if (resident?.id && form.jenis_surat === 'sktm') {
        fetchBansosKkHistory(resident.id);
    } else if (!resident) {
        bansosKkHistory.value = null;
    }
}

function resetForm() {
    form.jenis_surat = 'sku';
    form.kode_klasifikasi = '500';
    form.penduduk_id = null;
    form.tanggal_surat = props.tanggal_hari_ini;
    form.opsi_penandatangan = 'kepala_desa';
    form.opsi_logo_kop = 'kabupaten';
    form.keperluan = '';
    form.data_khusus = createLoketDefaultDataKhusus(props.tanggal_hari_ini);
    selectedResident.value = null;
    bansosKkHistory.value = null;
}

watch(
    () => props.show,
    (isOpen) => {
        if (!isOpen) {
            resetForm();
        }
    },
);

function handleClose() {
    if (!isSubmitting.value) {
        emit('close');
    }
}

function submitSuratLoket() {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;

    router.post(
        '/panel/persuratan/surat-keluar',
        {
            jenis_surat: form.jenis_surat,
            kode_klasifikasi: form.kode_klasifikasi,
            penduduk_id: form.penduduk_id,
            tanggal_surat: form.tanggal_surat,
            opsi_penandatangan: form.opsi_penandatangan,
            opsi_logo_kop: form.opsi_logo_kop,
            keperluan: form.keperluan,
            data_khusus: { ...form.data_khusus },
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                emit('close');
                resetForm();
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Buat Surat — Layanan Kilat 10 Template"
        max-width="4xl"
        @close="handleClose"
    >
        <form
            data-testid="form-buat-surat-loket"
            class="space-y-6"
            @submit.prevent="submitSuratLoket"
        >
            <!-- Bagian 1: Jenis Surat, Klasifikasi & Subjek Warga -->
            <section
                class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
            >
                <div
                    class="flex items-center gap-2.5 border-b border-slate-100 pb-3"
                >
                    <FileCheck2 class="h-5 w-5 text-blue-700" />
                    <h2 class="text-base font-semibold text-slate-900">
                        1. Jenis Surat &amp; Identitas Warga Pemohon
                    </h2>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label
                            class="block text-sm font-medium text-slate-700"
                        >
                            Pilih Jenis Surat (10 Template Baku)
                            <span class="text-red-600">*</span>
                        </label>
                        <select
                            v-model="form.jenis_surat"
                            data-testid="select-jenis-surat"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm font-medium text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                        >
                            <option
                                v-for="opt in opsi_jenis_surat"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-sm font-medium text-slate-700"
                        >
                            Kode Klasifikasi Surat
                        </label>
                        <input
                            :value="form.kode_klasifikasi"
                            type="text"
                            readonly
                            tabindex="-1"
                            data-testid="input-kode-klasifikasi-readonly"
                            class="h-10 w-full cursor-not-allowed rounded-md border border-slate-200 bg-slate-100 px-3 text-sm font-semibold tabular-nums text-slate-700 select-none"
                        />
                    </div>
                </div>

                <!-- Autocomplete NIK Warga -->
                <NikSearchAutocomplete
                    v-model="form.penduduk_id"
                    :label="nikSearchLabel"
                    :items="residents"
                    :search-params="nikSearchParams"
                    :error="errors.penduduk_id"
                    required
                    @select="handleSelectResident"
                />

                <!-- Panel Otomatis Cek Riwayat Bansos 1 KK saat memilih SKTM -->
                <div
                    v-if="form.jenis_surat === 'sktm'"
                    data-testid="panel-bansos-kk-sktm"
                    class="rounded-lg border border-blue-200 bg-blue-50/70 p-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-sm font-semibold text-blue-950">
                            Rujukan Verifikasi SKTM — Riwayat Bansos &amp;
                            Ekonomi 1 KK
                        </h3>
                        <StatusBadge
                            v-if="
                                bansosKkHistory?.status_kesejahteraan ||
                                selectedResident?.status_kesejahteraan
                            "
                            :status="
                                bansosKkHistory?.status_kesejahteraan ||
                                selectedResident?.status_kesejahteraan
                            "
                            :label="
                                bansosKkHistory?.status_kesejahteraan_label
                            "
                        />
                    </div>

                    <p
                        v-if="!form.penduduk_id"
                        class="mt-1.5 text-xs text-blue-800"
                    >
                        Pilih NIK warga terlebih dahulu untuk menampilkan
                        ringkasan otomatis riwayat penerimaan Bansos seluruh
                        anggota Kartu Keluarga (KK).
                    </p>

                    <p
                        v-else-if="isLoadingBansos"
                        class="mt-1.5 text-xs text-blue-800"
                    >
                        Memeriksa riwayat penerimaan Bansos anggota Kartu
                        Keluarga...
                    </p>

                    <div
                        v-else-if="bansosKkHistory"
                        class="mt-2 space-y-2 text-xs text-slate-700"
                    >
                        <p>
                            Nomor KK:
                            <strong class="tabular-nums">{{
                                bansosKkHistory.nomor_kk || '—'
                            }}</strong>
                            &bull; Status Ekonomi:
                            <strong>{{
                                bansosKkHistory.status_kesejahteraan_label
                            }}</strong>
                            &bull; Total Bantuan Aktif di KK:
                            <strong>{{
                                bansosKkHistory.total_bantuan_aktif
                            }}
                                program</strong>
                        </p>

                        <div
                            v-if="
                                Array.isArray(bansosKkHistory.riwayat_bansos) &&
                                bansosKkHistory.riwayat_bansos.length > 0
                            "
                            class="rounded-md border border-blue-200 bg-white p-2.5"
                        >
                            <p class="font-semibold text-slate-800">
                                Daftar Bantuan Terdaftar di KK Ini:
                            </p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                <li
                                    v-for="b in bansosKkHistory.riwayat_bansos"
                                    :key="b.id"
                                >
                                    <span class="font-medium">{{
                                        b.nama_penerima
                                    }}</span>
                                    — {{ b.jenis_bantuan_label }} (TA
                                    {{ b.tahun_anggaran }} Tahap
                                    {{ b.tahap_penyaluran }}:
                                    <strong>{{
                                        b.status_penerima_label
                                    }}</strong>)
                                </li>
                            </ul>
                        </div>
                        <p v-else class="font-medium text-emerald-800">
                            Belum ada anggota KK ini yang tercatat sebagai
                            penerima bantuan sosial pada basis data desa.
                        </p>
                    </div>
                </div>

                <!-- Callout Peringatan Otomatis Surat Kematian -->
                <BaseCallout
                    v-if="form.jenis_surat === 'kematian'"
                    variant="warning"
                    data-testid="callout-warning-kematian"
                    title="Trigger Otomatis Kependudukan & Bansos"
                >
                    Saat Surat Keterangan Kematian ini diterbitkan, sistem
                    secara otomatis mengubah status kependudukan warga menjadi
                    <strong>Meninggal Dunia</strong> serta menonaktifkan seluruh
                    kepesertaan Bansos aktif warga terkait.
                </BaseCallout>

                <!-- Callout Pintasan Tambah Anggota KK pasca-Surat Kelahiran -->
                <BaseCallout
                    v-if="form.jenis_surat === 'kelahiran'"
                    variant="info"
                    data-testid="callout-pintasan-kelahiran-kk"
                    title="Aturan Subjek Surat Kelahiran & Pintasan Update KK"
                >
                    <div class="space-y-2">
                        <p>
                            Surat Keterangan Kelahiran diikat ke NIK Ibu/Ayah
                            pemohon tanpa menginput bayi yang belum ber-NIK ke
                            tabel penduduk. Setelah keluarga mengurus Akta
                            Kelahiran &amp; memperoleh NIK 16 digit dari
                            Disdukcapil, tambahkan bayi ke Kartu Keluarga
                            melalui pintasan berikut:
                        </p>
                        <Link
                            href="/panel/kependudukan/penduduk/tambah"
                            data-testid="link-pintasan-tambah-anggota-kk"
                            class="inline-flex items-center gap-1.5 rounded-md border border-blue-300 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50"
                        >
                            <UserPlus class="h-3.5 w-3.5" />
                            <span>
                                + Tambah Anggota Baru ke KK (Setelah Punya NIK
                                16 Digit)
                            </span>
                        </Link>
                    </div>
                </BaseCallout>
            </section>

            <!-- Bagian 2: Field Dinamis Spesifik 10 Jenis Surat -->
            <section
                data-testid="section-data-khusus-dinamis"
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
            >
                <h2
                    class="border-b border-slate-100 pb-3 text-base font-semibold text-slate-900"
                >
                    2. Data Khusus — {{ currentJenisMeta?.label }}
                </h2>

                <SuratDynamicFields
                    :jenis-surat="form.jenis_surat"
                    :data-khusus="form.data_khusus"
                    mode="loket"
                />
            </section>

            <!-- Bagian 3: Keperluan & Pejabat Penandatangan -->
            <section
                class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
            >
                <h2
                    class="border-b border-slate-100 pb-3 text-base font-semibold text-slate-900"
                >
                    3. Keperluan &amp; Pejabat Penandatangan
                </h2>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label
                            class="block text-sm font-medium text-slate-700"
                        >
                            Keperluan Pembuatan Surat
                            <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="form.keperluan"
                            type="text"
                            required
                            data-testid="input-keperluan-surat"
                            placeholder="Contoh: Persyaratan pengajuan KUR Bank BRI / Administrasi Beasiswa Sekolah"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                        />
                        <p
                            v-if="errors.keperluan"
                            class="text-xs font-medium text-red-600"
                        >
                            {{ errors.keperluan }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-sm font-medium text-slate-700"
                        >
                            Pejabat Penandatangan
                            <span class="text-red-600">*</span>
                        </label>
                        <select
                            v-model="form.opsi_penandatangan"
                            data-testid="select-opsi-penandatangan"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                        >
                            <option
                                v-for="pejabat in pejabat_penandatangan"
                                :key="pejabat.value"
                                :value="pejabat.value"
                            >
                                {{ pejabat.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-sm font-medium text-slate-700"
                        >
                            Tanggal Surat <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="form.tanggal_surat"
                            type="date"
                            required
                            data-testid="input-tanggal-surat"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                        />
                    </div>

                    <div class="sm:col-span-2">
                        <LogoKopSelector
                            v-model="form.opsi_logo_kop"
                            :error="errors.opsi_logo_kop"
                        />
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-4"
                >
                    <BaseButton
                        variant="secondary"
                        type="button"
                        data-testid="btn-batal-buat-surat"
                        @click="handleClose"
                    >
                        Batal
                    </BaseButton>

                    <BaseButton
                        variant="primary"
                        type="submit"
                        :loading="isSubmitting"
                        data-testid="btn-submit-terbitkan-surat"
                    >
                        <Printer v-if="!isSubmitting" class="h-4 w-4" />
                        <span>{{
                            isSubmitting
                                ? 'Menerbitkan Surat...'
                                : 'Terbitkan dan cetak'
                        }}</span>
                    </BaseButton>
                </div>
            </section>
        </form>
    </BaseModal>
</template>
