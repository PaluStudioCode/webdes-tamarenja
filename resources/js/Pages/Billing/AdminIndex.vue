<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Download,
    ExternalLink,
    Eye,
    KeyRound,
    LogOut,
    Pencil,
    Plus,
    ReceiptText,
    Save,
    Settings,
    Trash2,
    XCircle,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useFileDownload } from '@/Composables/useFileDownload';
import { formatDate, formatDateTime, formatRupiah } from '@/Utils/formatters';

const props = defineProps({
    active_tab: {
        type: String,
        default: 'tagihan',
    },
    summary: {
        type: Object,
        required: true,
    },
    subscription: {
        type: Object,
        required: true,
    },
    invoices: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        default: () => ({
            total_tagihan: 0,
            menunggu_konfirmasi: 0,
            belum_dibayar: 0,
            total_lunas_nominal: 0,
        }),
    },
});

const page = usePage();
const confirm = useConfirm();
const { downloadFile, isDownloading } = useFileDownload();
const authUser = computed(() => page.props?.auth?.user || {});
const namaDesa = computed(() => page.props?.profil_desa?.nama_desa || 'Tamarenja');

const currentTab = ref(
    ['tagihan', 'pengaturan', 'sandi'].includes(props.active_tab)
        ? props.active_tab
        : 'tagihan',
);

function statusBadgeClass(status) {
    switch (status) {
        case 'lunas':
            return 'border-emerald-200 bg-emerald-50 text-emerald-700';
        case 'menunggu_konfirmasi':
            return 'border-blue-200 bg-blue-50 text-blue-700';
        case 'ditolak':
            return 'border-red-200 bg-red-50 text-red-700';
        default:
            return 'border-amber-200 bg-amber-50 text-amber-800';
    }
}

function addDaysIso(dateStr, days) {
    const base = new Date(`${dateStr}T00:00:00`);
    if (Number.isNaN(base.getTime())) return dateStr;
    base.setDate(base.getDate() + days);
    return base.toISOString().slice(0, 10);
}

function addOneYearMinusOneDayIso(dateStr) {
    const base = new Date(`${dateStr}T00:00:00`);
    if (Number.isNaN(base.getTime())) return dateStr;
    base.setFullYear(base.getFullYear() + 1);
    base.setDate(base.getDate() - 1);
    return base.toISOString().slice(0, 10);
}

function cloneBreakdown(list) {
    const src = Array.isArray(list) ? list : [];
    return src.map((item) => ({
        label: item?.label || '',
        nominal:
            item?.nominal !== null && item?.nominal !== undefined && item?.nominal !== ''
                ? Number(item.nominal)
                : '',
        keterangan: item?.keterangan || '',
    }));
}

// ============================================================
// 1. Modal Tambah / Edit Tagihan Tahunan
// ============================================================
const isInvoiceModalOpen = ref(false);
const editingInvoice = ref(null);

const invoiceForm = useForm({
    tahun_periode: new Date().getFullYear(),
    judul_tagihan: '',
    periode_mulai: '',
    periode_selesai: '',
    tanggal_jatuh_tempo: '',
    nominal: props.subscription?.nominal_tahunan || 2500000,
    catatan_pengelola: '',
    rincian_biaya: cloneBreakdown(props.subscription?.rincian_biaya_default),
});

function openCreateInvoiceModal() {
    editingInvoice.value = null;
    const baseStart = props.subscription?.berlaku_sampai
        ? addDaysIso(props.subscription.berlaku_sampai, 1)
        : new Date().toISOString().slice(0, 10);
    const baseEnd = addOneYearMinusOneDayIso(baseStart);
    const startYear = Number(baseStart.slice(0, 4)) || new Date().getFullYear();
    const endYear = Number(baseEnd.slice(0, 4)) || startYear + 1;

    invoiceForm.reset();
    invoiceForm.clearErrors();
    invoiceForm.tahun_periode = startYear;
    invoiceForm.judul_tagihan = `Langganan Website Desa ${namaDesa.value} Periode ${startYear}/${endYear}`;
    invoiceForm.periode_mulai = baseStart;
    invoiceForm.periode_selesai = baseEnd;
    invoiceForm.tanggal_jatuh_tempo = addDaysIso(baseStart, 14);
    invoiceForm.nominal = Number(props.subscription?.nominal_tahunan || 2500000);
    invoiceForm.catatan_pengelola = '';
    invoiceForm.rincian_biaya = cloneBreakdown(props.subscription?.rincian_biaya_default);
    isInvoiceModalOpen.value = true;
}

function openEditInvoiceModal(inv) {
    isDetailModalOpen.value = false;
    editingInvoice.value = inv;
    invoiceForm.clearErrors();
    invoiceForm.tahun_periode = Number(inv.tahun_periode);
    invoiceForm.judul_tagihan = inv.judul_tagihan || '';
    invoiceForm.periode_mulai = inv.periode_mulai || '';
    invoiceForm.periode_selesai = inv.periode_selesai || '';
    invoiceForm.tanggal_jatuh_tempo = inv.tanggal_jatuh_tempo || '';
    invoiceForm.nominal = Number(inv.nominal || 2500000);
    invoiceForm.catatan_pengelola = inv.catatan_pengelola || '';
    invoiceForm.rincian_biaya = cloneBreakdown(inv.rincian_biaya);
    isInvoiceModalOpen.value = true;
}

function syncOneYearEndFromStart() {
    if (!invoiceForm.periode_mulai) return;
    invoiceForm.periode_selesai = addOneYearMinusOneDayIso(invoiceForm.periode_mulai);
    const yr = Number(invoiceForm.periode_mulai.slice(0, 4));
    if (yr) invoiceForm.tahun_periode = yr;
}

function addInvoiceBreakdownRow() {
    invoiceForm.rincian_biaya.push({ label: '', nominal: '', keterangan: '' });
}

function removeInvoiceBreakdownRow(index) {
    invoiceForm.rincian_biaya.splice(index, 1);
}

function submitInvoiceForm() {
    const payloadTransform = (data) => ({
        ...data,
        rincian_biaya: (data.rincian_biaya || [])
            .filter((row) => String(row.label || '').trim() !== '')
            .map((row) => ({
                label: String(row.label).trim(),
                nominal:
                    row.nominal !== '' && row.nominal !== null && row.nominal !== undefined
                        ? Number(row.nominal)
                        : null,
                keterangan: String(row.keterangan || '').trim() || null,
            })),
    });

    if (editingInvoice.value) {
        invoiceForm
            .transform(payloadTransform)
            .put(`/billing/tagihan/${editingInvoice.value.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    isInvoiceModalOpen.value = false;
                },
            });
    } else {
        invoiceForm.transform(payloadTransform).post('/billing/tagihan', {
            preserveScroll: true,
            onSuccess: () => {
                isInvoiceModalOpen.value = false;
            },
        });
    }
}

async function handleDeleteInvoice(inv) {
    const ok = await confirm.ask({
        title: 'Hapus Tagihan Tahunan?',
        message: `Tagihan ${inv.nomor_invoice} (${formatRupiah(inv.nominal)}) akan dihapus permanen.`,
        confirmText: 'Ya, Hapus',
        variant: 'danger',
    });

    if (!ok) return;

    isDetailModalOpen.value = false;
    detailInvoiceId.value = null;

    router.delete(`/billing/tagihan/${inv.id}`, {
        preserveScroll: true,
    });
}

// ============================================================
// 2. Modal Detail Tagihan & Bukti Transfer, Konfirmasi Lunas & Tolak
// ============================================================
const detailInvoiceId = ref(null);
const isDetailModalOpen = ref(false);
const isProofPreviewOpen = ref(false);

const detailInvoice = computed(() => {
    if (!detailInvoiceId.value) return null;
    return props.invoices.find((inv) => inv.id === detailInvoiceId.value) || null;
});

function openDetailModal(inv) {
    detailInvoiceId.value = inv.id;
    isProofPreviewOpen.value = false;
    isDetailModalOpen.value = true;
}

function closeDetailModal() {
    isProofPreviewOpen.value = false;
    isDetailModalOpen.value = false;
}

function openProofPreview() {
    if (!detailInvoice.value?.bukti_transfer_url) return;
    isProofPreviewOpen.value = true;
}

function closeProofPreview() {
    isProofPreviewOpen.value = false;
}

function handleProofKeydown(event) {
    if (event.key === 'Escape' && isProofPreviewOpen.value) {
        closeProofPreview();
    }
}

onMounted(() => {
    if (typeof window !== 'undefined') {
        window.addEventListener('keydown', handleProofKeydown);
    }
});

onBeforeUnmount(() => {
    if (typeof window !== 'undefined') {
        window.removeEventListener('keydown', handleProofKeydown);
    }
});

function handleDownloadPaidInvoice(inv) {
    if (!inv || inv.status !== 'lunas') return;
    const url = inv.invoice_download_url || `/tagihan/${inv.id}/invoice`;
    downloadFile(url, {
        key: `admin-invoice-${inv.id}`,
        fallbackFilename: `Invoice-${inv.nomor_invoice || inv.id}.pdf`,
    });
}

function isPdfMime(mime) {
    return String(mime || '').toLowerCase().includes('pdf');
}

async function handleApproveInvoice(inv) {
    const ok = await confirm.ask({
        title: 'Konfirmasi Pembayaran Lunas?',
        message: `Pembayaran ${inv.nomor_invoice} (${formatRupiah(inv.nominal)}) akan ditandai LUNAS dan website Desa ${namaDesa.value} langsung aktif hingga ${formatDate(inv.periode_selesai)}.`,
        confirmText: 'Ya, Konfirmasi & Aktifkan Website',
        variant: 'primary',
    });

    if (!ok) return;

    isDetailModalOpen.value = false;
    router.post(
        `/billing/tagihan/${inv.id}/konfirmasi`,
        {},
        { preserveScroll: true },
    );
}

const rejectingInvoice = ref(null);
const isRejectModalOpen = ref(false);
const rejectForm = useForm({
    alasan_penolakan: '',
});

function openRejectModal(inv) {
    isDetailModalOpen.value = false;
    rejectingInvoice.value = inv;
    rejectForm.reset();
    rejectForm.clearErrors();
    isRejectModalOpen.value = true;
}

function submitRejectForm() {
    if (!rejectingInvoice.value) return;

    rejectForm.post(`/billing/tagihan/${rejectingInvoice.value.id}/tolak`, {
        preserveScroll: true,
        onSuccess: () => {
            isRejectModalOpen.value = false;
            rejectingInvoice.value = null;
        },
    });
}

// ============================================================
// 3. Pengaturan Rekening Tujuan & Status Layanan
// ============================================================
const settingsForm = useForm({
    nama_paket: props.subscription?.nama_paket || 'Langganan Website Resmi Desa Tahunan',
    nominal_tahunan: Number(props.subscription?.nominal_tahunan || 2500000),
    nama_bank: props.subscription?.nama_bank || 'BNI',
    nomor_rekening: props.subscription?.nomor_rekening || '1340480774',
    atas_nama_rekening: props.subscription?.atas_nama_rekening || 'DAMSIK',
    nama_pengelola: props.subscription?.nama_pengelola || '',
    no_wa_pengelola: props.subscription?.no_wa_pengelola || '',
    catatan_pembayaran: props.subscription?.catatan_pembayaran || '',
    rincian_biaya_default: cloneBreakdown(props.subscription?.rincian_biaya_default),
});

function addSettingsBreakdownRow() {
    settingsForm.rincian_biaya_default.push({ label: '', nominal: '', keterangan: '' });
}

function removeSettingsBreakdownRow(index) {
    settingsForm.rincian_biaya_default.splice(index, 1);
}

function submitSettingsForm() {
    settingsForm
        .transform((data) => ({
            ...data,
            rincian_biaya_default: (data.rincian_biaya_default || [])
                .filter((row) => String(row.label || '').trim() !== '')
                .map((row) => ({
                    label: String(row.label).trim(),
                    nominal:
                        row.nominal !== '' && row.nominal !== null && row.nominal !== undefined
                            ? Number(row.nominal)
                            : null,
                    keterangan: String(row.keterangan || '').trim() || null,
                })),
        }))
        .put('/billing/pengaturan', {
            preserveScroll: true,
        });
}

// ============================================================
// 4. Ubah Kata Sandi Akun Pengelola & Logout (via Tab)
// ============================================================
const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

function submitPasswordChange() {
    passwordForm.put('/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
    });
}

function handleLogout() {
    router.post('/logout');
}
</script>

<template>
    <Head :title="`Panel Konfirmasi Billing — Desa ${namaDesa}`" />
    <GlobalNotificationHost />

    <div
        data-testid="billing-admin-page"
        class="flex min-h-screen flex-col bg-slate-50 text-slate-900"
    >
        <main class="mx-auto w-full max-w-6xl flex-1 space-y-5 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
            <!-- Tabs Navigasi (Tagihan, Rekening & Layanan, Ubah Sandi, Keluar) -->
            <div
                class="flex flex-col gap-3 border-b border-slate-200 pb-3.5 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        data-testid="tab-billing-tagihan"
                        :class="[
                            'inline-flex h-10 items-center gap-2 rounded-md px-3.5 text-sm font-semibold transition-colors',
                            currentTab === 'tagihan'
                                ? 'bg-blue-700 text-white'
                                : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50',
                        ]"
                        @click="currentTab = 'tagihan'"
                    >
                        <ReceiptText class="h-4 w-4" />
                        <span>Tagihan &amp; Konfirmasi</span>
                        <span
                            v-if="stats.menunggu_konfirmasi > 0"
                            data-testid="billing-stat-pending"
                            class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-amber-400 px-1.5 text-[11px] font-bold text-slate-950"
                        >
                            {{ stats.menunggu_konfirmasi }}
                        </span>
                    </button>

                    <button
                        type="button"
                        data-testid="tab-billing-pengaturan"
                        :class="[
                            'inline-flex h-10 items-center gap-2 rounded-md px-3.5 text-sm font-semibold transition-colors',
                            currentTab === 'pengaturan'
                                ? 'bg-blue-700 text-white'
                                : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50',
                        ]"
                        @click="currentTab = 'pengaturan'"
                    >
                        <Settings class="h-4 w-4" />
                        <span>Rekening &amp; Layanan</span>
                    </button>

                    <button
                        type="button"
                        data-testid="tab-billing-sandi"
                        :class="[
                            'inline-flex h-10 items-center gap-2 rounded-md px-3.5 text-sm font-semibold transition-colors',
                            currentTab === 'sandi'
                                ? 'bg-blue-700 text-white'
                                : 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50',
                        ]"
                        @click="currentTab = 'sandi'"
                    >
                        <KeyRound class="h-4 w-4" />
                        <span>Ubah Sandi</span>
                    </button>

                    <button
                        type="button"
                        data-testid="tab-billing-logout"
                        class="inline-flex h-10 items-center gap-2 rounded-md bg-white px-3.5 text-sm font-semibold text-red-600 ring-1 ring-red-200 transition-colors hover:bg-red-50 hover:text-red-700"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" />
                        <span>Keluar</span>
                    </button>
                </div>

                <BaseButton
                    v-if="currentTab === 'tagihan'"
                    variant="primary"
                    data-testid="btn-create-invoice"
                    @click="openCreateInvoiceModal"
                >
                    <Plus class="h-4 w-4" />
                    <span>Buat Tagihan Tahunan</span>
                </BaseButton>
            </div>

            <!-- TAB 1: DAFTAR TAGIHAN & KONFIRMASI -->
            <section
                v-if="currentTab === 'tagihan'"
                data-testid="billing-invoices-panel"
                class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/70 px-5 py-3 text-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            data-testid="billing-admin-service-status"
                            :class="[
                                'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 font-semibold',
                                summary.is_active
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : 'border-red-200 bg-red-50 text-red-700',
                            ]"
                        >
                            <CheckCircle2 v-if="summary.is_active" class="h-3.5 w-3.5" />
                            <AlertTriangle v-else class="h-3.5 w-3.5" />
                            <span>Website {{ summary.is_active ? 'Aktif' : 'Terkunci' }}</span>
                        </span>
                        <span class="text-slate-500">
                            {{
                                summary.berlaku_sampai
                                    ? `Berlaku s/d ${formatDate(summary.berlaku_sampai, 'medium')}`
                                    : 'Menunggu konfirmasi pembayaran'
                            }}
                        </span>
                    </div>

                    <div class="flex items-center gap-3 text-slate-600">
                        <Link
                            href="/tagihan"
                            target="_blank"
                            class="inline-flex items-center gap-1 font-medium hover:text-blue-700"
                        >
                            <ExternalLink class="h-3.5 w-3.5" />
                            <span>Lihat /tagihan</span>
                        </Link>
                        <Link
                            href="/"
                            class="font-medium hover:text-blue-700"
                        >
                            Pratinjau Website
                        </Link>
                    </div>
                </div>
                <div
                    v-if="invoices.length === 0"
                    class="p-10 text-center text-sm text-slate-500"
                >
                    Belum ada tagihan tahunan. Klik <strong>Buat Tagihan Tahunan</strong> untuk menerbitkan invoice pertama.
                </div>

                <!-- Mobile Card List (Ringkas) -->
                <div v-else class="divide-y divide-slate-200 lg:hidden">
                    <div
                        v-for="inv in invoices"
                        :key="inv.id"
                        :data-testid="`billing-invoice-card-${inv.id}`"
                        class="flex items-center justify-between gap-3 p-4"
                    >
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-mono text-xs font-bold text-slate-900">
                                    {{ inv.nomor_invoice }}
                                </p>
                                <span
                                    :class="[
                                        'inline-flex shrink-0 items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                                        statusBadgeClass(inv.status),
                                    ]"
                                >
                                    {{ inv.status_label }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ formatDate(inv.periode_mulai, 'medium') }} &ndash;
                                {{ formatDate(inv.periode_selesai, 'medium') }}
                            </p>
                            <p class="text-sm font-bold tabular-nums text-slate-900">
                                {{ formatRupiah(inv.nominal) }}
                            </p>
                        </div>

                        <button
                            type="button"
                            :data-testid="`btn-detail-invoice-mobile-${inv.id}`"
                            class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                            @click="openDetailModal(inv)"
                        >
                            <Eye class="h-3.5 w-3.5" />
                            <span>Detail</span>
                        </button>
                    </div>
                </div>

                <!-- Desktop Table (Ringkas & Clean) -->
                <div v-if="invoices.length > 0" class="hidden overflow-x-auto lg:block">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Invoice</th>
                                <th class="px-5 py-3.5 text-right">Nominal</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="inv in invoices"
                                :key="inv.id"
                                :data-testid="`billing-invoice-row-${inv.id}`"
                                class="hover:bg-slate-50/70"
                            >
                                <td class="px-5 py-3.5">
                                    <p class="font-mono text-xs font-bold text-slate-900">
                                        {{ inv.nomor_invoice }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ formatDate(inv.periode_mulai, 'medium') }}
                                        &ndash; {{ formatDate(inv.periode_selesai, 'medium') }}
                                    </p>
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900">
                                    {{ formatRupiah(inv.nominal) }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5">
                                    <span
                                        :class="[
                                            'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold',
                                            statusBadgeClass(inv.status),
                                        ]"
                                    >
                                        {{ inv.status_label }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <button
                                        type="button"
                                        :data-testid="`btn-detail-invoice-${inv.id}`"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 hover:text-slate-900"
                                        @click="openDetailModal(inv)"
                                    >
                                        <Eye class="h-3.5 w-3.5" />
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- TAB 2: PENGATURAN REKENING & STATUS LAYANAN -->
            <section
                v-else-if="currentTab === 'pengaturan'"
                data-testid="billing-settings-panel"
                class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            >
                <form class="space-y-6" @submit.prevent="submitSettingsForm">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            Rekening Tujuan Transfer &amp; Tarif Langganan Tahunan
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Informasi ini tampil langsung pada halaman publik <code>/tagihan</code> untuk Kantor Desa Tamarenja.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Nama Paket Layanan <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="settingsForm.nama_paket"
                                type="text"
                                required
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                            />
                        </div>

                        <CurrencyInput
                            v-model="settingsForm.nominal_tahunan"
                            label="Tarif Langganan Tahunan Default"
                            required
                            :error="settingsForm.errors.nominal_tahunan"
                        />
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Nama Bank <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="settingsForm.nama_bank"
                                type="text"
                                required
                                data-testid="input-settings-bank"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Nomor Rekening <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="settingsForm.nomor_rekening"
                                type="text"
                                required
                                data-testid="input-settings-rekening"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 font-mono text-sm"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Atas Nama Rekening <span class="text-red-600">*</span>
                            </label>
                            <input
                                v-model="settingsForm.atas_nama_rekening"
                                type="text"
                                required
                                data-testid="input-settings-holder"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Nama Pengelola / Kontak
                            </label>
                            <input
                                v-model="settingsForm.nama_pengelola"
                                type="text"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-sm font-medium text-slate-700">
                                Nomor WhatsApp Pengelola (Opsional)
                            </label>
                            <input
                                v-model="settingsForm.no_wa_pengelola"
                                type="text"
                                placeholder="628xxxxxxxxxx"
                                class="h-10 w-full rounded-md border border-slate-300 px-3 font-mono text-sm"
                            />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Instruksi / Catatan Pembayaran
                        </label>
                        <textarea
                            v-model="settingsForm.catatan_pembayaran"
                            rows="2"
                            class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                        ></textarea>
                    </div>

                    <!-- Rincian Komponen Biaya Default -->
                    <div class="space-y-3 rounded-lg border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    Rincian Komponen Biaya Tahunan Bawaan
                                </p>
                                <p class="text-xs text-slate-500">
                                    Nominal komponen boleh dikosongkan bila ditampilkan sebagai "Termasuk paket".
                                </p>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 items-center gap-1 rounded-md border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                @click="addSettingsBreakdownRow"
                            >
                                <Plus class="h-3.5 w-3.5" />
                                <span>Tambah Baris</span>
                            </button>
                        </div>

                        <div
                            v-for="(row, idx) in settingsForm.rincian_biaya_default"
                            :key="idx"
                            class="grid grid-cols-1 gap-2 rounded-md border border-slate-200 bg-white p-3 sm:grid-cols-12"
                        >
                            <input
                                v-model="row.label"
                                type="text"
                                placeholder="Nama komponen (mis. Domain .com)"
                                class="h-9 rounded-md border border-slate-300 px-2.5 text-xs sm:col-span-5"
                            />
                            <input
                                v-model="row.nominal"
                                type="number"
                                min="0"
                                placeholder="Nominal (opsional)"
                                class="h-9 rounded-md border border-slate-300 px-2.5 text-xs tabular-nums sm:col-span-3"
                            />
                            <input
                                v-model="row.keterangan"
                                type="text"
                                placeholder="Keterangan singkat"
                                class="h-9 rounded-md border border-slate-300 px-2.5 text-xs sm:col-span-3"
                            />
                            <button
                                type="button"
                                class="inline-flex h-9 items-center justify-center rounded-md border border-red-200 text-red-600 hover:bg-red-50 sm:col-span-1"
                                @click="removeSettingsBreakdownRow(idx)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <BaseButton
                            type="submit"
                            variant="primary"
                            data-testid="btn-save-billing-settings"
                            :loading="settingsForm.processing"
                            :disabled="settingsForm.processing"
                        >
                            <Save class="h-4 w-4" />
                            <span>Simpan Pengaturan</span>
                        </BaseButton>
                    </div>
                </form>
            </section>

            <!-- TAB 3: UBAH KATA SANDI AKUN PENGELOLA -->
            <section
                v-else-if="currentTab === 'sandi'"
                data-testid="billing-password-panel"
                class="max-w-lg rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"
            >
                <h2 class="text-base font-bold text-slate-900">
                    Ubah Kata Sandi Akun Pengelola
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Akun aktif: <strong class="text-slate-700">{{ authUser.email }}</strong>
                </p>

                <form class="mt-5 space-y-4" @submit.prevent="submitPasswordChange">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Kata Sandi Saat Ini
                        </label>
                        <input
                            v-model="passwordForm.current_password"
                            type="password"
                            required
                            data-testid="input-current-password"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                        />
                        <p
                            v-if="passwordForm.errors.current_password"
                            class="text-xs text-red-600"
                        >
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Kata Sandi Baru
                        </label>
                        <input
                            v-model="passwordForm.password"
                            type="password"
                            required
                            data-testid="input-new-password"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                        />
                        <p v-if="passwordForm.errors.password" class="text-xs text-red-600">
                            {{ passwordForm.errors.password }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Konfirmasi Kata Sandi Baru
                        </label>
                        <input
                            v-model="passwordForm.password_confirmation"
                            type="password"
                            required
                            data-testid="input-confirm-password"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                        />
                    </div>

                    <div class="flex justify-end pt-2">
                        <BaseButton
                            type="submit"
                            variant="primary"
                            data-testid="btn-save-password"
                            :loading="passwordForm.processing"
                            :disabled="passwordForm.processing"
                        >
                            <Save class="h-4 w-4" />
                            <span>Simpan Kata Sandi</span>
                        </BaseButton>
                    </div>
                </form>
            </section>
        </main>

        <!-- MODAL: Buat / Edit Tagihan Tahunan -->
        <BaseModal
            :show="isInvoiceModalOpen"
            :title="editingInvoice ? `Ubah Tagihan ${editingInvoice.nomor_invoice}` : 'Buat Tagihan Langganan Tahunan'"
            subtitle="Terbitkan invoice tahunan yang langsung muncul di halaman /tagihan Kantor Desa."
            max-width="2xl"
            @close="isInvoiceModalOpen = false"
        >
            <form class="space-y-4" @submit.prevent="submitInvoiceForm">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">
                            Judul Tagihan <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="invoiceForm.judul_tagihan"
                            type="text"
                            required
                            data-testid="input-invoice-judul"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm"
                        />
                        <p v-if="invoiceForm.errors.judul_tagihan" class="text-xs text-red-600">
                            {{ invoiceForm.errors.judul_tagihan }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Tahun Periode <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="invoiceForm.tahun_periode"
                            type="number"
                            min="2020"
                            max="2100"
                            required
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Periode Mulai <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="invoiceForm.periode_mulai"
                            type="date"
                            required
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums"
                            @change="syncOneYearEndFromStart"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Periode Selesai (1 Thn) <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="invoiceForm.periode_selesai"
                            type="date"
                            required
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-sm font-medium text-slate-700">
                            Jatuh Tempo <span class="text-red-600">*</span>
                        </label>
                        <input
                            v-model="invoiceForm.tanggal_jatuh_tempo"
                            type="date"
                            required
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums"
                        />
                    </div>
                </div>

                <CurrencyInput
                    v-model="invoiceForm.nominal"
                    label="Total Nominal Tagihan Tahunan"
                    required
                    :error="invoiceForm.errors.nominal"
                />

                <!-- Rincian Biaya -->
                <div class="space-y-2.5 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-slate-600">
                            Rincian Komponen Biaya
                        </span>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded border border-slate-300 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                            @click="addInvoiceBreakdownRow"
                        >
                            <Plus class="h-3 w-3" />
                            <span>Tambah Baris</span>
                        </button>
                    </div>

                    <div
                        v-for="(row, idx) in invoiceForm.rincian_biaya"
                        :key="idx"
                        class="grid grid-cols-1 gap-2 sm:grid-cols-12"
                    >
                        <input
                            v-model="row.label"
                            type="text"
                            placeholder="Komponen biaya"
                            class="h-9 rounded-md border border-slate-300 bg-white px-2.5 text-xs sm:col-span-5"
                        />
                        <input
                            v-model="row.nominal"
                            type="number"
                            min="0"
                            placeholder="Nominal (opsional)"
                            class="h-9 rounded-md border border-slate-300 bg-white px-2.5 text-xs tabular-nums sm:col-span-3"
                        />
                        <input
                            v-model="row.keterangan"
                            type="text"
                            placeholder="Keterangan"
                            class="h-9 rounded-md border border-slate-300 bg-white px-2.5 text-xs sm:col-span-3"
                        />
                        <button
                            type="button"
                            class="inline-flex h-9 items-center justify-center rounded-md border border-red-200 bg-white text-red-600 hover:bg-red-50 sm:col-span-1"
                            @click="removeInvoiceBreakdownRow(idx)"
                        >
                            <Trash2 class="h-3.5 w-3.5" />
                        </button>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea
                        v-model="invoiceForm.catatan_pengelola"
                        rows="2"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        @click="isInvoiceModalOpen = false"
                    >
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        variant="primary"
                        data-testid="btn-submit-invoice"
                        :loading="invoiceForm.processing"
                    >
                        <span>{{ editingInvoice ? 'Simpan Perubahan' : 'Terbitkan Tagihan' }}</span>
                    </BaseButton>
                </div>
            </form>
        </BaseModal>

        <!-- MODAL: Detail Tagihan & Bukti Transfer -->
        <BaseModal
            :show="isDetailModalOpen"
            :title="`Detail Tagihan — ${detailInvoice?.nomor_invoice || ''}`"
            :subtitle="detailInvoice?.judul_tagihan || ''"
            max-width="2xl"
            :closeable="!isProofPreviewOpen"
            @close="closeDetailModal"
        >
            <div
                v-if="detailInvoice"
                data-testid="billing-detail-modal"
                class="space-y-5"
            >
                <!-- Ringkasan Informasi Tagihan -->
                <dl class="grid grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50/80 p-4 text-xs sm:grid-cols-4">
                    <div>
                        <dt class="text-slate-500">Status</dt>
                        <dd class="mt-1">
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold',
                                    statusBadgeClass(detailInvoice.status),
                                ]"
                            >
                                {{ detailInvoice.status_label }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Total Tagihan</dt>
                        <dd class="mt-1 text-sm font-bold tabular-nums text-slate-900">
                            {{ formatRupiah(detailInvoice.nominal) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Periode Layanan</dt>
                        <dd class="mt-1 font-medium text-slate-800">
                            {{ formatDate(detailInvoice.periode_mulai, 'medium') }}
                            &ndash; {{ formatDate(detailInvoice.periode_selesai, 'medium') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">
                            {{ detailInvoice.status === 'lunas' ? 'Dikonfirmasi Pada' : 'Jatuh Tempo' }}
                        </dt>
                        <dd class="mt-1 font-medium text-slate-800">
                            {{
                                detailInvoice.status === 'lunas'
                                    ? formatDateTime(detailInvoice.dikonfirmasi_pada)
                                    : formatDate(detailInvoice.tanggal_jatuh_tempo, 'medium')
                            }}
                        </dd>
                    </div>
                </dl>

                <div
                    v-if="detailInvoice.status === 'ditolak' && detailInvoice.alasan_penolakan"
                    class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-800"
                >
                    <p class="font-semibold">Alasan Penolakan Terakhir:</p>
                    <p class="mt-0.5">{{ detailInvoice.alasan_penolakan }}</p>
                </div>

                <div
                    v-if="detailInvoice.catatan_pengelola"
                    class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-600"
                >
                    <strong class="text-slate-800">Catatan Pengelola:</strong>
                    {{ detailInvoice.catatan_pengelola }}
                </div>

                <!-- Rincian Komponen Biaya -->
                <div
                    v-if="detailInvoice.rincian_biaya?.length"
                    class="rounded-lg border border-slate-200 bg-white"
                >
                    <div class="border-b border-slate-100 px-3.5 py-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            Rincian Biaya
                        </p>
                    </div>
                    <ul class="divide-y divide-slate-100 px-3.5">
                        <li
                            v-for="(item, idx) in detailInvoice.rincian_biaya"
                            :key="idx"
                            class="flex items-baseline justify-between gap-3 py-2 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="font-medium text-slate-800">{{ item.label }}</p>
                                <p v-if="item.keterangan" class="text-[11px] text-slate-400">
                                    {{ item.keterangan }}
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold tabular-nums text-slate-900">
                                {{
                                    item.nominal !== null && item.nominal !== undefined
                                        ? formatRupiah(item.nominal)
                                        : 'Termasuk paket'
                                }}
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- Bukti Transfer Desa -->
                <div class="space-y-3 rounded-lg border border-slate-200 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-700">
                            Bukti Transfer Desa
                        </p>
                        <button
                            v-if="detailInvoice.has_bukti_transfer && detailInvoice.bukti_transfer_url"
                            type="button"
                            data-testid="btn-open-proof-preview"
                            class="text-xs font-semibold text-blue-700 hover:underline"
                            @click="openProofPreview"
                        >
                            Lihat Bukti Transfer
                        </button>
                    </div>

                    <template v-if="detailInvoice.has_bukti_transfer">
                        <dl class="grid grid-cols-2 gap-3 rounded-md bg-slate-50 p-3 text-xs sm:grid-cols-4">
                            <div>
                                <dt class="text-slate-500">Pengirim</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">
                                    {{ detailInvoice.nama_pengirim || '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Bank Asal</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">
                                    {{ detailInvoice.bank_pengirim || '-' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Tgl Transfer</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900">
                                    {{ formatDate(detailInvoice.tanggal_transfer, 'medium') }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Nominal</dt>
                                <dd class="mt-0.5 font-bold tabular-nums text-blue-700">
                                    {{ formatRupiah(detailInvoice.nominal_transfer) }}
                                </dd>
                            </div>
                        </dl>

                        <p
                            v-if="detailInvoice.catatan_desa"
                            class="rounded-md border border-slate-200 bg-slate-50/50 px-3 py-2 text-xs text-slate-600"
                        >
                            <strong>Catatan Desa:</strong> {{ detailInvoice.catatan_desa }}
                        </p>
                    </template>

                    <div
                        v-else
                        class="rounded-md border border-dashed border-slate-200 bg-slate-50/60 py-6 text-center text-xs text-slate-500"
                    >
                        Belum ada bukti transfer yang diunggah oleh Kantor Desa.
                    </div>
                </div>

                <!-- Footer Aksi Modal Detail -->
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <template v-if="detailInvoice.status !== 'lunas'">
                            <button
                                type="button"
                                :data-testid="`btn-edit-invoice-${detailInvoice.id}`"
                                class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                @click="openEditInvoiceModal(detailInvoice)"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                                <span>Edit</span>
                            </button>
                            <button
                                type="button"
                                :data-testid="`btn-delete-invoice-${detailInvoice.id}`"
                                class="inline-flex h-9 items-center gap-1.5 rounded-md border border-red-200 bg-white px-3 text-xs font-semibold text-red-600 hover:bg-red-50"
                                @click="handleDeleteInvoice(detailInvoice)"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span>Hapus</span>
                            </button>
                        </template>

                        <BaseButton
                            v-else
                            type="button"
                            variant="secondary"
                            :data-testid="`btn-download-invoice-${detailInvoice.id}`"
                            :loading="isDownloading(`admin-invoice-${detailInvoice.id}`)"
                            :disabled="isDownloading(`admin-invoice-${detailInvoice.id}`)"
                            @click="handleDownloadPaidInvoice(detailInvoice)"
                        >
                            <Download class="h-3.5 w-3.5" />
                            <span>Download Invoice (PDF)</span>
                        </BaseButton>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template v-if="detailInvoice.status !== 'lunas'">
                            <BaseButton
                                v-if="detailInvoice.status === 'menunggu_konfirmasi'"
                                type="button"
                                variant="danger"
                                :data-testid="`btn-reject-invoice-${detailInvoice.id}`"
                                @click="openRejectModal(detailInvoice)"
                            >
                                <XCircle class="h-4 w-4" />
                                <span>Tolak Bukti</span>
                            </BaseButton>
                            <BaseButton
                                type="button"
                                variant="primary"
                                :data-testid="`btn-approve-invoice-${detailInvoice.id}`"
                                @click="handleApproveInvoice(detailInvoice)"
                            >
                                <CheckCircle2 class="h-4 w-4" />
                                <span>Konfirmasi Lunas</span>
                            </BaseButton>
                        </template>

                        <BaseButton
                            v-else
                            type="button"
                            variant="secondary"
                            @click="closeDetailModal"
                        >
                            Tutup
                        </BaseButton>
                    </div>
                </div>
            </div>
        </BaseModal>

        <!-- MODAL: Pratinjau Bukti Transfer (Murni Gambar) -->
        <Teleport to="body">
            <div
                v-if="isProofPreviewOpen && detailInvoice?.bukti_transfer_url"
                data-testid="proof-preview-modal"
                class="fixed inset-0 z-[90] flex items-center justify-center bg-black/80 p-4"
                @click.self="closeProofPreview"
            >
                <iframe
                    v-if="isPdfMime(detailInvoice.bukti_transfer_mime)"
                    data-testid="proof-preview-modal-pdf"
                    :src="detailInvoice.bukti_transfer_url"
                    class="h-[90vh] w-full max-w-4xl bg-white"
                    title="Bukti transfer PDF"
                ></iframe>
                <img
                    v-else
                    data-testid="proof-preview-modal-image"
                    :src="detailInvoice.bukti_transfer_url"
                    :alt="`Bukti transfer ${detailInvoice.nomor_invoice}`"
                    class="max-h-[92vh] max-w-[92vw] object-contain"
                />
            </div>
        </Teleport>

        <!-- MODAL: Tolak Bukti Transfer -->
        <BaseModal
            :show="isRejectModalOpen"
            :title="`Tolak Bukti Transfer — ${rejectingInvoice?.nomor_invoice || ''}`"
            subtitle="Alasan penolakan akan ditampilkan pada halaman /tagihan agar Kantor Desa dapat mengunggah ulang bukti yang benar."
            max-width="md"
            @close="isRejectModalOpen = false"
        >
            <form class="space-y-4" @submit.prevent="submitRejectForm">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">
                        Alasan Penolakan <span class="text-red-600">*</span>
                    </label>
                    <textarea
                        v-model="rejectForm.alasan_penolakan"
                        rows="3"
                        required
                        data-testid="input-reject-reason"
                        placeholder="Contoh: Foto struk buram / nominal transfer belum sesuai tagihan Rp 2.500.000"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm"
                    ></textarea>
                    <p
                        v-if="rejectForm.errors.alasan_penolakan"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ rejectForm.errors.alasan_penolakan }}
                    </p>
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        @click="isRejectModalOpen = false"
                    >
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        variant="danger"
                        data-testid="btn-confirm-reject"
                        :loading="rejectForm.processing"
                    >
                        Kirim Penolakan
                    </BaseButton>
                </div>
            </form>
        </BaseModal>
    </div>
</template>
