<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SotkOrgChart from '@/Components/SotkOrgChart.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import BerandaHeroSection from './Partials/BerandaHeroSection.vue';
import BerandaIndikatorModals from './Partials/BerandaIndikatorModals.vue';
import BerandaKegiatanSection from './Partials/BerandaKegiatanSection.vue';
import BerandaLayananSection from './Partials/BerandaLayananSection.vue';
import BerandaPembangunanSection from './Partials/BerandaPembangunanSection.vue';
import BerandaPetaSection from './Partials/BerandaPetaSection.vue';
import BerandaPotensiSection from './Partials/BerandaPotensiSection.vue';
import BerandaPpidSection from './Partials/BerandaPpidSection.vue';
import BerandaProfilSection from './Partials/BerandaProfilSection.vue';
import BerandaProyekSliderModal from './Partials/BerandaProyekSliderModal.vue';

const props = defineProps({
    tahun_aktif: {
        type: Number,
        default: () => new Date().getFullYear(),
    },
    statistik_penduduk: {
        type: Object,
        default: () => ({
            total_penduduk: 0,
            total_kk: 0,
            laki_laki: 0,
            perempuan: 0,
            pekerjaan_utama: [],
        }),
    },
    sambutan: {
        type: Object,
        default: () => ({
            nama_kepala_desa: 'Kepala Desa Tamarenja',
            sambutan_kepala_desa:
                'Selamat datang di Portal Resmi Pemerintah Desa Tamarenja sebagai wujud pelayanan cepat dan keterbukaan informasi publik.',
        }),
    },
    profil: {
        type: Object,
        default: () => ({
            nama_desa: 'Tamarenja',
            kecamatan: 'Sindue Tobata',
            kabupaten: 'Donggala',
            provinsi: 'Sulawesi Tengah',
            kode_wilayah: '72.03.19.2003',
            daftar_dusun: [],
            visi: '',
            misi: [],
            sejarah_singkat: '',
            potensi_unggulan: '',
        }),
    },
    sotk_pemerintah: {
        type: Array,
        default: () => [],
    },
    sotk_bpd: {
        type: Array,
        default: () => [],
    },
    proyek_terbaru: {
        type: Array,
        default: () => [],
    },
    kegiatan_terbaru: {
        type: Array,
        default: () => [],
    },
    dokumen_ppid_terbaru: {
        type: Array,
        default: () => [],
    },
    indikator_desa: {
        type: Object,
        default: () => ({
            idm: {
                status: 'Desa Maju',
                skor: '0,7143',
                iks: '0,8214',
                ike: '0,7550',
                ikl: '0,5667',
                indeks_desa_skor: '74,20',
            },
            podeskel: {
                tingkat_perkembangan: 'Desa Swasembada',
                tipologi: 'Perkebunan & Irigasi',
                fasilitas_kesehatan: 'Poskesdes & 3 Posyandu Dusun',
                fasilitas_pendidikan: 'PAUD/TK & SD Negeri Tamarenja',
                modal_sosial: 'Percontohan Nasional Kemendes (2015)',
                komoditas_utama: 'Kebun Salak Tamarenja seluas 300–350 Ha',
                akses_pasar: 'Pemasaran lintas provinsi (Sulbar, Sulsel, Sulteng, Sulut)',
                potensi_ekonomi: 'Potensi agrowisata petik buah perbukitan',
                topografi: 'Topografi 100–300 mdpl diapit dua sungai alami',
                sumber_air: 'Daerah Irigasi (D.I) Sinente & Katandona',
                akses_wilayah: 'Akses 3 dusun: Katandona, Sinente, Irigasi',
            },
        }),
    },
});

const page = usePage();
const namaDesa = computed(
    () => props.profil?.nama_desa || page.props?.profil_desa?.nama_desa || 'Tamarenja',
);

const defaultSdgsGoals = [
    { nomor: 1, judul: 'Desa Tanpa Kemiskinan', skor: '72,40', badgeClass: 'bg-rose-600 text-white' },
    { nomor: 2, judul: 'Desa Tanpa Kelaparan', skor: '76,80', badgeClass: 'bg-amber-600 text-white' },
    { nomor: 3, judul: 'Desa Sehat dan Sejahtera', skor: '74,20', badgeClass: 'bg-emerald-600 text-white' },
    { nomor: 4, judul: 'Pendidikan Desa Berkualitas', skor: '69,50', badgeClass: 'bg-red-700 text-white' },
    { nomor: 5, judul: 'Keterlibatan Perempuan Desa', skor: '66,30', badgeClass: 'bg-orange-600 text-white' },
    { nomor: 6, judul: 'Desa Layak Air Bersih dan Sanitasi', skor: '71,60', badgeClass: 'bg-sky-600 text-white' },
    { nomor: 7, judul: 'Desa Berenergi Bersih dan Terbarukan', skor: '82,10', badgeClass: 'bg-yellow-500 text-slate-950' },
    { nomor: 8, judul: 'Pertumbuhan Ekonomi Desa Merata', skor: '79,40', badgeClass: 'bg-rose-800 text-white' },
    { nomor: 9, judul: 'Infrastruktur dan Inovasi Desa', skor: '68,75', badgeClass: 'bg-orange-500 text-white' },
    { nomor: 10, judul: 'Desa Tanpa Kesenjangan', skor: '70,20', badgeClass: 'bg-pink-600 text-white' },
    { nomor: 11, judul: 'Kawasan Permukiman Desa Aman dan Nyaman', skor: '73,15', badgeClass: 'bg-amber-500 text-slate-950' },
    { nomor: 12, judul: 'Konsumsi dan Produksi Desa Sadar Lingkungan', skor: '65,40', badgeClass: 'bg-yellow-700 text-white' },
    { nomor: 13, judul: 'Desa Tanggap Perubahan Iklim', skor: '61,20', badgeClass: 'bg-green-700 text-white' },
    { nomor: 14, judul: 'Desa Peduli Lingkungan Laut', skor: '0,00', badgeClass: 'bg-blue-600 text-white' },
    { nomor: 15, judul: 'Desa Peduli Lingkungan Darat', skor: '75,60', badgeClass: 'bg-lime-600 text-white' },
    { nomor: 16, judul: 'Desa Damai Berkeadilan', skor: '81,30', badgeClass: 'bg-blue-800 text-white' },
    { nomor: 17, judul: 'Kemitraan untuk Pembangunan Desa', skor: '64,90', badgeClass: 'bg-indigo-900 text-white' },
    { nomor: 18, judul: 'Kelembagaan Desa Dinamis dan Budaya Desa Adaptif', skor: '84,50', badgeClass: 'bg-teal-700 text-white' },
];

const indikatorDesa = computed(() => {
    const storedGoals = Array.isArray(props.indikator_desa?.sdgs?.goals)
        ? props.indikator_desa.sdgs.goals
        : [];

    const resolvedGoals = defaultSdgsGoals.map((def, idx) => {
        const match =
            storedGoals.find((g) => Number(g?.nomor) === def.nomor) ||
            storedGoals[idx];
        return {
            nomor: def.nomor,
            judul: def.judul,
            skor: match?.skor ? String(match.skor) : def.skor,
            badgeClass: def.badgeClass,
        };
    });

    return {
        idm: {
            status: props.indikator_desa?.idm?.status || 'Desa Maju',
            skor: props.indikator_desa?.idm?.skor || '0,7143',
            iks: props.indikator_desa?.idm?.iks || '0,8214',
            ike: props.indikator_desa?.idm?.ike || '0,7550',
            ikl: props.indikator_desa?.idm?.ikl || '0,5667',
            indeks_desa_skor: props.indikator_desa?.idm?.indeks_desa_skor || '74,20',
        },
        podeskel: {
            tingkat_perkembangan: props.indikator_desa?.podeskel?.tingkat_perkembangan || 'Desa Swasembada',
            tipologi: props.indikator_desa?.podeskel?.tipologi || 'Perkebunan & Irigasi',
            fasilitas_kesehatan: props.indikator_desa?.podeskel?.fasilitas_kesehatan || 'Poskesdes & 3 Posyandu Dusun',
            fasilitas_pendidikan: props.indikator_desa?.podeskel?.fasilitas_pendidikan || 'PAUD/TK & SD Negeri Tamarenja',
            modal_sosial: props.indikator_desa?.podeskel?.modal_sosial || 'Percontohan Nasional Kemendes (2015)',
            komoditas_utama: props.indikator_desa?.podeskel?.komoditas_utama || 'Kebun Salak Tamarenja seluas 300–350 Ha',
            akses_pasar: props.indikator_desa?.podeskel?.akses_pasar || 'Pemasaran lintas provinsi (Sulbar, Sulsel, Sulteng, Sulut)',
            potensi_ekonomi: props.indikator_desa?.podeskel?.potensi_ekonomi || 'Potensi agrowisata petik buah perbukitan',
            topografi: props.indikator_desa?.podeskel?.topografi || 'Topografi 100–300 mdpl diapit dua sungai alami',
            sumber_air: props.indikator_desa?.podeskel?.sumber_air || 'Daerah Irigasi (D.I) Sinente & Katandona',
            akses_wilayah: props.indikator_desa?.podeskel?.akses_wilayah || 'Akses 3 dusun: Katandona, Sinente, Irigasi',
        },
        sdgs: {
            skor_total: props.indikator_desa?.sdgs?.skor_total || '64,85',
            goals: resolvedGoals,
        },
    };
});

const activeModalProyek = ref(null);
const isModalOpen = ref(false);
const initialSlide = ref(0);
const isIdmModalOpen = ref(false);
const isSdgsModalOpen = ref(false);

function openModalSlider(proyek, slideIndex = 0) {
    activeModalProyek.value = proyek;
    initialSlide.value = slideIndex;
    isModalOpen.value = true;
}

function closeModalSlider() {
    isModalOpen.value = false;
    initialSlide.value = 0;
}

let revealObserver = null;

function initScrollReveal() {
    if (typeof window === 'undefined') return;

    const revealElements = document.querySelectorAll('.scroll-reveal');
    if (!('IntersectionObserver' in window)) {
        revealElements.forEach((el) => el.classList.add('scroll-reveal-visible'));
        return;
    }

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('scroll-reveal-visible');
                    revealObserver?.unobserve(entry.target);
                }
            });
        },
        {
            rootMargin: '0px 0px -24px 0px',
            threshold: 0.01,
        },
    );

    revealElements.forEach((el) => revealObserver.observe(el));
}

function handleInitialHashScroll() {
    if (typeof window === 'undefined' || !window.location.hash) return;
    const hash = window.location.hash;
    setTimeout(() => {
        const el = document.querySelector(hash);
        if (el) {
            el.classList.add('scroll-reveal-visible');
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }, 120);
}

onMounted(() => {
    initScrollReveal();
    handleInitialHashScroll();
});

onUnmounted(() => {
    if (revealObserver) {
        revealObserver.disconnect();
        revealObserver = null;
    }
});
</script>

<template>
    <PublicLayout>
        <Head :title="`Portal Resmi Pemerintah Desa ${namaDesa}`" />

        <template #banner>
            <BerandaHeroSection
                :nama-desa="namaDesa"
                :profil="profil"
                :sambutan="sambutan"
            />
        </template>

        <div class="space-y-12">
            <BerandaProfilSection
                :nama-desa="namaDesa"
                :profil="profil"
                :statistik-penduduk="statistik_penduduk"
                :indikator-desa="indikatorDesa"
                @open-idm="isIdmModalOpen = true"
                @open-sdgs="isSdgsModalOpen = true"
            />

            <BerandaPotensiSection />

            <!-- Seksi 3: Papan Struktur Organisasi -->
            <section
                id="sotk"
                data-testid="beranda-sotk-section"
                class="scroll-mt-24 space-y-6 border-t border-slate-200 pt-10 sm:space-y-8 sm:pt-12 scroll-reveal"
            >
                <div class="mx-auto max-w-3xl space-y-1.5 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">
                        Pemerintahan Desa
                    </p>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Struktur Organisasi Desa
                    </h2>
                </div>

                <SotkOrgChart
                    :pemerintah="sotk_pemerintah"
                    :bpd="sotk_bpd"
                />
            </section>

            <BerandaPembangunanSection
                :proyek-terbaru="proyek_terbaru"
                @open-slider="openModalSlider"
            />

            <BerandaKegiatanSection :kegiatan-terbaru="kegiatan_terbaru" />

            <BerandaPpidSection :dokumen-ppid-terbaru="dokumen_ppid_terbaru" />

            <BerandaLayananSection />

            <BerandaPetaSection
                :nama-desa="namaDesa"
                :profil="profil"
            />
        </div>

        <!-- Modal diletakkan di luar section scroll-reveal -->
        <BerandaIndikatorModals
            :show-idm="isIdmModalOpen"
            :show-sdgs="isSdgsModalOpen"
            :nama-desa="namaDesa"
            :indikator-desa="indikatorDesa"
            @close-idm="isIdmModalOpen = false"
            @close-sdgs="isSdgsModalOpen = false"
        />

        <BerandaProyekSliderModal
            :show="isModalOpen"
            :proyek="activeModalProyek"
            :initial-slide="initialSlide"
            @close="closeModalSlider"
        />
    </PublicLayout>
</template>
