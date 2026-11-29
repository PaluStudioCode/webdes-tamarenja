<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { BarChart3, FileText, Globe, MapPin, Save } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PageHeader from '@/Components/PageHeader.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import { usePageLoading } from '@/Composables/usePageLoading';
import AppLayout from '@/Layouts/AppLayout.vue';
import { PENGATURAN_TABS } from '@/Utils/pengaturanTabs';
import IdentitasWilayahSection from './Partials/IdentitasWilayahSection.vue';
import KopSuratSection from './Partials/KopSuratSection.vue';
import KontenBerandaSection from './Partials/KontenBerandaSection.vue';
import IndikatorDesaSection from './Partials/IndikatorDesaSection.vue';

const props = defineProps({
    profil: {
        type: Object,
        default: () => ({}),
    },
    tahun_anggaran_options: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const { isInPageLoading } = usePageLoading();
const pengaturanTabs = PENGATURAN_TABS;

const sectionMenu = [
    {
        key: 'identitas',
        label: 'Identitas & Wilayah',
        description: 'Wilayah, tahun aktif, kontak & dusun',
        icon: MapPin,
    },
    {
        key: 'kop-pejabat',
        label: 'Kop & Penandatangan',
        description: 'Logo, nomor surat & pejabat PDF',
        icon: FileText,
    },
    {
        key: 'konten-publik',
        label: 'Konten Beranda',
        description: 'Gambar hero, sambutan & visi-misi',
        icon: Globe,
    },
    {
        key: 'indikator',
        label: 'Indikator Desa',
        description: 'IDM, Prodeskel, PODES & SDGs',
        icon: BarChart3,
    },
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
    {
        nomor: 11,
        judul: 'Kawasan Permukiman Desa Aman dan Nyaman',
        skor: '73,15',
    },
    {
        nomor: 12,
        judul: 'Konsumsi dan Produksi Desa Sadar Lingkungan',
        skor: '65,40',
    },
    { nomor: 13, judul: 'Desa Tanggap Perubahan Iklim', skor: '61,20' },
    { nomor: 14, judul: 'Desa Peduli Lingkungan Laut', skor: '0,00' },
    { nomor: 15, judul: 'Desa Peduli Lingkungan Darat', skor: '75,60' },
    { nomor: 16, judul: 'Desa Damai Berkeadilan', skor: '81,30' },
    { nomor: 17, judul: 'Kemitraan untuk Pembangunan Desa', skor: '64,90' },
    {
        nomor: 18,
        judul: 'Kelembagaan Desa Dinamis dan Budaya Desa Adaptif',
        skor: '84,50',
    },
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
    logo_kabupaten: null,
    hero_background: null,
    hapus_hero_background: false,
});

function serializeFormSnapshot(state) {
    const {
        logo_desa: _ignoredLogo,
        logo_kabupaten: _ignoredLogoKabupaten,
        hero_background: _ignoredHero,
        ...serializable
    } = state;
    return JSON.stringify(serializable);
}

const activeSection = ref('identitas');
const savedSnapshot = ref(serializeFormSnapshot(formState.value));
const logoPreviewUrl = ref(props.profil?.logo_url || null);
const logoObjectUrl = ref(null);
const logoKabupatenPreviewUrl = ref(props.profil?.logo_kabupaten_url || null);
const logoKabupatenObjectUrl = ref(null);
const savedHeroUrl = ref(props.profil?.hero_background_url || null);
const heroObjectUrl = ref(null);
const formErrors = ref({});
const isSubmitting = ref(false);

const heroPreviewUrl = computed(() => {
    if (heroObjectUrl.value) {
        return heroObjectUrl.value;
    }
    if (formState.value.hapus_hero_background) {
        return '/images/hero-desa.jpg';
    }
    return savedHeroUrl.value || '/images/hero-desa.jpg';
});

const isDirty = computed(
    () =>
        Boolean(formState.value.logo_desa) ||
        Boolean(formState.value.logo_kabupaten) ||
        Boolean(formState.value.hero_background) ||
        serializeFormSnapshot(formState.value) !== savedSnapshot.value,
);

const tahunAnggaranOptions = computed(() => {
    const rawList =
        Array.isArray(props.tahun_anggaran_options) &&
        props.tahun_anggaran_options.length > 0
            ? props.tahun_anggaran_options
            : Array.isArray(page.props?.tahun_anggaran_list) &&
                page.props.tahun_anggaran_list.length > 0
              ? page.props.tahun_anggaran_list
              : [];

    const currentYr = Number(formState.value.tahun_anggaran_aktif);
    const byYear = new Map();

    rawList.forEach((item) => {
        const yr = Number(item?.tahun);
        if (Number.isFinite(yr) && yr > 0) {
            byYear.set(yr, {
                tahun: yr,
                periode_label: item.periode_label || `1 Jan – 31 Des ${yr}`,
            });
        }
    });

    if (Number.isFinite(currentYr) && currentYr > 0 && !byYear.has(currentYr)) {
        byYear.set(currentYr, {
            tahun: currentYr,
            periode_label: `1 Jan – 31 Des ${currentYr}`,
        });
    }

    return Array.from(byYear.values()).sort((a, b) => b.tahun - a.tahun);
});

function resolveErrorSection(fieldKey) {
    if (
        [
            'kode_desa_surat',
            'logo_desa',
            'logo_kabupaten',
            'nama_kepala_desa',
            'nip_kepala_desa',
            'nama_sekdes',
            'nip_sekdes',
        ].includes(fieldKey)
    ) {
        return 'kop-pejabat';
    }
    if (
        fieldKey === 'hero_background' ||
        fieldKey === 'hapus_hero_background' ||
        fieldKey === 'sambutan_kepala_desa' ||
        fieldKey === 'visi' ||
        fieldKey === 'misi' ||
        fieldKey.startsWith('misi.') ||
        fieldKey === 'sejarah_singkat' ||
        fieldKey === 'potensi_unggulan'
    ) {
        return 'konten-publik';
    }
    if (fieldKey.startsWith('indikator_desa')) {
        return 'indikator';
    }
    return 'identitas';
}

const sectionErrorCounts = computed(() => {
    const counts = {
        identitas: 0,
        'kop-pejabat': 0,
        'konten-publik': 0,
        indikator: 0,
    };
    Object.keys(formErrors.value || {}).forEach((key) => {
        const sec = resolveErrorSection(key);
        counts[sec] = (counts[sec] || 0) + 1;
    });
    return counts;
});

function revokeLogoObjectUrl() {
    if (
        logoObjectUrl.value &&
        typeof URL !== 'undefined' &&
        URL.revokeObjectURL
    ) {
        URL.revokeObjectURL(logoObjectUrl.value);
    }
    logoObjectUrl.value = null;
}

function revokeLogoKabupatenObjectUrl() {
    if (
        logoKabupatenObjectUrl.value &&
        typeof URL !== 'undefined' &&
        URL.revokeObjectURL
    ) {
        URL.revokeObjectURL(logoKabupatenObjectUrl.value);
    }
    logoKabupatenObjectUrl.value = null;
}

function revokeHeroObjectUrl() {
    if (
        heroObjectUrl.value &&
        typeof URL !== 'undefined' &&
        URL.revokeObjectURL
    ) {
        URL.revokeObjectURL(heroObjectUrl.value);
    }
    heroObjectUrl.value = null;
}

onUnmounted(() => {
    revokeLogoObjectUrl();
    revokeLogoKabupatenObjectUrl();
    revokeHeroObjectUrl();
});

function handleLogoChange(event) {
    const file = event.target?.files?.[0] || null;
    if (!file) {
        return;
    }
    revokeLogoObjectUrl();
    formState.value.logo_desa = file;
    if (typeof URL !== 'undefined' && URL.createObjectURL) {
        const objectUrl = URL.createObjectURL(file);
        logoObjectUrl.value = objectUrl;
        logoPreviewUrl.value = objectUrl;
    }
    if (event.target) {
        event.target.value = '';
    }
}

function handleLogoKabupatenChange(event) {
    const file = event.target?.files?.[0] || null;
    if (!file) {
        return;
    }
    revokeLogoKabupatenObjectUrl();
    formState.value.logo_kabupaten = file;
    if (typeof URL !== 'undefined' && URL.createObjectURL) {
        const objectUrl = URL.createObjectURL(file);
        logoKabupatenObjectUrl.value = objectUrl;
        logoKabupatenPreviewUrl.value = objectUrl;
    }
    if (event.target) {
        event.target.value = '';
    }
}

function handleHeroChange(event) {
    const file = event.target?.files?.[0] || null;
    if (!file) {
        return;
    }
    revokeHeroObjectUrl();
    formState.value.hero_background = file;
    formState.value.hapus_hero_background = false;
    if (typeof URL !== 'undefined' && URL.createObjectURL) {
        heroObjectUrl.value = URL.createObjectURL(file);
    }
    if (event.target) {
        event.target.value = '';
    }
}

function handleHeroReset() {
    revokeHeroObjectUrl();
    formState.value.hero_background = null;
    if (savedHeroUrl.value) {
        formState.value.hapus_hero_background = true;
    }
}

function handleHeroUndoReset() {
    formState.value.hapus_hero_background = false;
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
        hapus_hero_background: formState.value.hapus_hero_background ? 1 : 0,
    };

    if (formState.value.logo_desa) {
        payload.logo_desa = formState.value.logo_desa;
    }

    if (formState.value.logo_kabupaten) {
        payload.logo_kabupaten = formState.value.logo_kabupaten;
    }

    if (formState.value.hero_background) {
        payload.hero_background = formState.value.hero_background;
    }

    router.post('/panel/pengaturan/profil-desa', payload, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (pageResp) => {
            revokeLogoObjectUrl();
            revokeLogoKabupatenObjectUrl();
            revokeHeroObjectUrl();
            formState.value.logo_desa = null;
            formState.value.logo_kabupaten = null;
            formState.value.hero_background = null;
            formState.value.hapus_hero_background = false;
            if (
                pageResp?.props?.profil &&
                'logo_url' in pageResp.props.profil
            ) {
                logoPreviewUrl.value = pageResp.props.profil.logo_url || null;
            }
            if (
                pageResp?.props?.profil &&
                'logo_kabupaten_url' in pageResp.props.profil
            ) {
                logoKabupatenPreviewUrl.value =
                    pageResp.props.profil.logo_kabupaten_url || null;
            }
            if (
                pageResp?.props?.profil &&
                'hero_background_url' in pageResp.props.profil
            ) {
                savedHeroUrl.value =
                    pageResp.props.profil.hero_background_url || null;
            }
            savedSnapshot.value = serializeFormSnapshot(formState.value);
        },
        onError: (errors) => {
            formErrors.value = errors || {};
            const firstErrorKey = Object.keys(formErrors.value)[0];
            if (
                firstErrorKey &&
                sectionErrorCounts.value[activeSection.value] === 0
            ) {
                activeSection.value = resolveErrorSection(firstErrorKey);
            }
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
            description="Konfigurasi identitas resmi desa, kop surat PDF F4, pejabat penandatangan, konten beranda publik, dan indikator penilaian desa."
        >
            <template #actions>
                <span
                    v-if="isDirty"
                    data-testid="profil-dirty-indicator"
                    class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    <span>Belum disimpan</span>
                </span>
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

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- Navigasi Kategori Vertikal (Sticky di Desktop, Pil Geser di Mobile) -->
            <aside class="lg:sticky lg:top-20 lg:col-span-3 lg:self-start">
                <nav
                    aria-label="Kategori Pengaturan Profil Desa"
                    data-testid="profil-section-nav"
                    class="flex gap-2 overflow-x-auto pb-1 lg:flex-col lg:gap-1.5 lg:overflow-visible lg:pb-0"
                >
                    <button
                        v-for="item in sectionMenu"
                        :key="item.key"
                        type="button"
                        :aria-current="
                            activeSection === item.key ? 'page' : undefined
                        "
                        :data-testid="`profil-section-tab-${item.key}`"
                        :class="[
                            'flex shrink-0 items-center justify-between gap-2.5 rounded-lg border px-3 py-2.5 text-left transition-colors lg:w-full',
                            activeSection === item.key
                                ? 'border-blue-200 bg-blue-50/80 text-blue-800 shadow-xs'
                                : 'border-transparent bg-white text-slate-700 hover:border-slate-200 hover:bg-slate-50',
                        ]"
                        @click="activeSection = item.key"
                    >
                        <div class="flex min-w-0 items-start gap-2.5">
                            <component
                                :is="item.icon"
                                :class="[
                                    'mt-0.5 h-4 w-4 shrink-0',
                                    activeSection === item.key
                                        ? 'text-blue-700'
                                        : 'text-slate-400',
                                ]"
                                :stroke-width="1.8"
                            />
                            <div class="min-w-0">
                                <p class="text-sm font-semibold leading-snug">
                                    {{ item.label }}
                                </p>
                                <p
                                    class="hidden text-[11px] leading-snug text-slate-500 lg:block"
                                >
                                    {{ item.description }}
                                </p>
                            </div>
                        </div>

                        <span
                            v-if="sectionErrorCounts[item.key] > 0"
                            :data-testid="`profil-section-error-${item.key}`"
                            class="inline-flex h-5 min-w-[20px] shrink-0 items-center justify-center rounded-full bg-red-600 px-1.5 text-[11px] font-bold tabular-nums text-white"
                        >
                            {{ sectionErrorCounts[item.key] }}
                        </span>
                    </button>
                </nav>
            </aside>

            <!-- Panel Konten Fokus (1 Kategori Aktif per Waktu, 1 Form Global) -->
            <div
                v-if="isInPageLoading"
                data-testid="profil-desa-skeleton"
                role="status"
                aria-busy="true"
                aria-label="Memuat formulir profil desa"
                class="space-y-5 rounded-lg border border-slate-200 bg-white p-6 shadow-xs lg:col-span-9"
            >
                <div class="space-y-2 border-b border-slate-100 pb-4">
                    <SkeletonBlock class="h-5 w-48" />
                    <SkeletonBlock class="h-3.5 w-80" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div
                        v-for="idx in 6"
                        :key="`profil-sk-${idx}`"
                        class="space-y-2"
                    >
                        <SkeletonBlock class="h-3.5 w-32" />
                        <SkeletonBlock class="h-10 w-full" rounded="md" />
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <SkeletonBlock class="h-3.5 w-40" />
                    <SkeletonBlock class="h-24 w-full" rounded="md" />
                </div>
            </div>
            <form v-else class="lg:col-span-9" @submit.prevent="submitProfil">
                <IdentitasWilayahSection
                    v-show="activeSection === 'identitas'"
                    :form-state="formState"
                    :form-errors="formErrors"
                    :tahun-anggaran-options="tahunAnggaranOptions"
                />

                <KopSuratSection
                    v-show="activeSection === 'kop-pejabat'"
                    :form-state="formState"
                    :form-errors="formErrors"
                    :logo-preview-url="logoPreviewUrl"
                    :logo-kabupaten-preview-url="logoKabupatenPreviewUrl"
                    @logo-change="handleLogoChange"
                    @logo-kabupaten-change="handleLogoKabupatenChange"
                />

                <KontenBerandaSection
                    v-show="activeSection === 'konten-publik'"
                    :form-state="formState"
                    :form-errors="formErrors"
                    :hero-preview-url="heroPreviewUrl"
                    :has-saved-custom-hero="Boolean(savedHeroUrl)"
                    @hero-change="handleHeroChange"
                    @hero-reset="handleHeroReset"
                    @hero-undo-reset="handleHeroUndoReset"
                />

                <IndikatorDesaSection
                    v-show="activeSection === 'indikator'"
                    :form-state="formState"
                />
            </form>
        </div>
    </AppLayout>
</template>
