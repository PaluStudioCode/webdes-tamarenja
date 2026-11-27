<script setup>
import { computed } from 'vue';

const props = defineProps({
    jenisSurat: {
        type: String,
        required: true,
    },
    dataKhusus: {
        type: Object,
        required: true,
    },
    mode: {
        type: String,
        default: 'loket',
        validator: (val) => ['loket', 'mandiri'].includes(val),
    },
});

const isLoket = computed(() => props.mode === 'loket');

const labelClass = computed(() =>
    isLoket.value
        ? 'block text-sm font-medium text-slate-700'
        : 'mb-1 block text-xs font-medium text-slate-700',
);

const inputClass = computed(() =>
    isLoket.value
        ? 'h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900'
        : 'h-11 min-h-[44px] w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900',
);

const tabularInputClass = computed(() => `${inputClass.value} tabular-nums`);
</script>

<template>
    <!-- 1. Template SKU -->
    <div
        v-if="jenisSurat === 'sku'"
        data-testid="fields-template-sku"
        class="grid grid-cols-1 gap-4 sm:grid-cols-2"
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Nama Usaha <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_usaha"
                type="text"
                data-testid="input-sku-nama-usaha"
                placeholder="Contoh: Warung Sembako Berkah Tamarenja"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Jenis Usaha <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.jenis_usaha"
                type="text"
                data-testid="input-sku-jenis-usaha"
                placeholder="Contoh: Perdagangan Eceran / Pertanian"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Bidang Usaha <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.bidang_usaha"
                type="text"
                data-testid="input-sku-bidang-usaha"
                placeholder="Contoh: Kebutuhan Pokok & Hasil Bumi"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Lama Usaha Berjalan <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.lama_usaha"
                type="text"
                data-testid="input-sku-lama-usaha"
                placeholder="Contoh: 4 Tahun (Sejak 2022)"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5 sm:col-span-2">
            <label :class="labelClass">
                Alamat Lengkap Lokasi Usaha <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.alamat_usaha"
                type="text"
                data-testid="input-sku-alamat-usaha"
                placeholder="Contoh: Dusun I RT 001/RW 001 Desa Tamarenja"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 2. Template Domisili -->
    <div
        v-else-if="jenisSurat === 'domisili'"
        data-testid="fields-template-domisili"
        class="grid grid-cols-1 gap-4 sm:grid-cols-2"
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Menetap / Berdomisili Sejak Tahun
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.sejak_tahun"
                type="text"
                data-testid="input-domisili-sejak-tahun"
                placeholder="Contoh: 2015 / Sejak Lahir"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Status Tempat Tinggal <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.status_tempat_tinggal"
                type="text"
                data-testid="input-domisili-status-tempat-tinggal"
                placeholder="Contoh: Milik Sendiri / Menumpang Keluarga"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 3. Template SKTM -->
    <div
        v-else-if="jenisSurat === 'sktm'"
        data-testid="fields-template-sktm"
        :class="
            isLoket
                ? 'grid grid-cols-1 gap-4 sm:grid-cols-2'
                : 'grid grid-cols-1 gap-4 sm:grid-cols-3'
        "
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Penghasilan Rata-Rata per Bulan (Rp)
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model.number="dataKhusus.penghasilan_rata_rata"
                type="number"
                min="0"
                data-testid="input-sktm-penghasilan"
                :class="tabularInputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Jumlah Tanggungan Keluarga (Jiwa)
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model.number="dataKhusus.jumlah_tanggungan"
                type="number"
                min="0"
                data-testid="input-sktm-jumlah-tanggungan"
                :class="tabularInputClass"
            />
        </div>

        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Nama Anak / Anggota Keluarga yang Ditanggung (Opsional)
            </label>
            <input
                v-model="dataKhusus.nama_tanggungan"
                type="text"
                data-testid="input-sktm-nama-tanggungan"
                placeholder="Contoh: Rina Santoso (Siswa SMAN 1 Sindue)"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 4. Template Pengantar SKCK -->
    <div
        v-else-if="jenisSurat === 'pengantar_skck'"
        data-testid="fields-template-pengantar_skck"
        :class="
            isLoket
                ? 'grid grid-cols-1 gap-4'
                : 'grid grid-cols-1 gap-4 sm:grid-cols-2'
        "
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Catatan Kelakuan di Lingkungan Desa
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.catatan_kelakuan"
                type="text"
                data-testid="input-skck-catatan-kelakuan"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Tujuan Pengurusan SKCK <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.tujuan_skck"
                type="text"
                data-testid="input-skck-tujuan"
                placeholder="Contoh: Melamar Pekerjaan / Pendaftaran CPNS"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 5. Template Surat Kematian -->
    <div
        v-else-if="jenisSurat === 'kematian'"
        data-testid="fields-template-kematian"
        :class="
            isLoket
                ? 'grid grid-cols-1 gap-4 sm:grid-cols-3'
                : 'grid grid-cols-1 gap-4 sm:grid-cols-2'
        "
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Hari Meninggal <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.hari_meninggal"
                type="text"
                data-testid="input-kematian-hari"
                placeholder="Contoh: Jumat"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Tanggal Meninggal <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.tanggal_meninggal"
                type="date"
                data-testid="input-kematian-tanggal"
                :class="tabularInputClass"
            />
        </div>

        <div v-if="isLoket" class="space-y-1.5">
            <label :class="labelClass">Pukul / Jam (Opsional)</label>
            <input
                v-model="dataKhusus.jam_meninggal"
                type="text"
                data-testid="input-kematian-jam"
                placeholder="Contoh: 14:30 WITA"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Tempat Meninggal <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.tempat_meninggal"
                type="text"
                data-testid="input-kematian-tempat"
                placeholder="Contoh: RSUD Kabelota / Rumah Duka"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Penyebab Meninggal <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.penyebab_meninggal"
                type="text"
                data-testid="input-kematian-penyebab"
                placeholder="Contoh: Sakit / Usia Lanjut"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Lokasi Pemakaman <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.lokasi_makam"
                type="text"
                data-testid="input-kematian-lokasi-makam"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Nama Lengkap Pelapor <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_pelapor"
                type="text"
                data-testid="input-kematian-nama-pelapor"
                :class="inputClass"
            />
        </div>

        <div v-if="isLoket" class="space-y-1.5">
            <label :class="labelClass">NIK Pelapor (16 Digit, Opsional)</label>
            <input
                v-model="dataKhusus.nik_pelapor"
                type="text"
                maxlength="16"
                data-testid="input-kematian-nik-pelapor"
                :class="tabularInputClass"
            />
        </div>

        <div :class="isLoket ? 'space-y-1.5' : 'space-y-1.5 sm:col-span-2'">
            <label :class="labelClass">
                Hubungan Pelapor dengan Almarhum/ah
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.hubungan_pelapor"
                type="text"
                data-testid="input-kematian-hubungan-pelapor"
                placeholder="Contoh: Anak Kandung / Istri"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 6. Template Surat Kelahiran -->
    <div
        v-else-if="jenisSurat === 'kelahiran'"
        data-testid="fields-template-kelahiran"
        :class="
            isLoket
                ? 'grid grid-cols-1 gap-4 sm:grid-cols-3'
                : 'grid grid-cols-1 gap-4 sm:grid-cols-2'
        "
    >
        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Nama Lengkap Bayi <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_bayi"
                type="text"
                data-testid="input-kelahiran-nama-bayi"
                placeholder="Contoh: Muhammad Alfatih"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Jenis Kelamin Bayi <span class="text-red-600">*</span>
            </label>
            <select
                v-model="dataKhusus.jenis_kelamin_bayi"
                data-testid="select-kelahiran-jk-bayi"
                :class="inputClass"
            >
                <option value="L">Laki-laki (L)</option>
                <option value="P">Perempuan (P)</option>
            </select>
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Hari Kelahiran <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.hari_lahir_bayi"
                type="text"
                data-testid="input-kelahiran-hari"
                placeholder="Contoh: Senin"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Tanggal Lahir Bayi <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.tanggal_lahir_bayi"
                type="date"
                data-testid="input-kelahiran-tanggal"
                :class="tabularInputClass"
            />
        </div>

        <div v-if="isLoket" class="space-y-1.5">
            <label :class="labelClass">Pukul / Jam Lahir (Opsional)</label>
            <input
                v-model="dataKhusus.jam_lahir_bayi"
                type="text"
                data-testid="input-kelahiran-jam"
                placeholder="Contoh: 08:15 WITA"
                :class="inputClass"
            />
        </div>

        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Tempat Kelahiran <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.tempat_lahir_bayi"
                type="text"
                data-testid="input-kelahiran-tempat"
                placeholder="Contoh: Puskesmas Pembantu Tamarenja"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Kelahiran Anak Ke- <span class="text-red-600">*</span>
            </label>
            <input
                v-model.number="dataKhusus.anak_ke"
                type="number"
                min="1"
                data-testid="input-kelahiran-anak-ke"
                :class="tabularInputClass"
            />
        </div>

        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Nama Lengkap Ibu Kandung <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_ibu"
                type="text"
                data-testid="input-kelahiran-nama-ibu"
                :class="inputClass"
            />
        </div>

        <div v-if="isLoket" class="space-y-1.5">
            <label :class="labelClass">NIK Ibu (16 Digit, Opsional)</label>
            <input
                v-model="dataKhusus.nik_ibu"
                type="text"
                maxlength="16"
                data-testid="input-kelahiran-nik-ibu"
                :class="tabularInputClass"
            />
        </div>

        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Nama Lengkap Ayah Kandung <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_ayah"
                type="text"
                data-testid="input-kelahiran-nama-ayah"
                :class="inputClass"
            />
        </div>

        <div v-if="isLoket" class="space-y-1.5">
            <label :class="labelClass">NIK Ayah (16 Digit, Opsional)</label>
            <input
                v-model="dataKhusus.nik_ayah"
                type="text"
                maxlength="16"
                data-testid="input-kelahiran-nik-ayah"
                :class="tabularInputClass"
            />
        </div>
    </div>

    <!-- 7. Template Belum Menikah -->
    <div
        v-else-if="jenisSurat === 'belum_menikah'"
        data-testid="fields-template-belum_menikah"
        class="space-y-1.5"
    >
        <label :class="labelClass">
            Redaksi Pernyataan Belum Menikah <span class="text-red-600">*</span>
        </label>
        <input
            v-model="dataKhusus.pernyataan_belum_menikah"
            type="text"
            data-testid="input-belum-menikah-pernyataan"
            :class="inputClass"
        />
    </div>

    <!-- 8. Template Janda / Duda -->
    <div
        v-else-if="jenisSurat === 'janda_duda'"
        data-testid="fields-template-janda_duda"
        class="grid grid-cols-1 gap-4 sm:grid-cols-3"
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Penyebab / Status Cerai <span class="text-red-600">*</span>
            </label>
            <select
                v-model="dataKhusus.status_cerai"
                data-testid="select-janda-duda-status-cerai"
                :class="inputClass"
            >
                <option value="cerai_mati">Cerai Mati (Wafat)</option>
                <option value="cerai_hidup">Cerai Hidup</option>
            </select>
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Nama Mantan / Almarhum Pasangan
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.nama_mantan_pasangan"
                type="text"
                data-testid="input-janda-duda-mantan-pasangan"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Sejak Tanggal / Tahun <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.sejak_tanggal_tahun"
                type="text"
                data-testid="input-janda-duda-sejak"
                placeholder="Contoh: 12 Mei 2023"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 9. Template Kehilangan -->
    <div
        v-else-if="jenisSurat === 'kehilangan'"
        data-testid="fields-template-kehilangan"
        :class="
            isLoket
                ? 'grid grid-cols-1 gap-4 sm:grid-cols-2'
                : 'grid grid-cols-1 gap-4 sm:grid-cols-3'
        "
    >
        <div :class="isLoket ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'">
            <label :class="labelClass">
                Rincian Barang / Dokumen yang Hilang
                <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.barang_hilang"
                type="text"
                data-testid="input-kehilangan-barang"
                placeholder="Contoh: 1 (Satu) buah Buku Tabungan BRI dan KTP Asli"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Perkiraan Waktu Kehilangan <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.waktu_kehilangan"
                type="text"
                data-testid="input-kehilangan-waktu"
                placeholder="Contoh: Selasa, 10 Februari 2026 sekitar pukul 10.00 WITA"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Perkiraan Lokasi Kehilangan <span class="text-red-600">*</span>
            </label>
            <input
                v-model="dataKhusus.lokasi_kehilangan"
                type="text"
                data-testid="input-kehilangan-lokasi"
                placeholder="Contoh: Perjalanan antara Pasar Sindue menuju Desa Tamarenja"
                :class="inputClass"
            />
        </div>
    </div>

    <!-- 10. Template Surat Keterangan Umum -->
    <div
        v-else
        data-testid="fields-template-keterangan_umum"
        class="space-y-4"
    >
        <div class="space-y-1.5">
            <label :class="labelClass">
                Judul Keterangan Khusus (Opsional — Kosongkan untuk "SURAT
                KETERANGAN")
            </label>
            <input
                v-model="dataKhusus.judul_keterangan"
                type="text"
                data-testid="input-umum-judul-keterangan"
                placeholder="Contoh: SURAT KETERANGAN BEDA NAMA / PENGHASILAN"
                :class="inputClass"
            />
        </div>

        <div class="space-y-1.5">
            <label :class="labelClass">
                Uraian / Isi Keterangan Resmi
                <span class="text-red-600">*</span>
            </label>
            <textarea
                v-model="dataKhusus.isi_keterangan"
                :rows="isLoket ? 4 : 3"
                data-testid="textarea-umum-isi-keterangan"
                placeholder="Tuliskan uraian keterangan resmi yang menyatakan kondisi atau fakta administratif warga..."
                class="w-full rounded-md border border-slate-300 bg-white p-3 text-sm text-slate-900"
            />
        </div>
    </div>
</template>
