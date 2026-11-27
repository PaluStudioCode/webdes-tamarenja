<script setup>
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { CheckCircle2, FileCheck2, Info } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import SuratDynamicFields from '@/Components/Persuratan/SuratDynamicFields.vue';
import { createMandiriDefaultDataKhusus } from '@/Components/Persuratan/suratTemplates';

const props = defineProps({
    jenisSuratOptions: {
        type: Array,
        required: true,
    },
    profil: {
        type: Object,
        required: true,
    },
    konfirmasiPengajuan: {
        type: Object,
        default: null,
    },
});

const showConfirmationCard = ref(Boolean(props.konfirmasiPengajuan));

watch(
    () => props.konfirmasiPengajuan,
    (val) => {
        showConfirmationCard.value = Boolean(val);
    },
);

const suratForm = useForm({
    jenis_surat: 'sku',
    nik: '',
    tanggal_lahir: '',
    no_wa_pemohon: '',
    keperluan: '',
    data_khusus: createMandiriDefaultDataKhusus('sku'),
});

function handleJenisSuratChange() {
    suratForm.data_khusus = createMandiriDefaultDataKhusus(
        suratForm.jenis_surat,
    );
}

const nikLabel = computed(() => {
    if (suratForm.jenis_surat === 'kelahiran') {
        return 'NIK Ibu / Ayah Kandung (Pelapor)';
    }
    if (suratForm.jenis_surat === 'kematian') {
        return 'NIK Warga yang Meninggal Dunia';
    }
    return 'NIK Pemohon';
});

const tanggalLahirLabel = computed(() => {
    if (suratForm.jenis_surat === 'kelahiran') {
        return 'Tanggal Lahir Ibu / Ayah Kandung';
    }
    if (suratForm.jenis_surat === 'kematian') {
        return 'Tanggal Lahir Warga yang Meninggal Dunia';
    }
    return 'Tanggal Lahir Pemohon';
});

const identitasHint = computed(() => {
    if (suratForm.jenis_surat === 'kelahiran') {
        return 'Pada Surat Kelahiran, gunakan 16 digit NIK dan Tanggal Lahir Ibu atau Ayah kandung yang tercatat Aktif pada Kartu Keluarga Desa.';
    }
    if (suratForm.jenis_surat === 'kematian') {
        return 'Pada Surat Kematian, masukkan NIK dan Tanggal Lahir warga yang meninggal dunia, sedangkan identitas pelapor diisi pada bagian Rincian Kematian di bawah.';
    }
    return 'Masukkan 16 digit NIK dan Tanggal Lahir pemohon sesuai KTP/KK warga aktif Desa.';
});

function submitPengajuanSurat() {
    suratForm.post('/layanan-mandiri/ajukan-surat', {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmationCard.value = true;
            suratForm.reset(
                'nik',
                'tanggal_lahir',
                'no_wa_pemohon',
                'keperluan',
            );
            suratForm.data_khusus = createMandiriDefaultDataKhusus(
                suratForm.jenis_surat,
            );
        },
    });
}
</script>

<template>
    <div data-testid="tab-panel-pengajuan-surat" class="space-y-6">
        <!-- Kartu Konfirmasi Berhasil Pasca-Submit -->
        <div
            v-if="showConfirmationCard && konfirmasiPengajuan"
            data-testid="konfirmasi-pengajuan-card"
            class="rounded-lg border border-emerald-200 bg-emerald-50/70 p-6"
        >
            <div class="flex items-start gap-3.5">
                <CheckCircle2
                    class="mt-0.5 h-6 w-6 shrink-0 text-emerald-700"
                />
                <div class="flex-1 space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-emerald-950">
                            Permohonan Surat Berhasil Dikirim ke Antrean Loket
                            Desa
                        </h2>
                        <p class="mt-1 text-sm text-emerald-800">
                            Operator Desa akan memverifikasi permohonan Anda.
                            Setelah surat dicetak dan ditandatangani, Anda akan
                            menerima pesan pemberitahuan melalui WhatsApp resmi
                            kantor desa untuk mengambil surat asli.
                        </p>
                    </div>

                    <dl
                        class="grid grid-cols-1 gap-3 rounded-lg border border-emerald-200 bg-white p-4 text-sm sm:grid-cols-2"
                    >
                        <div>
                            <dt class="text-xs text-slate-500">
                                Jenis Surat yang Diajukan
                            </dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">
                                {{ konfirmasiPengajuan.jenis_surat_label }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">
                                Status Permohonan
                            </dt>
                            <dd class="mt-0.5">
                                <StatusBadge status="menunggu_verifikasi" />
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">
                                Subjek / Pemohon (Tersamarkan)
                            </dt>
                            <dd class="mt-0.5 font-medium text-slate-800">
                                {{
                                    konfirmasiPengajuan.nama_pemohon_tersamarkan
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">
                                Nomor WhatsApp Konfirmasi
                            </dt>
                            <dd
                                class="mt-0.5 font-medium tabular-nums text-slate-800"
                            >
                                {{ konfirmasiPengajuan.no_wa_pemohon }}
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">
                                Keperluan Pengajuan
                            </dt>
                            <dd class="mt-0.5 text-slate-800">
                                {{ konfirmasiPengajuan.keperluan }}
                            </dd>
                        </div>
                    </dl>

                    <div>
                        <BaseButton
                            type="button"
                            variant="secondary"
                            size="lg"
                            class="min-h-[44px]"
                            data-testid="btn-ajukan-surat-baru"
                            @click="showConfirmationCard = false"
                        >
                            Ajukan Permohonan Surat Lainnya
                        </BaseButton>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulir Pengajuan Surat Online -->
        <form
            v-else
            data-testid="form-pengajuan-surat"
            class="space-y-6 rounded-lg border border-slate-200 bg-white p-6"
            @submit.prevent="submitPengajuanSurat"
        >
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-900">
                    Formulir Pengajuan Surat Administrasi Desa
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Jam pelayanan loket pengambilan surat asli:
                    {{ profil.jam_pelayanan }}
                </p>
            </div>

            <!-- Pilih Jenis Surat -->
            <div>
                <label
                    for="jenis_surat"
                    class="mb-1.5 block text-sm font-medium text-slate-700"
                >
                    Pilih Jenis Surat Layanan
                    <span class="text-red-600">*</span>
                </label>
                <select
                    id="jenis_surat"
                    v-model="suratForm.jenis_surat"
                    data-testid="select-jenis-surat"
                    class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-900 focus:border-blue-700 focus:outline-none"
                    @change="handleJenisSuratChange"
                >
                    <option
                        v-for="opt in jenisSuratOptions"
                        :key="opt.value"
                        :value="opt.value"
                    >
                        {{ opt.label }}
                    </option>
                </select>
                <p
                    v-if="suratForm.errors.jenis_surat"
                    data-testid="error-jenis-surat"
                    class="mt-1.5 text-xs font-medium text-red-600"
                >
                    {{ suratForm.errors.jenis_surat }}
                </p>
            </div>

            <!-- Panduan Kontekstual NIK & Tanggal Lahir -->
            <div
                class="flex items-start gap-2.5 rounded-md border border-blue-100 bg-blue-50/70 p-3.5 text-xs leading-relaxed text-blue-900"
            >
                <Info class="mt-0.5 h-4 w-4 shrink-0 text-blue-700" />
                <span data-testid="contextual-identity-hint">{{
                    identitasHint
                }}</span>
            </div>

            <!-- Baris NIK & Tanggal Lahir Kontekstual -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label
                        for="nik_surat"
                        data-testid="label-nik-pemohon"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        {{ nikLabel }}
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nik_surat"
                        v-model="suratForm.nik"
                        type="text"
                        inputmode="numeric"
                        maxlength="16"
                        placeholder="720318xxxxxxxxxx"
                        data-testid="input-nik-surat"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p class="mt-1 text-xs text-slate-500">
                        16 digit angka sesuai KTP/KK
                    </p>
                    <p
                        v-if="suratForm.errors.nik"
                        data-testid="error-nik-surat"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ suratForm.errors.nik }}
                    </p>
                </div>

                <div>
                    <label
                        for="tanggal_lahir_surat"
                        data-testid="label-tanggal-lahir-pemohon"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        {{ tanggalLahirLabel }}
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="tanggal_lahir_surat"
                        v-model="suratForm.tanggal_lahir"
                        type="date"
                        data-testid="input-tanggal-lahir-surat"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p
                        v-if="suratForm.errors.tanggal_lahir"
                        data-testid="error-tanggal-lahir-surat"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ suratForm.errors.tanggal_lahir }}
                    </p>
                </div>
            </div>

            <!-- Nomor WhatsApp & Keperluan -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label
                        for="no_wa_pemohon"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Nomor WhatsApp Aktif
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="no_wa_pemohon"
                        v-model="suratForm.no_wa_pemohon"
                        type="tel"
                        inputmode="tel"
                        placeholder="081234567890"
                        data-testid="input-no-wa-surat"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p class="mt-1 text-xs text-slate-500">
                        Digunakan untuk mengabari saat surat selesai dicetak
                    </p>
                    <p
                        v-if="suratForm.errors.no_wa_pemohon"
                        data-testid="error-no-wa-surat"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ suratForm.errors.no_wa_pemohon }}
                    </p>
                </div>

                <div>
                    <label
                        for="keperluan_surat"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Keperluan Pengajuan Surat
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="keperluan_surat"
                        v-model="suratForm.keperluan"
                        type="text"
                        placeholder="Contoh: Persyaratan kredit usaha mikro BRI"
                        data-testid="input-keperluan-surat"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p
                        v-if="suratForm.errors.keperluan"
                        data-testid="error-keperluan-surat"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ suratForm.errors.keperluan }}
                    </p>
                </div>
            </div>

            <!-- Rincian Keterangan Khusus Sesuai Jenis Surat (10 Template Bersama) -->
            <div
                class="space-y-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4 sm:p-5"
            >
                <h3 class="text-sm font-semibold text-slate-900">
                    Rincian Keterangan Khusus Surat
                </h3>

                <SuratDynamicFields
                    :jenis-surat="suratForm.jenis_surat"
                    :data-khusus="suratForm.data_khusus"
                    mode="mandiri"
                />
            </div>

            <div class="flex justify-end pt-2">
                <BaseButton
                    type="submit"
                    variant="primary"
                    size="lg"
                    class="min-h-[44px]"
                    :loading="suratForm.processing"
                    data-testid="btn-submit-pengajuan-surat"
                >
                    <FileCheck2 class="h-4 w-4" />
                    <span>Kirim Permohonan Surat</span>
                </BaseButton>
            </div>
        </form>
    </div>
</template>
