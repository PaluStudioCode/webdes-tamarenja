import { mount } from '@vue/test-utils';
import { usePage } from '@inertiajs/vue3';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import Dashboard from '@/Pages/Panel/Dashboard.vue';

vi.mock('vue-chartjs', () => ({
    Bar: {
        name: 'Bar',
        props: ['data', 'options'],
        template: '<div data-testid="chartjs-bar-stub"></div>',
    },
}));

const ROLE_FIXTURES = {
    sekdes: { id: 1, name: 'Sekretaris Desa', email: 'sekdes@desa.id', role: 'sekdes' },
    kepala_desa: { id: 2, name: 'Kepala Desa', email: 'kades@desa.id', role: 'kepala_desa' },
    kaur_keuangan: { id: 3, name: 'Kaur Keuangan', email: 'keuangan@desa.id', role: 'kaur_keuangan' },
    operator_pelayanan: { id: 4, name: 'Operator Pelayanan', email: 'pelayanan@desa.id', role: 'operator_pelayanan' },
};

function setupAuthRole(role = 'sekdes') {
    const page = usePage();
    page.url = '/panel/dashboard';
    page.props.auth = {
        user: ROLE_FIXTURES[role] || ROLE_FIXTURES.sekdes,
    };
    page.props.profil_desa = {
        nama_desa: 'Tamarenja',
        tahun_anggaran_aktif: 2026,
        daftar_dusun: ['Dusun I', 'Dusun II'],
    };
    page.props.filter_tahun = 2026;
    page.props.available_tahun = [2026, 2025];
    page.props.antrean_surat_count = 2;
    page.props.flash = {};
}

const sampleDashboardProps = {
    tahun_anggaran: 2026,
    apbdes: {
        id: 1,
        jenis_dokumen: 'perubahan',
        jenis_dokumen_label: 'APBDes Perubahan (P-APBDes)',
        total_pagu_belanja: 1250000000,
        total_realisasi_belanja: 950000000,
        persentase_serapan_belanja: 76,
        lima_bidang: [
            {
                kode: 'bidang_1',
                nama: 'Bidang 1: Penyelenggaraan Pemerintahan Desa',
                pagu_anggaran: 400000000,
                total_realisasi: 350000000,
                persentase_serapan: 87.5,
            },
            {
                kode: 'bidang_2',
                nama: 'Bidang 2: Pelaksanaan Pembangunan Desa (Fisik & Non-Fisik)',
                pagu_anggaran: 550000000,
                total_realisasi: 400000000,
                persentase_serapan: 72.73,
            },
        ],
    },
    pembangunan: {
        total_proyek: 3,
        selesai_count: 1,
        sedang_dikerjakan_count: 2,
        rata_progres_fisik: 75,
        daftar_proyek: [
            {
                id: 101,
                nama_kegiatan: 'Pembangunan Talud Penahan Tanah Dusun II',
                lokasi_dusun: 'Dusun II',
                sumber_dana_label: 'Dana Desa (DDS)',
                pagu_anggaran: 180000000,
                realisasi_anggaran: 120000000,
                persentase_serapan: 66.67,
                progres_fisik: 70,
                status_proyek: 'sedang_dikerjakan',
                status_label: 'Sedang Dikerjakan',
                catatan_kendala: 'Menunggu pengiriman material batu kali.',
            },
        ],
    },
    persuratan: {
        antrean_menunggu_count: 2,
        surat_keluar_terbit_count: 34,
        surat_masuk_count: 12,
    },
    sosial: {
        total_penerima_bansos: 48,
        penerima_aktif_count: 45,
        kk_belum_menerima_count: 5,
        per_jenis: [
            { jenis_bantuan: 'blt_dd', label: 'BLT Dana Desa', jumlah: 25 },
            { jenis_bantuan: 'pkh', label: 'PKH', jumlah: 20 },
        ],
        penduduk_aktif_count: 104,
        kk_aktif_count: 28,
    },
};

describe('Dashboard (/panel/dashboard)', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        setupAuthRole('sekdes');
    });

    it('merender 4 kartu ringkasan statistik interaktif beserta tautan modul masing-masing', () => {
        const wrapper = mount(Dashboard, {
            props: sampleDashboardProps,
        });

        expect(wrapper.get('[data-testid="dashboard-title"]').text()).toBe('Dashboard');
        expect(wrapper.get('[data-testid="dashboard-year-badge"]').text()).toContain('TA 2026');
        expect(wrapper.get('[data-testid="dashboard-year-badge"]').text()).toContain('1 Jan – 31 Des 2026');

        const statCards = wrapper.findAll('[data-testid="stat-card"]');
        expect(statCards).toHaveLength(4);

        expect(statCards[0].attributes('href')).toBe('/panel/kependudukan');
        expect(statCards[0].get('[data-testid="stat-card-value"]').text()).toBe('104 Jiwa');
        expect(statCards[0].get('[data-testid="stat-card-subtext"]').text()).toContain('28 Kartu Keluarga');

        expect(statCards[1].attributes('href')).toBe('/panel/apbdes');
        expect(statCards[1].get('[data-testid="stat-card-value"]').text()).toBe('Rp 950.000.000');
        expect(statCards[1].get('[data-testid="stat-card-subtext"]').text()).toContain('Rp 1.250.000.000');

        expect(statCards[2].attributes('href')).toBe('/panel/pembangunan');
        expect(statCards[2].get('[data-testid="stat-card-value"]').text()).toBe('1 / 3 Selesai');

        expect(statCards[3].attributes('href')).toBe('/panel/persuratan/antrean');
        expect(statCards[3].get('[data-testid="stat-card-value"]').text()).toBe('34 Terbit');
    });

    it('mengarahkan kartu Layanan Surat ke surat-keluar saat tidak ada antrean menunggu', () => {
        const wrapper = mount(Dashboard, {
            props: {
                ...sampleDashboardProps,
                persuratan: {
                    antrean_menunggu_count: 0,
                    surat_keluar_terbit_count: 34,
                    surat_masuk_count: 12,
                },
            },
        });

        const statCards = wrapper.findAll('[data-testid="stat-card"]');
        expect(statCards[3].attributes('href')).toBe('/panel/persuratan/surat-keluar');
    });

    it('merender Grafik Serapan 5 Bidang APBDes (beserta skeleton & empty state) dan 5 pintasan Cetak Laporan PDF F4 dengan parameter query yang akurat', () => {
        const wrapper = mount(Dashboard, {
            props: sampleDashboardProps,
        });

        // Grafik 5 bidang tampil tanpa empty/skeleton
        expect(wrapper.find('[data-testid="apbdes-chart-container"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="apbdes-chart-skeleton"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="apbdes-chart-empty"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="dashboard-apbdes-link"]').attributes('href')).toBe('/panel/apbdes');

        // 5 Pintasan cetak PDF F4 menggunakan query param sesuai controller
        expect(wrapper.get('[data-testid="pdf-shortcut-apbdes"]').attributes('href')).toBe(
            '/panel/apbdes/cetak-pdf?tahun=2026&jenis_dokumen=perubahan',
        );
        expect(wrapper.get('[data-testid="pdf-shortcut-pembangunan"]').attributes('href')).toBe(
            '/panel/pembangunan/cetak-pdf?tahun=2026',
        );
        expect(wrapper.get('[data-testid="pdf-shortcut-surat-keluar"]').attributes('href')).toBe(
            '/panel/persuratan/surat-keluar/cetak-agenda?tahun=2026',
        );
        expect(wrapper.get('[data-testid="pdf-shortcut-surat-masuk"]').attributes('href')).toBe(
            '/panel/persuratan/surat-masuk/cetak-agenda?tahun=2026',
        );
        expect(wrapper.get('[data-testid="pdf-shortcut-bansos"]').attributes('href')).toBe(
            '/panel/sosial/bansos/cetak-pdf?tahun=2026',
        );

        // State loadingChart menampilkan skeleton
        const wrapperSkeleton = mount(Dashboard, {
            props: {
                ...sampleDashboardProps,
                loadingChart: true,
            },
        });
        expect(wrapperSkeleton.find('[data-testid="apbdes-chart-skeleton"]').exists()).toBe(true);

        // State kosong (semua pagu & realisasi 0) menampilkan empty state
        const wrapperEmpty = mount(Dashboard, {
            props: {
                ...sampleDashboardProps,
                apbdes: {
                    ...sampleDashboardProps.apbdes,
                    lima_bidang: [],
                },
            },
        });
        expect(wrapperEmpty.find('[data-testid="apbdes-chart-empty"]').exists()).toBe(true);
    });

    it('merender baris ke-3 berisi Tabel Pembangunan Fisik berkolom Pagu Anggaran & Realisasi tanpa komponen Bantuan Sosial', () => {
        const wrapper = mount(Dashboard, {
            props: sampleDashboardProps,
        });

        // Tabel Proyek tampil penuh dengan kolom Pagu Anggaran & Realisasi
        const projectsSection = wrapper.get('[data-testid="dashboard-projects-section"]');
        expect(wrapper.get('[data-testid="dashboard-pembangunan-link"]').attributes('href')).toBe('/panel/pembangunan');
        expect(projectsSection.text()).toContain('Pagu Anggaran');
        expect(projectsSection.text()).toContain('Realisasi');
        expect(projectsSection.text()).not.toContain('Progres Fisik');
        expect(projectsSection.text()).not.toContain('Serapan Dana');

        const row101 = wrapper.get('[data-testid="dashboard-project-row-101"]');
        expect(row101.text()).toContain('Pembangunan Talud Penahan Tanah Dusun II');
        expect(row101.text()).toContain('Rp 180.000.000');
        expect(row101.text()).toContain('Rp 120.000.000');
        expect(wrapper.find('[data-testid="project-kendala-101"]').exists()).toBe(false);

        // Komponen Bantuan Sosial & DTSEN tidak ditampilkan
        expect(wrapper.find('[data-testid="dashboard-bansos-section"]').exists()).toBe(false);

        // Empty state proyek
        const emptyWrapper = mount(Dashboard, {
            props: {
                ...sampleDashboardProps,
                pembangunan: {
                    ...sampleDashboardProps.pembangunan,
                    daftar_proyek: [],
                },
            },
        });
        expect(emptyWrapper.find('[data-testid="dashboard-projects-empty"]').exists()).toBe(true);
    });

    it('mengadaptasi StatCard, grafik, tabel proyek, dan pintasan PDF secara ketat untuk kaur_keuangan dan operator_pelayanan', () => {
        // 1. Kaur Keuangan: 2 StatCard (APBDes + Pembangunan), grafik & tabel proyek tampil, hanya 2 PDF shortcut
        setupAuthRole('kaur_keuangan');
        const keuanganWrap = mount(Dashboard, { props: sampleDashboardProps });

        const keuanganCards = keuanganWrap.findAll('[data-testid="stat-card"]');
        expect(keuanganCards).toHaveLength(2);
        expect(keuanganCards[0].attributes('href')).toBe('/panel/apbdes');
        expect(keuanganCards[1].attributes('href')).toBe('/panel/pembangunan');
        expect(keuanganWrap.find('[data-testid="apbdes-chart-container"]').exists()).toBe(true);
        expect(keuanganWrap.find('[data-testid="dashboard-projects-section"]').exists()).toBe(true);
        expect(keuanganWrap.find('[data-testid="pdf-shortcut-apbdes"]').exists()).toBe(true);
        expect(keuanganWrap.find('[data-testid="pdf-shortcut-pembangunan"]').exists()).toBe(true);
        expect(keuanganWrap.find('[data-testid="pdf-shortcut-surat-keluar"]').exists()).toBe(false);
        expect(keuanganWrap.find('[data-testid="pdf-shortcut-surat-masuk"]').exists()).toBe(false);
        expect(keuanganWrap.find('[data-testid="pdf-shortcut-bansos"]').exists()).toBe(false);

        // 2. Operator Pelayanan: 3 StatCard (Kependudukan + Surat + Bansos), tanpa grafik APBDes & tanpa tabel proyek, hanya 3 PDF shortcut
        setupAuthRole('operator_pelayanan');
        const pelayananWrap = mount(Dashboard, { props: sampleDashboardProps });

        const pelayananCards = pelayananWrap.findAll('[data-testid="stat-card"]');
        expect(pelayananCards).toHaveLength(3);
        expect(pelayananCards[0].attributes('href')).toBe('/panel/kependudukan');
        expect(pelayananCards[1].attributes('href')).toBe('/panel/persuratan/antrean');
        expect(pelayananCards[2].attributes('href')).toBe('/panel/sosial/bansos');
        expect(pelayananWrap.find('[data-testid="apbdes-chart-container"]').exists()).toBe(false);
        expect(pelayananWrap.find('[data-testid="dashboard-projects-section"]').exists()).toBe(false);
        expect(pelayananWrap.find('[data-testid="pdf-shortcut-apbdes"]').exists()).toBe(false);
        expect(pelayananWrap.find('[data-testid="pdf-shortcut-pembangunan"]').exists()).toBe(false);
        expect(pelayananWrap.find('[data-testid="pdf-shortcut-surat-keluar"]').exists()).toBe(true);
        expect(pelayananWrap.find('[data-testid="pdf-shortcut-surat-masuk"]').exists()).toBe(true);
        expect(pelayananWrap.find('[data-testid="pdf-shortcut-bansos"]').exists()).toBe(true);
    });
});
