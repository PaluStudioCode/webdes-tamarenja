<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Building2, ImagePlus, Plus, Save, Trash2 } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({
    profil: {
        type: Object,
        default: () => ({}),
    },
});

const pengaturanTabs = [
    {
        key: 'profil-desa',
        label: 'Profil & Kop',
        href: '/panel/pengaturan/profil-desa',
    },
    { key: 'sotk', label: 'SOTK', href: '/panel/pengaturan/sotk' },
    { key: 'ppid', label: 'Dokumen PPID', href: '/panel/pengaturan/ppid' },
    {
        key: 'pengguna',
        label: 'Pengguna',
        href: '/panel/pengaturan/pengguna',
    },
    { key: 'backup', label: 'Backup Data', href: '/panel/pengaturan/backup' },
];

const defaultSdgsGoals = [
    { nomor: 1, judul: 'Desa Tanpa Kemiskinan', skor: '72,40' },
    { nomor: 2, judul: 'Desa Tanpa Kelaparan', skor: '76,80' },
    { nomor: 3, judul: 'Desa Sehat dan Sejahtera', skor: '74,20' },
    { nomor: 4, judul: 'Pendidikan Desa Berkualitas', skor: '69,50' },
    { nomor: 5, judul: 'Keterlibatan Perempuan Desa', skor: '66,30' },
    { nomor: 6, judul: 'Desa Layak Air Bersih dan Sanitasi', skor: '71,60' },
    { nomor: 7, judul: 'Desa Berenergi Bersih dan Terbarukan', skor: '82,10' },
    { nomor: 8, judul: 'Pertumbuhan Ekonomi Desa Merata', skor: '79,40' },
    { nomor: 9, judul: 'Infrastruktur dan Inovasi Desa', skor: '68,75' },
    { nomor: 10, judul: 'Desa Tanpa Kesenjangan', skor: '70,20' },
    { nomor: 11, judul: 'Kawasan Permukiman Desa Aman dan Nyaman', skor: '73,15' },
    { nomor: 12, judul: 'Konsumsi dan Produksi Desa Sadar Lingkungan', skor: '65,40' },
    { nomor: 13, judul: 'Desa Tanggap Perubahan Iklim', skor: '61,20' },
    { nomor: 14, judul: 'Desa Peduli Lingkungan Laut', skor: '0,00' },
    { nomor: 15, judul: 'Desa Peduli Lingkungan Darat', skor: '75,60' },
    { nomor: 16, judul: 'Desa Damai Berkeadilan', skor: '81,30' },
    { nomor: 17, judul: 'Kemitraan untuk Pembangunan Desa', skor: '64,90' },
    { nomor: 18, judul: 'Kelembagaan Desa Dinamis dan Budaya Desa Adaptif', skor: '84,50' },
];

function buildInitialSdgsGoals(storedGoals) {
    const list = Array.isArray(storedGoals) ? storedGoals : [];
    return defaultSdgsGoals.map((def, idx) => {
        const match =
            list.find((g) => Number(g?.nomor) === def.nomor) || list[idx];
        return {
            nomor: def.nomor,
            judul: def.judul,
            skor: match?.skor ? String(match.skor) : def.skor,
        };
    });
}

const formState = ref({
    nama_desa: props.profil?.nama_desa || 'Tamarenja',
    kode_desa_surat: props.profil?.kode_desa_surat || 'DS-TMR',
    kecamatan: props.profil?.kecamatan || 'Sindue Tobata',
    kabupaten: props.profil?.kabupaten || 'Donggala',
    provinsi: props.profil?.provinsi || 'Sulawesi Tengah',
    kode_wilayah: props.profil?.kode_wilayah || '',
    daftar_dusun:
        Array.isArray(props.profil?.daftar_dusun) &&
        props.profil.daftar_dusun.length > 0
            ? [...props.profil.daftar_dusun]
            : ['Dusun I'],
    alamat_kantor: props.profil?.alamat_kantor || '',
    jam_pelayanan: props.profil?.jam_pelayanan || '',
    email_desa: props.profil?.email_desa || '',
    no_wa_pelayanan: props.profil?.no_wa_pelayanan || '',
    nama_kepala_desa: props.profil?.nama_kepala_desa || '',
    nip_kepala_desa: props.profil?.nip_kepala_desa || '',
    sambutan_kepala_desa: props.profil?.sambutan_kepala_desa || '',
    nama_sekdes: props.profil?.nama_sekdes || '',
    nip_sekdes: props.profil?.nip_sekdes || '',
    visi: props.profil?.visi || '',
    misi:
        Array.isArray(props.profil?.misi) && props.profil.misi.length > 0
            ? [...props.profil.misi]
            : [''],
    sejarah_singkat: props.profil?.sejarah_singkat || '',
    potensi_unggulan: props.profil?.potensi_unggulan || '',
    indikator_desa: {
        idm: {
            status: props.profil?.indikator_desa?.idm?.status || 'Desa Maju',
            skor: props.profil?.indikator_desa?.idm?.skor || '0,7143',
            iks: props.profil?.indikator_desa?.idm?.iks || '0,8214',
            ike: props.profil?.indikator_desa?.idm?.ike || '0,7550',
            ikl: props.profil?.indikator_desa?.idm?.ikl || '0,5667',
            indeks_desa_skor:
                props.profil?.indikator_desa?.idm?.indeks_desa_skor || '74,20',
        },
        podeskel: {
            tingkat_perkembangan:
                props.profil?.indikator_desa?.podeskel?.tingkat_perkembangan ||
                'Desa Swasembada',
            tipologi:
                props.profil?.indikator_desa?.podeskel?.tipologi ||
                'Perkebunan & Irigasi',
            fasilitas_kesehatan:
                props.profil?.indikator_desa?.podeskel?.fasilitas_kesehatan ||
                'Poskesdes & 3 Posyandu Dusun',
            fasilitas_pendidikan:
                props.profil?.indikator_desa?.podeskel?.fasilitas_pendidikan ||
                'PAUD/TK & SD Negeri Tamarenja',
            modal_sosial:
                props.profil?.indikator_desa?.podeskel?.modal_sosial ||
                'Percontohan Nasional Kemendes (2015)',
            komoditas_utama:
                props.profil?.indikator_desa?.podeskel?.komoditas_utama ||
                'Kebun Salak Tamarenja seluas 300–350 Ha',
            akses_pasar:
                props.profil?.indikator_desa?.podeskel?.akses_pasar ||
                'Pemasaran lintas provinsi (Sulbar, Sulsel, Sulteng, Sulut)',
            potensi_ekonomi:
                props.profil?.indikator_desa?.podeskel?.potensi_ekonomi ||
                'Potensi agrowisata petik buah perbukitan',
            topografi:
                props.profil?.indikator_desa?.podeskel?.topografi ||
                'Topografi 100–300 mdpl diapit dua sungai alami',
            sumber_air:
                props.profil?.indikator_desa?.podeskel?.sumber_air ||
                'Daerah Irigasi (D.I) Sinente & Katandona',
            akses_wilayah:
                props.profil?.indikator_desa?.podeskel?.akses_wilayah ||
                'Akses 3 dusun: Katandona, Sinente, Irigasi',
        },
        sdgs: {
            skor_total:
                props.profil?.indikator_desa?.sdgs?.skor_total || '64,85',
            goals: buildInitialSdgsGoals(
                props.profil?.indikator_desa?.sdgs?.goals,
            ),
        },
    },
    tahun_anggaran_aktif: Number(
        props.profil?.tahun_anggaran_aktif || new Date().getFullYear(),
    ),
    logo_desa: null,
    foto_kepala_desa: null,
});

const logoPreviewUrl = ref(props.profil?.logo_url || null);
const fotoKadesPreviewUrl = ref(props.profil?.foto_kepala_desa_url || null);
const formErrors = ref({});
const isSubmitting = ref(false);
const showIdmDetails = ref(false);
const showSdgsGoals = ref(false);

const canRemoveDusun = computed(() => formState.value.daftar_dusun.length > 1);

function addDusunRow() {
    const nextIndex = formState.value.daftar_dusun.length + 1;
    formState.value.daftar_dusun.push(`Dusun ${nextIndex}`);
}

function removeDusunRow(index) {
    if (!canRemoveDusun.value) {
        return;
    }
    formState.value.daftar_dusun.splice(index, 1);
}

function addMisiRow() {
    formState.value.misi.push('');
}

function removeMisiRow(index) {
    formState.value.misi.splice(index, 1);
}

function handleLogoChange(event) {
    const file = event.target?.files?.[0] || null;
    formState.value.logo_desa = file;
    if (file && typeof URL !== 'undefined' && URL.createObjectURL) {
        logoPreviewUrl.value = URL.createObjectURL(file);
    }
}

function handleFotoKadesChange(event) {
    const file = event.target?.files?.[0] || null;
    formState.value.foto_kepala_desa = file;
    if (file && typeof URL !== 'undefined' && URL.createObjectURL) {
        fotoKadesPreviewUrl.value = URL.createObjectURL(file);
    }
}

function submitProfil() {
    if (isSubmitting.value) {
        return;
    }

    isSubmitting.value = true;
    formErrors.value = {};

    const payload = {
        _method: 'PUT',
        nama_desa: formState.value.nama_desa,
        kode_desa_surat: formState.value.kode_desa_surat,
        kecamatan: formState.value.kecamatan,
        kabupaten: formState.value.kabupaten,
        provinsi: formState.value.provinsi,
        kode_wilayah: formState.value.kode_wilayah || '',
        daftar_dusun: formState.value.daftar_dusun
            .map((d) => String(d || '').trim())
            .filter(Boolean),
        alamat_kantor: formState.value.alamat_kantor,
        jam_pelayanan: formState.value.jam_pelayanan || '',
        email_desa: formState.value.email_desa || '',
        no_wa_pelayanan: formState.value.no_wa_pelayanan || '',
        nama_kepala_desa: formState.value.nama_kepala_desa,
        nip_kepala_desa: formState.value.nip_kepala_desa || '',
        sambutan_kepala_desa: formState.value.sambutan_kepala_desa || '',
        nama_sekdes: formState.value.nama_sekdes,
        nip_sekdes: formState.value.nip_sekdes || '',
        visi: formState.value.visi || '',
        misi: formState.value.misi
            .map((m) => String(m || '').trim())
            .filter(Boolean),
        sejarah_singkat: formState.value.sejarah_singkat || '',
        potensi_unggulan: formState.value.potensi_unggulan || '',
        indikator_desa: {
            idm: { ...formState.value.indikator_desa.idm },
            podeskel: { ...formState.value.indikator_desa.podeskel },
            sdgs: {
                skor_total: formState.value.indikator_desa.sdgs.skor_total,
                goals: formState.value.indikator_desa.sdgs.goals.map((g) => ({
                    nomor: g.nomor,
                    judul: g.judul,
                    skor: g.skor,
                })),
            },
        },
        tahun_anggaran_aktif: Number(formState.value.tahun_anggaran_aktif),
    };

    if (formState.value.logo_desa) {
        payload.logo_desa = formState.value.logo_desa;
    }

    if (formState.value.foto_kepala_desa) {
        payload.foto_kepala_desa = formState.value.foto_kepala_desa;
    }

    router.post('/panel/pengaturan/profil-desa', payload, {
        forceFormData: true,
        preserveScroll: true,
        onError: (errors) => {
            formErrors.value = errors || {};
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Profil & Kop Surat Desa" />

        <PageHeader
            title="Pengaturan Sistem"
            description="Konfigurasi identitas resmi desa, daftar dusun, kop surat PDF F4, pejabat penandatangan, dan tahun anggaran aktif default."
        >
            <template #actions>
                <BaseButton
                    variant="primary"
                    :loading="isSubmitting"
                    data-testid="save-profil-btn"
                    @click="submitProfil"
                >
                    <Save class="h-4 w-4" :stroke-width="2" />
                    <span>Simpan Perubahan</span>
                </BaseButton>
            </template>
        </PageHeader>

        <ContextualTabs :tabs="pengaturanTabs" />

        <BaseCallout
            variant="info"
            title="Standar Kop Surat & Tahun Anggaran Publik"
        >
            Logo desa yang diunggah akan otomatis dikonversi ke format
            <strong>PNG</strong> untuk menjamin kompatibilitas 100% pada cetakan
            PDF kertas F4 (`DomPDF`). Perubahan
            <strong>Tahun Anggaran Aktif Default</strong> menentukan tahun yang
            ditampilkan pertama kali kepada pengunjung Halaman Publik.
        </BaseCallout>

        <form class="space-y-6" @submit.prevent="submitProfil">
            <!-- Seksi 1: Identitas Resmi, Kop Surat & Tahun Aktif -->
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900">
                    Identitas Wilayah & Kop Surat Resmi
                </h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label
                            for="nama_desa"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Nama Desa <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="nama_desa"
                            v-model="formState.nama_desa"
                            type="text"
                            data-testid="input-nama-desa"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.nama_desa"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.nama_desa }}
                        </p>
                    </div>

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
                    </div>

                    <div>
                        <label
                            for="kecamatan"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Kecamatan <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="kecamatan"
                            v-model="formState.kecamatan"
                            type="text"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.kecamatan"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.kecamatan }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="kabupaten"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Kabupaten <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="kabupaten"
                            v-model="formState.kabupaten"
                            type="text"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.kabupaten"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.kabupaten }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="provinsi"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Provinsi <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="provinsi"
                            v-model="formState.provinsi"
                            type="text"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.provinsi"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.provinsi }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                for="kode_wilayah"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Kode Wilayah Kemendagri
                            </label>
                            <input
                                id="kode_wilayah"
                                v-model="formState.kode_wilayah"
                                type="text"
                                placeholder="72.03.19.2003"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label
                                for="tahun_anggaran_aktif"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Tahun Anggaran Aktif
                                <span class="text-red-600">*</span>
                            </label>
                            <input
                                id="tahun_anggaran_aktif"
                                v-model.number="formState.tahun_anggaran_aktif"
                                type="number"
                                min="2020"
                                max="2100"
                                data-testid="input-tahun-aktif"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                            <p
                                v-if="formErrors.tahun_anggaran_aktif"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ formErrors.tahun_anggaran_aktif }}
                            </p>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            for="alamat_kantor"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Alamat Lengkap Kantor Desa
                            <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="alamat_kantor"
                            v-model="formState.alamat_kantor"
                            type="text"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.alamat_kantor"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.alamat_kantor }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="jam_pelayanan"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Jam Pelayanan Loket
                        </label>
                        <input
                            id="jam_pelayanan"
                            v-model="formState.jam_pelayanan"
                            type="text"
                            placeholder="Senin - Jumat, 08.00 - 15.30 WITA"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label
                                for="email_desa"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Email Resmi Desa
                            </label>
                            <input
                                id="email_desa"
                                v-model="formState.email_desa"
                                type="email"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                            <p
                                v-if="formErrors.email_desa"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ formErrors.email_desa }}
                            </p>
                        </div>

                        <div>
                            <label
                                for="no_wa_pelayanan"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                WhatsApp Pelayanan
                            </label>
                            <input
                                id="no_wa_pelayanan"
                                v-model="formState.no_wa_pelayanan"
                                type="text"
                                placeholder="081245001122"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                            <p
                                v-if="formErrors.no_wa_pelayanan"
                                class="mt-1 text-xs text-red-600"
                            >
                                {{ formErrors.no_wa_pelayanan }}
                            </p>
                        </div>
                    </div>

                    <!-- Unggah Logo Desa -->
                    <div class="sm:col-span-2">
                        <label
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Logo Desa / Kabupaten (Kop Surat & Portal)
                        </label>
                        <div class="flex flex-wrap items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                            >
                                <img
                                    v-if="logoPreviewUrl"
                                    :src="logoPreviewUrl"
                                    alt="Logo Desa"
                                    class="h-14 w-14 object-contain"
                                />
                                <Building2
                                    v-else
                                    class="h-7 w-7 text-slate-400"
                                />
                            </div>
                            <div class="space-y-1">
                                <label
                                    class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                >
                                    <ImagePlus class="h-4 w-4" />
                                    <span>Pilih Logo Baru</span>
                                    <input
                                        type="file"
                                        accept=".jpg,.jpeg,.png,.webp"
                                        data-testid="input-logo-desa"
                                        class="hidden"
                                        @change="handleLogoChange"
                                    />
                                </label>
                                <p class="text-xs text-slate-500">
                                    Maks. 3 MB (JPG/PNG/WEBP — otomatis disimpan
                                    sebagai PNG).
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
            </div>

            <!-- Seksi 2: Daftar Dusun Resmi (Standarisasi Dropdown KK, Proyek & Statistik) -->
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">
                            Daftar Dusun Resmi Desa
                        </h2>
                        <p class="text-xs text-slate-500">
                            Digunakan sebagai pilihan standar pada Kartu
                            Keluarga, lokasi proyek, dan grafik demografi.
                        </p>
                    </div>
                    <BaseButton
                        type="button"
                        variant="secondary"
                        size="sm"
                        data-testid="add-dusun-btn"
                        @click="addDusunRow"
                    >
                        <Plus class="h-4 w-4" />
                        <span>Tambah Dusun</span>
                    </BaseButton>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div
                        v-for="(_, index) in formState.daftar_dusun"
                        :key="`dusun-${index}`"
                        class="flex items-center gap-2"
                    >
                        <input
                            v-model="formState.daftar_dusun[index]"
                            type="text"
                            :data-testid="`input-dusun-${index}`"
                            placeholder="Contoh: Dusun I"
                            class="h-10 flex-1 rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <button
                            type="button"
                            :disabled="!canRemoveDusun"
                            :data-testid="`remove-dusun-${index}`"
                            class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40"
                            @click="removeDusunRow(index)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </button>
                    </div>
                </div>
                <p
                    v-if="formErrors.daftar_dusun"
                    class="mt-2 text-xs text-red-600"
                >
                    {{ formErrors.daftar_dusun }}
                </p>
            </div>

            <!-- Seksi 3: Pejabat Penandatangan Surat (Kepala Desa & Sekretaris Desa) -->
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900">
                    Pejabat Penandatangan Resmi (Kepala Desa & Sekretaris Desa)
                </h2>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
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

                    <div class="sm:col-span-2">
                        <label
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Foto Resmi Kepala Desa (Halaman Profil Publik)
                        </label>
                        <div class="flex flex-wrap items-center gap-4">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50"
                            >
                                <img
                                    v-if="fotoKadesPreviewUrl"
                                    :src="fotoKadesPreviewUrl"
                                    alt="Foto Kepala Desa"
                                    class="h-full w-full object-cover"
                                />
                                <span
                                    v-else
                                    class="text-xs font-semibold text-slate-400"
                                >
                                    KADES
                                </span>
                            </div>
                            <label
                                class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <ImagePlus class="h-4 w-4" />
                                <span>Pilih Foto Kepala Desa</span>
                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp"
                                    data-testid="input-foto-kades"
                                    class="hidden"
                                    @change="handleFotoKadesChange"
                                />
                            </label>
                        </div>
                        <p
                            v-if="formErrors.foto_kepala_desa"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.foto_kepala_desa }}
                        </p>
                    </div>

                    <div class="sm:col-span-2">
                        <label
                            for="sambutan_kepala_desa"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Sambutan Kepala Desa (Beranda Publik)
                        </label>
                        <textarea
                            id="sambutan_kepala_desa"
                            v-model="formState.sambutan_kepala_desa"
                            rows="3"
                            class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>
                </div>
            </div>

            <!-- Seksi 4: Visi, Misi, Sejarah & Potensi Desa -->
            <div class="rounded-lg border border-slate-200 bg-white p-6">
                <h2 class="mb-4 text-base font-semibold text-slate-900">
                    Visi, Misi, Sejarah & Potensi Unggulan Desa
                </h2>

                <div class="space-y-5">
                    <div>
                        <label
                            for="visi"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Visi Pemerintah Desa
                        </label>
                        <textarea
                            id="visi"
                            v-model="formState.visi"
                            rows="2"
                            class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>

                    <div>
                        <div
                            class="mb-2 flex items-center justify-between gap-2"
                        >
                            <label
                                class="block text-sm font-medium text-slate-700"
                            >
                                Butir Misi Pemerintah Desa
                            </label>
                            <BaseButton
                                type="button"
                                variant="secondary"
                                size="sm"
                                data-testid="add-misi-btn"
                                @click="addMisiRow"
                            >
                                <Plus class="h-4 w-4" />
                                <span>Tambah Butir Misi</span>
                            </BaseButton>
                        </div>

                        <div class="space-y-2.5">
                            <div
                                v-for="(_, index) in formState.misi"
                                :key="`misi-${index}`"
                                class="flex items-center gap-2"
                            >
                                <span
                                    class="w-6 text-right text-xs font-semibold tabular-nums text-slate-500"
                                >
                                    {{ index + 1 }}.
                                </span>
                                <input
                                    v-model="formState.misi[index]"
                                    type="text"
                                    :data-testid="`input-misi-${index}`"
                                    class="h-10 flex-1 rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    :data-testid="`remove-misi-${index}`"
                                    class="inline-flex h-10 w-10 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-red-50 hover:text-red-600"
                                    @click="removeMisiRow(index)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label
                                for="sejarah_singkat"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Sejarah Singkat Desa
                            </label>
                            <textarea
                                id="sejarah_singkat"
                                v-model="formState.sejarah_singkat"
                                rows="4"
                                class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label
                                for="potensi_unggulan"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Potensi Ekonomi & Unggulan Desa
                            </label>
                            <textarea
                                id="potensi_unggulan"
                                v-model="formState.potensi_unggulan"
                                rows="4"
                                class="w-full rounded-md border border-slate-300 p-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seksi 5: Indikator Kemandirian & Perkembangan Desa (IDM & PODESKEL) -->
            <div
                data-testid="pengaturan-indikator-desa-section"
                class="rounded-lg border border-slate-200 bg-white p-6"
            >
                <div class="mb-4">
                    <h2 class="text-base font-semibold text-slate-900">
                        Indikator Kemandirian &amp; Perkembangan Desa (IDM &amp; PODESKEL)
                    </h2>
                    <p class="text-xs text-slate-500">
                        Atur status, skor Indeks Desa Membangun (Kemendes PDTT), serta rincian potensi &amp; fasilitas Profil Desa (Kemendagri) yang tampil pada Beranda Publik.
                    </p>
                </div>

                <div class="space-y-6">
                    <!-- Klasifikasi Utama & Skor IDM -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
                        <div class="lg:col-span-1">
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
                                <option value="Desa Berkembang">Desa Berkembang</option>
                                <option value="Desa Tertinggal">Desa Tertinggal</option>
                                <option value="Desa Sangat Tertinggal">Desa Sangat Tertinggal</option>
                            </select>
                        </div>

                        <div class="lg:col-span-1">
                            <label
                                for="podeskel_tingkat"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Status Prodeskel
                            </label>
                            <select
                                id="podeskel_tingkat"
                                v-model="formState.indikator_desa.podeskel.tingkat_perkembangan"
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
                                for="idm_iks"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Skor Sosial (IKS)
                            </label>
                            <input
                                id="idm_iks"
                                v-model="formState.indikator_desa.idm.iks"
                                type="text"
                                placeholder="0,8214"
                                data-testid="input-idm-iks"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label
                                for="idm_ike"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Skor Ekonomi (IKE)
                            </label>
                            <input
                                id="idm_ike"
                                v-model="formState.indikator_desa.idm.ike"
                                type="text"
                                placeholder="0,7550"
                                data-testid="input-idm-ike"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label
                                for="idm_ikl"
                                class="mb-1.5 block text-sm font-medium text-slate-700"
                            >
                                Skor Lingkungan (IKL)
                            </label>
                            <input
                                id="idm_ikl"
                                v-model="formState.indikator_desa.idm.ikl"
                                type="text"
                                placeholder="0,5667"
                                data-testid="input-idm-ikl"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                            />
                        </div>
                    </div>

                    <!-- Baris 2: Skor Indeks Desa, Tipologi PODES BPS & Toggle Rincian IKS/IKE/IKL -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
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

                        <div class="flex items-end">
                            <button
                                type="button"
                                data-testid="toggle-idm-details-btn"
                                class="inline-flex h-10 w-full items-center justify-center rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                @click="showIdmDetails = !showIdmDetails"
                            >
                                {{ showIdmDetails ? 'Sembunyikan Rincian IKS/IKE/IKL' : 'Atur Rincian IKS, IKE & IKL' }}
                            </button>
                        </div>
                    </div>

                    <!-- Rincian 3 Pilar Indikator & Potensi PODESKEL (Collapsible) -->
                    <div
                        v-show="showIdmDetails"
                        class="grid grid-cols-1 gap-5 lg:grid-cols-3"
                    >
                        <!-- Pilar 1: Ketahanan Sosial (IKS) -->
                        <div class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4">
                            <h3 class="text-sm font-semibold text-slate-900">
                                1. Rincian Pilar Sosial (IKS)
                            </h3>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Fasilitas Kesehatan
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.fasilitas_kesehatan"
                                    type="text"
                                    data-testid="input-podeskel-kesehatan"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Fasilitas Pendidikan
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.fasilitas_pendidikan"
                                    type="text"
                                    data-testid="input-podeskel-pendidikan"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Modal Sosial / Prestasi
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.modal_sosial"
                                    type="text"
                                    data-testid="input-podeskel-modal-sosial"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                        </div>

                        <!-- Pilar 2: Ketahanan Ekonomi (IKE) -->
                        <div class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4">
                            <h3 class="text-sm font-semibold text-slate-900">
                                2. Rincian Pilar Ekonomi (IKE)
                            </h3>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Komoditas &amp; Lahan Utama
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.komoditas_utama"
                                    type="text"
                                    data-testid="input-podeskel-komoditas"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Jangkauan Pasar &amp; Distribusi
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.akses_pasar"
                                    type="text"
                                    data-testid="input-podeskel-pasar"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Potensi Pengembangan Ekonomi
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.potensi_ekonomi"
                                    type="text"
                                    data-testid="input-podeskel-potensi-ekonomi"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                        </div>

                        <!-- Pilar 3: Lingkungan & Sarpras (IKL) -->
                        <div class="space-y-3 rounded-md border border-slate-200 bg-slate-50/70 p-4">
                            <h3 class="text-sm font-semibold text-slate-900">
                                3. Rincian Lingkungan &amp; Sarpras (IKL)
                            </h3>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Topografi &amp; Geografis
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.topografi"
                                    type="text"
                                    data-testid="input-podeskel-topografi"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Sumber Air &amp; Jaringan Irigasi
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.sumber_air"
                                    type="text"
                                    data-testid="input-podeskel-sumber-air"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">
                                    Cakupan &amp; Akses Dusun
                                </label>
                                <input
                                    v-model="formState.indikator_desa.podeskel.akses_wilayah"
                                    type="text"
                                    data-testid="input-podeskel-akses-wilayah"
                                    class="h-9 w-full rounded-md border border-slate-300 bg-white px-2.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Skor 18 Tujuan SDGs Desa (Compact & Collapsible) -->
                    <div class="border-t border-slate-200 pt-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-slate-900">
                                    Capaian SDGs Desa (Kemendes PDTT)
                                </h3>
                                <p class="text-xs text-slate-500">
                                    Atur skor rata-rata SDGs Desa serta rincian skor 18 tujuan pembangunan berkelanjutan desa.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5">
                                <label
                                    for="sdgs_skor_total"
                                    class="text-xs font-semibold text-slate-700 whitespace-nowrap"
                                >
                                    Skor Rata-Rata SDGs:
                                </label>
                                <input
                                    id="sdgs_skor_total"
                                    v-model="formState.indikator_desa.sdgs.skor_total"
                                    type="text"
                                    placeholder="64,85"
                                    data-testid="input-sdgs-skor-total"
                                    class="h-9 w-24 rounded-md border border-slate-300 bg-white px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                                />
                                <button
                                    type="button"
                                    data-testid="toggle-sdgs-goals-btn"
                                    class="inline-flex h-9 items-center justify-center rounded-md border border-slate-300 bg-white px-3 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                    @click="showSdgsGoals = !showSdgsGoals"
                                >
                                    {{ showSdgsGoals ? 'Sembunyikan 18 Tujuan' : 'Atur Rincian 18 Tujuan' }}
                                </button>
                            </div>
                        </div>

                        <div
                            v-show="showSdgsGoals"
                            class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div
                                v-for="(goal, idx) in formState.indikator_desa.sdgs.goals"
                                :key="`sdgs-goal-${goal.nomor}`"
                                class="flex items-center justify-between gap-2 rounded-md border border-slate-200 bg-slate-50/70 px-2.5 py-2"
                            >
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded bg-slate-800 text-[11px] font-bold tabular-nums text-white">
                                        {{ String(goal.nomor).padStart(2, '0') }}
                                    </span>
                                    <span class="truncate text-xs font-medium text-slate-700" :title="goal.judul">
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
            </div>
        </form>
    </AppLayout>
</template>
