<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    Download,
    History,
    LogIn,
    MessageCircle,
    ShieldCheck,
    Upload,
} from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import FileDropzone from '@/Components/FileDropzone.vue';
import GlobalNotificationHost from '@/Components/GlobalNotificationHost.vue';
import { useFileDownload } from '@/Composables/useFileDownload';
import { formatDate, formatDateTime, formatRupiah } from '@/Utils/formatters';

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
    invoices: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const { downloadFile, isDownloading } = useFileDownload();
const profilDesa = computed(() => page.props?.profil_desa || {});
const authUser = computed(() => page.props?.auth?.user || null);
const namaDesa = computed(() => profilDesa.value.nama_desa || 'Tamarenja');

const isHistoryModalOpen = ref(false);
const isUploadModalOpen = ref(false);
const selectedInvoiceId = ref(props.active_invoice?.id || props.invoices?.[0]?.id || null);

const selectedInvoice = computed(() => {
    if (!selectedInvoiceId.value) {
        return props.active_invoice || props.invoices?.[0] || null;
    }
    return (
        props.invoices.find((inv) => inv.id === selectedInvoiceId.value) ||
        props.active_invoice ||
        props.invoices?.[0] ||
        null
    );
});

const todayIso = new Date().toISOString().slice(0, 10);

const form = useForm({
    nama_pengirim: '',
    bank_pengirim: '',
    tanggal_transfer: todayIso,
    bukti_transfer: null,
});

const previewObjectUrl = ref(null);

function revokePreview() {
    if (previewObjectUrl.value && typeof URL !== 'undefined') {
        URL.revokeObjectURL(previewObjectUrl.value);
        previewObjectUrl.value = null;
    }
}

watch(
    () => form.bukti_transfer,
    (file) => {
        revokePreview();
        if (
            file &&
            typeof file === 'object' &&
            typeof file.type === 'string' &&
            file.type.startsWith('image/') &&
            typeof URL !== 'undefined' &&
            typeof URL.createObjectURL === 'function'
        ) {
            previewObjectUrl.value = URL.createObjectURL(file);
        }
    },
);

watch(
    selectedInvoice,
    (inv) => {
        if (!inv) return;
        if (inv.status === 'ditolak' && inv.nama_pengirim && !form.nama_pengirim) {
            form.nama_pengirim = inv.nama_pengirim;
            form.bank_pengirim = inv.bank_pengirim || '';
            form.tanggal_transfer = inv.tanggal_transfer || todayIso;
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    revokePreview();
});

const copiedAccount = ref(false);
let copyResetTimer = null;

async function copyAccountNumber() {
    const rekening = String(props.subscription?.nomor_rekening || '').trim();
    if (!rekening) return;

    try {
        if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(rekening);
        }
        copiedAccount.value = true;
        if (copyResetTimer) clearTimeout(copyResetTimer);
        copyResetTimer = setTimeout(() => {
            copiedAccount.value = false;
        }, 2200);
    } catch {
        copiedAccount.value = false;
    }
}

const cleanWaDigits = computed(() =>
    String(props.subscription?.no_wa_pengelola || '').replace(/[^0-9]/g, ''),
);

const waHref = computed(() => {
    if (!cleanWaDigits.value) return null;
    const invNo = selectedInvoice.value?.nomor_invoice || '-';
    const text = encodeURIComponent(
        `Halo, saya dari Kantor Desa ${namaDesa.value} mengonfirmasi pembayaran tagihan tahunan website (${invNo}).`,
    );
    return `https://wa.me/${cleanWaDigits.value}?text=${text}`;
});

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

function selectHistoryInvoice(inv) {
    selectedInvoiceId.value = inv.id;
    isHistoryModalOpen.value = false;
}

function openUploadModal() {
    form.clearErrors();
    isUploadModalOpen.value = true;
}

function closeUploadModal() {
    isUploadModalOpen.value = false;
}

function handleDownloadInvoice() {
    if (!selectedInvoice.value || selectedInvoice.value.status !== 'lunas') {
        return;
    }

    const url =
        selectedInvoice.value.invoice_download_url ||
        `/tagihan/${selectedInvoice.value.id}/invoice`;

    downloadFile(url, {
        key: `invoice-${selectedInvoice.value.id}`,
        fallbackFilename: `Invoice-${selectedInvoice.value.nomor_invoice || selectedInvoice.value.id}.pdf`,
    });
}

function submitProof() {
    if (!selectedInvoice.value || !selectedInvoice.value.bisa_unggah_bukti) {
        return;
    }

    form.post(`/tagihan/${selectedInvoice.value.id}/bukti-transfer`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            isUploadModalOpen.value = false;
            form.reset('bukti_transfer');
            revokePreview();
        },
    });
}
</script>

<template>
    <Head :title="`Tagihan Website — Desa ${namaDesa}`" />
    <GlobalNotificationHost />

    <div
        data-testid="public-tagihan-page"
        class="flex min-h-screen flex-col items-center justify-center bg-slate-50 px-4 py-8 text-slate-900 sm:px-6 sm:py-12"
    >
        <!-- Konten Utama: 1 Kartu Invoice Clean Terpusat Tanpa Navbar -->
        <main class="w-full max-w-xl">
            <section
                v-if="selectedInvoice"
                data-testid="tagihan-invoice-card"
                class="w-full rounded-xl border border-slate-200/90 bg-white p-5 shadow-sm sm:p-7"
            >
                <!-- Header Invoice -->
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-0.5">
                        <p class="font-mono text-xs font-semibold text-slate-500">
                            {{ selectedInvoice.nomor_invoice }}
                        </p>
                        <h1 class="text-base font-bold text-slate-900 sm:text-lg">
                            {{ selectedInvoice.judul_tagihan }}
                        </h1>
                        <p class="text-xs text-slate-500">
                            {{ formatDate(selectedInvoice.periode_mulai, 'medium') }}
                            &ndash;
                            {{ formatDate(selectedInvoice.periode_selesai, 'medium') }}
                            &bull; Jatuh tempo {{ formatDate(selectedInvoice.tanggal_jatuh_tempo, 'medium') }}
                        </p>
                    </div>

                    <span
                        data-testid="tagihan-active-status"
                        :class="[
                            'inline-flex shrink-0 items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold',
                            statusBadgeClass(selectedInvoice.status),
                        ]"
                    >
                        {{ selectedInvoice.status_label }}
                    </span>
                </div>

                <!-- Total Nominal -->
                <div class="mt-5 border-y border-slate-100 py-4">
                    <p class="text-xs font-medium text-slate-500">
                        Total Tagihan Tahunan
                    </p>
                    <p
                        data-testid="tagihan-nominal-total"
                        class="mt-1 text-2xl font-bold tracking-tight tabular-nums text-slate-900 sm:text-3xl"
                    >
                        {{ formatRupiah(selectedInvoice.nominal) }}
                    </p>
                </div>

                <!-- Rincian Biaya -->
                <div class="mt-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Rincian Biaya
                    </p>
                    <ul class="mt-2 divide-y divide-slate-100">
                        <li
                            v-for="(item, idx) in selectedInvoice.rincian_biaya"
                            :key="idx"
                            class="flex items-baseline justify-between gap-4 py-2.5 text-sm"
                        >
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-slate-700 sm:text-sm">
                                    {{ item.label }}
                                </p>
                                <p
                                    v-if="item.keterangan"
                                    class="text-[11px] text-slate-400"
                                >
                                    {{ item.keterangan }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 text-xs font-semibold tabular-nums text-slate-900 sm:text-sm"
                            >
                                {{
                                    item.nominal !== null && item.nominal !== undefined
                                        ? formatRupiah(item.nominal)
                                        : 'Termasuk paket'
                                }}
                            </span>
                        </li>
                    </ul>
                </div>

                <!-- Rekening Tujuan Transfer -->
                <div
                    data-testid="tagihan-bank-card"
                    class="mt-5 rounded-lg border border-slate-200 bg-slate-50/80 p-4"
                >
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0 space-y-0.5">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Transfer Bank {{ subscription.nama_bank }}
                            </p>
                            <p
                                data-testid="tagihan-rekening-number"
                                class="font-mono text-lg font-bold tracking-wide text-slate-900 sm:text-xl"
                            >
                                {{ subscription.nomor_rekening }}
                            </p>
                            <p class="text-xs text-slate-600">
                                a.n.
                                <strong class="font-semibold text-slate-900">
                                    {{ subscription.atas_nama_rekening }}
                                </strong>
                            </p>
                        </div>

                        <button
                            type="button"
                            data-testid="btn-copy-rekening"
                            class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100"
                            @click="copyAccountNumber"
                        >
                            <Check v-if="copiedAccount" class="h-3.5 w-3.5 text-emerald-600" />
                            <Copy v-else class="h-3.5 w-3.5 text-slate-500" />
                            <span>{{ copiedAccount ? 'Tersalin' : 'Salin' }}</span>
                        </button>
                    </div>
                </div>

                <!-- Area Status / Tombol Konfirmasi Pembayaran -->
                <div class="mt-5 space-y-3">
                    <!-- State Lunas -->
                    <div
                        v-if="selectedInvoice.status === 'lunas'"
                        data-testid="tagihan-paid-state"
                        class="flex flex-col items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50/60 p-4 text-center"
                    >
                        <div class="flex items-center gap-2 text-sm font-bold text-emerald-800">
                            <CheckCircle2 class="h-4 w-4" />
                            <span>Pembayaran Lunas</span>
                        </div>
                        <p class="text-xs text-emerald-700">
                            Dikonfirmasi pada {{ formatDateTime(selectedInvoice.dikonfirmasi_pada) }}.
                        </p>
                        <Link
                            v-if="summary.is_active"
                            href="/"
                            class="inline-flex h-9 items-center justify-center rounded-md bg-emerald-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-800"
                        >
                            Buka Website Desa
                        </Link>
                    </div>

                    <!-- State Menunggu Konfirmasi -->
                    <div
                        v-else-if="selectedInvoice.status === 'menunggu_konfirmasi'"
                        data-testid="tagihan-pending-state"
                        class="rounded-lg border border-blue-200 bg-blue-50/60 p-4"
                    >
                        <div class="flex items-start gap-2.5">
                            <Clock class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                            <div class="min-w-0 flex-1 space-y-1 text-xs text-blue-900">
                                <p class="font-bold">
                                    Bukti Transfer Sedang Diverifikasi
                                </p>
                                <p class="text-blue-800">
                                    Dikirim oleh <strong>{{ selectedInvoice.nama_pengirim || '-' }}</strong>
                                    <span v-if="selectedInvoice.bank_pengirim">
                                        ({{ selectedInvoice.bank_pengirim }})
                                    </span>
                                    pada {{ formatDate(selectedInvoice.tanggal_transfer, 'medium') }}.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- State Belum Dibayar / Ditolak -> Tombol Buka Modal Konfirmasi -->
                    <template v-else>
                        <div
                            v-if="selectedInvoice.status === 'ditolak' && selectedInvoice.alasan_penolakan"
                            data-testid="tagihan-rejection-alert"
                            class="flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-800"
                        >
                            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-red-600" />
                            <div>
                                <p class="font-semibold">Bukti sebelumnya ditolak:</p>
                                <p class="mt-0.5">{{ selectedInvoice.alasan_penolakan }}</p>
                            </div>
                        </div>

                        <BaseButton
                            type="button"
                            variant="primary"
                            class="h-11 w-full"
                            data-testid="btn-open-upload-modal"
                            @click="openUploadModal"
                        >
                            <Upload class="h-4 w-4" />
                            <span>
                                {{
                                    selectedInvoice.status === 'ditolak'
                                        ? 'Unggah Ulang Bukti Transfer'
                                        : 'Konfirmasi Pembayaran'
                                }}
                            </span>
                        </BaseButton>
                    </template>

                    <BaseButton
                        v-if="selectedInvoice.status === 'lunas'"
                        type="button"
                        variant="secondary"
                        class="h-10 w-full"
                        data-testid="btn-download-invoice"
                        :loading="isDownloading(`invoice-${selectedInvoice.id}`)"
                        :disabled="isDownloading(`invoice-${selectedInvoice.id}`)"
                        @click="handleDownloadInvoice"
                    >
                        <Download class="h-4 w-4" />
                        <span>Download Invoice (PDF)</span>
                    </BaseButton>

                    <div v-if="waHref" class="text-center">
                        <a
                            :href="waHref"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 hover:text-emerald-800"
                        >
                            <MessageCircle class="h-3.5 w-3.5" />
                            <span>Hubungi WhatsApp Pengelola</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Tautan Utilitas Halus di Luar Kartu -->
            <div class="mt-4 flex items-center justify-between px-1 text-xs text-slate-500">
                <button
                    type="button"
                    data-testid="btn-open-history-modal"
                    class="inline-flex items-center gap-1.5 transition-colors hover:text-slate-900"
                    @click="isHistoryModalOpen = true"
                >
                    <History class="h-3.5 w-3.5" />
                    <span>Riwayat ({{ invoices.length }})</span>
                </button>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="summary.is_active"
                        href="/"
                        data-testid="tagihan-back-home-link"
                        class="inline-flex items-center gap-1 transition-colors hover:text-slate-900"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" />
                        <span>Portal Desa</span>
                    </Link>

                    <Link
                        v-if="authUser?.is_billing_owner"
                        href="/billing"
                        class="inline-flex items-center gap-1 font-medium text-slate-700 transition-colors hover:text-slate-900"
                    >
                        <ShieldCheck class="h-3.5 w-3.5" />
                        <span>Panel Konfirmasi</span>
                    </Link>

                    <Link
                        v-else-if="!authUser"
                        href="/billing/login"
                        data-testid="tagihan-login-link"
                        class="inline-flex items-center gap-1 transition-colors hover:text-slate-900"
                    >
                        <LogIn class="h-3.5 w-3.5" />
                        <span>Login Pengelola</span>
                    </Link>
                </div>
            </div>
        </main>

        <!-- MODAL 1: Konfirmasi Pembayaran (4 Input: Nama Pengirim, Bank Pengirim, Tgl Transfer, Bukti Transfer) -->
        <BaseModal
            :show="isUploadModalOpen"
            title="Konfirmasi Pembayaran"
            :subtitle="selectedInvoice ? `${selectedInvoice.nomor_invoice} • ${formatRupiah(selectedInvoice.nominal)}` : ''"
            max-width="md"
            @close="closeUploadModal"
        >
            <form
                data-testid="tagihan-upload-form"
                class="space-y-4"
                @submit.prevent="submitProof"
            >
                <div class="space-y-1.5">
                    <label
                        for="nama-pengirim"
                        class="block text-sm font-medium text-slate-700"
                    >
                        Nama Pengirim <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nama-pengirim"
                        v-model="form.nama_pengirim"
                        type="text"
                        required
                        data-testid="input-nama-pengirim"
                        placeholder="Nama pengirim / perwakilan desa"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    />
                    <p
                        v-if="form.errors.nama_pengirim"
                        class="text-xs text-red-600"
                    >
                        {{ form.errors.nama_pengirim }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label
                            for="bank-pengirim"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Bank Pengirim
                        </label>
                        <input
                            id="bank-pengirim"
                            v-model="form.bank_pengirim"
                            type="text"
                            data-testid="input-bank-pengirim"
                            placeholder="BNI / BRI / Lainnya"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                        />
                        <p
                            v-if="form.errors.bank_pengirim"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.bank_pengirim }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="tanggal-transfer"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Tanggal Transfer <span class="text-red-600">*</span>
                        </label>
                        <input
                            id="tanggal-transfer"
                            v-model="form.tanggal_transfer"
                            type="date"
                            required
                            :max="todayIso"
                            data-testid="input-tanggal-transfer"
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                        />
                        <p
                            v-if="form.errors.tanggal_transfer"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.tanggal_transfer }}
                        </p>
                    </div>
                </div>

                <FileDropzone
                    v-model="form.bukti_transfer"
                    label="Bukti Transfer"
                    accept=".jpg,.jpeg,.png,.webp,.pdf"
                    helper-text="Format JPG, PNG, WEBP, atau PDF • Maks. 5 MB"
                    required
                    :error="form.errors.bukti_transfer"
                />

                <div
                    v-if="previewObjectUrl"
                    class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-2"
                >
                    <img
                        :src="previewObjectUrl"
                        alt="Pratinjau bukti transfer"
                        class="mx-auto max-h-40 w-auto rounded object-contain"
                    />
                </div>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                    <BaseButton
                        type="button"
                        variant="secondary"
                        @click="closeUploadModal"
                    >
                        Batal
                    </BaseButton>
                    <BaseButton
                        type="submit"
                        variant="primary"
                        data-testid="btn-submit-bukti-transfer"
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        <Upload class="h-4 w-4" />
                        <span>Kirim Bukti Transfer</span>
                    </BaseButton>
                </div>
            </form>
        </BaseModal>

        <!-- MODAL 2: Riwayat Pembayaran Tahunan -->
        <BaseModal
            :show="isHistoryModalOpen"
            title="Riwayat Pembayaran Tahunan"
            subtitle="Pilih salah satu tagihan untuk melihat rinciannya."
            max-width="xl"
            @close="isHistoryModalOpen = false"
        >
            <div data-testid="tagihan-history-modal" class="space-y-2.5">
                <div
                    v-if="invoices.length === 0"
                    class="rounded-lg border border-dashed border-slate-200 py-8 text-center text-xs text-slate-500"
                >
                    Belum ada riwayat tagihan pembayaran.
                </div>

                <button
                    v-for="inv in invoices"
                    :key="inv.id"
                    type="button"
                    :data-testid="`history-invoice-item-${inv.id}`"
                    :class="[
                        'flex w-full flex-col gap-2 rounded-lg border p-3.5 text-left transition-colors sm:flex-row sm:items-center sm:justify-between',
                        selectedInvoice?.id === inv.id
                            ? 'border-blue-300 bg-blue-50/50'
                            : 'border-slate-200 bg-white hover:bg-slate-50',
                    ]"
                    @click="selectHistoryInvoice(inv)"
                >
                    <div class="min-w-0 space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-900">
                                {{ inv.nomor_invoice }}
                            </span>
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold',
                                    statusBadgeClass(inv.status),
                                ]"
                            >
                                {{ inv.status_label }}
                            </span>
                        </div>
                        <p class="truncate text-xs font-medium text-slate-700">
                            {{ inv.judul_tagihan }}
                        </p>
                        <p class="text-[11px] text-slate-500">
                            Periode {{ formatDate(inv.periode_mulai, 'medium') }}
                            &ndash;
                            {{ formatDate(inv.periode_selesai, 'medium') }}
                        </p>
                    </div>

                    <div class="shrink-0 sm:text-right">
                        <p class="text-sm font-bold tabular-nums text-slate-900">
                            {{ formatRupiah(inv.nominal) }}
                        </p>
                        <p
                            v-if="inv.status === 'lunas' && inv.dikonfirmasi_pada"
                            class="text-[11px] text-emerald-700"
                        >
                            Lunas {{ formatDate(inv.dikonfirmasi_pada, 'medium') }}
                        </p>
                    </div>
                </button>
            </div>
        </BaseModal>
    </div>
</template>
