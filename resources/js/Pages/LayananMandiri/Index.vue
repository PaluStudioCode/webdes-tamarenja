<script setup>
import { ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { FileCheck2, HandHeart } from 'lucide-vue-next';
import BaseCallout from '@/Components/BaseCallout.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import { DEFAULT_OPSI_JENIS_SURAT } from '@/Components/Persuratan/suratTemplates';
import PengajuanSuratTab from './Partials/PengajuanSuratTab.vue';
import CekBansosTab from './Partials/CekBansosTab.vue';

const props = defineProps({
    active_tab: {
        type: String,
        default: 'pengajuan_surat',
    },
    jenis_surat_options: {
        type: Array,
        default: () =>
            DEFAULT_OPSI_JENIS_SURAT.map(({ value, label }) => ({
                value,
                label,
            })),
    },
    profil: {
        type: Object,
        default: () => ({
            nama_desa: 'Tamarenja',
            jam_pelayanan: 'Senin – Jumat, 08.00 – 15.00 WITA',
            alamat_kantor: 'Kantor Desa Tamarenja',
            no_wa_pelayanan: null,
        }),
    },
    konfirmasi_pengajuan: {
        type: Object,
        default: null,
    },
    hasil_bansos: {
        type: Object,
        default: null,
    },
});

const currentTab = ref(props.active_tab || 'pengajuan_surat');

watch(
    () => props.active_tab,
    (newTab) => {
        if (newTab) {
            currentTab.value = newTab;
        }
    },
);

const tabs = [
    {
        key: 'pengajuan_surat',
        label: 'Pengajuan Surat Online',
        icon: FileCheck2,
    },
    {
        key: 'cek_bansos',
        label: 'Cek Status Bansos Mandiri',
        icon: HandHeart,
    },
];
</script>

<template>
    <PublicLayout>
        <Head :title="`Layanan Mandiri Warga — Desa ${profil.nama_desa}`" />

        <div class="mx-auto max-w-4xl space-y-6">
            <div>
                <h1 class="text-xl font-semibold text-slate-900 sm:text-2xl">
                    Layanan Mandiri Warga Desa {{ profil.nama_desa }}
                </h1>
                <p class="mt-1 text-sm text-slate-600">
                    Ajukan permohonan surat administrasi dari rumah atau periksa
                    status kepesertaan bantuan sosial menggunakan verifikasi NIK
                    dan Tanggal Lahir.
                </p>
            </div>

            <BaseCallout
                variant="info"
                title="Perlindungan Data Pribadi & Keamanan Verifikasi"
            >
                Identitas Anda diverifikasi langsung di server menggunakan
                kombinasi <strong>16 digit NIK + Tanggal Lahir</strong> tanpa
                menampilkan data pribadi secara terbuka.
            </BaseCallout>

            <ContextualTabs v-model="currentTab" :tabs="tabs" />

            <PengajuanSuratTab
                v-if="currentTab === 'pengajuan_surat'"
                :jenis-surat-options="jenis_surat_options"
                :profil="profil"
                :konfirmasi-pengajuan="konfirmasi_pengajuan"
            />

            <CekBansosTab v-else :hasil-bansos="hasil_bansos" />
        </div>
    </PublicLayout>
</template>
