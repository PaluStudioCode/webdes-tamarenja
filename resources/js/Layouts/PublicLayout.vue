<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Clock,
    FileText,
    Landmark,
    Mail,
    MapPin,
    Menu,
    Phone,
    X,
} from 'lucide-vue-next';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';
import PageSkeleton from '@/Components/Skeleton/PageSkeleton.vue';
import { usePageLoading } from '@/Composables/usePageLoading';

defineProps({
    noPadding: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const { isRouteNavigating, targetSkeletonPreset } = usePageLoading();

const isMobileMenuOpen = ref(false);
const scrollProgress = ref(0);
const activeHash = ref('');

const profilDesa = computed(() => page.props?.profil_desa || {});
const isAuthenticated = computed(() => Boolean(page.props?.auth?.user));
const isBillingOwner = computed(() => Boolean(page.props?.auth?.user?.is_billing_owner));
const isWebsiteLockedPreview = computed(
    () =>
        isBillingOwner.value &&
        Boolean(page.props?.billing_status?.is_enforced) &&
        page.props?.billing_status?.is_active === false,
);

const namaDesa = computed(() => profilDesa.value.nama_desa || 'Tamarenja');
const wilayahDesa = computed(() => {
    const parts = [
        profilDesa.value.kecamatan ? `Kec. ${profilDesa.value.kecamatan}` : '',
        profilDesa.value.kabupaten ? `Kab. ${profilDesa.value.kabupaten}` : '',
    ].filter(Boolean);

    return parts.join(', ');
});

const logoSrc = computed(() => {
    if (profilDesa.value.logo_url) {
        return profilDesa.value.logo_url;
    }
    if (profilDesa.value.logo_desa_path) {
        return `/storage/${profilDesa.value.logo_desa_path}`;
    }
    return null;
});

const cleanWaDigits = computed(() =>
    String(profilDesa.value.no_wa_pelayanan || '').replace(/[^0-9]/g, ''),
);

const waHref = computed(() =>
    cleanWaDigits.value ? `https://wa.me/${cleanWaDigits.value}` : '#',
);

const currentPath = computed(() => {
    const raw = String(page.url || '/');
    const withoutQuery = raw.split('?')[0] || '/';
    return withoutQuery.length > 1 ? withoutQuery.replace(/\/+$/, '') : '/';
});

function isPathActive(prefix, exact = false) {
    if (exact) {
        return currentPath.value === prefix;
    }
    return (
        currentPath.value === prefix ||
        currentPath.value.startsWith(`${prefix}/`)
    );
}

function isSectionActive(hash) {
    if (hash === '#profil' && isPathActive('/profil')) return true;
    if (hash === '#pembangunan' && isPathActive('/transparansi/pembangunan')) return true;
    if (hash === '#kegiatan' && isPathActive('/kegiatan')) return true;

    if (currentPath.value !== '/') {
        return false;
    }
    if (hash === '#beranda' || hash === '') {
        return !activeHash.value || activeHash.value === '#beranda';
    }
    return activeHash.value === hash;
}

function closeMenus() {
    isMobileMenuOpen.value = false;
}

function handleBerandaClick(event) {
    closeMenus();
    const isHome = currentPath.value === '/' || currentPath.value === '';
    if (isHome) {
        event.preventDefault();
        const heroEl = document.getElementById('beranda') || document.body;
        if (typeof window !== 'undefined' && window.history && window.history.pushState) {
            window.history.pushState(null, '', '/');
        }
        activeHash.value = '';
        heroEl.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });
    }
}

function handleNavClick(event, targetHash) {
    closeMenus();
    const isHome = currentPath.value === '/' || currentPath.value === '';
    if (isHome) {
        event.preventDefault();
        const targetEl = document.querySelector(targetHash);
        if (targetEl) {
            if (typeof window !== 'undefined' && window.history && window.history.pushState) {
                window.history.pushState(null, '', targetHash);
            } else if (typeof window !== 'undefined') {
                window.location.hash = targetHash;
            }
            activeHash.value = targetHash;
            targetEl.classList.add('scroll-reveal-visible');
            targetEl.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }
}

function updateScrollMetrics() {
    if (typeof window === 'undefined') return;
    const scrollTop = window.scrollY || document.documentElement.scrollTop;
    const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    if (docHeight > 0) {
        scrollProgress.value = Math.min(100, Math.max(0, Math.round((scrollTop / docHeight) * 100)));
    } else {
        scrollProgress.value = 0;
    }

    if (currentPath.value === '/') {
        const sections = ['#kegiatan', '#pembangunan', '#sotk', '#potensi', '#profil', '#beranda'];
        const scrollThreshold = scrollTop + 160;
        let matched = '';
        for (const hash of sections) {
            const el = document.querySelector(hash);
            if (el && el.offsetTop <= scrollThreshold) {
                if (hash === '#potensi' || hash === '#sotk') {
                    matched = '#profil';
                } else if (hash === '#beranda') {
                    matched = '';
                } else {
                    matched = hash;
                }
                break;
            }
        }
        activeHash.value = matched;
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('scroll', updateScrollMetrics, { passive: true });
        updateScrollMetrics();
    }
});

onUnmounted(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('scroll', updateScrollMetrics);
    }
});

watch(
    () => page.url,
    () => {
        closeMenus();
    },
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <GlobalNotificationHost />

        <!-- Pita Pratinjau Khusus 1 Akun Pengelola saat Website Terkunci untuk Publik -->
        <div
            v-if="isWebsiteLockedPreview"
            data-testid="billing-owner-preview-banner"
            class="border-b border-amber-300 bg-amber-100 px-4 py-2 text-xs text-amber-950"
        >
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 sm:px-2 lg:px-4">
                <span>
                    <strong>Mode Pratinjau Pengelola:</strong> Website saat ini sedang terkunci bagi pengunjung publik &amp; perangkat desa sampai pembayaran dikonfirmasi.
                </span>
                <Link
                    href="/billing"
                    class="inline-flex items-center rounded bg-slate-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-800"
                >
                    Kembali ke Panel Konfirmasi
                </Link>
            </div>
        </div>

        <!-- Top Navbar (6 Item Datar, Tanpa Tombol Login Internal Mencolok) -->
        <header
            data-testid="public-navbar"
            class="sticky top-0 z-40 border-b border-slate-200 bg-white"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8"
            >
                <!-- Identitas Desa -->
                <Link
                    href="/"
                    class="flex items-center gap-3 focus:outline-none"
                >
                    <img
                        v-if="logoSrc"
                        :src="logoSrc"
                        :alt="`Logo Desa ${namaDesa}`"
                        class="h-9 w-9 rounded-md object-contain"
                    />
                    <div
                        v-else
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-blue-700 text-white"
                    >
                        <Landmark class="h-5 w-5" :stroke-width="1.75" />
                    </div>

                    <div class="leading-tight">
                        <span class="block text-sm font-semibold text-slate-900 sm:text-base">
                            Desa {{ namaDesa }}
                        </span>
                        <span
                            v-if="wilayahDesa"
                            class="hidden text-xs text-slate-500 sm:block"
                        >
                            {{ wilayahDesa }}
                        </span>
                    </div>
                </Link>

                <!-- Navigasi Desktop (6 Item Datar) -->
                <nav
                    aria-label="Navigasi utama"
                    data-testid="public-desktop-nav"
                    class="hidden items-center gap-1 lg:flex"
                >
                    <!-- 1. Beranda -->
                    <Link
                        href="/"
                        :class="[
                            'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isSectionActive('#beranda')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                        @click="handleBerandaClick($event)"
                    >
                        Beranda
                    </Link>

                    <!-- 2. Profil Desa -->
                    <a
                        href="/#profil"
                        :class="[
                            'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isSectionActive('#profil')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                        @click="handleNavClick($event, '#profil')"
                    >
                        Profil Desa
                    </a>

                    <!-- 3. Pembangunan Desa -->
                    <a
                        href="/#pembangunan"
                        :class="[
                            'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isSectionActive('#pembangunan')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                        @click="handleNavClick($event, '#pembangunan')"
                    >
                        Pembangunan Desa
                    </a>

                    <!-- 4. Kegiatan -->
                    <a
                        href="/#kegiatan"
                        :class="[
                            'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isSectionActive('#kegiatan')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                        @click="handleNavClick($event, '#kegiatan')"
                    >
                        Kegiatan
                    </a>

                    <!-- 5. Unduhan PPID -->
                    <Link
                        href="/unduhan"
                        :class="[
                            'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                            isPathActive('/unduhan')
                                ? 'bg-blue-50 text-blue-700'
                                : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                    >
                        Unduhan PPID
                    </Link>

                    <!-- 6. Tombol Aksen Login -->
                    <Link
                        href="/login"
                        data-testid="navbar-login-btn"
                        class="ml-2 inline-flex h-10 items-center justify-center rounded-md bg-blue-700 px-4 text-sm font-medium text-white transition-colors hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-1"
                    >
                        Login
                    </Link>
                </nav>

                <!-- Tombol Toggle Mobile -->
                <button
                    type="button"
                    aria-label="Buka menu navigasi"
                    data-testid="public-mobile-toggle"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-md text-slate-600 hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                    @click="isMobileMenuOpen = !isMobileMenuOpen"
                >
                    <X v-if="isMobileMenuOpen" class="h-5 w-5" :stroke-width="2" />
                    <Menu v-else class="h-5 w-5" :stroke-width="2" />
                </button>
            </div>

            <!-- Menu Navigasi Mobile -->
            <div
                v-if="isMobileMenuOpen"
                data-testid="public-mobile-menu"
                class="border-t border-slate-200 bg-white px-4 py-3 lg:hidden"
            >
                <div class="flex flex-col gap-1">
                    <Link
                        href="/"
                        class="flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="handleBerandaClick($event)"
                    >
                        Beranda
                    </Link>

                    <a
                        href="/#profil"
                        class="flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="handleNavClick($event, '#profil')"
                    >
                        Profil Desa
                    </a>

                    <a
                        href="/#pembangunan"
                        class="flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="handleNavClick($event, '#pembangunan')"
                    >
                        Pembangunan Desa
                    </a>

                    <a
                        href="/#kegiatan"
                        class="flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="handleNavClick($event, '#kegiatan')"
                    >
                        Kegiatan
                    </a>

                    <Link
                        href="/unduhan"
                        class="flex min-h-[44px] items-center rounded-md px-3 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        @click="closeMenus"
                    >
                        Unduhan PPID
                    </Link>

                    <Link
                        href="/login"
                        data-testid="mobile-navbar-login-btn"
                        class="mt-2 inline-flex min-h-[44px] items-center justify-center rounded-md bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800"
                        @click="closeMenus"
                    >
                        Login
                    </Link>
                </div>
            </div>

            <!-- Bar Indikator Scroll Halus di Bagian Bawah Navbar -->
            <div class="h-0.5 w-full bg-slate-100 overflow-hidden" aria-hidden="true">
                <div
                    class="h-full bg-gradient-to-r from-blue-600 via-indigo-600 to-blue-700 transition-all duration-150 ease-out"
                    :style="{ width: `${scrollProgress}%` }"
                ></div>
            </div>
        </header>

        <!-- Slot Opsional Hero / Sub-header Lebar Penuh -->
        <slot v-if="!isRouteNavigating" name="banner" />

        <!-- Kontainer Konten Utama max-w-7xl -->
        <main
            data-testid="public-main-container"
            :class="[
                'mx-auto w-full max-w-7xl flex-1 px-4 sm:px-6 lg:px-8',
                noPadding && !isRouteNavigating ? '' : 'py-8 sm:py-10',
            ]"
        >
            <PageSkeleton
                v-if="isRouteNavigating"
                :preset="targetSkeletonPreset"
            />
            <slot v-else />
        </main>

        <!-- Footer Resmi Pemerintah Desa -->
        <footer
            data-testid="public-footer"
            class="border-t border-slate-200 bg-white text-slate-600"
        >
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-8 md:grid-cols-3">
                    <!-- Kolom 1: Alamat Kantor & Jam Pelayanan -->
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Pemerintah Desa {{ namaDesa }}
                        </p>
                        <p
                            v-if="wilayahDesa"
                            class="mt-0.5 text-xs text-slate-500"
                        >
                            {{ wilayahDesa }}
                            <template v-if="profilDesa.provinsi">
                                — {{ profilDesa.provinsi }}
                            </template>
                        </p>

                        <ul class="mt-4 space-y-2.5 text-sm">
                            <li
                                v-if="profilDesa.alamat_kantor"
                                class="flex items-start gap-2.5"
                            >
                                <MapPin
                                    class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"
                                    :stroke-width="1.75"
                                />
                                <span>{{ profilDesa.alamat_kantor }}</span>
                            </li>
                            <li
                                v-if="profilDesa.jam_pelayanan"
                                class="flex items-start gap-2.5"
                            >
                                <Clock
                                    class="mt-0.5 h-4 w-4 shrink-0 text-slate-400"
                                    :stroke-width="1.75"
                                />
                                <span>{{ profilDesa.jam_pelayanan }}</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Kolom 2: Kontak Resmi Pelayanan -->
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Kontak Pelayanan Desa
                        </p>
                        <ul class="mt-4 space-y-2.5 text-sm">
                            <li v-if="profilDesa.email_desa">
                                <a
                                    :href="`mailto:${profilDesa.email_desa}`"
                                    class="inline-flex items-center gap-2.5 hover:text-blue-700"
                                >
                                    <Mail
                                        class="h-4 w-4 shrink-0 text-slate-400"
                                        :stroke-width="1.75"
                                    />
                                    <span>{{ profilDesa.email_desa }}</span>
                                </a>
                            </li>
                            <li v-if="profilDesa.no_wa_pelayanan">
                                <a
                                    :href="waHref"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-2.5 tabular-nums hover:text-blue-700"
                                >
                                    <Phone
                                        class="h-4 w-4 shrink-0 text-slate-400"
                                        :stroke-width="1.75"
                                    />
                                    <span>{{ profilDesa.no_wa_pelayanan }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Kolom 3: Tautan Cepat Informasi Publik & PPID -->
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Keterbukaan Informasi Publik
                        </p>
                        <ul class="mt-4 space-y-2 text-sm">
                            <li>
                                <Link
                                    href="/unduhan"
                                    data-testid="footer-ppid-link"
                                    class="inline-flex items-center gap-2 hover:text-blue-700"
                                >
                                    <FileText
                                        class="h-4 w-4 shrink-0 text-slate-400"
                                        :stroke-width="1.75"
                                    />
                                    <span>Pusat Unduhan Dokumen Resmi PPID</span>
                                </Link>
                            </li>
                            <li>
                                <a
                                    href="/#pembangunan"
                                    class="hover:text-blue-700"
                                >
                                    Dokumentasi Pembangunan Desa
                                </a>
                            </li>
                            <li>
                                <Link
                                    href="/layanan-mandiri"
                                    class="hover:text-blue-700"
                                >
                                    Layanan Mandiri Warga
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Baris Bawah: Hak Cipta & Tautan Halus Panel Perangkat Desa -->
                <div
                    class="mt-8 flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row"
                >
                    <p>
                        &copy; {{ new Date().getFullYear() }} Pemerintah Desa
                        {{ namaDesa }}. Hak cipta dilindungi.
                    </p>
                    <Link
                        :href="isAuthenticated ? '/panel/dashboard' : '/login'"
                        data-testid="footer-panel-link"
                        class="text-slate-500 transition-colors hover:text-slate-800"
                    >
                        Panel Perangkat Desa
                    </Link>
                </div>
            </div>
        </footer>
    </div>
</template>
