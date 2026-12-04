<script setup>
import { reactive, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { Printer, XCircle } from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import LogoKopSelector from '@/Components/Persuratan/LogoKopSelector.vue';
import SuratDetailSummary from '@/Components/Persuratan/SuratDetailSummary.vue';
import { useFileDownload } from '@/Composables/useFileDownload';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    antrean: {
        type: Object,
        default: null,
    },
    pejabatPenandatangan: {
        type: Array,
        default: () => [],
    },
    isOperator: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'reject']);

const { downloadFile } = useFileDownload();
const isSubmittingVerifikasi = ref(false);
const isLoadingBansosKk = ref(false);
const bansosKkInfo = ref(null);
const verifikasiForm = reactive({
    opsi_penandatangan: 'kepala_desa',
    opsi_logo_kop: 'kabupaten',
    kode_klasifikasi: '',
    keperluan: '',
});

watch(
    () => props.show,
    async (isOpen) => {
        if (!isOpen || !props.antrean) {
            return;
        }

        const item = props.antrean;
        verifikasiForm.opsi_penandatangan =
            item.opsi_penandatangan || 'kepala_desa';
        verifikasiForm.opsi_logo_kop = item.opsi_logo_kop || 'kabupaten';
        verifikasiForm.kode_klasifikasi = item.kode_klasifikasi || '';
        verifikasiForm.keperluan = item.keperluan || '';
        bansosKkInfo.value = null;

        if (item.jenis_surat === 'sktm' && item.penduduk_id) {
            isLoadingBansosKk.value = true;
            try {
                const res = await axios.get(
                    `/panel/persuratan/cek-bansos-kk/${item.penduduk_id}`,
                );
                bansosKkInfo.value = res.data;
            } catch {
                bansosKkInfo.value = null;
            } finally {
                isLoadingBansosKk.value = false;
            }
        } else {
            isLoadingBansosKk.value = false;
        }
    },
    { immediate: true },
);

function submitVerifikasi() {
    if (!props.antrean || isSubmittingVerifikasi.value) {
        return;
    }

    isSubmittingVerifikasi.value = true;
    const targetId = props.antrean.id;
    let downloadingAfterSuccess = false;

    const chosenLogoKop = verifikasiForm.opsi_logo_kop || 'kabupaten';

    router.post(
        `/panel/persuratan/antrean/${targetId}/verifikasi`,
        {
            opsi_penandatangan: verifikasiForm.opsi_penandatangan,
            opsi_logo_kop: chosenLogoKop,
            kode_klasifikasi: verifikasiForm.kode_klasifikasi,
            keperluan: verifikasiForm.keperluan,
        },
        {
            preserveScroll: true,
            onSuccess: async () => {
                downloadingAfterSuccess = true;
                try {
                    await downloadFile(
                        `/panel/persuratan/surat-keluar/${targetId}/pdf?logo_kop=${encodeURIComponent(chosenLogoKop)}`,
                        {
                            key: `verifikasi-cetak-${targetId}`,
                            fallbackFilename: `Surat_Keluar_${targetId}.pdf`,
                        },
                    );
                } finally {
                    isSubmittingVerifikasi.value = false;
                    emit('close');
                }
            },
            onFinish: () => {
                if (!downloadingAfterSuccess) {
                    isSubmittingVerifikasi.value = false;
                }
            },
        },
    );
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Verifikasi Permohonan & Terbitkan Surat Resmi"
        max-width="2xl"
        @close="emit('close')"
    >
        <div v-if="antrean" class="space-y-4">
            <!-- 1. Identitas & Kontak Pemohon -->
            <div
                class="rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-slate-900">
                            {{ antrean.nama_pemohon }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-600">
                            NIK:
                            <span class="font-mono font-medium">{{
                                antrean.nik_pemohon
                            }}</span>
                            <span v-if="antrean.dusun_pemohon">
                                &bull; {{ antrean.dusun_pemohon }}
                            </span>
                        </p>
                        <p
                            v-if="antrean.created_at"
                            class="mt-0.5 text-xs text-slate-500"
                        >
                            Waktu Pengajuan: {{ antrean.created_at }}
                        </p>
                    </div>
                    <div class="text-right">
                        <span
                            class="inline-flex items-center rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-xs font-semibold text-blue-700"
                        >
                            {{ antrean.jenis_surat_label }}
                        </span>
                        <p
                            v-if="antrean.no_wa_pemohon"
                            class="mt-1 text-xs font-medium text-emerald-700"
                        >
                            WA: {{ antrean.no_wa_pemohon }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- 2. Rincian Data Khusus yang Diisi Warga Saat Pengajuan Online -->
            <SuratDetailSummary
                :jenis-surat="antrean.jenis_surat"
                :data-khusus="antrean.data_khusus"
            />

            <!-- Panel Riwayat Bansos 1 KK otomatis bila SKTM -->
            <div
                v-if="antrean.jenis_surat === 'sktm' && isLoadingBansosKk"
                data-testid="verifikasi-bansos-skeleton"
                role="status"
                aria-busy="true"
                class="space-y-2 rounded-lg border border-blue-200 bg-blue-50/60 p-3.5"
            >
                <span class="sr-only">Memuat riwayat bansos 1 KK...</span>
                <SkeletonBlock class="h-4 w-64" />
                <SkeletonBlock class="h-3.5 w-80 max-w-full" />
            </div>

            <BaseCallout
                v-else-if="antrean.jenis_surat === 'sktm' && bansosKkInfo"
                variant="info"
                title="Rujukan Verifikasi SKTM — Riwayat Bansos 1 KK"
            >
                Status Ekonomi:
                <strong>{{ bansosKkInfo.status_kesejahteraan_label }}</strong>
                &bull; Total Bantuan Aktif di KK ({{ bansosKkInfo.nomor_kk }}):
                <strong>{{ bansosKkInfo.total_bantuan_aktif }} bantuan</strong>.
            </BaseCallout>

            <!-- 3. Form Pengesahan & Penerbitan -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">
                        Pejabat Penandatangan Surat
                        <span class="text-red-600">*</span>
                    </label>
                    <select
                        v-model="verifikasiForm.opsi_penandatangan"
                        data-testid="select-verifikasi-penandatangan"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    >
                        <option
                            v-for="pejabat in pejabatPenandatangan"
                            :key="pejabat.value"
                            :value="pejabat.value"
                        >
                            {{ pejabat.label }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">
                        Keperluan Surat
                    </label>
                    <input
                        v-model="verifikasiForm.keperluan"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    />
                </div>

                <div class="sm:col-span-2">
                    <LogoKopSelector v-model="verifikasiForm.opsi_logo_kop" />
                </div>
            </div>

            <!-- 4. Tombol Aksi Verifikasi -->
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3"
            >
                <button
                    v-if="isOperator"
                    type="button"
                    data-testid="btn-verifikasi-tolak-shortcut"
                    class="inline-flex h-9 items-center justify-center rounded-md border border-red-200 bg-white px-3 text-xs font-medium text-red-600 hover:border-red-300 hover:bg-red-50"
                    @click="emit('reject', antrean)"
                >
                    <XCircle class="mr-1 h-3.5 w-3.5" />
                    <span>Tolak Permohonan</span>
                </button>

                <div class="ml-auto flex items-center gap-2">
                    <BaseButton variant="outline" @click="emit('close')">
                        Batal
                    </BaseButton>
                    <BaseButton
                        variant="primary"
                        :loading="isSubmittingVerifikasi"
                        data-testid="btn-confirm-verifikasi"
                        @click="submitVerifikasi"
                    >
                        <Printer
                            v-if="!isSubmittingVerifikasi"
                            class="h-4 w-4"
                        />
                        <span>{{
                            isSubmittingVerifikasi
                                ? 'Memproses & Mencetak...'
                                : 'Terbitkan dan cetak'
                        }}</span>
                    </BaseButton>
                </div>
            </div>
        </div>
    </BaseModal>
</template>
