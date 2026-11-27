<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';

const props = defineProps({
    formState: {
        type: Object,
        required: true,
    },
    formErrors: {
        type: Object,
        default: () => ({}),
    },
    tahunAnggaranOptions: {
        type: Array,
        default: () => [],
    },
});

const canRemoveDusun = computed(
    () => (props.formState.daftar_dusun?.length || 0) > 1,
);

function addDusunRow() {
    const nextIndex = props.formState.daftar_dusun.length + 1;
    props.formState.daftar_dusun.push(`Dusun ${nextIndex}`);
}

function removeDusunRow(index) {
    if (!canRemoveDusun.value) {
        return;
    }
    props.formState.daftar_dusun.splice(index, 1);
}
</script>

<template>
    <div
        data-testid="profil-panel-identitas"
        class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white"
    >
        <!-- Sub-blok A: Identitas Administratif & Tahun Aktif -->
        <div class="p-6">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-slate-900">
                    Identitas Administratif &amp; Tahun Anggaran
                </h2>
                <p class="text-xs text-slate-500">
                    Identitas wilayah resmi desa yang digunakan pada portal
                    publik, kop surat, dan pengaturan tahun anggaran bawaan.
                </p>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label
                        for="nama_desa"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Nama Desa <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="nama_desa"
                        v-model="formState.nama_desa"
                        type="text"
                        data-testid="input-nama-desa"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.nama_desa"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.nama_desa }}
                    </p>
                </div>

                <div>
                    <label
                        for="kecamatan"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Kecamatan <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="kecamatan"
                        v-model="formState.kecamatan"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.kecamatan"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.kecamatan }}
                    </p>
                </div>

                <div>
                    <label
                        for="kabupaten"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Kabupaten <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="kabupaten"
                        v-model="formState.kabupaten"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.kabupaten"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.kabupaten }}
                    </p>
                </div>

                <div>
                    <label
                        for="provinsi"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Provinsi <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="provinsi"
                        v-model="formState.provinsi"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.provinsi"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.provinsi }}
                    </p>
                </div>

                <div>
                    <label
                        for="kode_wilayah"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Kode Wilayah Kemendagri
                    </label>
                    <input
                        id="kode_wilayah"
                        v-model="formState.kode_wilayah"
                        type="text"
                        placeholder="72.03.25.2004"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label
                            for="tahun_anggaran_aktif"
                            class="block text-sm font-medium text-slate-700"
                        >
                            Tahun Anggaran Aktif
                            <span class="text-red-600">*</span>
                        </label>
                        <Link
                            href="/panel/pengaturan/tahun-anggaran"
                            data-testid="link-kelola-tahun-anggaran"
                            class="text-xs font-medium text-blue-700 hover:underline"
                        >
                            Kelola Periode &rarr;
                        </Link>
                    </div>
                    <select
                        id="tahun_anggaran_aktif"
                        v-model.number="formState.tahun_anggaran_aktif"
                        data-testid="input-tahun-aktif"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                    >
                        <option
                            v-for="opt in tahunAnggaranOptions"
                            :key="opt.tahun"
                            :value="opt.tahun"
                        >
                            TA {{ opt.tahun }} ({{ opt.periode_label }})
                        </option>
                    </select>
                    <p
                        v-if="formErrors.tahun_anggaran_aktif"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.tahun_anggaran_aktif }}
                    </p>
                    <p v-else class="mt-1 text-[11px] text-slate-500">
                        Tahun bawaan portal publik &amp; panel. Atur tanggal
                        mulai–selesai di tab Tahun Anggaran.
                    </p>
                </div>
            </div>
        </div>

        <!-- Sub-blok B: Alamat Kantor & Kontak Pelayanan -->
        <div class="p-6">
            <h3 class="mb-4 text-sm font-semibold text-slate-900">
                Alamat Kantor &amp; Kontak Pelayanan Publik
            </h3>

            <div class="space-y-4">
                <div>
                    <label
                        for="alamat_kantor"
                        class="mb-1.5 block text-sm font-medium text-slate-700"
                    >
                        Alamat Lengkap Kantor Desa
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        id="alamat_kantor"
                        v-model="formState.alamat_kantor"
                        type="text"
                        class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <p
                        v-if="formErrors.alamat_kantor"
                        class="mt-1 text-xs text-red-600"
                    >
                        {{ formErrors.alamat_kantor }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label
                            for="jam_pelayanan"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Jam Pelayanan Loket
                        </label>
                        <input
                            id="jam_pelayanan"
                            v-model="formState.jam_pelayanan"
                            type="text"
                            placeholder="Senin - Jumat, 08.00 - 15.30 WITA"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label
                            for="email_desa"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            Email Resmi Desa
                        </label>
                        <input
                            id="email_desa"
                            v-model="formState.email_desa"
                            type="email"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.email_desa"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.email_desa }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="no_wa_pelayanan"
                            class="mb-1.5 block text-sm font-medium text-slate-700"
                        >
                            WhatsApp Pelayanan
                        </label>
                        <input
                            id="no_wa_pelayanan"
                            v-model="formState.no_wa_pelayanan"
                            type="text"
                            placeholder="081245001122"
                            class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none"
                        />
                        <p
                            v-if="formErrors.no_wa_pelayanan"
                            class="mt-1 text-xs text-red-600"
                        >
                            {{ formErrors.no_wa_pelayanan }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sub-blok C: Daftar Dusun Resmi -->
        <div class="p-6">
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">
                        Daftar Dusun Resmi Desa
                    </h3>
                    <p class="text-xs text-slate-500">
                        Standarisasi pilihan wilayah pada Kartu Keluarga, proyek
                        pembangunan, grafik demografi, dan SOTK Kadus.
                    </p>
                </div>
                <BaseButton
                    type="button"
                    variant="secondary"
                    size="sm"
                    data-testid="add-dusun-btn"
                    @click="addDusunRow"
                >
                    <Plus class="h-4 w-4" />
                    <span>Tambah Dusun</span>
                </BaseButton>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="(_, index) in formState.daftar_dusun"
                    :key="`dusun-${index}`"
                    class="flex items-center gap-1.5"
                >
                    <input
                        v-model="formState.daftar_dusun[index]"
                        type="text"
                        :data-testid="`input-dusun-${index}`"
                        placeholder="Contoh: Dusun I"
                        class="h-9 flex-1 rounded-md border border-slate-300 px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none"
                    />
                    <button
                        type="button"
                        :disabled="!canRemoveDusun"
                        :data-testid="`remove-dusun-${index}`"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-red-50 hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40"
                        @click="removeDusunRow(index)"
                    >
                        <Trash2 class="h-4 w-4" />
                    </button>
                </div>
            </div>
            <p
                v-if="formErrors.daftar_dusun"
                class="mt-2 text-xs text-red-600"
            >
                {{ formErrors.daftar_dusun }}
            </p>
        </div>
    </div>
</template>
