<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import {
    HUBUNGAN_OPTIONS,
    handleHubunganKeluargaChange,
    hasActiveKelasSekolah,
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
    kartuKeluargaOptions: {
        type: Array,
        default: () => [],
    },
});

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
        pendudukForm.kartu_keluarga_id =
            kkObj?.id || props.kartuKeluargaOptions?.[0]?.id || '';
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
                class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 sm:col-span-2"
            >
                Kartu Keluarga Tujuan:
                <span class="font-semibold tabular-nums text-slate-900">
                    {{ targetKk.nomor_kk }}
                </span>
                <span class="text-slate-500">({{ targetKk.dusun }})</span>
            </div>

            <div v-else class="space-y-1.5 sm:col-span-2">
                <label
                    for="select-kk"
                    class="block text-sm font-medium text-slate-700"
                >
                    Kartu Keluarga (KK)
                    <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-kk"
                    v-model="pendudukForm.kartu_keluarga_id"
                    data-testid="select-kk"
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">-- Pilih Kartu Keluarga --</option>
                    <option
                        v-for="kkOpt in kartuKeluargaOptions"
                        :key="kkOpt.id"
                        :value="kkOpt.id"
                    >
                        {{
                            kkOpt.label || `${kkOpt.nomor_kk} (${kkOpt.dusun})`
                        }}
                    </option>
                </select>
                <p
                    v-if="pendudukForm.errors.kartu_keluarga_id"
                    class="text-xs font-medium text-red-600"
                >
                    {{ pendudukForm.errors.kartu_keluarga_id }}
                </p>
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
                    for="input-agama"
                    class="block text-sm font-medium text-slate-700"
                >
                    Agama <span class="text-red-600">*</span>
                </label>
                <input
                    id="input-agama"
                    v-model="pendudukForm.agama"
                    type="text"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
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
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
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
            </div>

            <div
                v-if="!hasActiveKelasSekolah(pendudukForm)"
                class="space-y-1.5"
            >
                <label
                    for="input-pendidikan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Pendidikan Terakhir
                </label>
                <input
                    id="input-pendidikan"
                    v-model="pendudukForm.pendidikan"
                    type="text"
                    data-testid="input-pendidikan"
                    placeholder="Contoh: SLTA/Sederajat"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-pekerjaan"
                    class="block text-sm font-medium text-slate-700"
                >
                    Pekerjaan
                </label>
                <input
                    id="input-pekerjaan"
                    v-model="pendudukForm.pekerjaan"
                    type="text"
                    placeholder="Contoh: Petani/Pekebun"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-suku"
                    class="block text-sm font-medium text-slate-700"
                >
                    Suku Bangsa
                </label>
                <input
                    id="input-suku"
                    v-model="pendudukForm.suku"
                    type="text"
                    data-testid="input-suku"
                    placeholder="Contoh: Kaili / Bugis"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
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
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="">-- Pilih Jenis BPJS --</option>
                    <option value="Pemerintah">Pemerintah (PBI)</option>
                    <option value="Mandiri">Mandiri</option>
                    <option value="Tidak Ada">Tidak Ada</option>
                </select>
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
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                    >
                        <option value="">-- Tidak / Belum --</option>
                        <option value="Tidak">Tidak</option>
                        <option value="PIP">PIP</option>
                        <option value="KIP">KIP</option>
                    </select>
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label
                        for="input-kelas-sekolah"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Kelas Sekolah Saat Ini (Khusus Anak Sekolah)
                    </label>
                    <input
                        id="input-kelas-sekolah"
                        v-model="pendudukForm.kelas_sekolah"
                        type="text"
                        data-testid="input-kelas-sekolah"
                        placeholder="Contoh: PAUD / TK / 4 SD / 2 SMP / 1 SMA (Kosongkan jika sudah lulus)"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                        @input="normalizeMemberEducationFields(pendudukForm)"
                    />
                    <p
                        v-if="hasActiveKelasSekolah(pendudukForm)"
                        data-testid="note-auto-pendidikan-penduduk"
                        class="text-xs text-slate-500"
                    >
                        Pendidikan terakhir otomatis tercatat:
                        <span class="font-medium text-slate-700">
                            {{
                                pendudukForm.pendidikan ||
                                'Sesuai jenjang kelas'
                            }}
                        </span>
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
                :loading="pendudukForm.processing"
                data-testid="submit-penduduk-btn"
            >
                Simpan Penduduk
            </BaseButton>
        </template>
    </BaseModal>
</template>
