<script setup>
import { formatRupiah } from '@/Utils/formatters';

defineProps({
    jenisSurat: {
        type: String,
        required: true,
    },
    dataKhusus: {
        type: Object,
        default: null,
    },
});
</script>

<template>
    <div
        v-if="dataKhusus && Object.keys(dataKhusus).length > 0"
        class="rounded-lg border border-slate-200 bg-white p-4"
        data-testid="section-review-data-khusus"
    >
        <div
            class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2"
        >
            <h4
                class="text-xs font-bold uppercase tracking-wider text-slate-600"
            >
                Rincian Data Pengajuan Warga
            </h4>
            <span class="text-[11px] text-slate-400">Data Mandiri Online</span>
        </div>

        <!-- 1. SKU -->
        <dl
            v-if="jenisSurat === 'sku'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">Nama Usaha</dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.nama_usaha || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Jenis Usaha</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.jenis_usaha || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Bidang Usaha</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.bidang_usaha || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Lama Usaha Berjalan</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.lama_usaha || '—' }}
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-medium text-slate-500">Alamat Lokasi Usaha</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.alamat_usaha || '—' }}
                </dd>
            </div>
        </dl>

        <!-- 2. Domisili -->
        <dl
            v-else-if="jenisSurat === 'domisili'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">Tinggal Sejak Tahun</dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.sejak_tahun || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Status Tempat Tinggal
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.status_tempat_tinggal || '—' }}
                </dd>
            </div>
        </dl>

        <!-- 3. SKTM -->
        <dl
            v-else-if="jenisSurat === 'sktm'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">
                    Penghasilan Rata-rata/Bulan
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ formatRupiah(dataKhusus.penghasilan_rata_rata || 0) }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Jumlah Tanggungan Keluarga
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.jumlah_tanggungan || 0 }} Orang
                </dd>
            </div>
            <div v-if="dataKhusus.nama_tanggungan" class="sm:col-span-2">
                <dt class="font-medium text-slate-500">
                    Nama Tanggungan yang Dituju
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.nama_tanggungan }}
                </dd>
            </div>
        </dl>

        <!-- 4. Pengantar SKCK -->
        <dl
            v-else-if="jenisSurat === 'pengantar_skck'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs"
        >
            <div>
                <dt class="font-medium text-slate-500">
                    Tujuan Pengurusan SKCK
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.tujuan_skck || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Catatan Kelakuan Baik
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.catatan_kelakuan || '—' }}
                </dd>
            </div>
        </dl>

        <!-- 5. Kematian -->
        <dl
            v-else-if="jenisSurat === 'kematian'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">
                    Hari, Tanggal &amp; Jam Wafat
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.hari_meninggal }},
                    {{ dataKhusus.tanggal_meninggal }}
                    <span v-if="dataKhusus.jam_meninggal">
                        pukul {{ dataKhusus.jam_meninggal }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Tempat Meninggal</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.tempat_meninggal || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Penyebab Kematian</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.penyebab_meninggal || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Lokasi Pemakaman</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.lokasi_makam || '—' }}
                </dd>
            </div>
            <div
                class="rounded border border-slate-100 bg-slate-50 p-2 sm:col-span-2"
            >
                <dt class="font-medium text-slate-500">
                    Identitas Pelapor Kematian
                </dt>
                <dd class="font-medium text-slate-800">
                    {{ dataKhusus.nama_pelapor }}
                    <span v-if="dataKhusus.nik_pelapor">
                        (NIK: {{ dataKhusus.nik_pelapor }})
                    </span>
                    &bull; Hubungan: {{ dataKhusus.hubungan_pelapor }}
                </dd>
            </div>
        </dl>

        <!-- 6. Kelahiran -->
        <dl
            v-else-if="jenisSurat === 'kelahiran'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">Nama Bayi</dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.nama_bayi || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Jenis Kelamin</dt>
                <dd class="font-semibold text-slate-900">
                    {{
                        dataKhusus.jenis_kelamin_bayi === 'L'
                            ? 'Laki-laki (L)'
                            : 'Perempuan (P)'
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Hari, Tanggal &amp; Jam Lahir
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.hari_lahir_bayi }},
                    {{ dataKhusus.tanggal_lahir_bayi }}
                    <span v-if="dataKhusus.jam_lahir_bayi">
                        pukul {{ dataKhusus.jam_lahir_bayi }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Tempat Lahir &amp; Anak Ke-
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.tempat_lahir_bayi || '—' }} (Anak ke-{{
                        dataKhusus.anak_ke || 1
                    }})
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Nama Ayah Kandung</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.nama_ayah || '—' }}
                    <span v-if="dataKhusus.nik_ayah" class="text-slate-500">
                        (NIK: {{ dataKhusus.nik_ayah }})
                    </span>
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">Nama Ibu Kandung</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.nama_ibu || '—' }}
                    <span v-if="dataKhusus.nik_ibu" class="text-slate-500">
                        (NIK: {{ dataKhusus.nik_ibu }})
                    </span>
                </dd>
            </div>
        </dl>

        <!-- 7. Belum Menikah -->
        <dl v-else-if="jenisSurat === 'belum_menikah'" class="text-xs">
            <dt class="font-medium text-slate-500">
                Pernyataan Status Pernikahan
            </dt>
            <dd class="mt-0.5 font-semibold text-slate-900">
                {{ dataKhusus.pernyataan_belum_menikah || '—' }}
            </dd>
        </dl>

        <!-- 8. Janda / Duda -->
        <dl
            v-else-if="jenisSurat === 'janda_duda'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div>
                <dt class="font-medium text-slate-500">Status Perceraian</dt>
                <dd class="font-semibold text-slate-900">
                    {{
                        dataKhusus.status_cerai === 'cerai_mati'
                            ? 'Cerai Mati'
                            : 'Cerai Hidup'
                    }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Nama Mantan Pasangan
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.nama_mantan_pasangan || '—' }}
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-medium text-slate-500">Bercerai Sejak</dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.sejak_tanggal_tahun || '—' }}
                </dd>
            </div>
        </dl>

        <!-- 9. Kehilangan -->
        <dl
            v-else-if="jenisSurat === 'kehilangan'"
            class="grid grid-cols-1 gap-x-4 gap-y-2 text-xs sm:grid-cols-2"
        >
            <div class="sm:col-span-2">
                <dt class="font-medium text-slate-500">
                    Rincian Barang yang Hilang
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.barang_hilang || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Perkiraan Waktu Kehilangan
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.waktu_kehilangan || '—' }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Perkiraan Lokasi Kehilangan
                </dt>
                <dd class="text-slate-800">
                    {{ dataKhusus.lokasi_kehilangan || '—' }}
                </dd>
            </div>
        </dl>

        <!-- 10. Keterangan Umum -->
        <dl
            v-else-if="jenisSurat === 'keterangan_umum'"
            class="space-y-2 text-xs"
        >
            <div v-if="dataKhusus.judul_keterangan">
                <dt class="font-medium text-slate-500">
                    Judul Keterangan Kustom
                </dt>
                <dd class="font-semibold text-slate-900">
                    {{ dataKhusus.judul_keterangan }}
                </dd>
            </div>
            <div>
                <dt class="font-medium text-slate-500">
                    Uraian / Isi Fakta Administratif
                </dt>
                <dd class="mt-0.5 whitespace-pre-line text-slate-800">
                    {{ dataKhusus.isi_keterangan || '—' }}
                </dd>
            </div>
        </dl>
    </div>
</template>
