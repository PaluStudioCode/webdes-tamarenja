import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DataTable from '@/Components/DataTable.vue';
import NikSearchAutocomplete from '@/Components/NikSearchAutocomplete.vue';
import PageSkeleton from '@/Components/Skeleton/PageSkeleton.vue';
import StatCard from '@/Components/StatCard.vue';
import {
    MIN_DISPLAY_MS,
    SMART_DELAY_MS,
    handleVisitFinish,
    handleVisitStart,
    resetPageLoading,
    resolveSkeletonPreset,
    usePageLoading,
} from '@/Composables/usePageLoading';
import AppLayout from '@/Layouts/AppLayout.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';

describe('Fase 1: Fondasi Sistem Skeleton Loading & Layout Global', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        resetPageLoading();
    });

    afterEach(() => {
        resetPageLoading();
        vi.useRealTimers();
    });

    it('memetakan seluruh route aplikasi ke preset PageSkeleton yang sesuai', () => {
        expect(resolveSkeletonPreset('/panel/dashboard')).toBe('dashboard');
        expect(resolveSkeletonPreset('/panel/kependudukan')).toBe('table-stats');
        expect(resolveSkeletonPreset('/panel/pembangunan')).toBe('table-stats');
        expect(resolveSkeletonPreset('/panel/sosial/bansos')).toBe('table-stats');
        expect(resolveSkeletonPreset('/panel/apbdes')).toBe('apbdes');
        expect(resolveSkeletonPreset('/panel/persuratan/antrean')).toBe('table-tabs');
        expect(resolveSkeletonPreset('/panel/persuratan/surat-keluar')).toBe('table-tabs');
        expect(resolveSkeletonPreset('/panel/persuratan/surat-masuk')).toBe('table-tabs');
        expect(resolveSkeletonPreset('/panel/sosial/kegiatan')).toBe('table-simple');
        expect(resolveSkeletonPreset('/panel/pengaturan/profil-desa')).toBe('form-cards');
        expect(resolveSkeletonPreset('/panel/akun')).toBe('form-cards');
        expect(resolveSkeletonPreset('/panel/pengaturan/sotk')).toBe('sotk');
        expect(resolveSkeletonPreset('/panel/pengaturan/pengguna')).toBe('settings-table');
        expect(resolveSkeletonPreset('/panel/pengaturan/ppid')).toBe('settings-table');
        expect(resolveSkeletonPreset('/panel/pengaturan/tahun-anggaran')).toBe('settings-table');
        expect(resolveSkeletonPreset('/')).toBe('public-beranda');
        expect(resolveSkeletonPreset('/kegiatan')).toBe('public-grid');
        expect(resolveSkeletonPreset('/kegiatan/gotong-royong')).toBe('public-detail');
        expect(resolveSkeletonPreset('/unduhan')).toBe('public-list');
        expect(resolveSkeletonPreset('/layanan-mandiri')).toBe('public-form');
        expect(resolveSkeletonPreset('/verifikasi-surat/abc-123')).toBe('public-form');
        expect(resolveSkeletonPreset('/login')).toBe('auth');
    });

    it('menerapkan Smart Delay 80ms anti-flicker, min display 180ms, same-path in-page loading, dan year reload', () => {
        const {
            isRouteNavigating,
            isInPageLoading,
            isYearReloading,
            targetSkeletonPreset,
        } = usePageLoading();

        // 1. Klik super cepat (< 80ms) tidak memicu kedipan skeleton
        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/panel/apbdes' } } },
            '/panel/dashboard',
        );
        vi.advanceTimersByTime(40);
        expect(isRouteNavigating.value).toBe(false);
        handleVisitFinish({
            detail: { visit: { method: 'get', url: '/panel/apbdes', completed: true } },
        });
        vi.advanceTimersByTime(200);
        expect(isRouteNavigating.value).toBe(false);

        // 2. Navigasi > 80ms menampilkan skeleton preset tujuan & bertahan minimal 180ms
        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/panel/kependudukan' } } },
            '/panel/dashboard',
        );
        vi.advanceTimersByTime(SMART_DELAY_MS);
        expect(isRouteNavigating.value).toBe(true);
        expect(targetSkeletonPreset.value).toBe('table-stats');

        // Selesai 30ms setelah tampil -> masih tertahan hingga min display 180ms
        vi.advanceTimersByTime(30);
        handleVisitFinish({
            detail: { visit: { method: 'get', url: '/panel/kependudukan', completed: true } },
        });
        expect(isRouteNavigating.value).toBe(true);

        vi.advanceTimersByTime(MIN_DISPLAY_MS);
        expect(isRouteNavigating.value).toBe(false);

        // 3. Same-path GET (filter/search/paginasi) mengaktifkan isInPageLoading instan tanpa mengganti halaman
        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/panel/kependudukan?search=budi' } } },
            '/panel/kependudukan',
        );
        expect(isInPageLoading.value).toBe(true);
        expect(isRouteNavigating.value).toBe(false);
        handleVisitFinish({
            detail: { visit: { method: 'get', url: '/panel/kependudukan?search=budi' } },
        });
        expect(isInPageLoading.value).toBe(false);

        // 4. Ganti Tahun Anggaran Navbar mengaktifkan isYearReloading
        handleVisitStart(
            { detail: { visit: { method: 'post', url: '/panel/filter-tahun' } } },
            '/panel/dashboard',
        );
        expect(isYearReloading.value).toBe(true);
        expect(isRouteNavigating.value).toBe(false);
        handleVisitFinish({
            detail: { visit: { method: 'post', url: '/panel/filter-tahun' } },
        });
        expect(isYearReloading.value).toBe(false);

        // 5. Prefetch & POST biasa diabaikan
        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/panel/apbdes', prefetch: true } } },
            '/panel/dashboard',
        );
        handleVisitStart(
            { detail: { visit: { method: 'post', url: '/panel/kependudukan/penduduk' } } },
            '/panel/kependudukan',
        );
        vi.advanceTimersByTime(200);
        expect(isRouteNavigating.value).toBe(false);
        expect(isInPageLoading.value).toBe(false);
    });

    it('merender seluruh preset PageSkeleton dengan aksesibilitas status & shimmer', () => {
        const presets = [
            'dashboard',
            'table-stats',
            'apbdes',
            'table-tabs',
            'settings-table',
            'table-simple',
            'form-cards',
            'sotk',
            'public-beranda',
            'public-grid',
            'public-detail',
            'public-list',
            'public-form',
            'auth',
        ];

        for (const preset of presets) {
            const wrapper = mount(PageSkeleton, { props: { preset } });
            const root = wrapper.get('[data-testid="page-skeleton"]');
            expect(root.attributes('role')).toBe('status');
            expect(root.attributes('aria-busy')).toBe('true');
            expect(root.attributes('data-skeleton-preset')).toBe(preset);
            expect(wrapper.findAll('.skeleton-shimmer').length).toBeGreaterThan(2);
            wrapper.unmount();
        }
    });

    it('merender skeleton baris di DataTable dan skeleton nilai di StatCard saat loading=true', () => {
        const tableWrap = mount(DataTable, {
            props: {
                columns: [
                    { key: 'nama', label: 'Nama' },
                    { key: 'jumlah', label: 'Jumlah', align: 'right' },
                ],
                rows: [],
                loading: true,
                skeletonRows: 4,
            },
        });

        expect(tableWrap.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);
        expect(tableWrap.findAll('[data-testid="data-table-skeleton"] tr')).toHaveLength(4);
        expect(tableWrap.find('[data-testid="empty-state"]').exists()).toBe(false);
        expect(tableWrap.text()).toContain('Nama');

        const statWrap = mount(StatCard, {
            props: {
                label: 'Penduduk Aktif',
                value: '1.230',
                subtext: '380 KK terdaftar',
                loading: true,
            },
        });

        expect(statWrap.find('[data-testid="stat-card-skeleton"]').exists()).toBe(true);
        expect(statWrap.find('[data-testid="stat-card-value"]').exists()).toBe(false);
        expect(statWrap.get('[data-testid="stat-card-label"]').text()).toBe('Penduduk Aktif');
    });

    it('menampilkan skeleton dropdown pada NikSearchAutocomplete saat pencarian sedang memuat', async () => {
        let resolveSearch;
        const pendingPromise = new Promise((resolve) => {
            resolveSearch = resolve;
        });

        const wrapper = mount(NikSearchAutocomplete, {
            props: {
                searchFn: () => pendingPromise,
            },
        });

        const input = wrapper.get('[data-testid="nik-search-input"]');
        await input.setValue('Budi');
        vi.advanceTimersByTime(350);
        await nextTick();

        expect(wrapper.find('[data-testid="nik-search-skeleton"]').exists()).toBe(true);

        resolveSearch([
            { id: 1, nik: '7203081205900001', nama_lengkap: 'Budi Santoso' },
        ]);
        await flushPromises();

        expect(wrapper.find('[data-testid="nik-search-skeleton"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="nik-option-1"]').exists()).toBe(true);
    });

    it('menampilkan PageSkeleton di dalam AppLayout dan PublicLayout ketika navigasi lintas halaman aktif', async () => {
        const page = usePage();
        page.url = '/panel/dashboard';
        page.props.auth.user = { id: 1, name: 'Sekdes', role: 'sekdes' };

        const appWrap = mount(AppLayout, {
            slots: { default: '<div data-testid="real-content">Konten Asli</div>' },
        });
        expect(appWrap.find('[data-testid="real-content"]').exists()).toBe(true);
        expect(appWrap.find('[data-testid="page-skeleton"]').exists()).toBe(false);

        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/panel/apbdes' } } },
            '/panel/dashboard',
        );
        vi.advanceTimersByTime(SMART_DELAY_MS);
        await nextTick();

        expect(appWrap.find('[data-testid="page-skeleton"]').exists()).toBe(true);
        expect(
            appWrap.get('[data-testid="page-skeleton"]').attributes('data-skeleton-preset'),
        ).toBe('apbdes');
        expect(appWrap.find('[data-testid="real-content"]').exists()).toBe(false);

        resetPageLoading();
        await nextTick();

        const pubWrap = mount(PublicLayout, {
            slots: {
                banner: '<div data-testid="hero-banner">Hero</div>',
                default: '<div data-testid="public-body">Isi Publik</div>',
            },
        });
        expect(pubWrap.find('[data-testid="hero-banner"]').exists()).toBe(true);

        handleVisitStart(
            { detail: { visit: { method: 'get', url: '/kegiatan' } } },
            '/',
        );
        vi.advanceTimersByTime(SMART_DELAY_MS);
        await nextTick();

        expect(pubWrap.find('[data-testid="hero-banner"]').exists()).toBe(false);
        expect(
            pubWrap.get('[data-testid="page-skeleton"]').attributes('data-skeleton-preset'),
        ).toBe('public-grid');
    });
});
