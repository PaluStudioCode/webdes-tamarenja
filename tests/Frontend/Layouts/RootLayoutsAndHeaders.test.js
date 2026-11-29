import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';
import PageHeader from '@/Components/PageHeader.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import AuthLayout from '@/Layouts/AuthLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

describe('Sub-Fase 3.2: Tiga Root Layout (PublicLayout, AuthLayout, AppLayout) & Header Kontekstual', () => {
    it('memasang GlobalNotificationHost tepat satu kali pada PublicLayout, AuthLayout, dan AppLayout', () => {
        const publicWrap = mount(PublicLayout, {
            slots: { default: '<p>Konten Publik</p>' },
        });
        expect(publicWrap.findAllComponents(GlobalNotificationHost)).toHaveLength(1);

        const authWrap = mount(AuthLayout, {
            slots: { default: '<form>Form Login</form>' },
        });
        expect(authWrap.findAllComponents(GlobalNotificationHost)).toHaveLength(1);

        usePage().props.auth.user = { id: 1, name: 'Sekretaris Desa', role: 'sekdes' };
        const appWrap = mount(AppLayout, {
            slots: { default: '<p>Konten Panel</p>' },
        });
        expect(appWrap.findAllComponents(GlobalNotificationHost)).toHaveLength(1);
    });

    describe('PublicLayout.vue', () => {
        it('menampilkan 6 item menu datar di Top Navbar tanpa tombol Login Internal, kontainer max-w-7xl, serta kontak lengkap di Footer', async () => {
            const wrapper = mount(PublicLayout, {
                slots: { default: '<div>Isi Halaman</div>' },
            });

            const navbar = wrapper.get('[data-testid="public-navbar"]');
            const desktopNav = wrapper.get('[data-testid="public-desktop-nav"]');

            expect(desktopNav.text()).toContain('Beranda');
            expect(desktopNav.text()).toContain('Profil Desa');
            expect(desktopNav.text()).toContain('Pembangunan Desa');
            expect(desktopNav.text()).toContain('Kegiatan');
            expect(desktopNav.text()).toContain('Unduhan PPID');
            expect(desktopNav.text()).toContain('Login');

            // Tidak ada dropdown Transparansi lagi, menu menjadi flat langsung
            expect(navbar.find('[data-testid="public-transparansi-trigger"]').exists()).toBe(false);
            expect(navbar.find('[data-testid="public-transparansi-dropdown"]').exists()).toBe(false);
            expect(desktopNav.find('a[href="/#profil"]').exists()).toBe(true);
            expect(desktopNav.find('a[href="/#pembangunan"]').exists()).toBe(true);
            expect(desktopNav.find('a[href="/#kegiatan"]').exists()).toBe(true);

            // Tombol Login di Top Navbar mengarah ke /login
            expect(navbar.find('a[href="/login"]').exists()).toBe(true);
            expect(navbar.get('[data-testid="navbar-login-btn"]').attributes('href')).toBe('/login');

            // Kontainer utama max-w-7xl
            expect(wrapper.get('[data-testid="public-main-container"]').classes()).toContain('max-w-7xl');

            // Footer wajib memuat alamat, jam pelayanan, email, WA, tautan PPID, & tautan halus Panel Perangkat Desa
            const footer = wrapper.get('[data-testid="public-footer"]');
            expect(footer.text()).toContain('Jl. Trans Sulawesi No. 12, Desa Tamarenja');
            expect(footer.text()).toContain('Senin - Jumat, 08.00 - 15.00 WITA');
            expect(footer.text()).toContain('pemdes@tamarenja.desa.id');
            expect(footer.text()).toContain('6281234567890');
            expect(footer.get('[data-testid="footer-ppid-link"]').attributes('href')).toBe('/unduhan');
            expect(footer.get('[data-testid="footer-panel-link"]').attributes('href')).toBe('/login');
            expect(footer.get('[data-testid="footer-panel-link"]').text()).toBe('Panel Perangkat Desa');
        });

        it('mendukung smooth auto-scroll ke seksi target saat navigasi diklik tanpa garis sorot outline pada section', async () => {
            const targetProfil = document.createElement('div');
            targetProfil.setAttribute('id', 'profil');
            document.body.appendChild(targetProfil);

            const scrollIntoViewSpy = vi.fn();
            targetProfil.scrollIntoView = scrollIntoViewSpy;

            const wrapper = mount(PublicLayout, {
                slots: { default: '<div>Isi Halaman</div>' },
                attachTo: document.body,
            });

            const linkProfil = wrapper.get('a[href="/#profil"]');
            await linkProfil.trigger('click');

            expect(scrollIntoViewSpy).toHaveBeenCalledWith({
                behavior: 'smooth',
                block: 'start',
            });
            expect(targetProfil.classList.contains('scroll-reveal-visible')).toBe(true);
            expect(targetProfil.classList.contains('section-scroll-highlight')).toBe(false);

            targetProfil.remove();
            wrapper.unmount();
        });
    });

    describe('AuthLayout.vue', () => {
        it('merender kartu login minimalis beridentitas desa dan tautan kembali ke portal publik', () => {
            const wrapper = mount(AuthLayout, {
                slots: { default: '<button type="submit">Masuk</button>' },
            });

            expect(wrapper.text()).toContain('Pemerintah Desa Tamarenja');
            expect(wrapper.text()).toContain('Panel Operasional & Administrasi Desa');
            expect(wrapper.text()).toContain('Masuk');
            expect(wrapper.find('a[href="/"]').exists()).toBe(true);
        });
    });

    describe('AppLayout.vue', () => {
        it('menerapkan isolasi menu sidebar ketat untuk 4 peran (sekdes, kaur_keuangan, operator_pelayanan, kepala_desa) serta menampilkan badge antrean surat', async () => {
            const page = usePage();
            page.url = '/panel/dashboard';
            page.props.antrean_surat_count = 4;
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa',
                role: 'sekdes',
            };

            const operatorWrap = mount(AppLayout, {
                slots: { default: '<div>Area Kerja</div>' },
            });

            // 1. Sekretaris Desa (Admin): semua menu tampil termasuk Pengaturan Sistem
            expect(operatorWrap.find('[data-testid="sidebar-link-kependudukan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-pembangunan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-apbdes"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-persuratan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-bansos"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-kegiatan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-pengaturan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="topbar-role-badge"]').exists()).toBe(false);
            expect(operatorWrap.get('[data-testid="persuratan-antrean-badge"]').text()).toBe('4');
            expect(operatorWrap.text()).not.toContain('Selamat Datang Kembali');

            // Uji collapsible & posisi fixed sidebar desktop
            const desktopSidebar = operatorWrap.get('[data-testid="desktop-sidebar"]');
            const mainWrapper = operatorWrap.get('[data-testid="app-main-wrapper"]');
            expect(desktopSidebar.classes()).toContain('fixed');
            expect(desktopSidebar.classes()).toContain('inset-y-0');
            expect(desktopSidebar.classes()).toContain('left-0');
            expect(desktopSidebar.classes()).toContain('w-64');
            expect(mainWrapper.classes()).toContain('lg:pl-64');
            await operatorWrap.get('[data-testid="desktop-sidebar-toggle"]').trigger('click');
            expect(desktopSidebar.classes()).toContain('w-20');
            expect(mainWrapper.classes()).toContain('lg:pl-20');

            // 2. Kaur Keuangan: hanya Dashboard, Pembangunan, dan APBDes
            page.props.auth.user = {
                id: 3,
                name: 'Kaur Keuangan',
                role: 'kaur_keuangan',
            };
            await nextTick();

            expect(operatorWrap.find('[data-testid="sidebar-link-pembangunan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-apbdes"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-kependudukan"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-persuratan"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-bansos"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-kegiatan"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-pengaturan"]').exists()).toBe(false);

            // 3. Operator Pelayanan: hanya Dashboard, Kependudukan, Persuratan, Bansos, Kegiatan
            page.props.auth.user = {
                id: 4,
                name: 'Operator Pelayanan',
                role: 'operator_pelayanan',
            };
            await nextTick();

            expect(operatorWrap.find('[data-testid="sidebar-link-kependudukan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-persuratan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-bansos"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-kegiatan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-pembangunan"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-apbdes"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="sidebar-link-pengaturan"]').exists()).toBe(false);

            // 4. Kepala Desa: semua 6 modul operasional tampil, Pengaturan Sistem wajib disembunyikan
            page.props.auth.user = {
                id: 2,
                name: 'Kepala Desa',
                role: 'kepala_desa',
            };
            await nextTick();

            expect(operatorWrap.find('[data-testid="sidebar-link-kependudukan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-pembangunan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-apbdes"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-persuratan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-bansos"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-kegiatan"]').exists()).toBe(true);
            expect(operatorWrap.find('[data-testid="sidebar-link-pengaturan"]').exists()).toBe(false);
            expect(operatorWrap.find('[data-testid="topbar-role-badge"]').exists()).toBe(false);
        });

        it('memisahkan menu Bantuan Sosial dan Kegiatan Desa menjadi menu tingkat utama independen di sidebar', () => {
            const page = usePage();
            page.url = '/panel/dashboard';
            page.props.auth.user = { id: 1, name: 'Sekretaris Desa', role: 'sekdes' };

            const wrapper = mount(AppLayout, {
                slots: { default: '<div>Konten</div>' },
            });

            // Menu Bantuan Sosial dan Kegiatan Desa berdiri sendiri sebagai menu tingkat utama
            const bansosLink = wrapper.find('[data-testid="sidebar-link-bansos"]');
            const kegiatanLink = wrapper.find('[data-testid="sidebar-link-kegiatan"]');
            expect(bansosLink.exists()).toBe(true);
            expect(bansosLink.text()).toContain('Bantuan Sosial');
            expect(bansosLink.attributes('href')).toBe('/panel/sosial/bansos');

            expect(kegiatanLink.exists()).toBe(true);
            expect(kegiatanLink.text()).toContain('Kegiatan Desa');
            expect(kegiatanLink.attributes('href')).toBe('/panel/sosial/kegiatan');

            // Tidak ada lagi menu gabungan sosial dengan sublink
            expect(wrapper.find('[data-testid="sidebar-link-sosial"]').exists()).toBe(false);
            expect(wrapper.find('[data-testid="sidebar-sublink-bansos"]').exists()).toBe(false);
            expect(wrapper.find('[data-testid="sidebar-sublink-kegiatan"]').exists()).toBe(false);
        });

        it('menampilkan dropdown Tahun Anggaran Sesi di 6 rute tahunan dan menyembunyikannya di rute lintas-waktu (kependudukan, antrean surat, kegiatan desa, pengaturan, akun)', async () => {
            const page = usePage();
            page.props.auth.user = { id: 1, name: 'Sekretaris Desa', role: 'sekdes' };
            page.props.filter_tahun = 2026;
            page.props.available_tahun = [2026, 2025];
            page.url = '/panel/pembangunan';

            const wrapper = mount(AppLayout, {
                slots: { default: '<div>Konten</div>' },
            });

            // Di /panel/pembangunan pemilih tahun tampil dengan periode tanggal dan dapat mengganti tahun sesi
            const selector = wrapper.get('[data-testid="topbar-year-selector"]');
            expect(selector.element.value).toBe('2026');
            expect(selector.text()).toContain('TA 2026 (Aktif)');
            expect(selector.text()).not.toContain('TA 2027');
            expect(wrapper.get('[data-testid="topbar-year-period"]').text()).toContain(
                '1 Jan – 31 Des 2026',
            );
            await selector.setValue('2025');
            expect(router.post).toHaveBeenCalledWith(
                '/panel/filter-tahun',
                { tahun: 2025 },
                { preserveScroll: true },
            );

            // Di rute lintas-waktu pemilih tahun wajib tersembunyi
            for (const crossTimeUrl of [
                '/panel/kependudukan',
                '/panel/persuratan/antrean',
                '/panel/sosial/kegiatan',
                '/panel/pengaturan/profil-desa',
                '/panel/akun',
            ]) {
                page.url = crossTimeUrl;
                await nextTick();
                expect(wrapper.find('[data-testid="topbar-year-selector"]').exists()).toBe(false);
            }

            // Kembali ke rute tahunan -> wajib tampil pada 6 rute tahunan
            for (const yearlyUrl of [
                '/panel/dashboard',
                '/panel/pembangunan',
                '/panel/apbdes',
                '/panel/persuratan/surat-keluar',
                '/panel/persuratan/surat-masuk',
                '/panel/sosial/bansos',
            ]) {
                page.url = yearlyUrl;
                await nextTick();
                expect(wrapper.find('[data-testid="topbar-year-selector"]').exists()).toBe(true);
            }
        });

        it('menutup slide-over drawer mobile secara otomatis saat navigasi berpindah atau item menu diklik', async () => {
            const page = usePage();
            page.props.auth.user = { id: 1, name: 'Sekretaris Desa', role: 'sekdes' };
            page.url = '/panel/dashboard';

            const wrapper = mount(AppLayout, {
                slots: { default: '<div>Konten</div>' },
            });

            expect(wrapper.find('[data-testid="mobile-sidebar-drawer"]').exists()).toBe(false);

            // Buka drawer mobile
            await wrapper.get('[data-testid="mobile-sidebar-toggle"]').trigger('click');
            expect(wrapper.find('[data-testid="mobile-sidebar-drawer"]').exists()).toBe(true);

            // Klik salah satu menu -> drawer otomatis menutup
            await wrapper.get('[data-testid="mobile-sidebar-link-pembangunan"]').trigger('click');
            expect(wrapper.find('[data-testid="mobile-sidebar-drawer"]').exists()).toBe(false);

            // Buka kembali lalu ubah URL navigasi Inertia -> drawer otomatis menutup
            await wrapper.get('[data-testid="mobile-sidebar-toggle"]').trigger('click');
            expect(wrapper.find('[data-testid="mobile-sidebar-drawer"]').exists()).toBe(true);

            page.url = '/panel/apbdes';
            await nextTick();
            expect(wrapper.find('[data-testid="mobile-sidebar-drawer"]').exists()).toBe(false);
        });
    });

    describe('PageHeader & ContextualTabs', () => {
        it('merender PageHeader dengan H1 tunggal di kiri dan slot Primary Action di kanan', () => {
            const wrapper = mount(PageHeader, {
                props: {
                    title: 'Proyek Pembangunan Fisik',
                },
                slots: {
                    actions: '<button type="button">+ Tambah Proyek</button>',
                },
            });

            expect(wrapper.findAll('h1')).toHaveLength(1);
            expect(wrapper.get('[data-testid="page-header-title"]').text()).toBe(
                'Proyek Pembangunan Fisik',
            );
            expect(wrapper.get('[data-testid="page-header-actions"]').text()).toContain(
                '+ Tambah Proyek',
            );
        });

        it('mendukung ContextualTabs berbasis v-model maupun berbasis sub-prefix URL beserta badge', async () => {
            // Mode v-model pada halaman yang sama
            const stateTabsWrap = mount(ContextualTabs, {
                props: {
                    modelValue: 'penduduk',
                    tabs: [
                        { key: 'penduduk', label: 'Data Penduduk' },
                        { key: 'kk', label: 'Kartu Keluarga' },
                    ],
                },
            });

            expect(
                stateTabsWrap.get('[data-testid="contextual-tab-penduduk"]').attributes('aria-selected'),
            ).toBe('true');

            await stateTabsWrap.get('[data-testid="contextual-tab-kk"]').trigger('click');
            expect(stateTabsWrap.emitted('update:modelValue')?.[0]).toEqual(['kk']);

            // Mode tautan sub-prefix URL (misal Persuratan)
            usePage().url = '/panel/persuratan/antrean';
            const routeTabsWrap = mount(ContextualTabs, {
                props: {
                    tabs: [
                        {
                            key: 'antrean',
                            label: 'Antrean Online',
                            href: '/panel/persuratan/antrean',
                            badge: 3,
                        },
                        {
                            key: 'surat-keluar',
                            label: 'Surat Keluar',
                            href: '/panel/persuratan/surat-keluar',
                        },
                    ],
                },
            });

            const antreanTab = routeTabsWrap.get('[data-testid="contextual-tab-antrean"]');
            expect(antreanTab.attributes('aria-current')).toBe('page');
            expect(antreanTab.text()).toContain('3');
        });
    });
});
