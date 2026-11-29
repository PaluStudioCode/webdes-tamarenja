<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { X } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import NikSearchAutocomplete from '@/Components/NikSearchAutocomplete.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { usePermissions } from '@/Composables/usePermissions';
import {
    OPSI_KATEGORI_BANTUAN,
    PRIORITAS_DESIL_PARAM,
    PRIORITAS_DESIL_VALUES,
    STANDARD_TAHAP,
    resolveKategoriByJenis,
} from './bansosConstants';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingItem: {
        type: Object,
        default: null,
    },
    prefillResident: {
        type: Object,
        default: null,
    },
    tahunAnggaran: {
        type: Number,
        default: 2026,
    },
    penerimaBansos: {
        type: Array,
        default: () => [],
    },
    opsiJenisBantuan: {
        type: Array,
        default: () => [],
    },
    residents: {
        type: Array,
        default: null,
    },
});

const emit = defineEmits(['close']);

const page = usePage();
const { can } = usePermissions();
const canManagePengaturan = computed(() => can('manage_settings'));

const isEditing = computed(() => Boolean(props.editingItem));
const isSubmitting = ref(false);
const isLoadingKkHistory = ref(false);
const initialResidentForForm = ref(null);
const kkHistoryInfo = ref(null);
const formErrors = ref({});
const selectedResidents = ref([]);
const pickerResidentId = ref(null);
const autocompleteResetKey = ref(0);
const residentSelectionError = ref('');

const selectedTahapOption = ref('Tahap I');
const customTahapInput = ref('');

const activeFinalTahap = computed(() =>
    selectedTahapOption.value === 'custom'
        ? customTahapInput.value.trim() || 'Tahap I'
        : selectedTahapOption.value,
);

const form = reactive({
    penduduk_id: null,
    kategori_bantuan: 'per_kk',
    jenis_bantuan: 'blt_dd',
    nama_kelompok: '',
    bentuk_nominal: 'Rp 300.000 / Bulan',
    tahun_anggaran: props.tahunAnggaran,
    tahap_penyaluran: 'Tahap I',
    keterangan: '',
});

const tahunAnggaranOptions = computed(() => {
    const source =
        Array.isArray(page.props?.tahun_anggaran_list) &&
        page.props.tahun_anggaran_list.length > 0
            ? page.props.tahun_anggaran_list
            : [
                  {
                      tahun: Number(props.tahunAnggaran),
                      periode_label: `1 Jan – 31 Des ${props.tahunAnggaran}`,
                      is_aktif: true,
                  },
              ];

    const map = new Map();
    for (const item of source) {
        const yr = Number(item.tahun);
        if (!Number.isNaN(yr) && yr > 0) {
            map.set(yr, {
                tahun: yr,
                periode_label: item.periode_label || `1 Jan – 31 Des ${yr}`,
                is_aktif: Boolean(item.is_aktif),
            });
        }
    }

    const currentYr = Number(form.tahun_anggaran);
    if (currentYr && !map.has(currentYr)) {
        map.set(currentYr, {
            tahun: currentYr,
            periode_label: `1 Jan – 31 Des ${currentYr}`,
            is_aktif: false,
        });
    }

    return Array.from(map.values()).sort((a, b) => b.tahun - a.tahun);
});

const modalOpsiJenisByKategori = computed(() => {
    return (props.opsiJenisBantuan || []).filter(
        (opt) =>
            (opt.kategori ||
                resolveKategoriByJenis(opt.value, props.opsiJenisBantuan)) ===
            form.kategori_bantuan,
    );
});

async function loadKkHistory(pendudukId) {
    if (!pendudukId) {
        kkHistoryInfo.value = null;
        isLoadingKkHistory.value = false;
        return;
    }
    isLoadingKkHistory.value = true;
    try {
        const res = await axios.get(`/panel/sosial/bansos/cek-kk/${pendudukId}`);
        kkHistoryInfo.value = res.data;
    } catch {
        kkHistoryInfo.value = null;
    } finally {
        isLoadingKkHistory.value = false;
    }
}

function selectModalKategori(kategoriVal) {
    form.kategori_bantuan = kategoriVal;
    const programsInKategori = (props.opsiJenisBantuan || []).filter(
        (opt) =>
            (opt.kategori ||
                resolveKategoriByJenis(opt.value, props.opsiJenisBantuan)) ===
            kategoriVal,
    );
    if (programsInKategori.length > 0) {
        const firstProg = programsInKategori[0];
        form.jenis_bantuan = firstProg.value;
        if (firstProg.default_nominal) {
            form.bentuk_nominal = firstProg.default_nominal;
        }
    }
    if (kategoriVal !== 'kelompok') {
        form.nama_kelompok = '';
    }
}

function handleJenisBantuanChange() {
    const selectedOpt = (props.opsiJenisBantuan || []).find(
        (opt) => opt.value === form.jenis_bantuan,
    );
    if (selectedOpt) {
        form.kategori_bantuan =
            selectedOpt.kategori ||
            resolveKategoriByJenis(selectedOpt.value, props.opsiJenisBantuan);
        if (selectedOpt.default_nominal) {
            form.bentuk_nominal = selectedOpt.default_nominal;
        }
    }
}

// Pengecekan Bantuan Ganda dalam 1 KK (Aturan: DILARANG hanya untuk kategori per_kk)
const duplicateBansosInKk = computed(() => {
    if (form.kategori_bantuan !== 'per_kk') {
        return null;
    }
    if (
        !kkHistoryInfo.value ||
        !Array.isArray(kkHistoryInfo.value.riwayat_bansos)
    ) {
        return null;
    }

    const currentYear = Number(form.tahun_anggaran);
    const currentJenis = form.jenis_bantuan;
    const currentPendudukId = Number(form.penduduk_id);

    return (
        kkHistoryInfo.value.riwayat_bansos.find((item) => {
            if (Number(item.penduduk_id) === currentPendudukId) {
                return false;
            }
            if (Number(item.tahun_anggaran) !== currentYear) {
                return false;
            }
            if (item.jenis_bantuan !== currentJenis) {
                return false;
            }
            return item.is_penduduk_aktif !== false;
        }) || null
    );
});

const batchConflictMessage = computed(() => {
    if (isEditing.value || selectedResidents.value.length === 0) {
        return '';
    }

    const seenKk = new Map();
    for (const res of selectedResidents.value) {
        if (
            res.status_kesejahteraan &&
            !PRIORITAS_DESIL_VALUES.includes(res.status_kesejahteraan)
        ) {
            return `Warga atas nama ${res.nama_lengkap} (NIK: ${res.nik}) bukan kategori Desil 1–5 sehingga tidak memenuhi syarat.`;
        }

        const existingSameNik = (props.penerimaBansos || []).find(
            (item) =>
                (Number(item.penduduk_id) === Number(res.id) ||
                    (item.nik &&
                        res.nik &&
                        String(item.nik) === String(res.nik))) &&
                item.jenis_bantuan === form.jenis_bantuan &&
                Number(item.tahun_anggaran) === Number(form.tahun_anggaran) &&
                item.tahap_penyaluran === activeFinalTahap.value,
        );
        if (existingSameNik) {
            return `Warga atas nama ${res.nama_lengkap} (NIK: ${res.nik}) sudah terdaftar menerima program ini pada ${activeFinalTahap.value} TA ${form.tahun_anggaran}. Hapus warga tersebut dari daftar atau ubah tahap penyaluran.`;
        }

        const resNoKk = res.nomor_kk || res.kartu_keluarga?.nomor_kk || '';
        if (form.kategori_bantuan === 'per_kk' && resNoKk) {
            if (seenKk.has(resNoKk)) {
                return `Terdapat lebih dari 1 anggota dalam No. KK ${resNoKk} (${seenKk.get(resNoKk)} dan ${res.nama_lengkap}) untuk kategori Bantuan Sosial Per KK.`;
            }
            seenKk.set(resNoKk, res.nama_lengkap);

            const sameKkExisting = (props.penerimaBansos || []).find(
                (item) =>
                    item.nomor_kk &&
                    String(item.nomor_kk) === String(resNoKk) &&
                    item.jenis_bantuan === form.jenis_bantuan &&
                    Number(item.tahun_anggaran) === Number(form.tahun_anggaran),
            );
            if (sameKkExisting) {
                return `Bantuan ganda 1 KK dilarang: anggota keluarga dari ${res.nama_lengkap} (${sameKkExisting.nama_lengkap} - No. KK ${resNoKk}) sudah menerima bantuan ini pada TA ${form.tahun_anggaran}.`;
            }
        }
    }

    return '';
});

const isBlockedByDuplicate = computed(() => {
    return (
        Boolean(duplicateBansosInKk.value) ||
        Boolean(batchConflictMessage.value)
    );
});

function handleSelectResident(resident) {
    if (isEditing.value) {
        form.penduduk_id = resident?.id || null;
        formErrors.value = {};
        if (resident?.id) {
            loadKkHistory(resident.id);
        } else {
            kkHistoryInfo.value = null;
        }
        return;
    }

    pickerResidentId.value = null;
    autocompleteResetKey.value += 1;

    if (!resident || !resident.id) {
        return;
    }

    formErrors.value = {};
    residentSelectionError.value = '';

    // 1. Validasi wajib Desil 1 - 5
    if (
        resident.status_kesejahteraan &&
        !PRIORITAS_DESIL_VALUES.includes(resident.status_kesejahteraan)
    ) {
        residentSelectionError.value = `Warga atas nama ${resident.nama_lengkap} (NIK: ${resident.nik}) bukan kategori Desil 1–5 sehingga tidak dapat ditambahkan sebagai penerima bantuan sosial.`;
        return;
    }

    // 2. Validasi tidak boleh duplikat di daftar pilihan saat ini
    if (
        selectedResidents.value.some(
            (r) =>
                Number(r.id) === Number(resident.id) ||
                (r.nik && resident.nik && String(r.nik) === String(resident.nik)),
        )
    ) {
        residentSelectionError.value = `Warga atas nama ${resident.nama_lengkap} (NIK: ${resident.nik}) sudah ada di dalam daftar penerima yang dipilih.`;
        return;
    }

    // 3. Validasi tidak boleh NIK yang sudah menerima bantuan sejenis pada tahap & tahun anggaran yang sama
    const existingSameNik = (props.penerimaBansos || []).find(
        (item) =>
            (Number(item.penduduk_id) === Number(resident.id) ||
                (item.nik &&
                    resident.nik &&
                    String(item.nik) === String(resident.nik))) &&
            item.jenis_bantuan === form.jenis_bantuan &&
            Number(item.tahun_anggaran) === Number(form.tahun_anggaran) &&
            item.tahap_penyaluran === activeFinalTahap.value,
    );
    if (existingSameNik) {
        residentSelectionError.value = `Warga atas nama ${resident.nama_lengkap} (NIK: ${resident.nik}) sudah terdaftar menerima bantuan ${existingSameNik.jenis_bantuan_label || form.jenis_bantuan} pada ${activeFinalTahap.value} TA ${form.tahun_anggaran}.`;
        return;
    }

    // 4. Validasi 1 KK maksimal 1 penerima untuk kategori Bantuan Sosial Per KK
    const residentNoKk =
        resident.nomor_kk || resident.kartu_keluarga?.nomor_kk || '';
    if (form.kategori_bantuan === 'per_kk' && residentNoKk) {
        const sameKkInBatch = selectedResidents.value.find((r) => {
            const rKk = r.nomor_kk || r.kartu_keluarga?.nomor_kk || '';
            return rKk && String(rKk) === String(residentNoKk);
        });
        if (sameKkInBatch) {
            residentSelectionError.value = `Tidak dapat menambahkan ${resident.nama_lengkap} karena anggota keluarga satu KK (${sameKkInBatch.nama_lengkap} - No. KK ${residentNoKk}) sudah dipilih dalam daftar ini.`;
            return;
        }

        const sameKkExisting = (props.penerimaBansos || []).find(
            (item) =>
                item.nomor_kk &&
                String(item.nomor_kk) === String(residentNoKk) &&
                item.jenis_bantuan === form.jenis_bantuan &&
                Number(item.tahun_anggaran) === Number(form.tahun_anggaran),
        );
        if (sameKkExisting) {
            residentSelectionError.value = `Bantuan ganda dalam 1 KK dilarang: anggota keluarga satu KK (${sameKkExisting.nama_lengkap} - No. KK ${residentNoKk}) sudah menerima bantuan ini pada TA ${form.tahun_anggaran}.`;
            return;
        }
    }

    selectedResidents.value.push(resident);
    form.penduduk_id = selectedResidents.value[0]?.id || null;
    loadKkHistory(resident.id);
}

function removeSelectedResident(residentId) {
    selectedResidents.value = selectedResidents.value.filter(
        (r) => Number(r.id) !== Number(residentId),
    );
    form.penduduk_id = selectedResidents.value[0]?.id || null;
    residentSelectionError.value = '';
    if (selectedResidents.value.length === 0) {
        kkHistoryInfo.value = null;
    }
}

function initializeForm() {
    formErrors.value = {};
    residentSelectionError.value = '';
    selectedResidents.value = [];
    kkHistoryInfo.value = null;

    if (props.editingItem) {
        const item = props.editingItem;
        pickerResidentId.value = item.penduduk_id;
        const jenisVal = item.jenis_bantuan || 'blt_dd';
        form.penduduk_id = item.penduduk_id;
        form.kategori_bantuan =
            item.kategori_bantuan ||
            resolveKategoriByJenis(jenisVal, props.opsiJenisBantuan);
        form.jenis_bantuan = jenisVal;
        form.nama_kelompok = item.nama_kelompok || '';
        form.bentuk_nominal = item.bentuk_nominal || '';
        form.tahun_anggaran = item.tahun_anggaran || props.tahunAnggaran;
        form.tahap_penyaluran = item.tahap_penyaluran || 'Tahap I';
        form.keterangan = item.keterangan || '';

        if (STANDARD_TAHAP.includes(item.tahap_penyaluran)) {
            selectedTahapOption.value = item.tahap_penyaluran;
            customTahapInput.value = '';
        } else {
            selectedTahapOption.value = 'custom';
            customTahapInput.value = item.tahap_penyaluran || '';
        }

        initialResidentForForm.value = {
            id: item.penduduk_id,
            nik: item.nik,
            nama_lengkap: item.nama_lengkap,
            dusun: item.dusun,
            status_kesejahteraan: item.status_kesejahteraan,
        };
        loadKkHistory(item.penduduk_id);
    } else {
        pickerResidentId.value = null;
        autocompleteResetKey.value += 1;
        form.penduduk_id = null;
        form.kategori_bantuan = 'per_kk';
        form.jenis_bantuan = 'blt_dd';
        form.nama_kelompok = '';
        form.bentuk_nominal = 'Rp 300.000 / Bulan';
        form.tahun_anggaran = props.tahunAnggaran;
        form.tahap_penyaluran = 'Tahap I';
        form.keterangan = '';
        selectedTahapOption.value = 'Tahap I';
        customTahapInput.value = '';
        initialResidentForForm.value = null;

        if (props.prefillResident?.id) {
            handleSelectResident(props.prefillResident);
        }
    }
}

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen) {
            initializeForm();
        }
    },
    { immediate: true },
);

function submitBansosForm() {
    if (isSubmitting.value || isBlockedByDuplicate.value) {
        return;
    }

    if (
        !isEditing.value &&
        selectedResidents.value.length === 0 &&
        !form.penduduk_id
    ) {
        residentSelectionError.value =
            'Silakan pilih minimal 1 warga penerima (Desil 1–5) terlebih dahulu.';
        return;
    }

    const finalTahap = activeFinalTahap.value;

    form.tahap_penyaluran = finalTahap;
    formErrors.value = {};
    residentSelectionError.value = '';
    isSubmitting.value = true;

    const batchIds =
        selectedResidents.value.length > 0
            ? selectedResidents.value.map((r) => r.id)
            : form.penduduk_id
              ? [form.penduduk_id]
              : [];

    const payload = {
        penduduk_id: isEditing.value ? form.penduduk_id : batchIds[0] || null,
        penduduk_ids: isEditing.value ? [form.penduduk_id] : batchIds,
        kategori_bantuan: form.kategori_bantuan,
        jenis_bantuan: form.jenis_bantuan,
        nama_kelompok:
            form.kategori_bantuan === 'kelompok'
                ? form.nama_kelompok.trim() || null
                : null,
        bentuk_nominal: form.bentuk_nominal,
        tahun_anggaran: form.tahun_anggaran,
        tahap_penyaluran: finalTahap,
        keterangan: form.keterangan || null,
    };

    if (isEditing.value && props.editingItem?.id) {
        router.put(`/panel/sosial/bansos/${props.editingItem.id}`, payload, {
            preserveScroll: true,
            onSuccess: () => {
                emit('close');
            },
            onError: (errs) => {
                formErrors.value = errs || {};
            },
            onFinish: () => {
                isSubmitting.value = false;
            },
        });
        return;
    }

    router.post('/panel/sosial/bansos', payload, {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
            selectedResidents.value = [];
        },
        onError: (errs) => {
            formErrors.value = errs || {};
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
}

defineExpose({
    handleSelectResident,
});
</script>

<template>
    <BaseModal
        :show="show"
        :title="
            isEditing
                ? 'Perbarui Data Penerima Bansos'
                : 'Tambah Penerima Bantuan Sosial'
        "
        max-width="lg"
        @close="emit('close')"
    >
        <form
            data-testid="form-penerima-bansos"
            class="space-y-4"
            @submit.prevent="submitBansosForm"
        >
            <NikSearchAutocomplete
                v-if="isEditing"
                v-model="form.penduduk_id"
                :initial-resident="initialResidentForForm"
                :items="residents"
                label="Cari Warga Penerima (NIK / Nama Lengkap)"
                required
                :error="formErrors.penduduk_id"
                @select="handleSelectResident"
            />

            <div v-else class="space-y-3">
                <NikSearchAutocomplete
                    :key="autocompleteResetKey"
                    v-model="pickerResidentId"
                    :items="residents"
                    :search-params="{
                        status_kesejahteraan: PRIORITAS_DESIL_PARAM,
                    }"
                    label="Cari & Tambah Warga Penerima (Khusus Desil 1–5)"
                    placeholder="Ketik NIK atau nama warga Desil 1–5 untuk ditambahkan ke daftar..."
                    helper-text="Anda dapat memilih banyak warga sekaligus. Hanya warga Desil 1–5 yang belum menerima bantuan ini yang dapat ditambahkan."
                    :error="formErrors.penduduk_id || formErrors.penduduk_ids"
                    @select="handleSelectResident"
                />

                <!-- Pesan Error Validasi Pilihan Warga -->
                <div
                    v-if="
                        residentSelectionError ||
                        formErrors.penduduk_id ||
                        formErrors.penduduk_ids
                    "
                    data-testid="resident-selection-error"
                    class="rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                >
                    {{
                        residentSelectionError ||
                        formErrors.penduduk_id ||
                        formErrors.penduduk_ids
                    }}
                </div>

                <!-- Daftar Warga Penerima yang Dipilih (Multi-Input) -->
                <div
                    v-if="selectedResidents.length > 0"
                    data-testid="selected-residents-list"
                    class="rounded-lg border border-blue-200 bg-blue-50/40 p-3"
                >
                    <div class="mb-2 flex items-center justify-between">
                        <p class="text-xs font-semibold text-slate-800">
                            Daftar Penerima Dipilih ({{
                                selectedResidents.length
                            }}
                            Warga)
                        </p>
                        <button
                            v-if="selectedResidents.length > 1"
                            type="button"
                            data-testid="btn-clear-selected-residents"
                            class="text-xs font-medium text-red-600 hover:underline"
                            @click="
                                selectedResidents = [];
                                form.penduduk_id = null;
                                kkHistoryInfo = null;
                            "
                        >
                            Kosongkan Semua
                        </button>
                    </div>

                    <div class="max-h-48 space-y-2 overflow-y-auto pr-1">
                        <div
                            v-for="(res, idx) in selectedResidents"
                            :key="res.id"
                            :data-testid="`selected-resident-item-${res.id}`"
                            class="flex items-center justify-between gap-3 rounded-md border border-slate-200 bg-white px-3 py-2 shadow-2xs"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-100 text-[11px] font-bold text-blue-700"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <p
                                        class="truncate text-sm font-semibold text-slate-900"
                                    >
                                        {{ res.nama_lengkap }}
                                    </p>
                                    <StatusBadge
                                        v-if="res.status_kesejahteraan"
                                        :status="res.status_kesejahteraan"
                                    />
                                </div>
                                <p
                                    class="mt-0.5 text-xs tabular-nums text-slate-500"
                                >
                                    NIK: {{ res.nik }}
                                    <template
                                        v-if="
                                            res.dusun ||
                                            res.kartu_keluarga?.dusun
                                        "
                                    >
                                        &bull;
                                        {{
                                            res.dusun ||
                                            res.kartu_keluarga?.dusun
                                        }}
                                    </template>
                                </p>
                            </div>

                            <button
                                type="button"
                                :data-testid="`btn-remove-selected-resident-${res.id}`"
                                class="inline-flex h-7 items-center gap-1 rounded-md border border-red-200 bg-white px-2 text-xs font-medium text-red-600 transition-colors hover:bg-red-50"
                                @click="removeSelectedResident(res.id)"
                            >
                                <X class="h-3.5 w-3.5" />
                                <span>Hapus</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Skeleton Cek Riwayat Bantuan 1 KK -->
            <div
                v-if="isLoadingKkHistory"
                data-testid="bansos-kk-history-skeleton"
                role="status"
                aria-busy="true"
                class="space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3.5"
            >
                <span class="sr-only">Memeriksa riwayat bansos 1 KK...</span>
                <SkeletonBlock class="h-4 w-56" />
                <SkeletonBlock class="h-3.5 w-72 max-w-full" />
            </div>

            <!-- Peringatan Konflik / Bantuan Ganda dalam 1 KK -->
            <BaseCallout
                v-else-if="batchConflictMessage"
                data-testid="batch-conflict-callout"
                variant="danger"
                title="Terdapat Konflik Data Penerima"
            >
                {{ batchConflictMessage }}
            </BaseCallout>

            <BaseCallout
                v-else-if="duplicateBansosInKk"
                variant="danger"
                title="DILARANG: Bantuan Ganda dalam 1 Kartu Keluarga"
            >
                Anggota keluarga dalam 1 KK atas nama
                <strong>{{ duplicateBansosInKk?.nama_penerima }}</strong>
                ({{ duplicateBansosInKk?.hubungan_keluarga || 'Anggota KK' }})
                sudah terdaftar sebagai penerima aktif
                <strong>{{ duplicateBansosInKk?.jenis_bantuan_label }}</strong>
                pada Tahun Anggaran {{ form.tahun_anggaran }}. Sesuai kebijakan
                desa, bantuan ganda sejenis dalam 1 KK dilarang keras. Tombol
                simpan dinonaktifkan.
            </BaseCallout>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Kategori Bantuan Sosial
                        <span class="text-red-600">*</span>
                    </label>
                    <select
                        v-model="form.kategori_bantuan"
                        data-testid="select-kategori-bantuan"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                        @change="selectModalKategori(form.kategori_bantuan)"
                    >
                        <option
                            v-for="kat in OPSI_KATEGORI_BANTUAN"
                            :key="kat.value"
                            :value="kat.value"
                        >
                            {{ kat.label }}
                        </option>
                    </select>
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Jenis Program Bantuan
                        <span class="text-red-600">*</span>
                    </label>
                    <select
                        v-model="form.jenis_bantuan"
                        data-testid="select-jenis-bantuan"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                        @change="handleJenisBantuanChange"
                    >
                        <option
                            v-for="opt in modalOpsiJenisByKategori"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <div
                    v-if="form.kategori_bantuan === 'kelompok'"
                    class="space-y-1.5 sm:col-span-2"
                >
                    <label class="block text-sm font-medium text-slate-700">
                        Nama Kelompok / Usaha (Poktan / UMKM)
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        v-model="form.nama_kelompok"
                        type="text"
                        required
                        data-testid="input-nama-kelompok"
                        placeholder="Contoh: Kelompok Tani Harapan Jaya / UMKM Keripik Pisang Ibu Sari"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    />
                    <p
                        v-if="formErrors.nama_kelompok"
                        class="text-xs text-red-600"
                    >
                        {{ formErrors.nama_kelompok }}
                    </p>
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Bentuk / Nominal Bantuan
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        v-model="form.bentuk_nominal"
                        type="text"
                        required
                        data-testid="input-bentuk-nominal"
                        placeholder="Contoh: Rp 300.000 / Bulan atau Beras 10 Kg"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    />
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-sm font-medium text-slate-700">
                            Tahun Anggaran <span class="text-red-600">*</span>
                        </label>
                        <Link
                            v-if="canManagePengaturan"
                            href="/panel/pengaturan/tahun-anggaran"
                            data-testid="link-kelola-tahun-bansos"
                            class="text-xs font-medium text-blue-700 hover:underline"
                        >
                            Kelola Periode &rarr;
                        </Link>
                    </div>
                    <select
                        v-model.number="form.tahun_anggaran"
                        required
                        data-testid="input-tahun-bansos"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm tabular-nums text-slate-900"
                    >
                        <option
                            v-for="opt in tahunAnggaranOptions"
                            :key="opt.tahun"
                            :value="opt.tahun"
                        >
                            TA {{ opt.tahun }} ({{ opt.periode_label }}){{
                                opt.is_aktif ? ' • Aktif' : ''
                            }}
                        </option>
                    </select>
                    <p
                        v-if="formErrors.tahun_anggaran"
                        class="text-xs text-red-600"
                    >
                        {{ formErrors.tahun_anggaran }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-sm font-medium text-slate-700">
                        Tahap Penyaluran <span class="text-red-600">*</span>
                    </label>
                    <select
                        v-model="selectedTahapOption"
                        data-testid="select-tahap-penyaluran"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    >
                        <option
                            v-for="thp in STANDARD_TAHAP"
                            :key="thp"
                            :value="thp"
                        >
                            {{ thp }}
                        </option>
                        <option value="custom">Lainnya... (Kustom)</option>
                    </select>
                </div>

                <div
                    v-if="selectedTahapOption === 'custom'"
                    class="space-y-1.5 sm:col-span-2"
                >
                    <label class="block text-sm font-medium text-slate-700">
                        Nama Tahap Penyaluran Kustom
                        <span class="text-red-600">*</span>
                    </label>
                    <input
                        v-model="customTahapInput"
                        type="text"
                        required
                        data-testid="input-tahap-bansos"
                        placeholder="Contoh: Bulan Ramadhan, Triwulan IV, dll."
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    />
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Keterangan Tambahan (Opsional)
                    </label>
                    <input
                        v-model="form.keterangan"
                        type="text"
                        data-testid="input-keterangan-bansos"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900"
                    />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <BaseButton
                    variant="outline"
                    type="button"
                    @click="emit('close')"
                >
                    Batal
                </BaseButton>
                <BaseButton
                    variant="primary"
                    type="submit"
                    :loading="isSubmitting"
                    :disabled="isBlockedByDuplicate || isSubmitting"
                    data-testid="btn-submit-bansos"
                >
                    {{
                        isEditing
                            ? 'Simpan Perubahan'
                            : selectedResidents.length > 1
                              ? `Simpan ${selectedResidents.length} Penerima`
                              : 'Simpan Penerima'
                    }}
                </BaseButton>
            </div>
        </form>
    </BaseModal>
</template>
