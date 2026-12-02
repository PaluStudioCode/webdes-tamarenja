<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Clock,
    CreditCard,
    Landmark,
    Lock,
    LogIn,
    MessageCircle,
    ReceiptText,
} from 'lucide-vue-next';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';
import { formatDate, formatRupiah } from '@/Utils/formatters';

const props = defineProps({
    summary: {
        type: Object,
        required: true,
    },
    subscription: {
        type: Object,
        required: true,
    },
    active_invoice: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const profilDesa = computed(() => page.props?.profil_desa || {});
const namaDesa = computed(() => profilDesa.value.nama_desa || 'Tamarenja');

const cleanWaDigits = computed(() =>
    String(props.subscription?.no_wa_pengelola || '').replace(/[^0-9]/g, ''),
);

const waHref = computed(() => {
    if (!cleanWaDigits.value) {
        return null;
    }
    const text = encodeURIComponent(
        `Halo, saya dari Kantor Desa ${namaDesa.value} ingin konfirmasi tagihan langganan tahunan website.`,
    );
    return `https://wa.me/${cleanWaDigits.value}?text=${text}`;
});

const statusMeta = computed(() => {
    switch (props.summary?.status_code) {
        case 'menunggu_konfirmasi':
            return {
                badge: 'Menunggu Konfirmasi Pembayaran',
                badgeClass: 'border-blue-200 bg-blue-50 text-blue-800',
                iconWrapClass: 'bg-blue-50 text-blue-700',
                icon: Clock,
                title: 'Pembayaran Sedang Diverifikasi',
                description:
                    'Bukti transfer dari Kantor Desa telah diterima dan sedang menunggu konfirmasi pengelola. Website akan otomatis aktif kembali segera setelah pembayaran dikonfirmasi.',
            };
        case 'ditolak':
            return {
                badge: 'Bukti Transfer Perlu Diperbaiki',
                badgeClass: 'border-red-200 bg-red-50 text-red-700',
                iconWrapClass: 'bg-red-50 text-red-700',
                icon: AlertTriangle,
                title: 'Bukti Pembayaran Perlu Diunggah Ulang',
                description:
                    'Bukti transfer sebelumnya ditolak oleh pengelola. Silakan buka halaman tagihan untuk melihat catatan perbaikan dan mengunggah ulang bukti transfer.',
            };
        case 'kedaluwarsa':
            return {
                badge: 'Masa Aktif Tahunan Berakhir',
                badgeClass: 'border-amber-200 bg-amber-50 text-amber-800',
                iconWrapClass: 'bg-amber-50 text-amber-700',
                icon: Lock,
                title: 'Layanan Website Sementara Ditangguhkan',
                description:
                    'Masa aktif langganan tahunan website Pemerintah Desa telah berakhir. Silakan lakukan pembayaran perpanjangan melalui halaman tagihan agar website dapat digunakan kembali.',
            };
        case 'ditangguhkan':
            return {
                badge: 'Layanan Ditangguhkan',
                badgeClass: 'border-red-200 bg-red-50 text-red-700',
                iconWrapClass: 'bg-red-50 text-red-700',
                icon: Lock,
                title: 'Layanan Website Sedang Ditangguhkan',
                description:
                    'Akses portal publik dan panel operasional sementara dinonaktifkan oleh pengelola layanan. Silakan periksa halaman tagihan atau hubungi pengelola.',
            };
        default:
            return {
                badge: 'Menunggu Aktivasi Langganan Tahunan',
                badgeClass: 'border-amber-200 bg-amber-50 text-amber-800',
                iconWrapClass: 'bg-amber-50 text-amber-700',
                icon: Lock,
                title: 'Website Menunggu Pembayaran Aktivasi',
                description:
                    'Portal resmi dan panel operasional Desa Tamarenja dapat digunakan segera setelah pembayaran langganan tahunan diselesaikan dan dikonfirmasi oleh pengelola.',
            };
    }
});
</script>

<template>
    <Head :title="`Layanan Website Menunggu Aktivasi — Desa ${namaDesa}`" />
    <GlobalNotificationHost />

    <div
        data-testid="website-locked-page"
        class="flex min-h-screen flex-col justify-between bg-slate-50 text-slate-900"
    >
        <!-- Header Ringkas -->
        <header class="border-b border-slate-200 bg-white">
            <div
                class="mx-auto flex h-16 max-w-4xl items-center justify-between px-4 sm:px-6"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-blue-700 text-white"
                    >
                        <Landmark class="h-5 w-5" :stroke-width="1.75" />
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold text-slate-900 sm:text-base">
                            Pemerintah Desa {{ namaDesa }}
                        </p>
                        <p class="text-xs text-slate-500">
                            Status Layanan Website Resmi Desa
                        </p>
                    </div>
                </div>

                <Link
                    href="/login"
                    data-testid="locked-login-link"
                    class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
                >
                    <LogIn class="h-3.5 w-3.5" />
                    <span>Login</span>
                </Link>
            </div>
        </header>

        <!-- Konten Utama -->
        <main class="mx-auto flex w-full max-w-2xl flex-1 items-center px-4 py-10 sm:px-6">
            <div
                class="w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
            >
                <div class="p-6 text-center sm:p-8">
                    <div class="flex justify-center">
                        <div
                            :class="[
                                'flex h-14 w-14 items-center justify-center rounded-xl',
                                statusMeta.iconWrapClass,
                            ]"
                        >
                            <component
                                :is="statusMeta.icon"
                                class="h-7 w-7"
                                :stroke-width="1.75"
                            />
                        </div>
                    </div>

                    <div class="mt-4">
                        <span
                            :class="[
                                'inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold',
                                statusMeta.badgeClass,
                            ]"
                        >
                            {{ statusMeta.badge }}
                        </span>
                    </div>

                    <h1
                        class="mt-4 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl"
                    >
                        {{ statusMeta.title }}
                    </h1>

                    <p
                        class="mx-auto mt-2.5 max-w-lg text-sm leading-relaxed text-slate-600"
                    >
                        {{ statusMeta.description }}
                    </p>

                    <!-- Ringkasan Tagihan Aktif -->
                    <div
                        v-if="active_invoice"
                        class="mt-6 rounded-lg border border-slate-200 bg-slate-50 p-4 text-left"
                    >
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="space-y-0.5">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    Tagihan Tahunan Aktif
                                </p>
                                <p class="text-sm font-bold text-slate-900">
                                    {{ active_invoice.nomor_invoice }}
                                </p>
                                <p class="text-xs text-slate-600">
                                    Periode
                                    {{ formatDate(active_invoice.periode_mulai, 'medium') }}
                                    &ndash;
                                    {{ formatDate(active_invoice.periode_selesai, 'medium') }}
                                </p>
                            </div>
                            <div class="sm:text-right">
                                <p class="text-[11px] text-slate-500">
                                    Total Tagihan
                                </p>
                                <p class="text-lg font-bold tabular-nums text-blue-700">
                                    {{ formatRupiah(active_invoice.nominal) }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="subscription?.nomor_rekening"
                            class="mt-3 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-slate-200 pt-3 text-xs text-slate-600"
                        >
                            <CreditCard class="h-3.5 w-3.5 text-slate-400" />
                            <span>Rekening Tujuan:</span>
                            <strong class="font-semibold text-slate-900">
                                {{ subscription.nama_bank }}
                                {{ subscription.nomor_rekening }}
                            </strong>
                            <span>a.n.</span>
                            <strong class="font-semibold text-slate-900">
                                {{ subscription.atas_nama_rekening }}
                            </strong>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div
                        class="mt-6 flex flex-col justify-center gap-2.5 sm:flex-row"
                    >
                        <Link
                            href="/tagihan"
                            data-testid="locked-open-tagihan-btn"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-md bg-blue-700 px-5 text-sm font-semibold text-white transition-colors hover:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-700 focus:ring-offset-1"
                        >
                            <ReceiptText class="h-4 w-4" />
                            <span>Buka Halaman Tagihan &amp; Pembayaran</span>
                        </Link>

                        <a
                            v-if="waHref"
                            :href="waHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-md border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
                        >
                            <MessageCircle class="h-4 w-4 text-emerald-600" />
                            <span>Hubungi Pengelola</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <footer
            class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500"
        >
            &copy; {{ new Date().getFullYear() }} Sistem Informasi Pemerintah Desa
            {{ namaDesa }}.
        </footer>
    </div>
</template>
