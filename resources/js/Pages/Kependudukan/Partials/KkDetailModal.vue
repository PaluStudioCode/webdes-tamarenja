<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import {
    AlertTriangle,
    MoreHorizontal,
    Pencil,
    RefreshCw,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-vue-next';
import BaseModal from '@/Components/BaseModal.vue';
import BaseButton from '@/Components/BaseButton.vue';
import SkeletonBlock from '@/Components/Skeleton/SkeletonBlock.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { formatDateId } from '@/Utils/formatters';
import {
    calculateAge,
    formatDtsenTableLabel,
    formatHubungan,
    formatPerkawinan,
    formatStatusKependudukan,
    getBpjsTextClass,
    getHubunganTextClass,
    getStatusKependudukanTextClass,
} from './kependudukanConstants';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    kk: {
        type: Object,
        default: null,
    },
    isOperator: {
        type: Boolean,
        default: false,
    },
    highlightedMemberId: {
        type: [Number, String],
        default: null,
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits([
    'close',
    'edit-kk',
    'add-member',
    'edit-member',
    'mutate-member',
    'delete-member',
]);

const openMemberMenuId = ref(null);

function isMemberMatchingFilter(member) {
    return Boolean(
        props.highlightedMemberId && member?.id === props.highlightedMemberId,
    );
}

function toggleMemberMenu(id) {
    openMemberMenuId.value = openMemberMenuId.value === id ? null : id;
}

function handleMemberMenuOutsideClick(event) {
    if (
        openMemberMenuId.value !== null &&
        !event.target.closest('[data-testid^="member-more-container-"]')
    ) {
        openMemberMenuId.value = null;
    }
}

onMounted(() => {
    document.addEventListener('click', handleMemberMenuOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleMemberMenuOutsideClick);
});
</script>

<template>
    <BaseModal
        :show="show"
        :title="
            kk
                ? `Detail Kartu Keluarga — ${kk.nomor_kk}`
                : 'Detail Kartu Keluarga'
        "
        :subtitle="
            kk
                ? `${kk.dusun || '-'} (RT ${kk.rt || '-'} / RW ${kk.rw || '-'}) • ${kk.alamat || 'Alamat belum diisi'}`
                : ''
        "
        max-width="6xl"
        @close="emit('close')"
    >
        <div
            v-if="loading && !kk"
            data-testid="kk-detail-skeleton"
            role="status"
            aria-busy="true"
            class="space-y-4"
        >
            <span class="sr-only">Memuat detail Kartu Keluarga...</span>
            <div class="grid grid-cols-1 gap-4 rounded-lg border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="i in 4" :key="`kk-sum-sk-${i}`" class="space-y-2">
                    <SkeletonBlock class="h-3 w-24" />
                    <SkeletonBlock class="h-4 w-36" />
                    <SkeletonBlock class="h-3 w-28" />
                </div>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-4 space-y-3">
                <SkeletonBlock class="h-4 w-56" />
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <SkeletonBlock v-for="a in 8" :key="`kk-asset-sk-${a}`" class="h-8 w-full" />
                </div>
            </div>
            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white p-4 space-y-3">
                <SkeletonBlock class="h-4 w-48" />
                <SkeletonBlock v-for="r in 4" :key="`kk-mem-sk-${r}`" class="h-11 w-full" />
            </div>
        </div>

        <div v-else-if="kk" data-testid="modal-detail-kk" class="space-y-4">
            <!-- Peringatan Kepala Keluarga Non-Aktif -->
            <div
                v-if="kk.perlu_update_kepala_keluarga"
                class="flex items-start gap-2.5 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900"
            >
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
                <div>
                    <p class="font-semibold">
                        Perlu Pembaruan Kepala Keluarga
                    </p>
                    <p class="mt-0.5 text-amber-800">
                        {{
                            kk.peringatan_kepala_keluarga ||
                            'Kepala Keluarga pada KK ini berstatus non-aktif sementara masih terdapat anggota keluarga aktif.'
                        }}
                    </p>
                </div>
            </div>

            <!-- Baris Ringkasan KK & Pintasan Aksi Operator -->
            <div
                class="flex flex-wrap items-start justify-between gap-4 rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3"
            >
                <div
                    class="grid flex-1 grid-cols-1 gap-4 text-xs sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div>
                        <p class="text-slate-500">Kepala Keluarga</p>
                        <div
                            v-if="kk.kepala_keluarga"
                            class="mt-0.5 flex flex-wrap items-center gap-x-1.5 gap-y-0.5"
                        >
                            <span class="font-semibold text-slate-900">
                                {{ kk.kepala_keluarga.nama_lengkap }}
                            </span>
                            <span class="tabular-nums text-slate-500">
                                ({{ kk.kepala_keluarga.nik }})
                            </span>
                        </div>
                        <p v-else class="mt-0.5 italic text-slate-400">
                            Belum ditentukan
                        </p>
                    </div>

                    <div data-testid="kk-summary-domisili">
                        <p class="text-slate-500">Domisili &amp; Alamat</p>
                        <p class="mt-0.5 font-semibold text-slate-900">
                            {{ kk.dusun || '-' }}
                            <span class="font-normal text-slate-600">
                                (RT {{ kk.rt || '-' }} / RW {{ kk.rw || '-' }})
                            </span>
                        </p>
                        <p class="text-slate-600">
                            {{ kk.alamat || 'Alamat belum diisi' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-slate-500">Kategori DTSEN</p>
                        <div class="mt-0.5">
                            <StatusBadge
                                :status="
                                    kk.status_kesejahteraan || 'non_prioritas'
                                "
                                :label="
                                    formatDtsenTableLabel(
                                        kk.status_kesejahteraan,
                                    )
                                "
                            />
                        </div>
                    </div>

                    <div>
                        <p class="text-slate-500">Jumlah Anggota</p>
                        <p
                            class="mt-0.5 font-semibold tabular-nums text-slate-900"
                        >
                            {{ kk.jumlah_anggota_aktif ?? 0 }} Aktif
                            <span class="font-normal text-slate-500">
                                / {{ kk.jumlah_anggota ?? 0 }} Total
                            </span>
                        </p>
                    </div>
                </div>

                <div
                    v-if="isOperator"
                    class="flex shrink-0 flex-wrap items-center gap-2"
                >
                    <BaseButton
                        type="button"
                        variant="secondary"
                        size="sm"
                        data-testid="modal-detail-kk-btn-edit"
                        :leading-icon="Pencil"
                        @click="emit('edit-kk', kk)"
                    >
                        Ubah KK
                    </BaseButton>
                    <BaseButton
                        type="button"
                        variant="primary"
                        size="sm"
                        data-testid="modal-detail-kk-btn-add-member"
                        :leading-icon="UserPlus"
                        @click="emit('add-member', kk)"
                    >
                        + Anggota
                    </BaseButton>
                </div>
            </div>

            <!-- Ringkasan Profil Hunian, Sosial-Ekonomi & Aset KK (12 Field) -->
            <div
                :data-testid="`kk-assets-summary-${kk.id}`"
                class="rounded-lg border border-slate-200 bg-white"
            >
                <div
                    class="border-b border-slate-200 bg-slate-50/80 px-3.5 py-2 text-xs font-semibold text-slate-800"
                >
                    Profil Hunian, Sosial-Ekonomi &amp; Aset Rumah Tangga
                </div>
                <div
                    class="grid grid-cols-1 gap-4 p-3.5 text-xs sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div class="space-y-1">
                        <p
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                        >
                            Hunian &amp; Sanitasi
                        </p>
                        <p class="text-slate-600">
                            Kepemilikan Rumah:
                            <span class="font-medium text-slate-800">
                                {{ kk.status_kepemilikan_rumah || '-' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Kondisi Bangunan:
                            <span class="font-medium text-slate-800">
                                {{ kk.kondisi_rumah || '-' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Listrik:
                            <span class="font-medium text-slate-800">
                                {{ kk.jenis_listrik || '-' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Kamar Mandi:
                            <span class="font-medium text-slate-800">
                                {{ kk.kamar_mandi || '-' }}
                            </span>
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                        >
                            Ekonomi &amp; Usaha
                        </p>
                        <p class="text-slate-600">
                            Penghasilan / Bulan:
                            <span class="font-medium text-slate-800">
                                {{ kk.penghasilan_bulanan || '-' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Kepemilikan Usaha:
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_usaha || 'Tidak ada' }}
                            </span>
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                        >
                            Ternak &amp; Kendaraan / Elektronik
                        </p>
                        <p class="text-slate-600">
                            Hewan Ternak:
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_hewan_ternak || '-' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Kendaraan / Elektronik:
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_kendaraan_elektronik || '-' }}
                            </span>
                        </p>
                    </div>

                    <div class="space-y-1">
                        <p
                            class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"
                        >
                            Lahan &amp; Tanaman
                        </p>
                        <p class="text-slate-600">
                            Sertifikat (SHML):
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_shml || '0' }}
                            </span>
                            &bull; Tanah Bidang:
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_tanah_bidang || '0' }}
                            </span>
                        </p>
                        <p class="text-slate-600">
                            Tanah Sawah:
                            <span class="font-medium text-slate-800">
                                {{ kk.kepemilikan_tanah_sawah || '0' }}
                            </span>
                        </p>
                        <p
                            class="line-clamp-2 text-slate-600"
                            :title="kk.tanaman || ''"
                        >
                            Tanaman:
                            <span class="font-medium text-slate-800">
                                {{ kk.tanaman || '-' }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Anggota Keluarga -->
            <div
                :data-testid="`subtable-anggota-kk-${kk.id}`"
                class="rounded-lg border border-slate-200 bg-white shadow-xs"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 bg-slate-50/80 px-3.5 py-2"
                >
                    <div class="flex items-center gap-2 text-xs">
                        <Users class="h-3.5 w-3.5 text-slate-500" />
                        <span class="font-semibold text-slate-800">
                            Daftar Anggota Keluarga
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-500">
                        Geser tabel ke samping bila layar kecil untuk melihat
                        seluruh kolom
                    </span>
                </div>

                <div
                    v-if="(kk.anggota || []).length > 0"
                    class="overflow-x-auto"
                >
                    <table
                        class="min-w-full divide-y divide-slate-200 text-xs"
                    >
                        <thead class="bg-slate-50/50">
                            <tr>
                                <th
                                    class="px-3 py-2 text-center font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    No
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Nama &amp; NIK
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    L/P
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Hubungan
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    TTL &amp; Usia
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Status Kawin &amp; Identitas
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Pendidikan
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Pekerjaan
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    BPJS &amp; Bantuan
                                </th>
                                <th
                                    class="px-3 py-2 text-left font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Status Warga
                                </th>
                                <th
                                    v-if="isOperator"
                                    class="px-3 py-2 text-right font-medium uppercase tracking-wider text-slate-500 whitespace-nowrap"
                                >
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="(member, memberIdx) in kk.anggota"
                                :key="member.id || member.nik"
                                :data-testid="`member-row-${member.id}`"
                                :class="[
                                    'align-top transition-colors',
                                    isMemberMatchingFilter(member)
                                        ? 'bg-amber-50/90 hover:bg-amber-100/80'
                                        : 'hover:bg-slate-50/80',
                                ]"
                            >
                                <td
                                    :class="[
                                        'px-3 py-2.5 text-center tabular-nums text-slate-500',
                                        isMemberMatchingFilter(member)
                                            ? 'border-l-4 border-l-amber-500'
                                            : '',
                                    ]"
                                >
                                    {{ memberIdx + 1 }}
                                </td>

                                <td class="px-3 py-2.5 min-w-[175px]">
                                    <div
                                        class="flex flex-wrap items-center gap-1.5"
                                    >
                                        <p class="font-semibold text-slate-900">
                                            {{ member.nama_lengkap }}
                                        </p>
                                        <span
                                            v-if="
                                                isMemberMatchingFilter(member)
                                            "
                                            class="text-[11px] font-semibold text-amber-700"
                                        >
                                            (Cocok)
                                        </span>
                                    </div>
                                    <p
                                        class="mt-0.5 tabular-nums text-slate-500"
                                    >
                                        NIK: {{ member.nik }}
                                    </p>
                                </td>

                                <td
                                    class="px-3 py-2.5 text-slate-700 whitespace-nowrap"
                                >
                                    {{
                                        member.jenis_kelamin === 'P'
                                            ? 'Perempuan'
                                            : 'Laki-laki'
                                    }}
                                </td>

                                <td class="px-3 py-2.5 whitespace-nowrap">
                                    <span
                                        :data-testid="`member-hubungan-badge-${member.id}`"
                                        :class="[
                                            'text-xs',
                                            getHubunganTextClass(
                                                member.hubungan_keluarga,
                                                member.status_kependudukan,
                                            ),
                                        ]"
                                    >
                                        {{
                                            formatHubungan(
                                                member.hubungan_keluarga,
                                            )
                                        }}{{
                                            (member.hubungan_keluarga ===
                                                'kepala_keluarga' ||
                                                member.hubungan_keluarga ===
                                                    'istri') &&
                                            member.status_kependudukan !==
                                                'aktif'
                                                ? ' (Non-Aktif)'
                                                : ''
                                        }}
                                    </span>
                                </td>

                                <td
                                    class="px-3 py-2.5 tabular-nums text-slate-700 min-w-[155px]"
                                >
                                    <p class="font-medium text-slate-800">
                                        {{ member.tempat_lahir || '-' }},
                                        {{
                                            formatDateId(
                                                member.tanggal_lahir,
                                                'medium',
                                            )
                                        }}
                                    </p>
                                    <p
                                        v-if="
                                            calculateAge(member.tanggal_lahir)
                                        "
                                        class="mt-0.5 text-[11px] text-slate-500"
                                    >
                                        Usia:
                                        {{ calculateAge(member.tanggal_lahir) }}
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 min-w-[150px]">
                                    <p class="font-medium text-slate-800">
                                        {{
                                            formatPerkawinan(
                                                member.status_perkawinan,
                                            )
                                        }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-[11px] text-slate-500"
                                    >
                                        {{
                                            [
                                                member.agama,
                                                member.suku,
                                                member.kewarganegaraan || 'WNI',
                                            ]
                                                .filter(Boolean)
                                                .join(' • ')
                                        }}
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 min-w-[135px]">
                                    <p class="font-medium text-slate-800">
                                        {{ member.pendidikan || '-' }}
                                    </p>
                                    <p
                                        v-if="member.kelas_sekolah"
                                        class="mt-0.5 text-[11px] font-medium text-indigo-700"
                                    >
                                        Kelas {{ member.kelas_sekolah }}
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 min-w-[120px]">
                                    <p class="font-medium text-slate-800">
                                        {{
                                            member.pekerjaan || 'Belum bekerja'
                                        }}
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 min-w-[140px]">
                                    <p class="text-slate-600">
                                        BPJS:
                                        <span
                                            :class="
                                                getBpjsTextClass(
                                                    member.jenis_bpjs,
                                                )
                                            "
                                        >
                                            {{ member.jenis_bpjs || '-' }}
                                        </span>
                                    </p>
                                    <p
                                        v-if="member.peserta_kip_pip"
                                        class="mt-1 text-[11px] text-slate-600"
                                    >
                                        Pendidikan:
                                        <span
                                            v-if="
                                                member.peserta_kip_pip !==
                                                'Tidak'
                                            "
                                            class="ml-0.5 font-medium text-blue-700"
                                        >
                                            {{ member.peserta_kip_pip }}
                                        </span>
                                        <span
                                            v-else
                                            class="ml-0.5 text-slate-500"
                                        >
                                            Tidak
                                        </span>
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 min-w-[125px]">
                                    <div class="space-y-0.5">
                                        <span
                                            :class="[
                                                'whitespace-nowrap text-xs',
                                                getStatusKependudukanTextClass(
                                                    member.status_kependudukan,
                                                ),
                                            ]"
                                        >
                                            {{
                                                formatStatusKependudukan(
                                                    member.status_kependudukan,
                                                )
                                            }}
                                        </span>
                                        <p
                                            v-if="
                                                member.tanggal_mutasi &&
                                                member.status_kependudukan !==
                                                    'aktif'
                                            "
                                            class="text-[11px] tabular-nums text-slate-500"
                                        >
                                            Tgl:
                                            {{
                                                formatDateId(
                                                    member.tanggal_mutasi,
                                                    'medium',
                                                )
                                            }}
                                        </p>
                                        <p
                                            v-if="member.catatan_mutasi"
                                            class="text-[11px] text-slate-500"
                                        >
                                            {{ member.catatan_mutasi }}
                                        </p>
                                    </div>
                                </td>

                                <td
                                    v-if="isOperator"
                                    class="px-3.5 py-2.5 text-right whitespace-nowrap"
                                >
                                    <!-- Desktop (>= md): Inline action buttons -->
                                    <div
                                        class="hidden items-center justify-end gap-1.5 md:inline-flex"
                                    >
                                        <button
                                            type="button"
                                            :data-testid="`member-action-edit-${member.id}`"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                                            @click="emit('edit-member', member)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                            <span>Ubah</span>
                                        </button>

                                        <button
                                            type="button"
                                            :data-testid="`member-action-mutasi-${member.id}`"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                                            @click="
                                                emit('mutate-member', member)
                                            "
                                        >
                                            <RefreshCw class="h-3.5 w-3.5" />
                                            <span>Mutasi</span>
                                        </button>

                                        <button
                                            type="button"
                                            :data-testid="`member-action-hapus-${member.id}`"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-red-200 bg-white px-2.5 text-xs font-medium text-red-600 shadow-xs transition-colors hover:bg-red-50 hover:text-red-700"
                                            @click="
                                                emit('delete-member', member)
                                            "
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                            <span>Hapus</span>
                                        </button>
                                    </div>

                                    <!-- Mobile (< md): Titik Tiga (MoreHorizontal) Dropdown -->
                                    <div
                                        :data-testid="`member-more-container-${member.id}`"
                                        class="relative inline-block text-left md:hidden"
                                    >
                                        <button
                                            type="button"
                                            :data-testid="`member-more-btn-${member.id}`"
                                            aria-label="Aksi anggota lainnya"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-800"
                                            @click.stop="
                                                toggleMemberMenu(member.id)
                                            "
                                        >
                                            <MoreHorizontal class="h-4 w-4" />
                                        </button>

                                        <div
                                            v-if="
                                                openMemberMenuId === member.id
                                            "
                                            :data-testid="`member-more-menu-${member.id}`"
                                            class="absolute right-0 z-20 mt-1 w-36 rounded-lg border border-slate-200 bg-white py-1 shadow-md"
                                        >
                                            <button
                                                type="button"
                                                :data-testid="`member-action-menu-edit-${member.id}`"
                                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                @click="
                                                    openMemberMenuId = null;
                                                    emit('edit-member', member);
                                                "
                                            >
                                                <Pencil
                                                    class="h-3.5 w-3.5 text-slate-500"
                                                />
                                                <span>Ubah</span>
                                            </button>
                                            <button
                                                type="button"
                                                :data-testid="`member-action-menu-mutasi-${member.id}`"
                                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs font-medium text-slate-700 hover:bg-slate-50"
                                                @click="
                                                    openMemberMenuId = null;
                                                    emit(
                                                        'mutate-member',
                                                        member,
                                                    );
                                                "
                                            >
                                                <RefreshCw
                                                    class="h-3.5 w-3.5 text-slate-500"
                                                />
                                                <span>Mutasi</span>
                                            </button>
                                            <button
                                                type="button"
                                                :data-testid="`member-action-menu-hapus-${member.id}`"
                                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-xs font-medium text-red-600 hover:bg-red-50"
                                                @click="
                                                    openMemberMenuId = null;
                                                    emit(
                                                        'delete-member',
                                                        member,
                                                    );
                                                "
                                            >
                                                <Trash2
                                                    class="h-3.5 w-3.5 text-red-500"
                                                />
                                                <span>Hapus</span>
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="px-4 py-4 text-center text-xs text-slate-500"
                >
                    Belum ada anggota keluarga terdaftar pada KK ini.
                </div>
            </div>
        </div>

        <template #footer>
            <BaseButton
                type="button"
                variant="secondary"
                @click="emit('close')"
            >
                Tutup
            </BaseButton>
        </template>
    </BaseModal>
</template>
