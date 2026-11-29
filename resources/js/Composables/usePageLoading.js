import { readonly, ref } from 'vue';
import { router } from '@inertiajs/vue3';

export const SMART_DELAY_MS = 80;
export const MIN_DISPLAY_MS = 180;

const isRouteNavigating = ref(false);
const isInPageLoading = ref(false);
const isYearReloading = ref(false);
const targetSkeletonPreset = ref('dashboard');

let listenersRegistered = false;
let removeStartListener = null;
let removeFinishListener = null;
let delayTimer = null;
let minDisplayTimer = null;
let skeletonShownAt = 0;
let pendingRouteNav = false;

export function normalizePathname(rawUrl) {
    if (!rawUrl) {
        return '/';
    }

    let pathname = '/';
    try {
        if (typeof rawUrl === 'object' && typeof rawUrl.pathname === 'string') {
            pathname = rawUrl.pathname;
        } else {
            const str = String(rawUrl);
            if (str.startsWith('http://') || str.startsWith('https://')) {
                pathname = new URL(str).pathname;
            } else {
                pathname = str.split('?')[0].split('#')[0] || '/';
            }
        }
    } catch {
        pathname = String(rawUrl).split('?')[0].split('#')[0] || '/';
    }

    if (pathname.length > 1) {
        pathname = pathname.replace(/\/+$/, '');
    }

    return pathname || '/';
}

export function resolveSkeletonPreset(rawUrl) {
    const path = normalizePathname(rawUrl);

    if (path === '/panel/dashboard' || path === '/panel') {
        return 'dashboard';
    }
    if (
        path === '/panel/kependudukan' ||
        path === '/panel/pembangunan' ||
        path === '/panel/sosial/bansos'
    ) {
        return 'table-stats';
    }
    if (path === '/panel/apbdes') {
        return 'apbdes';
    }
    if (path.startsWith('/panel/persuratan')) {
        return 'table-tabs';
    }
    if (path === '/panel/sosial/kegiatan') {
        return 'table-simple';
    }
    if (path === '/panel/pengaturan/profil-desa' || path === '/panel/akun') {
        return 'form-cards';
    }
    if (path === '/panel/pengaturan/sotk') {
        return 'sotk';
    }
    if (path.startsWith('/panel/pengaturan')) {
        return 'settings-table';
    }
    if (path.startsWith('/panel')) {
        return 'table-simple';
    }
    if (path === '/login') {
        return 'auth';
    }
    if (path === '/') {
        return 'public-beranda';
    }
    if (path === '/kegiatan') {
        return 'public-grid';
    }
    if (path.startsWith('/kegiatan/')) {
        return 'public-detail';
    }
    if (path === '/unduhan') {
        return 'public-list';
    }
    if (path === '/layanan-mandiri' || path.startsWith('/verifikasi-surat')) {
        return 'public-form';
    }

    return 'public-beranda';
}

function clearTimers() {
    if (delayTimer) {
        clearTimeout(delayTimer);
        delayTimer = null;
    }
    if (minDisplayTimer) {
        clearTimeout(minDisplayTimer);
        minDisplayTimer = null;
    }
}

export function handleVisitStart(event, currentPathOverride = null) {
    const visit = event?.detail?.visit;
    if (!visit || visit.prefetch) {
        return;
    }

    const method = String(visit.method || 'get').toLowerCase();
    const targetPath = normalizePathname(visit.url);
    const currentPath =
        currentPathOverride !== null
            ? normalizePathname(currentPathOverride)
            : normalizePathname(
                  typeof window !== 'undefined' ? window.location.pathname : '/',
              );

    if (method === 'post' && targetPath === '/panel/filter-tahun') {
        isYearReloading.value = true;
        return;
    }

    if (method !== 'get') {
        return;
    }

    if (targetPath === currentPath) {
        isInPageLoading.value = true;
        return;
    }

    // Navigasi lintas halaman dengan Smart Delay anti-flicker (80ms)
    clearTimers();
    pendingRouteNav = true;
    targetSkeletonPreset.value = resolveSkeletonPreset(targetPath);

    delayTimer = setTimeout(() => {
        delayTimer = null;
        if (pendingRouteNav) {
            isRouteNavigating.value = true;
            skeletonShownAt = Date.now();
        }
    }, SMART_DELAY_MS);
}

export function handleVisitFinish(event) {
    const visit = event?.detail?.visit;
    if (visit?.prefetch) {
        return;
    }

    // Jika visit terinterupsi oleh navigasi baru yang sedang berjalan, biarkan state navigasi baru tetap aktif
    if (visit?.interrupted) {
        return;
    }

    const method = String(visit?.method || 'get').toLowerCase();
    const targetPath = normalizePathname(visit?.url);

    if (method === 'post' && targetPath === '/panel/filter-tahun') {
        isYearReloading.value = false;
        return;
    }

    isInPageLoading.value = false;
    pendingRouteNav = false;

    if (delayTimer) {
        clearTimeout(delayTimer);
        delayTimer = null;
    }

    if (isRouteNavigating.value) {
        const elapsed = Date.now() - skeletonShownAt;
        const remaining = MIN_DISPLAY_MS - elapsed;
        if (remaining > 0) {
            minDisplayTimer = setTimeout(() => {
                minDisplayTimer = null;
                if (!pendingRouteNav) {
                    isRouteNavigating.value = false;
                }
            }, remaining);
        } else {
            isRouteNavigating.value = false;
        }
    }
}

export function setYearReloading(active) {
    isYearReloading.value = Boolean(active);
}

export function setInPageLoading(active) {
    isInPageLoading.value = Boolean(active);
}

export function resetPageLoading() {
    clearTimers();
    pendingRouteNav = false;
    skeletonShownAt = 0;
    isRouteNavigating.value = false;
    isInPageLoading.value = false;
    isYearReloading.value = false;
    targetSkeletonPreset.value = 'dashboard';
}

function ensureListeners() {
    if (listenersRegistered || typeof router?.on !== 'function') {
        return;
    }

    listenersRegistered = true;
    removeStartListener = router.on('start', (event) => handleVisitStart(event));
    removeFinishListener = router.on('finish', (event) =>
        handleVisitFinish(event),
    );
}

export function teardownPageLoadingListeners() {
    if (typeof removeStartListener === 'function') {
        removeStartListener();
    }
    if (typeof removeFinishListener === 'function') {
        removeFinishListener();
    }
    removeStartListener = null;
    removeFinishListener = null;
    listenersRegistered = false;
    resetPageLoading();
}

export function usePageLoading() {
    ensureListeners();

    return {
        isRouteNavigating: readonly(isRouteNavigating),
        isInPageLoading: readonly(isInPageLoading),
        isYearReloading: readonly(isYearReloading),
        targetSkeletonPreset: readonly(targetSkeletonPreset),
        setYearReloading,
        setInPageLoading,
        resetPageLoading,
    };
}
