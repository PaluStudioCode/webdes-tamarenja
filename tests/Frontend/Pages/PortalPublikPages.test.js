import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    resetPageLoading,
    setInPageLoading,
} from '@/Composables/usePageLoading';
import Beranda from '@/Pages/Publik/Beranda.vue';
import KegiatanIndex from '@/Pages/Publik/KegiatanIndex.vue';
import Unduhan from '@/Pages/Publik/Unduhan.vue';

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
    },
}));

vi.mock('vue-chartjs', () => ({
    Bar: {
        name: 'Bar',
        props: ['data', 'options'],
        template: '<div data-testid="chartjs-bar-stub"></div>',
    },
}));

describe('Portal Publik Pages (Sub-Fase 10.1)', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        resetPageLoading();
        const page = usePage();
        page.url = '/';
        page.props.auth = { user: null };
        page.props.profil_desa = {
            nama_desa: 'Tamarenja',
            kecamatan: 'Sindue Tobata',
            kabupaten: 'Donggala',
            provinsi: 'Sulawesi Tengah',
        };
    });

    afterEach(() => {
        resetPageLoading();
    });

    it('renders Beranda without APBDes section, renders project cards without progress bar/recap download, and caps kegiatan cards to 3', async () => {
        const proyekList = [1, 2, 3, 4].map((idx) => ({
            id: idx,
            tahun_anggaran: 2026,
            nama_kegiatan: `Proyek Jalan ${idx}`,
            lokasi_dusun: idx % 2 === 0 ? 'Dusun II' : 'Dusun I',
            sumber_dana: 'dds',
            sumber_dana_label: 'Dana Desa (DDS)',
            pagu_anggaran: 120000000,
            realisasi_anggaran: 60000000,
            progres_fisik: 50,
            status_proyek: 'sedang_dikerjakan',
            status_label: 'Sedang Dikerjakan',
            foto_0_url: `/storage/proyek/${idx}-0.webp`,
            foto_50_url: `/storage/proyek/${idx}-50.webp`,
            foto_100_url: null,
        }));

        const kegiatanList = [1, 2, 3, 4].map((idx) => ({
            id: idx,
            judul: `Kegiatan Desa ${idx}`,
            slug: `kegiatan-desa-${idx}`,
            kategori_label: 'Musyawarah Desa (Musdes)',
            tanggal_kegiatan: `2026-04-0${idx}`,
            lokasi_dusun: 'Aula Kantor Desa Tamarenja',
            ringkasan: `Ringkasan kegiatan ${idx}`,
            foto_sampul_url: null,
        }));

        const wrapper = mount(Beranda, {
            props: {
                tahun_aktif: 2026,
                sambutan: {
                    nama_kepala_desa: 'Moh. Rizal, S.AP',
                    sambutan_kepala_desa: 'Selamat datang di website resmi Desa Tamarenja.',
                },
                profil: {
                    nama_desa: 'Tamarenja',
                    daftar_dusun: ['Dusun I', 'Dusun II'],
                    jam_pelayanan: 'Senin - Jumat, 08.00 - 15.30 WITA',
                    alamat_kantor: 'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94353',
                    no_wa_pelayanan: '6281245001122',
                },
                sotk_pemerintah: [
                    {
                        id: 1,
                        nama_lengkap: 'Baswan Laramang',
                        jabatan: 'Kepala Desa',
                        kelompok_sotk: 'pimpinan',
                    },
                ],
                proyek_terbaru: proyekList,
                kegiatan_terbaru: kegiatanList,
                dokumen_ppid_terbaru: [
                    {
                        id: 1,
                        judul_dokumen: 'Perdes APBDes Tahun Anggaran 2026',
                        kategori: 'perdes_apbdes',
                        kategori_label: 'Perdes APBDes',
                        tahun_dokumen: 2026,
                        ukuran_file_kb: 420,
                        jumlah_unduhan: 3,
                        download_url: '/unduhan/1/file',
                    },
                ],
            },
        });

        expect(wrapper.find('[data-testid="beranda-sorotan-apbdes"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="beranda-hero-bg-image"]').attributes('src')).toBe('/images/hero-desa.jpg');
        expect(wrapper.find('#profil').exists()).toBe(true);
        expect(wrapper.find('#potensi').exists()).toBe(true);
        expect(wrapper.find('#sotk').exists()).toBe(true);
        expect(wrapper.find('#pembangunan').exists()).toBe(true);
        expect(wrapper.find('#kegiatan').exists()).toBe(true);
        expect(wrapper.find('#ppid').exists()).toBe(true);
        expect(wrapper.find('#layanan-mandiri').exists()).toBe(true);
        expect(wrapper.find('#peta').exists()).toBe(true);

        // Section Peta Wilayah Desa Tamarenja (Kanvas Leaflet bersih tanpa iframe place-card + toggle Peta/Satelit + tombol Rute)
        const petaSection = wrapper.find('[data-testid="beranda-peta-section"]');
        expect(petaSection.exists()).toBe(true);
        expect(petaSection.text()).toContain('Peta Wilayah Desa Tamarenja');
        expect(petaSection.text()).toContain('Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94353');
        expect(petaSection.text()).toContain('Senin - Jumat, 08.00 - 15.30 WITA');
        expect(petaSection.find('iframe').exists()).toBe(false);
        const mapCanvas = petaSection.get('[data-testid="beranda-peta-canvas"]');
        expect(mapCanvas.attributes('data-map-mode')).toBe('m');
        expect(mapCanvas.attributes('data-has-boundary')).toBe('true');
        expect(mapCanvas.classes()).not.toContain('flex-1');
        expect(mapCanvas.classes()).toContain('h-[340px]');
        expect(mapCanvas.classes()).toContain('min-h-[340px]');
        expect(mapCanvas.classes()).toContain('lg:flex-1');
        expect(petaSection.get('[data-testid="btn-peta-petunjuk-arah"]').attributes('href')).toContain(
            'https://www.google.com/maps/dir/?api=1&destination=',
        );
        expect(petaSection.get('[data-testid="btn-peta-buka-maps"]').attributes('href')).toContain(
            'https://www.google.com/maps/search/?api=1&query=',
        );

        await petaSection.get('[data-testid="btn-map-satellite"]').trigger('click');
        expect(mapCanvas.attributes('data-map-mode')).toBe('k');
        await petaSection.get('[data-testid="btn-map-roadmap"]').trigger('click');
        expect(mapCanvas.attributes('data-map-mode')).toBe('m');

        // Section Potensi & Komoditas Desa dan Section Dokumen Publik PPID tampil rapi
        const potensiSection = wrapper.find('[data-testid="beranda-potensi-section"]');
        expect(potensiSection.exists()).toBe(true);
        const potensiCards = potensiSection.findAll('[data-testid="beranda-potensi-card"]');
        expect(potensiCards).toHaveLength(3);
        expect(potensiSection.findAll('img')).toHaveLength(3);
        expect(potensiSection.findAll('svg')).toHaveLength(0);
        expect(potensiSection.text()).toContain('Sentra Salak Tamarenja');
        expect(potensiSection.text()).toContain('300–350 Hektare');
        expect(potensiSection.text()).toContain('100–300 mdpl');
        expect(potensiSection.text()).toContain('4 Provinsi');

        // SDGs Desa tergabung hemat ruang di Kartu Indikator Desa dan membuka modal 18 tujuan saat diklik
        expect(wrapper.find('#sdgs').exists()).toBe(false);
        expect(wrapper.get('[data-testid="beranda-sdgs-total-score"]').text()).toBe('64,85');
        expect(wrapper.find('[data-testid="beranda-sdgs-modal"]').exists()).toBe(false);

        await wrapper.get('[data-testid="btn-open-sdgs-modal"]').trigger('click');
        const sdgsModal = wrapper.get('[data-testid="beranda-sdgs-modal"]');
        expect(sdgsModal.findAll('[data-testid="beranda-sdgs-card"]')).toHaveLength(18);
        expect(sdgsModal.text()).toContain('Desa Tanpa Kemiskinan');
        expect(sdgsModal.text()).toContain('Kelembagaan Desa Dinamis dan Budaya Desa Adaptif');

        const ppidSection = wrapper.find('[data-testid="beranda-ppid-section"]');
        expect(ppidSection.exists()).toBe(true);
        expect(ppidSection.findAll('[data-testid="beranda-ppid-card"]')).toHaveLength(1);
        expect(ppidSection.text()).toContain('Perdes APBDes Tahun Anggaran 2026');
        expect(ppidSection.get('[data-testid="link-selengkapnya-ppid"]').attributes('href')).toBe('/unduhan');

        // Papan Struktur Organisasi memiliki section sendiri terpisah dari #profil
        expect(wrapper.find('#profil').find('#sotk').exists()).toBe(false);

        // Gambar latar Hero Beranda berubah dinamis saat profil.hero_background_url tersedia
        await wrapper.setProps({
            profil: {
                nama_desa: 'Tamarenja',
                daftar_dusun: ['Dusun I', 'Dusun II'],
                jam_pelayanan: 'Senin - Jumat, 08.00 - 15.30 WITA',
                alamat_kantor: 'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94353',
                no_wa_pelayanan: '6281245001122',
                hero_background_url: '/storage/hero/panorama-tamarenja.webp',
            },
        });
        expect(wrapper.get('[data-testid="beranda-hero-bg-image"]').attributes('src')).toBe(
            '/storage/hero/panorama-tamarenja.webp',
        );
        expect(wrapper.find('[data-testid="beranda-sotk-section"]').exists()).toBe(true);

        // Setiap section heading tidak memiliki deskripsi heading
        expect(wrapper.text()).not.toContain('Gambaran umum wilayah, visi-misi pembangunan berkelanjutan');
        expect(wrapper.text()).not.toContain('Informasi proyek pembangunan fisik serta dokumentasi foto progres');
        expect(wrapper.text()).not.toContain('Dokumentasi musyawarah desa, gotong royong, pembangunan sosial');
        expect(wrapper.text()).not.toContain('Akses pengurusan surat administrasi resmi dan pengecekan status bantuan sosial');

        // Proyek card: tidak ada badge jumlah foto (X/3 Foto) dan sumber dana tampil sebagai teks biasa tanpa badge
        const proyekCards = wrapper.findAll('[data-testid="beranda-proyek-card"]');
        expect(proyekCards).toHaveLength(4);
        expect(proyekCards[0].text()).not.toContain('/3 Foto');
        expect(proyekCards[0].text()).toContain('Dana Desa (DDS)');
        expect(proyekCards[0].find('span.bg-blue-50').exists()).toBe(false);

        expect(wrapper.find('[data-testid="publik-download-rekap-pembangunan-pdf"]').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Unduh PDF Rekap');
        expect(wrapper.find('[role="progressbar"]').exists()).toBe(false);

        // Kegiatan card: tidak ada badge kategori maupun informasi lokasi
        const kegiatanCards = wrapper.findAll('[data-testid="beranda-kegiatan-card"]');
        expect(kegiatanCards).toHaveLength(3);
        expect(kegiatanCards[0].text()).not.toContain('Musyawarah Desa');
        expect(kegiatanCards[0].text()).not.toContain('Aula Kantor Desa Tamarenja');

        expect(wrapper.find('[data-testid="beranda-statistik-section"]').exists()).toBe(true);
        const ctaLayanan = wrapper.find('[data-testid="cta-layanan-mandiri"]');
        expect(ctaLayanan.exists()).toBe(true);
        expect(ctaLayanan.findAll('svg')).toHaveLength(0);
        expect(wrapper.find('a[href="#profil"]').exists()).toBe(false);

        // Seksi Profil Desa tidak menampilkan heading Sejarah & Karakteristik Wilayah, Mata Pencaharian, & Jam Pelayanan
        const profilSection = wrapper.find('#profil');
        expect(profilSection.text()).not.toContain('Sejarah & Karakteristik Wilayah');
        expect(profilSection.text()).not.toContain('Membangun Kemandirian & Kesejahteraan');
        expect(profilSection.text()).not.toContain('Mata Pencaharian Utama');
        expect(profilSection.text()).not.toContain('Jam Pelayanan Kantor');

        // Layanan Mandiri card: tidak ada badge & tidak ada icon selain checklist
        const suratCard = wrapper.get('[data-testid="card-layanan-surat"]');
        const bansosCard = wrapper.get('[data-testid="card-layanan-bansos"]');
        expect(suratCard.text()).not.toContain('10 Jenis Surat');
        expect(bansosCard.text()).not.toContain('Transparan & Terlindungi');
        expect(suratCard.findAll('svg')).toHaveLength(3);
        expect(bansosCard.findAll('svg')).toHaveLength(3);

        // Component Bantuan Operasional Pelayanan dihapus
        expect(wrapper.find('#layanan-mandiri').text()).not.toContain('Bantuan Operasional Pelayanan');
        expect(wrapper.find('#layanan-mandiri').text()).not.toContain('Jl. Hi. Paggaru No. 80');

        // Indikator 5 Penilaian Desa di seksi Profil Desa (Rincian IKS/IKE/IKL hanya tampil di Modal saat diklik)
        const indikatorDesa = wrapper.find('[data-testid="beranda-indikator-desa"]');
        expect(indikatorDesa.exists()).toBe(true);
        expect(indikatorDesa.text()).toContain('Desa Maju');
        expect(indikatorDesa.text()).toContain('0,7143');
        expect(indikatorDesa.text()).toContain('Desa Swasembada');
        expect(indikatorDesa.text()).toContain('Indeks Desa: 74,20');
        expect(indikatorDesa.text()).toContain('PODES BPS: Perkebunan & Irigasi');
        expect(wrapper.find('[data-testid="beranda-idm-modal"]').exists()).toBe(false);

        await wrapper.get('[data-testid="btn-open-idm-modal"]').trigger('click');
        const idmModal = wrapper.get('[data-testid="beranda-idm-modal"]');
        expect(idmModal.text()).toContain('Ketahanan Sosial (IKS)');
        expect(idmModal.text()).toContain('Ketahanan Ekonomi (IKE)');
        expect(idmModal.text()).toContain('Lingkungan & Sarpras (IKL)');
    });

    it('renders pembangunan without dusun filter tabs and navigates 0%, 50%, 100% slider modal photos in Beranda.vue', async () => {
        const proyekList = [
            {
                id: 10,
                tahun_anggaran: 2026,
                nama_kegiatan: 'Drainase Saluran Lingkungan',
                lokasi_dusun: 'Dusun I',
                sumber_dana: 'dds',
                sumber_dana_label: 'Dana Desa (DDS)',
                pagu_anggaran: 90000000,
                status_proyek: 'sedang_dikerjakan',
                volume_fisik: '200 M',
                pelaksana_kegiatan: 'TPK Desa Tamarenja',
                foto_0_url: '/storage/proyek/10-0.webp',
                foto_50_url: '/storage/proyek/10-50.webp',
                foto_100_url: null,
            },
            {
                id: 11,
                tahun_anggaran: 2026,
                nama_kegiatan: 'Rabat Beton Jalan Usaha Tani',
                lokasi_dusun: 'Dusun II',
                sumber_dana: 'add',
                sumber_dana_label: 'Alokasi Dana Desa (ADD)',
                pagu_anggaran: 180000000,
                status_proyek: 'selesai',
                foto_0_url: '/storage/proyek/11-0.webp',
                foto_50_url: '/storage/proyek/11-50.webp',
                foto_100_url: '/storage/proyek/11-100.webp',
            },
        ];

        const wrapper = mount(Beranda, {
            props: {
                tahun_aktif: 2026,
                profil: {
                    nama_desa: 'Tamarenja',
                    daftar_dusun: ['Dusun I', 'Dusun II'],
                },
                proyek_terbaru: proyekList,
                kegiatan_terbaru: [],
            },
        });

        // Pastikan tidak ada tab filter dusun dan kartu tidak menduplikasi badge dusun & status yang ada di modal
        expect(wrapper.find('[data-testid="pembangunan-filter-dusun"]').exists()).toBe(false);
        const cards = wrapper.findAll('[data-testid="beranda-proyek-card"]');
        expect(cards).toHaveLength(2);
        expect(cards[0].findComponent({ name: 'StatusBadge' }).exists()).toBe(false);
        expect(cards[0].text()).not.toContain('Dusun I');
        expect(cards[0].text()).not.toContain('Sedang Dikerjakan');

        // Buka modal slider foto pada proyek pertama
        await wrapper.findAll('[data-testid="btn-lihat-foto-progres"]')[0].trigger('click');
        expect(wrapper.find('[data-testid="beranda-proyek-modal"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="beranda-proyek-modal"]').findComponent({ name: 'StatusBadge' }).exists()).toBe(false);
        expect(wrapper.find('[data-testid="beranda-proyek-modal"]').text()).toContain('Dusun I');
        expect(wrapper.find('[data-testid="beranda-proyek-modal"]').text()).toContain('Sedang Dikerjakan');
        expect(wrapper.find('[data-testid="slider-stage-label"]').text()).toContain('Titik 0%');
        expect(wrapper.find('[data-testid="slider-active-image"]').attributes('src')).toBe('/storage/proyek/10-0.webp');

        // Geser ke slide berikutnya (50%)
        await wrapper.find('[data-testid="slider-next-btn"]').trigger('click');
        expect(wrapper.find('[data-testid="slider-stage-label"]').text()).toContain('Titik 50%');
        expect(wrapper.find('[data-testid="slider-active-image"]').attributes('src')).toBe('/storage/proyek/10-50.webp');

        // Geser ke slide 100% yang belum memiliki foto -> tampilkan fallback message
        await wrapper.find('[data-testid="slider-next-btn"]').trigger('click');
        expect(wrapper.find('[data-testid="slider-stage-label"]').text()).toContain('Titik 100%');
        expect(wrapper.find('[data-testid="slider-empty-photo"]').text()).toContain('Foto belum didokumentasikan untuk tahap ini');

        // Tutup modal
        await wrapper.find('[data-testid="base-modal-close"]').trigger('click');
        expect(wrapper.find('[data-testid="beranda-proyek-modal"]').exists()).toBe(false);
    });

    it('renders responsive SOTK organization chart on Beranda without mobile horizontal scroll hint or fixed mobile min-width', () => {
        const sotkPemerintah = [
            { id: 1, urutan: 1, nama_lengkap: 'Baswan Laramang', jabatan: 'Kepala Desa', kelompok_sotk: 'pimpinan' },
            { id: 2, urutan: 2, nama_lengkap: 'Arif Sandi', jabatan: 'Sekretaris Desa', kelompok_sotk: 'sekretariat', nip_niap: '198604122010011008' },
            { id: 3, urutan: 3, nama_lengkap: 'Efendi', jabatan: 'Kepala Urusan Keuangan', kelompok_sotk: 'sekretariat' },
            { id: 4, urutan: 4, nama_lengkap: 'Andri', jabatan: 'Kepala Urusan Tata Usaha dan Umum', kelompok_sotk: 'sekretariat' },
            { id: 5, urutan: 5, nama_lengkap: 'Kisman', jabatan: 'Kepala Urusan Perencanaan', kelompok_sotk: 'sekretariat' },
            { id: 6, urutan: 6, nama_lengkap: 'Arifain', jabatan: 'Kepala Seksi Pemerintahan', kelompok_sotk: 'pelaksana_teknis' },
            { id: 7, urutan: 7, nama_lengkap: 'Alwin', jabatan: 'Kepala Seksi Kesejahteraan', kelompok_sotk: 'pelaksana_teknis' },
            { id: 8, urutan: 8, nama_lengkap: 'Sandra', jabatan: 'Kepala Seksi Pelayanan', kelompok_sotk: 'pelaksana_teknis' },
            { id: 9, urutan: 9, nama_lengkap: 'Sharil', jabatan: 'Kepala Dusun I', kelompok_sotk: 'kewilayahan_dusun' },
            { id: 10, urutan: 10, nama_lengkap: 'Moh. Irfan', jabatan: 'Kepala Dusun II', kelompok_sotk: 'kewilayahan_dusun' },
            { id: 11, urutan: 11, nama_lengkap: 'Taufik. E', jabatan: 'Kepala Dusun III', kelompok_sotk: 'kewilayahan_dusun' },
        ];
        const sotkBpd = [
            { id: 12, urutan: 12, nama_lengkap: 'Drs. H. Mahmud Lamakarate', jabatan: 'Ketua BPD', kelompok_sotk: 'bpd' },
            { id: 13, urutan: 13, nama_lengkap: 'Hj. Rostina', jabatan: 'Sekretaris BPD', kelompok_sotk: 'bpd' },
        ];

        const wrapper = mount(Beranda, {
            props: {
                tahun_aktif: 2026,
                profil: {
                    nama_desa: 'Tamarenja',
                    daftar_dusun: ['Dusun I', 'Dusun II', 'Dusun III'],
                },
                sotk_pemerintah: sotkPemerintah,
                sotk_bpd: sotkBpd,
            },
        });

        const sotkSection = wrapper.get('[data-testid="beranda-sotk-section"]');
        const chartBoard = sotkSection.get('[data-testid="sotk-org-chart"]');

        // Tidak lagi menampilkan petunjuk geser horizontal dan tidak memaksa min-w-[960px] pada mobile
        expect(sotkSection.text()).not.toContain('Geser untuk melihat bagan lengkap');
        expect(chartBoard.classes()).not.toContain('overflow-x-auto');
        expect(chartBoard.classes()).toContain('lg:overflow-x-auto');

        const chartInner = chartBoard.element.firstElementChild;
        expect(chartInner.classList.contains('min-w-[960px]')).toBe(false);
        expect(chartInner.classList.contains('w-full')).toBe(true);
        expect(chartInner.classList.contains('lg:min-w-[960px]')).toBe(true);

        // Seluruh 13 pejabat tampil satu kali tanpa duplikasi DOM
        expect(sotkSection.findAll('[data-testid="beranda-sotk-card"]')).toHaveLength(13);

        // Setiap tingkat hierarki dan sayap koordinasi BPD terpetakan dengan urutan mobile yang bersih
        expect(sotkSection.get('[data-testid="sotk-tier-kaur"]').classes()).toContain('order-2');
        expect(sotkSection.get('[data-testid="sotk-tier-kasi"]').classes()).toContain('order-2');
        expect(sotkSection.get('[data-testid="sotk-tier-kadus"]').classes()).toContain('order-2');
        const bpdWing = sotkSection.get('[data-testid="sotk-bpd-wing"]');
        expect(bpdWing.classes()).toContain('order-4');
        expect(bpdWing.text()).toContain('Garis Koordinasi');
        expect(bpdWing.text()).toContain('Drs. H. Mahmud Lamakarate');
        expect(bpdWing.text()).toContain('Hj. Rostina');
    });

    it('filters categories on KegiatanIndex.vue and Unduhan.vue', async () => {
        const kegiatanWrapper = mount(KegiatanIndex, {
            props: {
                filters: { kategori: '' },
                kategori_options: [
                    { value: 'gotong_royong', label: 'Gotong Royong' },
                    { value: 'musdes', label: 'Musyawarah Desa (Musdes)' },
                ],
                kegiatan: {
                    data: [
                        {
                            id: 1,
                            judul: 'Kerja Bakti Dusun I',
                            slug: 'kerja-bakti-dusun-i',
                            kategori_label: 'Gotong Royong',
                            tanggal_kegiatan: '2026-04-10',
                            lokasi_dusun: 'Dusun I',
                            ringkasan: 'Gotong royong warga',
                            foto_sampul_url: null,
                        },
                    ],
                    links: [],
                },
            },
        });

        const cardWrapper = kegiatanWrapper.find('[data-testid="publik-kegiatan-card-1"]');
        const cardHtml = cardWrapper.html();
        expect(cardHtml).toContain('Baca Dokumentasi Lengkap');
        expect(cardHtml).toContain('Dokumentasi Foto');
        expect(cardHtml).not.toContain('lucide-map-pin');
        expect(cardWrapper.find('.bg-blue-50').exists()).toBe(false);

        await kegiatanWrapper.find('[data-testid="publik-filter-kategori-kegiatan"]').setValue('gotong_royong');
        expect(router.get).toHaveBeenCalledWith(
            '/kegiatan',
            { kategori: 'gotong_royong' },
            expect.any(Object),
        );

        const unduhanWrapper = mount(Unduhan, {
            props: {
                filters: { kategori: '', tahun: null },
                kategori_options: [{ value: 'perdes', label: 'Peraturan Desa (Perdes)' }],
                available_tahun: [2026, 2025],
                dokumen: [
                    {
                        id: 5,
                        judul_dokumen: 'Perdes APBDes 2026',
                        kategori: 'perdes',
                        kategori_label: 'Peraturan Desa (Perdes)',
                        tahun_dokumen: 2026,
                        ukuran_file_kb: 512,
                        jumlah_unduhan: 12,
                        download_url: '/unduhan/5/file',
                    },
                ],
            },
        });

        const btnDownloadPpid = unduhanWrapper.get('[data-testid="publik-download-ppid-5"]');
        expect(btnDownloadPpid.element.tagName).toBe('BUTTON');
        expect(btnDownloadPpid.attributes('data-download-url')).toBe('/unduhan/5/file');
        axios.get.mockResolvedValueOnce({
            data: new Blob(['%PDF-1.4'], { type: 'application/pdf' }),
            headers: { 'content-type': 'application/pdf' },
        });
        await btnDownloadPpid.trigger('click');
        await flushPromises();
        expect(axios.get).toHaveBeenCalledWith(
            '/unduhan/5/file',
            expect.objectContaining({ responseType: 'blob' }),
        );
        await unduhanWrapper.find('[data-testid="publik-filter-kategori-ppid"]').setValue('perdes');
        expect(router.get).toHaveBeenCalledWith(
            '/unduhan',
            { kategori: 'perdes', tahun: undefined },
            expect.any(Object),
        );
    });

    it('renders public-kegiatan-skeleton and public-unduhan-skeleton when in-page filtering is loading', async () => {
        const kegiatanWrapper = mount(KegiatanIndex, {
            props: {
                kegiatan: {
                    data: [
                        {
                            id: 1,
                            judul: 'Kerja Bakti Dusun I',
                            slug: 'kerja-bakti-dusun-i',
                            tanggal_kegiatan: '2026-04-10',
                            ringkasan: 'Gotong royong warga',
                        },
                    ],
                },
            },
        });

        expect(kegiatanWrapper.find('[data-testid="public-kegiatan-skeleton"]').exists()).toBe(false);
        expect(kegiatanWrapper.find('[data-testid="publik-kegiatan-card-1"]').exists()).toBe(true);

        setInPageLoading(true);
        await nextTick();
        expect(kegiatanWrapper.find('[data-testid="public-kegiatan-skeleton"]').exists()).toBe(true);
        expect(kegiatanWrapper.find('[data-testid="publik-kegiatan-card-1"]').exists()).toBe(false);

        resetPageLoading();
        await nextTick();
        expect(kegiatanWrapper.find('[data-testid="public-kegiatan-skeleton"]').exists()).toBe(false);
        kegiatanWrapper.unmount();

        const unduhanWrapper = mount(Unduhan, {
            props: {
                dokumen: [
                    {
                        id: 5,
                        judul_dokumen: 'Perdes APBDes 2026',
                        kategori_label: 'Perdes',
                        tahun_dokumen: 2026,
                        ukuran_file_kb: 512,
                        jumlah_unduhan: 12,
                    },
                ],
            },
        });

        expect(unduhanWrapper.find('[data-testid="public-unduhan-skeleton"]').exists()).toBe(false);
        expect(unduhanWrapper.find('[data-testid="publik-ppid-row-5"]').exists()).toBe(true);

        setInPageLoading(true);
        await nextTick();
        expect(unduhanWrapper.find('[data-testid="public-unduhan-skeleton"]').exists()).toBe(true);
        expect(unduhanWrapper.find('[data-testid="publik-ppid-row-5"]').exists()).toBe(false);

        resetPageLoading();
        await nextTick();
        expect(unduhanWrapper.find('[data-testid="public-unduhan-skeleton"]').exists()).toBe(false);
        unduhanWrapper.unmount();
    });
});
