<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronRight,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import DusunCombobox from '@/Components/DusunCombobox.vue';
import SelectWithOther from './SelectWithOther.vue';
import {
    AGAMA_OPTIONS,
    BPJS_FORM_OPTIONS,
    DTSEN_OPTIONS,
    HUBUNGAN_OPTIONS,
    KAMAR_MANDI_FORM_OPTIONS,
    KELAS_SEKOLAH_GROUPS,
    KELAS_SEKOLAH_OPTIONS,
    KIP_PIP_FORM_OPTIONS,
    KONDISI_RUMAH_FORM_OPTIONS,
    PEKERJAAN_OPTIONS,
    PENDIDIKAN_OPTIONS,
    STATUS_RUMAH_FORM_OPTIONS,
    SUKU_OPTIONS,
    createEmptyKkMember,
    formatHubungan,
    handleHubunganKeluargaChange,
    handleKelasSekolahChange,
    hasActiveKelasSekolah,
    hasKkHousingOrAssets,
    hasOptionValue,
    isAnakBelumKawin,
    normalizeMemberEducationFields,
} from './kependudukanConstants';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingKk: {
        type: Object,
        default: null,
    },
    daftarDusun: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close']);

const isKkAssetsOpen = ref(false);

const kkForm = useForm({
    nomor_kk: '',
    dusun: '',
    rt: '001',
    rw: '001',
    alamat: '',
    status_kesejahteraan: 'non_prioritas',
    status_kepemilikan_rumah: '',
    kondisi_rumah: '',
    jenis_listrik: '',
    kamar_mandi: '',
    penghasilan_bulanan: '',
    kepemilikan_usaha: '',
    kepemilikan_hewan_ternak: '',
    kepemilikan_kendaraan_elektronik: '',
    kepemilikan_shml: '',
    kepemilikan_tanah_bidang: '',
    kepemilikan_tanah_sawah: '',
    tanaman: '',
    anggota: [createEmptyKkMember('kepala_keluarga')],
});

function initializeForm() {
    kkForm.clearErrors();
    const row = props.editingKk;
    if (row) {
        isKkAssetsOpen.value = hasKkHousingOrAssets(row);
        kkForm.nomor_kk = row.nomor_kk || '';
        kkForm.dusun = row.dusun || '';
        kkForm.rt = row.rt || '001';
        kkForm.rw = row.rw || '001';
        kkForm.alamat = row.alamat || '';
        kkForm.status_kesejahteraan =
            row.status_kesejahteraan || 'non_prioritas';
        kkForm.status_kepemilikan_rumah = row.status_kepemilikan_rumah || '';
        kkForm.kondisi_rumah = row.kondisi_rumah || '';
        kkForm.jenis_listrik = row.jenis_listrik || '';
        kkForm.kamar_mandi = row.kamar_mandi || '';
        kkForm.penghasilan_bulanan = row.penghasilan_bulanan || '';
        kkForm.kepemilikan_usaha = row.kepemilikan_usaha || '';
        kkForm.kepemilikan_hewan_ternak = row.kepemilikan_hewan_ternak || '';
        kkForm.kepemilikan_kendaraan_elektronik =
            row.kepemilikan_kendaraan_elektronik || '';
        kkForm.kepemilikan_shml = row.kepemilikan_shml || '';
        kkForm.kepemilikan_tanah_bidang = row.kepemilikan_tanah_bidang || '';
        kkForm.kepemilikan_tanah_sawah = row.kepemilikan_tanah_sawah || '';
        kkForm.tanaman = row.tanaman || '';
        kkForm.anggota = [];
    } else {
        isKkAssetsOpen.value = false;
        kkForm.reset();
        kkForm.nomor_kk = '';
        kkForm.dusun = props.daftarDusun?.[0] || '';
        kkForm.rt = '001';
        kkForm.rw = '001';
        kkForm.alamat = '';
        kkForm.status_kesejahteraan = 'non_prioritas';
        kkForm.status_kepemilikan_rumah = '';
        kkForm.kondisi_rumah = '';
        kkForm.jenis_listrik = '';
        kkForm.kamar_mandi = '';
        kkForm.penghasilan_bulanan = '';
        kkForm.kepemilikan_usaha = '';
        kkForm.kepemilikan_hewan_ternak = '';
        kkForm.kepemilikan_kendaraan_elektronik = '';
        kkForm.kepemilikan_shml = '';
        kkForm.kepemilikan_tanah_bidang = '';
        kkForm.kepemilikan_tanah_sawah = '';
        kkForm.tanaman = '';
        kkForm.anggota = [createEmptyKkMember('kepala_keluarga')];
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            initializeForm();
        }
    },
    { immediate: true },
);

const UNIQUE_ACTIVE_ROLES = {
    kepala_keluarga: 'Kepala Keluarga',
    istri: 'Istri',
};

const duplicateRoleErrorsByIndex = computed(() => {
    if (props.editingKk || !Array.isArray(kkForm.anggota)) {
        return {};
    }

    const seen = {};
    const errors = {};

    kkForm.anggota.forEach((member, idx) => {
        const role = member?.hubungan_keluarga || '';
        if (!UNIQUE_ACTIVE_ROLES[role]) {
            return;
        }
        if (seen[role] !== undefined) {
            const label = UNIQUE_ACTIVE_ROLES[role];
            errors[idx] =
                `Dalam 1 Kartu Keluarga tidak boleh terdapat lebih dari 1 ${label} aktif (sudah ditetapkan pada Anggota #${seen[role] + 1}).`;
        } else {
            seen[role] = idx;
        }
    });

    return errors;
});

const hasDuplicateRoleError = computed(
    () => Object.keys(duplicateRoleErrorsByIndex.value).length > 0,
);

function addKkMemberRow() {
    const hasKepala = kkForm.anggota.some(
        (m) => m.hubungan_keluarga === 'kepala_keluarga',
    );
    const hasIstri = kkForm.anggota.some(
        (m) => m.hubungan_keluarga === 'istri',
    );
    const nextHubungan = !hasKepala
        ? 'kepala_keluarga'
        : !hasIstri
          ? 'istri'
          : 'anak';
    kkForm.anggota.push(createEmptyKkMember(nextHubungan));
}

function removeKkMemberRow(index) {
    if (kkForm.anggota.length > 1) {
        kkForm.anggota.splice(index, 1);
    }
}

function submitKkForm() {
    if (!props.editingKk && hasDuplicateRoleError.value) {
        return;
    }
    if (!props.editingKk && Array.isArray(kkForm.anggota)) {
        kkForm.anggota.forEach((m) => normalizeMemberEducationFields(m));
    }
    if (props.editingKk) {
        kkForm.put(`/panel/kependudukan/kartu-keluarga/${props.editingKk.id}`, {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    } else {
        kkForm.post('/panel/kependudukan/kartu-keluarga', {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    }
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="
            editingKk
                ? 'Ubah Data Kartu Keluarga'
                : 'Tambah Kartu Keluarga Baru'
        "
        :max-width="editingKk ? '2xl' : '4xl'"
        @close="emit('close')"
    >
        <form
            id="form-kk"
            data-testid="form-kk"
            class="space-y-6"
            @submit.prevent="submitKkForm"
        >
            <!-- Bagian 1: Data Kartu Keluarga & Domisili -->
            <div
                :class="
                    editingKk
                        ? 'space-y-4'
                        : 'grid grid-cols-1 gap-4 sm:grid-cols-2'
                "
            >
                <div class="space-y-1.5">
                    <label
                        for="input-nomor-kk"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Nomor Kartu Keluarga (16 Digit)
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="input-nomor-kk"
                        v-model="kkForm.nomor_kk"
                        type="text"
                        maxlength="16"
                        inputmode="numeric"
                        data-testid="input-nomor-kk"
                        placeholder="Contoh: 7203080101260001"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    />
                    <p
                        v-if="kkForm.errors.nomor_kk"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ kkForm.errors.nomor_kk }}
                    </p>
                </div>

                <DusunCombobox
                    v-model="kkForm.dusun"
                    label="Dusun / Lingkungan"
                    :options="daftarDusun"
                    :error="kkForm.errors.dusun"
                    required
                />

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label
                            for="input-rt"
                            class="block text-sm font-medium text-slate-700"
                        >
                            RT <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="input-rt"
                            v-model="kkForm.rt"
                            type="text"
                            maxlength="5"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                        <p
                            v-if="kkForm.errors.rt"
                            class="text-xs font-medium text-red-600"
                        >
                            {{ kkForm.errors.rt }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="input-rw"
                            class="block text-sm font-medium text-slate-700"
                        >
                            RW <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="input-rw"
                            v-model="kkForm.rw"
                            type="text"
                            maxlength="5"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                        <p
                            v-if="kkForm.errors.rw"
                            class="text-xs font-medium text-red-600"
                        >
                            {{ kkForm.errors.rw }}
                        </p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="select-kk-dtsen"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Status Kesejahteraan Keluarga (DTSEN)
                        <span class="text-red-600">*</span>
                    </label>
                    <select
                        id="select-kk-dtsen"
                        v-model="kkForm.status_kesejahteraan"
                        data-testid="select-kk-dtsen"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option
                            v-for="opt in DTSEN_OPTIONS"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                    <p
                        v-if="kkForm.errors.status_kesejahteraan"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ kkForm.errors.status_kesejahteraan }}
                    </p>
                </div>

                <div
                    :class="
                        editingKk ? 'space-y-1.5' : 'space-y-1.5 sm:col-span-2'
                    "
                >
                    <label
                        for="input-alamat-kk"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Detail Alamat Jalan / Rumah
                    </label>
                    <textarea
                        id="input-alamat-kk"
                        v-model="kkForm.alamat"
                        rows="2"
                        placeholder="Contoh: Jl. Trans Palu-Donggala No. 12"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    />
                    <p
                        v-if="kkForm.errors.alamat"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ kkForm.errors.alamat }}
                    </p>
                </div>
            </div>

            <!-- Bagian 1B: Kondisi Hunian, Sosial-Ekonomi & Aset Keluarga (Collapsible) -->
            <div class="rounded-lg border border-slate-200 bg-slate-50/50">
                <button
                    type="button"
                    data-testid="toggle-kk-assets-section"
                    class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-800 transition-colors hover:bg-slate-100/70"
                    @click="isKkAssetsOpen = !isKkAssetsOpen"
                >
                    <div>
                        <span>
                            Kondisi Hunian, Sosial-Ekonomi &amp; Aset Keluarga
                        </span>
                        <span
                            class="ml-1.5 text-xs font-normal text-slate-500"
                        >
                            (Opsional)
                        </span>
                    </div>
                    <ChevronDown
                        v-if="isKkAssetsOpen"
                        class="h-4 w-4 text-slate-500"
                    />
                    <ChevronRight v-else class="h-4 w-4 text-slate-500" />
                </button>

                <div
                    v-if="isKkAssetsOpen"
                    data-testid="kk-assets-fields"
                    class="grid grid-cols-1 gap-4 border-t border-slate-200 p-4 sm:grid-cols-2"
                >
                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Status Kepemilikan Rumah
                        </label>
                        <select
                            v-model="kkForm.status_kepemilikan_rumah"
                            data-testid="select-kk-status-rumah"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >
                            <option value="">-- Pilih Status Rumah --</option>
                            <option
                                v-if="
                                    kkForm.status_kepemilikan_rumah &&
                                    !hasOptionValue(
                                        STATUS_RUMAH_FORM_OPTIONS,
                                        kkForm.status_kepemilikan_rumah,
                                    )
                                "
                                :value="kkForm.status_kepemilikan_rumah"
                            >
                                {{ kkForm.status_kepemilikan_rumah }}
                            </option>
                            <option
                                v-for="opt in STATUS_RUMAH_FORM_OPTIONS"
                                :key="opt"
                                :value="opt"
                            >
                                {{ opt }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Kondisi Bangunan Rumah
                        </label>
                        <select
                            v-model="kkForm.kondisi_rumah"
                            data-testid="select-kk-kondisi-rumah"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >
                            <option value="">
                                -- Pilih Kondisi Bangunan --
                            </option>
                            <option
                                v-if="
                                    kkForm.kondisi_rumah &&
                                    !hasOptionValue(
                                        KONDISI_RUMAH_FORM_OPTIONS,
                                        kkForm.kondisi_rumah,
                                    )
                                "
                                :value="kkForm.kondisi_rumah"
                            >
                                {{ kkForm.kondisi_rumah }}
                            </option>
                            <option
                                v-for="opt in KONDISI_RUMAH_FORM_OPTIONS"
                                :key="opt"
                                :value="opt"
                            >
                                {{ opt }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Jenis Listrik yang Digunakan
                        </label>
                        <input
                            v-model="kkForm.jenis_listrik"
                            type="text"
                            data-testid="input-kk-jenis-listrik"
                            placeholder="Contoh: PLS 450 watt / Manual 900 Watt / Nyalur"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Ketersediaan Kamar Mandi
                        </label>
                        <select
                            v-model="kkForm.kamar_mandi"
                            data-testid="select-kk-kamar-mandi"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        >
                            <option value="">-- Pilih --</option>
                            <option
                                v-if="
                                    kkForm.kamar_mandi &&
                                    !hasOptionValue(
                                        KAMAR_MANDI_FORM_OPTIONS,
                                        kkForm.kamar_mandi,
                                    )
                                "
                                :value="kkForm.kamar_mandi"
                            >
                                {{ kkForm.kamar_mandi }}
                            </option>
                            <option
                                v-for="opt in KAMAR_MANDI_FORM_OPTIONS"
                                :key="opt"
                                :value="opt"
                            >
                                {{ opt }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Penghasilan Rata-rata / Bulan
                        </label>
                        <input
                            v-model="kkForm.penghasilan_bulanan"
                            type="text"
                            data-testid="input-kk-penghasilan"
                            placeholder="Contoh: Rp 1.500.000"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Kepemilikan Usaha
                        </label>
                        <input
                            v-model="kkForm.kepemilikan_usaha"
                            type="text"
                            data-testid="input-kk-usaha"
                            placeholder="Contoh: Warung Sembako, Jual Kue"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Kepemilikan Hewan Ternak
                        </label>
                        <input
                            v-model="kkForm.kepemilikan_hewan_ternak"
                            type="text"
                            data-testid="input-kk-ternak"
                            placeholder="Contoh: Sapi Milik Sendiri (2), Ayam Kampung 15 ekor"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Kepemilikan Kendaraan &amp; Elektronik
                        </label>
                        <input
                            v-model="kkForm.kepemilikan_kendaraan_elektronik"
                            type="text"
                            data-testid="input-kk-kendaraan"
                            placeholder="Contoh: Motor 1, TV 1, HP 2, Kulkas 1"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>

                    <div class="grid grid-cols-3 gap-3 sm:col-span-2">
                        <div class="space-y-1.5">
                            <label
                                class="block text-xs font-medium text-slate-700"
                            >
                                Jumlah SHML (Sertifikat)
                            </label>
                            <input
                                v-model="kkForm.kepemilikan_shml"
                                type="text"
                                data-testid="input-kk-shml"
                                placeholder="Contoh: 1"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label
                                class="block text-xs font-medium text-slate-700"
                            >
                                Jumlah Tanah Bidang
                            </label>
                            <input
                                v-model="kkForm.kepemilikan_tanah_bidang"
                                type="text"
                                data-testid="input-kk-tanah-bidang"
                                placeholder="Contoh: 2"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label
                                class="block text-xs font-medium text-slate-700"
                            >
                                Kepemilikan Tanah Sawah
                            </label>
                            <input
                                v-model="kkForm.kepemilikan_tanah_sawah"
                                type="text"
                                data-testid="input-kk-tanah-sawah"
                                placeholder="Contoh: 1 Bidang"
                                class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5 sm:col-span-2">
                        <label
                            class="block text-xs font-medium text-slate-700"
                        >
                            Komoditas Tanaman Perkebunan
                        </label>
                        <input
                            v-model="kkForm.tanaman"
                            type="text"
                            data-testid="input-kk-tanaman"
                            placeholder="Contoh: Kelapa 50 Pohon, Salak 200 Pohon, Coklat 40 Pohon, Pisang 15 Pohon"
                            class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        />
                    </div>
                </div>
            </div>

            <!-- Bagian 2: Input Daftar Anggota Keluarga Dinamis (Khusus Saat Tambah KK Baru) -->
            <div
                v-if="!editingKk"
                data-testid="kk-members-repeater"
                class="space-y-3 border-t border-slate-200 pt-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <Users class="h-4 w-4 text-slate-600" />
                        <h3 class="text-sm font-semibold text-slate-900">
                            Daftar Anggota Keluarga ({{ kkForm.anggota.length }}
                            Orang)
                        </h3>
                    </div>

                    <button
                        type="button"
                        data-testid="btn-add-kk-member-row"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-3 text-xs font-medium text-blue-700 transition-colors hover:bg-blue-100"
                        @click="addKkMemberRow"
                    >
                        <UserPlus class="h-3.5 w-3.5" />
                        <span>+ Tambah Baris Anggota</span>
                    </button>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(member, idx) in kkForm.anggota"
                        :key="`kk-member-${idx}`"
                        :data-testid="`kk-member-card-${idx}`"
                        class="space-y-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3.5"
                    >
                        <div
                            class="flex items-center justify-between border-b border-slate-200/80 pb-2"
                        >
                            <span class="text-xs font-semibold text-slate-800">
                                Anggota #{{ idx + 1 }} —
                                {{ formatHubungan(member.hubungan_keluarga) }}
                            </span>

                            <button
                                v-if="kkForm.anggota.length > 1"
                                type="button"
                                :data-testid="`btn-remove-kk-member-${idx}`"
                                class="inline-flex items-center gap-1 text-xs font-medium text-red-600 hover:underline"
                                @click="removeKkMemberRow(idx)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span>Hapus Baris</span>
                            </button>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                        >
                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    NIK (16 Digit)
                                    <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model="member.nik"
                                    type="text"
                                    maxlength="16"
                                    inputmode="numeric"
                                    :data-testid="`input-kk-member-nik-${idx}`"
                                    placeholder="16 digit NIK"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                />
                                <p
                                    v-if="kkForm.errors[`anggota.${idx}.nik`]"
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{ kkForm.errors[`anggota.${idx}.nik`] }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Nama Lengkap
                                    <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model="member.nama_lengkap"
                                    type="text"
                                    :data-testid="`input-kk-member-nama-${idx}`"
                                    placeholder="Sesuai KTP/KK"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                />
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.nama_lengkap`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.nama_lengkap`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Hubungan Keluarga
                                    <span class="text-red-600">*</span>
                                </label>
                                <select
                                    v-model="member.hubungan_keluarga"
                                    :data-testid="`select-kk-member-hubungan-${idx}`"
                                    :class="[
                                        'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                        kkForm.errors[
                                            `anggota.${idx}.hubungan_keluarga`
                                        ] || duplicateRoleErrorsByIndex[idx]
                                            ? 'border-red-500'
                                            : 'border-slate-300',
                                    ]"
                                    @change="
                                        handleHubunganKeluargaChange(member)
                                    "
                                >
                                    <option
                                        v-for="opt in HUBUNGAN_OPTIONS"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </option>
                                </select>
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.hubungan_keluarga`
                                        ] || duplicateRoleErrorsByIndex[idx]
                                    "
                                    :data-testid="`error-kk-member-hubungan-${idx}`"
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.hubungan_keluarga`
                                        ] || duplicateRoleErrorsByIndex[idx]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Jenis Kelamin
                                    <span class="text-red-600">*</span>
                                </label>
                                <select
                                    v-model="member.jenis_kelamin"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                >
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Tempat Lahir
                                    <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model="member.tempat_lahir"
                                    type="text"
                                    :data-testid="`input-kk-member-tempat-lahir-${idx}`"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                />
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.tempat_lahir`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.tempat_lahir`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Tanggal Lahir
                                    <span class="text-red-600">*</span>
                                </label>
                                <input
                                    v-model="member.tanggal_lahir"
                                    type="date"
                                    :data-testid="`input-kk-member-tanggal-lahir-${idx}`"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                />
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.tanggal_lahir`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.tanggal_lahir`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Agama <span class="text-red-600">*</span>
                                </label>
                                <select
                                    v-model="member.agama"
                                    :data-testid="`select-kk-member-agama-${idx}`"
                                    :class="[
                                        'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                        kkForm.errors[`anggota.${idx}.agama`]
                                            ? 'border-red-500'
                                            : 'border-slate-300',
                                    ]"
                                >
                                    <option
                                        v-if="
                                            member.agama &&
                                            !hasOptionValue(
                                                AGAMA_OPTIONS,
                                                member.agama,
                                            )
                                        "
                                        :value="member.agama"
                                    >
                                        {{ member.agama }}
                                    </option>
                                    <option
                                        v-for="opt in AGAMA_OPTIONS"
                                        :key="opt"
                                        :value="opt"
                                    >
                                        {{ opt }}
                                    </option>
                                </select>
                                <p
                                    v-if="kkForm.errors[`anggota.${idx}.agama`]"
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{ kkForm.errors[`anggota.${idx}.agama`] }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Status Perkawinan
                                    <span class="text-red-600">*</span>
                                </label>
                                <select
                                    v-model="member.status_perkawinan"
                                    :data-testid="`select-kk-member-perkawinan-${idx}`"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                    @change="
                                        normalizeMemberEducationFields(member)
                                    "
                                >
                                    <option value="belum_kawin">
                                        Belum Kawin
                                    </option>
                                    <option value="kawin">Kawin</option>
                                    <option value="cerai_hidup">
                                        Cerai Hidup
                                    </option>
                                    <option value="cerai_mati">
                                        Cerai Mati
                                    </option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Pendidikan Terakhir
                                </label>
                                <select
                                    v-model="member.pendidikan"
                                    :data-testid="`select-kk-member-pendidikan-${idx}`"
                                    :class="[
                                        'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                        kkForm.errors[
                                            `anggota.${idx}.pendidikan`
                                        ]
                                            ? 'border-red-500'
                                            : 'border-slate-300',
                                    ]"
                                >
                                    <option value="">
                                        -- Pilih Pendidikan --
                                    </option>
                                    <option
                                        v-if="
                                            member.pendidikan &&
                                            !hasOptionValue(
                                                PENDIDIKAN_OPTIONS,
                                                member.pendidikan,
                                            )
                                        "
                                        :value="member.pendidikan"
                                    >
                                        {{ member.pendidikan }}
                                    </option>
                                    <option
                                        v-for="opt in PENDIDIKAN_OPTIONS"
                                        :key="opt"
                                        :value="opt"
                                    >
                                        {{ opt }}
                                    </option>
                                </select>
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.pendidikan`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.pendidikan`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Pekerjaan
                                </label>
                                <SelectWithOther
                                    v-model="member.pekerjaan"
                                    size="sm"
                                    :options="PEKERJAAN_OPTIONS"
                                    placeholder="-- Pilih Pekerjaan --"
                                    other-placeholder="Ketik pekerjaan..."
                                    :select-test-id="`select-kk-member-pekerjaan-${idx}`"
                                    :custom-input-test-id="`input-kk-member-pekerjaan-lainnya-${idx}`"
                                    :error="
                                        kkForm.errors[
                                            `anggota.${idx}.pekerjaan`
                                        ]
                                    "
                                    :maxlength="100"
                                />
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.pekerjaan`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.pekerjaan`
                                        ]
                                    }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Suku Bangsa
                                </label>
                                <SelectWithOther
                                    v-model="member.suku"
                                    size="sm"
                                    :options="SUKU_OPTIONS"
                                    placeholder="-- Pilih Suku --"
                                    other-placeholder="Ketik suku..."
                                    :select-test-id="`select-kk-member-suku-${idx}`"
                                    :custom-input-test-id="`input-kk-member-suku-lainnya-${idx}`"
                                    :error="kkForm.errors[`anggota.${idx}.suku`]"
                                    :maxlength="50"
                                />
                                <p
                                    v-if="kkForm.errors[`anggota.${idx}.suku`]"
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{ kkForm.errors[`anggota.${idx}.suku`] }}
                                </p>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Kewarganegaraan
                                </label>
                                <select
                                    v-model="member.kewarganegaraan"
                                    :data-testid="`select-kk-member-wn-${idx}`"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                                >
                                    <option value="WNI">WNI</option>
                                    <option value="WNA">WNA</option>
                                </select>
                            </div>

                            <div class="space-y-1">
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                >
                                    Kepesertaan BPJS
                                </label>
                                <select
                                    v-model="member.jenis_bpjs"
                                    :data-testid="`select-kk-member-bpjs-${idx}`"
                                    :class="[
                                        'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                        kkForm.errors[
                                            `anggota.${idx}.jenis_bpjs`
                                        ]
                                            ? 'border-red-500'
                                            : 'border-slate-300',
                                    ]"
                                >
                                    <option value="">-- Pilih BPJS --</option>
                                    <option
                                        v-if="
                                            member.jenis_bpjs &&
                                            !hasOptionValue(
                                                BPJS_FORM_OPTIONS,
                                                member.jenis_bpjs,
                                            )
                                        "
                                        :value="member.jenis_bpjs"
                                    >
                                        {{ member.jenis_bpjs }}
                                    </option>
                                    <option
                                        v-for="opt in BPJS_FORM_OPTIONS"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </option>
                                </select>
                                <p
                                    v-if="
                                        kkForm.errors[
                                            `anggota.${idx}.jenis_bpjs`
                                        ]
                                    "
                                    class="text-[11px] font-medium text-red-600"
                                >
                                    {{
                                        kkForm.errors[
                                            `anggota.${idx}.jenis_bpjs`
                                        ]
                                    }}
                                </p>
                            </div>

                            <template v-if="isAnakBelumKawin(member)">
                                <div class="space-y-1">
                                    <label
                                        class="block text-xs font-medium text-slate-700"
                                    >
                                        Peserta Bantuan Pendidikan
                                    </label>
                                    <select
                                        v-model="member.peserta_kip_pip"
                                        :data-testid="`select-kk-member-kip-${idx}`"
                                        :class="[
                                            'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                            kkForm.errors[
                                                `anggota.${idx}.peserta_kip_pip`
                                            ]
                                                ? 'border-red-500'
                                                : 'border-slate-300',
                                        ]"
                                    >
                                        <option value="">
                                            -- Tidak / Belum --
                                        </option>
                                        <option
                                            v-if="
                                                member.peserta_kip_pip &&
                                                !hasOptionValue(
                                                    KIP_PIP_FORM_OPTIONS,
                                                    member.peserta_kip_pip,
                                                )
                                            "
                                            :value="member.peserta_kip_pip"
                                        >
                                            {{ member.peserta_kip_pip }}
                                        </option>
                                        <option
                                            v-for="opt in KIP_PIP_FORM_OPTIONS"
                                            :key="opt.value"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                    <p
                                        v-if="
                                            kkForm.errors[
                                                `anggota.${idx}.peserta_kip_pip`
                                            ]
                                        "
                                        class="text-[11px] font-medium text-red-600"
                                    >
                                        {{
                                            kkForm.errors[
                                                `anggota.${idx}.peserta_kip_pip`
                                            ]
                                        }}
                                    </p>
                                </div>

                                <div class="space-y-1 sm:col-span-2">
                                    <label
                                        class="block text-xs font-medium text-slate-700"
                                    >
                                        Kelas Sekolah Saat Ini (Khusus Anak
                                        Sekolah)
                                    </label>
                                    <select
                                        v-model="member.kelas_sekolah"
                                        :data-testid="`select-kk-member-kelas-${idx}`"
                                        :class="[
                                            'h-9 w-full rounded-md border bg-white px-2.5 text-xs text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                                            kkForm.errors[
                                                `anggota.${idx}.kelas_sekolah`
                                            ]
                                                ? 'border-red-500'
                                                : 'border-slate-300',
                                        ]"
                                        @change="
                                            handleKelasSekolahChange(member)
                                        "
                                    >
                                        <option value="">
                                            -- Tidak Sedang Sekolah / Sudah
                                            Lulus --
                                        </option>
                                        <option
                                            v-if="
                                                member.kelas_sekolah &&
                                                !hasOptionValue(
                                                    KELAS_SEKOLAH_OPTIONS,
                                                    member.kelas_sekolah,
                                                )
                                            "
                                            :value="member.kelas_sekolah"
                                        >
                                            {{ member.kelas_sekolah }}
                                        </option>
                                        <optgroup
                                            v-for="group in KELAS_SEKOLAH_GROUPS"
                                            :key="group.label"
                                            :label="group.label"
                                        >
                                            <option
                                                v-for="opt in group.options"
                                                :key="opt"
                                                :value="opt"
                                            >
                                                {{ opt }}
                                            </option>
                                        </optgroup>
                                    </select>
                                    <p
                                        v-if="
                                            kkForm.errors[
                                                `anggota.${idx}.kelas_sekolah`
                                            ]
                                        "
                                        class="text-[11px] font-medium text-red-600"
                                    >
                                        {{
                                            kkForm.errors[
                                                `anggota.${idx}.kelas_sekolah`
                                            ]
                                        }}
                                    </p>
                                    <p
                                        v-if="hasActiveKelasSekolah(member)"
                                        :data-testid="`note-auto-pendidikan-kk-${idx}`"
                                        class="text-[11px] text-slate-500"
                                    >
                                        Pendidikan terakhir saat ini:
                                        <span
                                            class="font-medium text-slate-700"
                                        >
                                            {{
                                                member.pendidikan ||
                                                'Belum dipilih'
                                            }}
                                        </span>
                                        (disarankan otomatis saat kelas dipilih
                                        dan tetap dapat diubah manual).
                                    </p>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <template #footer>
            <BaseButton variant="secondary" @click="emit('close')">
                Batal
            </BaseButton>
            <BaseButton
                type="submit"
                form="form-kk"
                variant="primary"
                :disabled="(!editingKk && hasDuplicateRoleError) || kkForm.processing"
                :loading="kkForm.processing"
                data-testid="submit-kk-btn"
            >
                {{
                    editingKk ? 'Simpan Perubahan KK' : 'Simpan KK & Anggota'
                }}
            </BaseButton>
        </template>
    </BaseModal>
</template>
