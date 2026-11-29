<script setup>
import { useForm } from '@inertiajs/vue3';
import { ShieldCheck } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';

defineProps({
    hasilBansos: {
        type: Object,
        default: null,
    },
});

const bansosForm = useForm({
    nik: '',
    tanggal_lahir: '',
});

function submitCekBansos() {
    bansosForm.post('/layanan-mandiri/cek-bansos', {
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<template>
    <div data-testid="tab-panel-cek-bansos" class="space-y-6">
        <form
            data-testid="form-cek-bansos"
            class="space-y-5 rounded-lg border border-slate-200 bg-white p-6"
            @submit.prevent="submitCekBansos"
        >
            <div class="border-b border-slate-100 pb-4">
                <h2 class="text-base font-semibold text-slate-900">
                    Cek Status Kepesertaan Bantuan Sosial Mandiri
                </h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Masukkan 16 digit NIK dan Tanggal Lahir Anda untuk melihat
                    riwayat penerimaan bantuan sosial desa.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label
                        for="nik_bansos"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        NIK Warga <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nik_bansos"
                        v-model="bansosForm.nik"
                        type="text"
                        inputmode="numeric"
                        maxlength="16"
                        placeholder="720318xxxxxxxxxx"
                        data-testid="input-nik-bansos"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p
                        v-if="bansosForm.errors.nik"
                        data-testid="error-nik-bansos"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ bansosForm.errors.nik }}
                    </p>
                </div>

                <div>
                    <label
                        for="tanggal_lahir_bansos"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Tanggal Lahir Warga
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="tanggal_lahir_bansos"
                        v-model="bansosForm.tanggal_lahir"
                        type="date"
                        data-testid="input-tanggal-lahir-bansos"
                        class="h-11 min-h-[44px] w-full rounded-md border border-slate-300 px-3.5 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:outline-none"
                    />
                    <p
                        v-if="bansosForm.errors.tanggal_lahir"
                        data-testid="error-tanggal-lahir-bansos"
                        class="mt-1 text-xs font-medium text-red-600"
                    >
                        {{ bansosForm.errors.tanggal_lahir }}
                    </p>
                </div>
            </div>

            <div class="flex justify-end">
                <BaseButton
                    type="submit"
                    variant="primary"
                    size="lg"
                    class="min-h-[44px]"
                    :loading="bansosForm.processing"
                    data-testid="btn-submit-cek-bansos"
                >
                    <ShieldCheck class="h-4 w-4" />
                    <span>Periksa Status Bansos</span>
                </BaseButton>
            </div>
        </form>

        <!-- Skeleton Hasil Pencarian Cek Bansos saat Request Berjalan -->
        <div
            v-if="bansosForm.processing"
            data-testid="cek-bansos-skeleton"
            role="status"
            aria-busy="true"
            aria-label="Memeriksa status kepesertaan bantuan sosial"
            class="space-y-4 rounded-lg border border-slate-200 bg-white p-6"
        >
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center"
            >
                <div class="space-y-2">
                    <SkeletonBlock class="h-3 w-56" />
                    <SkeletonBlock class="h-5 w-40" />
                </div>
                <SkeletonBlock class="h-7 w-32" rounded="md" />
            </div>

            <div class="divide-y divide-slate-100">
                <div
                    v-for="idx in 3"
                    :key="`cek-bansos-sk-${idx}`"
                    class="space-y-2 py-3.5"
                >
                    <SkeletonBlock class="h-4 w-52" />
                    <SkeletonBlock class="h-3 w-72" />
                </div>
            </div>
        </div>

        <!-- Hasil Pencarian Cek Bansos Mandiri (Tersamarkan Patuh UU PDP) -->
        <div
            v-else-if="hasilBansos"
            data-testid="hasil-cek-bansos-card"
            class="space-y-4 rounded-lg border border-slate-200 bg-white p-6"
        >
            <div
                class="flex flex-col justify-between gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center"
            >
                <div>
                    <p
                        class="text-xs font-medium uppercase tracking-wider text-slate-500"
                    >
                        Hasil Pencarian Kepesertaan Warga (Tersamarkan)
                    </p>
                    <h3
                        data-testid="hasil-bansos-nama-tersamarkan"
                        class="mt-0.5 text-lg font-semibold text-slate-900"
                    >
                        {{ hasilBansos.nama_tersamarkan }}
                    </h3>
                </div>
                <span
                    data-testid="hasil-bansos-dusun"
                    class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-700"
                >
                    Wilayah: {{ hasilBansos.dusun }}
                </span>
            </div>

            <EmptyState
                v-if="!hasilBansos.riwayat || hasilBansos.riwayat.length === 0"
                title="Belum tercatat sebagai penerima bantuan sosial pada sistem desa"
                description="Apabila membutuhkan informasi lebih lanjut, silakan hubungi perangkat dusun atau loket pelayanan Kantor Desa."
            />

            <div v-else class="divide-y divide-slate-100">
                <div
                    v-for="item in hasilBansos.riwayat"
                    :key="item.id"
                    :data-testid="`bansos-history-row-${item.id}`"
                    class="flex flex-col justify-between gap-3 py-3.5 sm:flex-row sm:items-center"
                >
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            {{ item.jenis_bantuan_label }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Tahun Anggaran {{ item.tahun_anggaran }} •
                            {{ item.tahap_penyaluran }}
                            <span v-if="item.bentuk_nominal">
                                • {{ item.bentuk_nominal }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
