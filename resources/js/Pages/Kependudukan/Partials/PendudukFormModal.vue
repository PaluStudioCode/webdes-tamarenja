<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import SelectWithOther from './SelectWithOther.vue';
import {
    AGAMA_OPTIONS,
    BPJS_FORM_OPTIONS,
    HUBUNGAN_OPTIONS,
    KELAS_SEKOLAH_GROUPS,
    KELAS_SEKOLAH_OPTIONS,
    KIP_PIP_FORM_OPTIONS,
    PEKERJAAN_OPTIONS,
    PENDIDIKAN_OPTIONS,
    SUKU_OPTIONS,
    handleHubunganKeluargaChange,
    handleKelasSekolahChange,
    hasActiveKelasSekolah,
    hasOptionValue,
    isAnakBelumKawin,
    normalizeMemberEducationFields,
} from './kependudukanConstants';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingPenduduk: {
        type: Object,
        default: null,
    },
    targetKk: {
        type: Object,
        default: null,
    },
    kkMembers: {
        type: Array,
        default: () => [],
    },
});

const UNIQUE_ACTIVE_ROLES = {
    kepala_keluarga: 'Kepala Keluarga',
    istri: 'Istri',
};

const emit = defineEmits(['close']);

const pendudukForm = useForm({
    kartu_keluarga_id: '',
    nik: '',
    nama_lengkap: '',
    tempat_lahir: '',
    tanggal_lahir: '',
    jenis_kelamin: 'L',
    agama: 'Islam',
    suku: '',
    kewarganegaraan: 'WNI',
    pendidikan: '',
    peserta_kip_pip: '',
    kelas_sekolah: '',
    pekerjaan: '',
    status_perkawinan: 'kawin',
    hubungan_keluarga: 'anak',
    jenis_bpjs: '',
    status_kependudukan: 'aktif',
});

function initializeForm() {
    pendudukForm.clearErrors();
    const row = props.editingPenduduk;
    if (row) {
        pendudukForm.kartu_keluarga_id = row.kartu_keluarga_id || '';
        pendudukForm.nik = row.nik || '';
        pendudukForm.nama_lengkap = row.nama_lengkap || '';
        pendudukForm.tempat_lahir = row.tempat_lahir || '';
        pendudukForm.tanggal_lahir = row.tanggal_lahir || '';
        pendudukForm.jenis_kelamin = row.jenis_kelamin || 'L';
        pendudukForm.agama = row.agama || 'Islam';
        pendudukForm.suku = row.suku || '';
        pendudukForm.kewarganegaraan = row.kewarganegaraan || 'WNI';
        pendudukForm.pendidikan = row.pendidikan || '';
        pendudukForm.peserta_kip_pip = row.peserta_kip_pip || '';
        pendudukForm.kelas_sekolah = row.kelas_sekolah || '';
        pendudukForm.pekerjaan = row.pekerjaan || '';
        pendudukForm.status_perkawinan = row.status_perkawinan || 'kawin';
        pendudukForm.hubungan_keluarga = row.hubungan_keluarga || 'lainnya';
        pendudukForm.jenis_bpjs = row.jenis_bpjs || '';
        pendudukForm.status_kependudukan = row.status_kependudukan || 'aktif';
    } else {
        pendudukForm.reset();
        const kkObj = props.targetKk;
        pendudukForm.kartu_keluarga_id = kkObj?.id || '';
        pendudukForm.jenis_kelamin = 'L';
        pendudukForm.agama = 'Islam';
        pendudukForm.suku = '';
        pendudukForm.kewarganegaraan = 'WNI';
        pendudukForm.peserta_kip_pip = '';
        pendudukForm.kelas_sekolah = '';
        pendudukForm.jenis_bpjs = '';
        pendudukForm.status_perkawinan = 'belum_kawin';
        pendudukForm.hubungan_keluarga = kkObj?.kepala_keluarga
            ? 'anak'
            : 'kepala_keluarga';
        pendudukForm.status_kependudukan = 'aktif';
    }
}

const duplicateRoleConflict = computed(() => {
    const role = pendudukForm.hubungan_keluarga;
    const status = pendudukForm.status_kependudukan || 'aktif';
    if (status !== 'aktif' || !UNIQUE_ACTIVE_ROLES[role]) {
        return '';
    }

    const members =
        props.kkMembers.length > 0
            ? props.kkMembers
            : props.targetKk?.anggota || [];
    const currentId = props.editingPenduduk?.id ?? null;

    const holder = members.find(
        (m) =>
            m.hubungan_keluarga === role &&
            m.status_kependudukan === 'aktif' &&
            (currentId === null || Number(m.id) !== Number(currentId)),
    );

    if (!holder) {
        return '';
    }

    const label = UNIQUE_ACTIVE_ROLES[role];
    return `Dalam 1 Kartu Keluarga tidak boleh terdapat lebih dari 1 ${label} aktif. Saat ini ${label} aktif pada KK ini adalah ${holder.nama_lengkap} (NIK: ${holder.nik}).`;
});

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            initializeForm();
        }
    },
    { immediate: true },
);

function submitPendudukForm() {
    if (duplicateRoleConflict.value) {
        return;
    }
    normalizeMemberEducationFields(pendudukForm);
    if (props.editingPenduduk) {
        pendudukForm.put(
            `/panel/kependudukan/penduduk/${props.editingPenduduk.id}`,
            {
                preserveScroll: true,
                onSuccess: () => emit('close'),
            },
        );
    } else {
        pendudukForm.post('/panel/kependudukan/penduduk', {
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
            editingPenduduk
                ? 'Ubah Biodata Penduduk'
                : 'Tambah Anggota Keluarga'
        "
        max-width="2xl"
        @close="emit('close')"
    >
        <form
            id="form-penduduk"
            data-testid="form-penduduk"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2"
            @submit.prevent="submitPendudukForm"
        >
            <div
                v-if="!editingPenduduk && targetKk"
                data-testid="target-kk-banner"
                class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 sm:col-span-2"
            >
                Kartu Keluarga Tujuan:
                <span class="font-semibold tabular-nums text-slate-900">
                    {{ targetKk.nomor_kk }}
                </span>
                <span class="text-slate-500">({{ targetKk.dusun }})</span>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-nik"
                    class="block text-sm font-medium text-slate-700"
                >
                    NIK (16 Digit) <span class="text-red-600">*</span>
                </label>
                <input
                    id="input-nik"
                    v-model="pendudukForm.nik"
                    type="text"
                    maxlength="16"
                    inputmode="numeric"
                    data-testid="input-nik"
                    placeholder="16 digit NIK"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="pendudukForm.errors.nik"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.nik }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-nama-lengkap"
                    class="block text-sm font-medium text-slate-700"
                >
                    Nama Lengkap <span class="text-red-600">*</span>
                </label>
                <input
                    id="input-nama-lengkap"
                    v-model="pendudukForm.nama_lengkap"
                    type="text"
                    data-testid="input-nama-lengkap"
                    placeholder="Sesuai KTP/KK"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="pendudukForm.errors.nama_lengkap"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.nama_lengkap }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-tempat-lahir"
                    class="block text-sm font-medium text-slate-700"
                >
                    Tempat Lahir <span class="text-red-600">*</span>
                </label>
                <input
                    id="input-tempat-lahir"
                    v-model="pendudukForm.tempat_lahir"
                    type="text"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="pendudukForm.errors.tempat_lahir"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.tempat_lahir }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-tanggal-lahir"
                    class="block text-sm font-medium text-slate-700"
                >
                    Tanggal Lahir <span class="text-red-600">*</span>
                </label>
                <input
                    id="input-tanggal-lahir"
                    v-model="pendudukForm.tanggal_lahir"
                    type="date"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="pendudukForm.errors.tanggal_lahir"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.tanggal_lahir }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-jk"
                    class="block text-sm font-medium text-slate-700"
                >
                    Jenis Kelamin <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-jk"
                    v-model="pendudukForm.jenis_kelamin"
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="L">Laki-laki (L)</option>
                    <option value="P">Perempuan (P)</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-agama"
                    class="block text-sm font-medium text-slate-700"
                >
                    Agama <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-agama"
                    v-model="pendudukForm.agama"
                    data-testid="select-agama"
                    :class="[
                        'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                        pendudukForm.errors.agama
                            ? 'border-red-500'
                            : 'border-slate-300',
                    ]"
                >
                    <option
                        v-if="
                            pendudukForm.agama &&
                            !hasOptionValue(AGAMA_OPTIONS, pendudukForm.agama)
                        "
                        :value="pendudukForm.agama"
                    >
                        {{ pendudukForm.agama }}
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
                    v-if="pendudukForm.errors.agama"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.agama }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-perkawinan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Status Perkawinan <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-perkawinan"
                    v-model="pendudukForm.status_perkawinan"
                    data-testid="select-perkawinan"
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    @change="normalizeMemberEducationFields(pendudukForm)"
                >
                    <option value="belum_kawin">Belum Kawin</option>
                    <option value="kawin">Kawin</option>
                    <option value="cerai_hidup">Cerai Hidup</option>
                    <option value="cerai_mati">Cerai Mati</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-hubungan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Hubungan dalam Keluarga
                    <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-hubungan"
                    v-model="pendudukForm.hubungan_keluarga"
                    data-testid="select-hubungan"
                    :class="[
                        'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                        pendudukForm.errors.hubungan_keluarga ||
                        duplicateRoleConflict
                            ? 'border-red-500'
                            : 'border-slate-300',
                    ]"
                    @change="handleHubunganKeluargaChange(pendudukForm)"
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
                        pendudukForm.errors.hubungan_keluarga ||
                        duplicateRoleConflict
                    "
                    data-testid="error-hubungan-keluarga"
                    class="text-xs font-medium text-red-600"
                >
                    {{
                        pendudukForm.errors.hubungan_keluarga ||
                        duplicateRoleConflict
                    }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-pendidikan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Pendidikan Terakhir
                </label>
                <select
                    id="select-pendidikan"
                    v-model="pendudukForm.pendidikan"
                    data-testid="select-pendidikan"
                    :class="[
                        'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                        pendudukForm.errors.pendidikan
                            ? 'border-red-500'
                            : 'border-slate-300',
                    ]"
                >
                    <option value="">-- Pilih Pendidikan Terakhir --</option>
                    <option
                        v-if="
                            pendudukForm.pendidikan &&
                            !hasOptionValue(
                                PENDIDIKAN_OPTIONS,
                                pendudukForm.pendidikan,
                            )
                        "
                        :value="pendudukForm.pendidikan"
                    >
                        {{ pendudukForm.pendidikan }}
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
                    v-if="pendudukForm.errors.pendidikan"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.pendidikan }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-pekerjaan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Pekerjaan
                </label>
                <SelectWithOther
                    id="select-pekerjaan"
                    v-model="pendudukForm.pekerjaan"
                    :options="PEKERJAAN_OPTIONS"
                    placeholder="-- Pilih Pekerjaan --"
                    other-placeholder="Ketik nama pekerjaan..."
                    select-test-id="select-pekerjaan"
                    custom-input-test-id="input-pekerjaan-lainnya"
                    :error="pendudukForm.errors.pekerjaan"
                    :maxlength="100"
                />
                <p
                    v-if="pendudukForm.errors.pekerjaan"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.pekerjaan }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-suku"
                    class="block text-sm font-medium text-slate-700"
                >
                    Suku Bangsa
                </label>
                <SelectWithOther
                    id="select-suku"
                    v-model="pendudukForm.suku"
                    :options="SUKU_OPTIONS"
                    placeholder="-- Pilih Suku Bangsa --"
                    other-placeholder="Ketik nama suku bangsa..."
                    select-test-id="select-suku"
                    custom-input-test-id="input-suku-lainnya"
                    :error="pendudukForm.errors.suku"
                    :maxlength="50"
                />
                <p
                    v-if="pendudukForm.errors.suku"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.suku }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-kewarganegaraan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Kewarganegaraan
                </label>
                <select
                    id="select-kewarganegaraan"
                    v-model="pendudukForm.kewarganegaraan"
                    data-testid="select-kewarganegaraan"
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="WNI">WNI</option>
                    <option value="WNA">WNA</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label
                    for="select-jenis-bpjs"
                    class="block text-sm font-medium text-slate-700"
                >
                    Kepesertaan BPJS Kesehatan
                </label>
                <select
                    id="select-jenis-bpjs"
                    v-model="pendudukForm.jenis_bpjs"
                    data-testid="select-jenis-bpjs"
                    :class="[
                        'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                        pendudukForm.errors.jenis_bpjs
                            ? 'border-red-500'
                            : 'border-slate-300',
                    ]"
                >
                    <option value="">-- Pilih Jenis BPJS --</option>
                    <option
                        v-if="
                            pendudukForm.jenis_bpjs &&
                            !hasOptionValue(
                                BPJS_FORM_OPTIONS,
                                pendudukForm.jenis_bpjs,
                            )
                        "
                        :value="pendudukForm.jenis_bpjs"
                    >
                        {{ pendudukForm.jenis_bpjs }}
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
                    v-if="pendudukForm.errors.jenis_bpjs"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.jenis_bpjs }}
                </p>
            </div>

            <template v-if="isAnakBelumKawin(pendudukForm)">
                <div class="space-y-1.5">
                    <label
                        for="select-peserta-kip-pip"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Peserta Bantuan Pendidikan
                    </label>
                    <select
                        id="select-peserta-kip-pip"
                        v-model="pendudukForm.peserta_kip_pip"
                        data-testid="select-peserta-kip-pip"
                        :class="[
                            'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                            pendudukForm.errors.peserta_kip_pip
                                ? 'border-red-500'
                                : 'border-slate-300',
                        ]"
                    >
                        <option value="">-- Tidak / Belum --</option>
                        <option
                            v-if="
                                pendudukForm.peserta_kip_pip &&
                                !hasOptionValue(
                                    KIP_PIP_FORM_OPTIONS,
                                    pendudukForm.peserta_kip_pip,
                                )
                            "
                            :value="pendudukForm.peserta_kip_pip"
                        >
                            {{ pendudukForm.peserta_kip_pip }}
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
                        v-if="pendudukForm.errors.peserta_kip_pip"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ pendudukForm.errors.peserta_kip_pip }}
                    </p>
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label
                        for="select-kelas-sekolah"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Kelas Sekolah Saat Ini (Khusus Anak Sekolah)
                    </label>
                    <select
                        id="select-kelas-sekolah"
                        v-model="pendudukForm.kelas_sekolah"
                        data-testid="select-kelas-sekolah"
                        :class="[
                            'h-10 w-full rounded-md border bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700',
                            pendudukForm.errors.kelas_sekolah
                                ? 'border-red-500'
                                : 'border-slate-300',
                        ]"
                        @change="handleKelasSekolahChange(pendudukForm)"
                    >
                        <option value="">
                            -- Tidak Sedang Sekolah / Sudah Lulus --
                        </option>
                        <option
                            v-if="
                                pendudukForm.kelas_sekolah &&
                                !hasOptionValue(
                                    KELAS_SEKOLAH_OPTIONS,
                                    pendudukForm.kelas_sekolah,
                                )
                            "
                            :value="pendudukForm.kelas_sekolah"
                        >
                            {{ pendudukForm.kelas_sekolah }}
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
                        v-if="pendudukForm.errors.kelas_sekolah"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ pendudukForm.errors.kelas_sekolah }}
                    </p>
                    <p
                        v-if="hasActiveKelasSekolah(pendudukForm)"
                        data-testid="note-auto-pendidikan-penduduk"
                        class="text-xs text-slate-500"
                    >
                        Pendidikan terakhir saat ini:
                        <span class="font-medium text-slate-700">
                            {{
                                pendudukForm.pendidikan ||
                                'Belum dipilih'
                            }}
                        </span>
                        (disarankan otomatis saat kelas dipilih dan tetap dapat
                        diubah manual).
                    </p>
                </div>
            </template>
        </form>

        <template #footer>
            <BaseButton variant="secondary" @click="emit('close')">
                Batal
            </BaseButton>
            <BaseButton
                type="submit"
                form="form-penduduk"
                variant="primary"
                :disabled="Boolean(duplicateRoleConflict) || pendudukForm.processing"
                :loading="pendudukForm.processing"
                data-testid="submit-penduduk-btn"
            >
                Simpan Penduduk
            </BaseButton>
        </template>
    </BaseModal>
</template>
