<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import { useConfirm } from '@/Composables/useConfirm';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    target: {
        type: Object,
        default: null,
    },
    kkMembers: {
        type: Array,
        default: () => [],
    },
});

const UNIQUE_ACTIVE_ROLES = {
    kepala_keluarga: 'Kepala Keluarga',
    istri: 'Istri',
};

const emit = defineEmits(['close']);

const confirm = useConfirm();

const mutasiForm = useForm({
    status_kependudukan: 'pindah_keluar',
    tanggal_mutasi: new Date().toISOString().slice(0, 10),
    catatan_mutasi: '',
});

watch(
    () => props.show,
    (isOpen) => {
        if (isOpen && props.target) {
            mutasiForm.clearErrors();
            mutasiForm.status_kependudukan =
                props.target.status_kependudukan === 'aktif'
                    ? 'pindah_keluar'
                    : 'aktif';
            mutasiForm.tanggal_mutasi =
                props.target.tanggal_mutasi ||
                new Date().toISOString().slice(0, 10);
            mutasiForm.catatan_mutasi = props.target.catatan_mutasi || '';
        }
    },
    { immediate: true },
);

const isReaktivasiPindahKeluar = computed(
    () =>
        props.target?.status_kependudukan === 'pindah_keluar' &&
        mutasiForm.status_kependudukan === 'aktif',
);

const isKoreksiMeninggalKeAktif = computed(
    () =>
        props.target?.status_kependudukan === 'meninggal_dunia' &&
        mutasiForm.status_kependudukan === 'aktif',
);

const isMutasiBlockedBySuratKematian = computed(
    () =>
        Boolean(props.target?.has_terbit_surat_kematian) &&
        props.target?.status_kependudukan === 'meninggal_dunia' &&
        mutasiForm.status_kependudukan !== 'meninggal_dunia',
);

const reactivationRoleConflict = computed(() => {
    if (
        !props.target ||
        mutasiForm.status_kependudukan !== 'aktif' ||
        props.target.status_kependudukan === 'aktif'
    ) {
        return null;
    }

    const role = props.target.hubungan_keluarga;
    if (!UNIQUE_ACTIVE_ROLES[role]) {
        return null;
    }

    const holder = (props.kkMembers || []).find(
        (m) =>
            m.hubungan_keluarga === role &&
            m.status_kependudukan === 'aktif' &&
            Number(m.id) !== Number(props.target.id),
    );

    if (!holder) {
        return null;
    }

    return {
        roleLabel: UNIQUE_ACTIVE_ROLES[role],
        holder,
    };
});

const isMutasiBlocked = computed(
    () =>
        isMutasiBlockedBySuratKematian.value ||
        Boolean(reactivationRoleConflict.value),
);

async function submitMutasiForm() {
    if (!props.target || isMutasiBlocked.value) {
        return;
    }

    const targetName = props.target.nama_lengkap;
    const nextStatus = mutasiForm.status_kependudukan;

    let confirmTitle = 'Konfirmasi Perubahan Status Warga';
    let confirmMessage = `Ubah status kependudukan "${targetName}"?`;
    let confirmVariant = 'warning';

    if (nextStatus === 'pindah_keluar') {
        confirmTitle = 'Mutasi Warga Pindah Keluar?';
        confirmMessage = `Status "${targetName}" akan diubah menjadi Pindah Keluar dan seluruh kepesertaan Bansos Aktif milik warga ini otomatis dinonaktifkan menjadi Pindah.`;
        confirmVariant = 'warning';
    } else if (nextStatus === 'meninggal_dunia') {
        confirmTitle = 'Mutasi Warga Meninggal Dunia?';
        confirmMessage = `Status "${targetName}" akan diubah menjadi Meninggal Dunia dan seluruh kepesertaan Bansos Aktif milik warga ini otomatis dinonaktifkan menjadi Meninggal Dunia.`;
        confirmVariant = 'danger';
    } else if (nextStatus === 'aktif') {
        confirmTitle = 'Reaktivasi / Koreksi Status Warga ke Aktif?';
        confirmMessage = `Status "${targetName}" akan dikembalikan menjadi Aktif. Kepesertaan Bansos lama yang telah nonaktif tidak otomatis aktif kembali.`;
        confirmVariant = 'warning';
    }

    const ok = await confirm.ask({
        title: confirmTitle,
        message: confirmMessage,
        confirmText: 'Ya, Simpan Perubahan',
        variant: confirmVariant,
    });

    if (!ok) return;

    mutasiForm.patch(
        `/panel/kependudukan/penduduk/${props.target.id}/mutasi`,
        {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        },
    );
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Mutasi / Reaktivasi Status Kependudukan"
        max-width="lg"
        @close="emit('close')"
    >
        <form
            id="form-mutasi"
            data-testid="form-mutasi"
            class="space-y-4"
            @submit.prevent="submitMutasiForm"
        >
            <div
                v-if="target"
                class="rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
            >
                Warga:
                <span class="font-semibold text-slate-900">
                    {{ target.nama_lengkap }}
                </span>
                (NIK: {{ target.nik }})
            </div>

            <BaseCallout
                v-if="isMutasiBlockedBySuratKematian"
                variant="danger"
                data-testid="mutasi-locked-surat-kematian"
                title="Terkunci oleh Surat Keterangan Kematian Terbit"
            >
                <p>
                    Warga ini telah memiliki Surat Keterangan Kematian berstatus
                    Terbit di Buku Agenda Surat Keluar. Batalkan surat kematian
                    terlebih dahulu apabila perubahan status ini merupakan
                    kekeliruan input.
                </p>
            </BaseCallout>

            <BaseCallout
                v-else-if="reactivationRoleConflict"
                variant="danger"
                data-testid="mutasi-blocked-duplicate-role"
                :title="`Konflik ${reactivationRoleConflict.roleLabel} Aktif dalam 1 KK`"
            >
                <p>
                    Tidak dapat mengaktifkan kembali
                    <strong>{{ target?.nama_lengkap }}</strong> sebagai
                    <strong>{{ reactivationRoleConflict.roleLabel }}</strong>
                    karena pada KK ini sudah terdapat
                    {{ reactivationRoleConflict.roleLabel }} aktif atas nama
                    <strong>{{
                        reactivationRoleConflict.holder.nama_lengkap
                    }}</strong>
                    (NIK: {{ reactivationRoleConflict.holder.nik }}). Ubah
                    hubungan keluarga salah satunya terlebih dahulu.
                </p>
            </BaseCallout>

            <div class="space-y-1.5">
                <label
                    for="select-status-mutasi"
                    class="block text-sm font-medium text-slate-700"
                >
                    Status Kependudukan Baru
                    <span class="text-red-600">*</span>
                </label>
                <select
                    id="select-status-mutasi"
                    v-model="mutasiForm.status_kependudukan"
                    data-testid="select-status-mutasi"
                    class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                >
                    <option value="aktif">Aktif (Menetap di Desa)</option>
                    <option value="pindah_keluar">
                        Pindah Keluar Domisili
                    </option>
                    <option value="meninggal_dunia">Meninggal Dunia</option>
                </select>
                <p
                    v-if="mutasiForm.errors.status_kependudukan"
                    class="text-xs font-medium text-red-600"
                >
                    {{ mutasiForm.errors.status_kependudukan }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-tanggal-mutasi"
                    class="block text-sm font-medium text-slate-700"
                >
                    Tanggal Mutasi / Reaktivasi
                </label>
                <input
                    id="input-tanggal-mutasi"
                    v-model="mutasiForm.tanggal_mutasi"
                    type="date"
                    class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm tabular-nums text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="mutasiForm.errors.tanggal_mutasi"
                    class="text-xs font-medium text-red-600"
                >
                    {{ mutasiForm.errors.tanggal_mutasi }}
                </p>
            </div>

            <div class="space-y-1.5">
                <label
                    for="input-catatan-mutasi"
                    class="block text-sm font-medium text-slate-700"
                >
                    Catatan Mutasi / Keterangan
                    <span v-if="isReaktivasiPindahKeluar" class="text-red-600">
                        * (Wajib diisi untuk Reaktivasi)
                    </span>
                </label>
                <textarea
                    id="input-catatan-mutasi"
                    v-model="mutasiForm.catatan_mutasi"
                    rows="3"
                    data-testid="input-catatan-mutasi"
                    :placeholder="
                        isReaktivasiPindahKeluar
                            ? 'Contoh: Kembali menetap di Desa Tamarenja berdasarkan SKPWNI'
                            : isKoreksiMeninggalKeAktif
                              ? 'Contoh: Koreksi salah pilih baris penduduk'
                              : 'Contoh: Pindah domisili ke Kota Palu'
                    "
                    class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-blue-700 focus:ring-blue-700"
                />
                <p
                    v-if="mutasiForm.errors.catatan_mutasi"
                    class="text-xs font-medium text-red-600"
                >
                    {{ mutasiForm.errors.catatan_mutasi }}
                </p>
            </div>
        </form>

        <template #footer>
            <BaseButton variant="secondary" @click="emit('close')">
                Batal
            </BaseButton>
            <BaseButton
                type="submit"
                form="form-mutasi"
                variant="primary"
                :disabled="isMutasiBlocked"
                :loading="mutasiForm.processing"
                data-testid="submit-mutasi-btn"
            >
                Simpan Status
            </BaseButton>
        </template>
    </BaseModal>
</template>
