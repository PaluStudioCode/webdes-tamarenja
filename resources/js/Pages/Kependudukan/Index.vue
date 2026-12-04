<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertTriangle,
    Download,
    Eye,
    Pencil,
    Plus,
    RefreshCw,
    Trash2,
    Upload,
    User,
    Users,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import StatCard from '@/Components/StatCard.vue';
import UnifiedFilterBar from '@/Components/UnifiedFilterBar.vue';
import DataTable from '@/Components/DataTable.vue';
import BaseButton from '@/Components/BaseButton.vue';
import BaseCallout from '@/Components/BaseCallout.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { useFileDownload } from '@/Composables/useFileDownload';
import { usePageLoading } from '@/Composables/usePageLoading';
import { usePermissions } from '@/Composables/usePermissions';
import { formatDateId, formatNumber } from '@/Utils/formatters';
import {
    DTSEN_OPTIONS,
    HUBUNGAN_OPTIONS,
    calculateAge,
    formatDtsenTableLabel,
    formatHubungan,
    formatPerkawinan,
    formatStatusKependudukan,
    getBpjsTextClass,
    getDtsenTextClass,
    getHubunganTextClass,
    getKamarMandiTextClass,
    getKondisiRumahTextClass,
    getStatusKependudukanTextClass,
    getStatusRumahTextClass,
    hasActiveUsaha,
} from './Partials/kependudukanConstants';
import KkDetailModal from './Partials/KkDetailModal.vue';
import KkFormModal from './Partials/KkFormModal.vue';
import PendudukFormModal from './Partials/PendudukFormModal.vue';
import MutasiPendudukModal from './Partials/MutasiPendudukModal.vue';
import ImportPendudukModal from './Partials/ImportPendudukModal.vue';

const props = defineProps({
    tab: {
        type: String,
        default: 'kk',
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
    penduduk: {
        type: Object,
        default: () => ({ data: [], total: 0 }),
    },
    kartu_keluarga: {
        type: Object,
        default: () => ({ data: [], total: 0 }),
    },
    daftar_dusun: {
        type: Array,
        default: () => [],
    },
    ringkasan: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const confirm = useConfirm();
const { can } = usePermissions();
const { isInPageLoading } = usePageLoading();

const isOperator = computed(() => can('manage_kependudukan'));

// --- State Tab (KK vs Individu) & Filter ---
const activeTab = ref(
    props.tab === 'individu' || props.tab === 'penduduk' ? 'individu' : 'kk',
);

watch(
    () => props.tab,
    (nextTab) => {
        const normalized =
            nextTab === 'individu' || nextTab === 'penduduk'
                ? 'individu'
                : 'kk';
        if (normalized !== activeTab.value) {
            activeTab.value = normalized;
        }
    },
);

const kependudukanTabs = computed(() => [
    {
        key: 'kk',
        label: 'Kartu Keluarga (KK)',
        icon: Users,
    },
    {
        key: 'individu',
        label: 'Individu',
        icon: User,
    },
]);

const searchQuery = ref(props.filters?.search || '');
const selectedDusun = ref(props.filters?.dusun || '');
const selectedStatusKesejahteraan = ref(
    props.filters?.status_kesejahteraan || '',
);
const selectedStatusKependudukan = ref(
    props.filters?.status_kependudukan || '',
);
const selectedJenisKelamin = ref(props.filters?.jenis_kelamin || '');
const selectedHubunganKeluarga = ref(props.filters?.hubungan_keluarga || '');
const selectedUsiaMin = ref(props.filters?.usia_min || '');
const selectedUsiaMax = ref(props.filters?.usia_max || '');
const localUsiaMin = ref(String(props.filters?.usia_min ?? ''));
const localUsiaMax = ref(String(props.filters?.usia_max ?? ''));
const selectedStatusPerkawinan = ref(props.filters?.status_perkawinan || '');
const selectedJenisBpjs = ref(props.filters?.jenis_bpjs || '');
const selectedPesertaKipPip = ref(props.filters?.peserta_kip_pip || '');
const selectedSort = ref(props.filters?.sort || '');
const selectedStatusKepemilikanRumah = ref(
    props.filters?.status_kepemilikan_rumah || '',
);
const selectedKondisiRumah = ref(props.filters?.kondisi_rumah || '');
const selectedKamarMandi = ref(props.filters?.kamar_mandi || '');
const selectedKepemilikanUsaha = ref(props.filters?.kepemilikan_usaha || '');
const selectedSortKk = ref(props.filters?.sort_kk || '');

const hasCustomAgeFilter = computed(
    () => selectedUsiaMin.value !== '' || selectedUsiaMax.value !== '',
);

watch(
    () => props.filters,
    (next) => {
        if (!next) return;
        const sync = (refVal, nextVal) => {
            const normalized = nextVal || '';
            if (normalized !== refVal.value) {
                refVal.value = normalized;
            }
        };
        sync(searchQuery, next.search);
        sync(selectedDusun, next.dusun);
        sync(selectedStatusKesejahteraan, next.status_kesejahteraan);
        sync(selectedStatusKependudukan, next.status_kependudukan);
        sync(selectedJenisKelamin, next.jenis_kelamin);
        sync(selectedHubunganKeluarga, next.hubungan_keluarga);
        sync(selectedUsiaMin, next.usia_min);
        sync(selectedUsiaMax, next.usia_max);
        localUsiaMin.value = String(next.usia_min ?? '');
        localUsiaMax.value = String(next.usia_max ?? '');
        sync(selectedStatusPerkawinan, next.status_perkawinan);
        sync(selectedJenisBpjs, next.jenis_bpjs);
        sync(selectedPesertaKipPip, next.peserta_kip_pip);
        sync(selectedSort, next.sort);
        sync(selectedStatusKepemilikanRumah, next.status_kepemilikan_rumah);
        sync(selectedKondisiRumah, next.kondisi_rumah);
        sync(selectedKamarMandi, next.kamar_mandi);
        sync(selectedKepemilikanUsaha, next.kepemilikan_usaha);
        sync(selectedSortKk, next.sort_kk);
    },
    { deep: true },
);

const STATUS_WARGA_OPTIONS = [
    { value: 'aktif', label: 'Aktif' },
    { value: 'pindah_keluar', label: 'Pindah Keluar' },
    { value: 'meninggal_dunia', label: 'Meninggal Dunia' },
];

const JENIS_KELAMIN_OPTIONS = [
    { value: 'L', label: 'Laki-laki' },
    { value: 'P', label: 'Perempuan' },
];

const STATUS_PERKAWINAN_OPTIONS = [
    { value: 'belum_kawin', label: 'Belum Kawin' },
    { value: 'kawin', label: 'Kawin' },
    { value: 'cerai_hidup', label: 'Cerai Hidup' },
    { value: 'cerai_mati', label: 'Cerai Mati' },
];

const BPJS_OPTIONS = [
    { value: 'pemerintah', label: 'Pemerintah (PBI)' },
    { value: 'mandiri', label: 'Mandiri' },
    { value: 'ketenagakerjaan', label: 'Ketenagakerjaan' },
    { value: 'tidak_ada', label: 'Tidak Ada / Belum Terdata' },
];

const KIP_PIP_OPTIONS = [
    { value: 'pip', label: 'PIP' },
    { value: 'kip', label: 'KIP / KIP Kuliah' },
    { value: 'tidak', label: 'Tidak / Belum Menerima' },
];

const SORT_INDIVIDU_OPTIONS = [
    { value: 'nama_desc', label: 'Urutkan: Nama Z–A' },
    { value: 'usia_termuda', label: 'Urutkan: Usia Termuda' },
    { value: 'usia_tertua', label: 'Urutkan: Usia Tertua' },
];

const STATUS_RUMAH_FILTER_OPTIONS = [
    { value: 'milik_sendiri', label: 'Milik Sendiri' },
    { value: 'menumpang', label: 'Menumpang' },
    { value: 'sewa_kontrak', label: 'Sewa/Kontrak' },
    { value: 'belum_terdata', label: 'Belum Terdata' },
];

const KONDISI_RUMAH_FILTER_OPTIONS = [
    { value: 'permanen', label: 'Permanen' },
    { value: 'semi_permanen', label: 'Semi Permanen' },
    { value: 'rumah_panggung', label: 'Rumah Panggung' },
    { value: 'rumah_kayu', label: 'Rumah Kayu' },
    { value: 'baik', label: 'Baik (Data Lama)' },
    { value: 'belum_terdata', label: 'Belum Terdata' },
];

const KAMAR_MANDI_FILTER_OPTIONS = [
    { value: 'ada', label: 'Ada' },
    { value: 'tidak_ada', label: 'Tidak Ada' },
    { value: 'belum_terdata', label: 'Belum Terdata' },
];

const USAHA_FILTER_OPTIONS = [
    { value: 'punya', label: 'Punya Usaha (UMKM)' },
    { value: 'tidak_punya', label: 'Tidak Punya Usaha' },
];

const SORT_KK_OPTIONS = [
    { value: 'anggota_terbanyak', label: 'Urutkan: Anggota Terbanyak' },
    { value: 'anggota_tersedikit', label: 'Urutkan: Anggota Tersedikit' },
    { value: 'nama_kepala_asc', label: 'Urutkan: Nama Kepala A–Z' },
    { value: 'nama_kepala_desc', label: 'Urutkan: Nama Kepala Z–A' },
];

const filterBarConfig = computed(() => {
    const dusunFilter = {
        key: 'dusun',
        label: 'Dusun',
        allLabel: 'Semua Dusun',
        value: selectedDusun.value,
        options: (props.daftar_dusun || []).map((d) => ({
            value: d,
            label: d,
        })),
    };

    const dtsenFilter = {
        key: 'status_kesejahteraan',
        label: 'Kategori DTSEN',
        allLabel: 'Semua Desil DTSEN',
        value: selectedStatusKesejahteraan.value,
        options: DTSEN_OPTIONS,
    };

    if (activeTab.value === 'individu') {
        return [
            dusunFilter,
            {
                key: 'status_kependudukan',
                label: 'Status Warga',
                allLabel: 'Semua Status Warga',
                value: selectedStatusKependudukan.value,
                options: STATUS_WARGA_OPTIONS,
            },
            {
                key: 'jenis_kelamin',
                label: 'Jenis Kelamin',
                allLabel: 'Semua Jenis Kelamin',
                value: selectedJenisKelamin.value,
                options: JENIS_KELAMIN_OPTIONS,
            },
            dtsenFilter,
            {
                key: 'hubungan_keluarga',
                label: 'Hubungan Keluarga',
                allLabel: 'Semua Hubungan Keluarga',
                value: selectedHubunganKeluarga.value,
                options: HUBUNGAN_OPTIONS,
            },
            {
                key: 'status_perkawinan',
                label: 'Status Perkawinan',
                allLabel: 'Semua Status Perkawinan',
                value: selectedStatusPerkawinan.value,
                options: STATUS_PERKAWINAN_OPTIONS,
            },
            {
                key: 'jenis_bpjs',
                label: 'Kepesertaan BPJS',
                allLabel: 'Semua Status BPJS',
                value: selectedJenisBpjs.value,
                options: BPJS_OPTIONS,
            },
            {
                key: 'peserta_kip_pip',
                label: 'Bantuan Pendidikan',
                allLabel: 'Semua Status KIP/PIP',
                value: selectedPesertaKipPip.value,
                options: KIP_PIP_OPTIONS,
            },
            {
                key: 'sort',
                label: 'Urutkan Data',
                allLabel: 'Urutkan: Nama A–Z',
                value: selectedSort.value,
                options: SORT_INDIVIDU_OPTIONS,
            },
        ];
    }

    return [
        dusunFilter,
        dtsenFilter,
        {
            key: 'status_kepemilikan_rumah',
            label: 'Kepemilikan Rumah',
            allLabel: 'Semua Kepemilikan Rumah',
            value: selectedStatusKepemilikanRumah.value,
            options: STATUS_RUMAH_FILTER_OPTIONS,
        },
        {
            key: 'kondisi_rumah',
            label: 'Kondisi Rumah',
            allLabel: 'Semua Kondisi Rumah',
            value: selectedKondisiRumah.value,
            options: KONDISI_RUMAH_FILTER_OPTIONS,
        },
        {
            key: 'kamar_mandi',
            label: 'Kamar Mandi',
            allLabel: 'Semua Kamar Mandi',
            value: selectedKamarMandi.value,
            options: KAMAR_MANDI_FILTER_OPTIONS,
        },
        {
            key: 'kepemilikan_usaha',
            label: 'Usaha UMKM',
            allLabel: 'Semua Status Usaha',
            value: selectedKepemilikanUsaha.value,
            options: USAHA_FILTER_OPTIONS,
        },
        {
            key: 'sort_kk',
            label: 'Urutkan KK',
            allLabel: 'Urutkan: Nomor KK',
            value: selectedSortKk.value,
            options: SORT_KK_OPTIONS,
        },
    ];
});

const { downloadFile, isDownloading } = useFileDownload();

const exportExcelUrl = computed(() => {
    const base = '/panel/kependudukan/export-excel';
    const params = new URLSearchParams();
    params.set(
        'format',
        activeTab.value === 'individu' ? 'individu' : 'kk_hierarki',
    );
    if (searchQuery.value) params.set('search', searchQuery.value);
    if (selectedDusun.value) params.set('dusun', selectedDusun.value);
    if (selectedStatusKesejahteraan.value) {
        params.set('status_kesejahteraan', selectedStatusKesejahteraan.value);
    }
    if (activeTab.value === 'individu') {
        if (selectedStatusKependudukan.value) {
            params.set('status_kependudukan', selectedStatusKependudukan.value);
        }
        if (selectedJenisKelamin.value) {
            params.set('jenis_kelamin', selectedJenisKelamin.value);
        }
        if (selectedHubunganKeluarga.value) {
            params.set('hubungan_keluarga', selectedHubunganKeluarga.value);
        }
        if (selectedUsiaMin.value !== '') {
            params.set('usia_min', selectedUsiaMin.value);
        }
        if (selectedUsiaMax.value !== '') {
            params.set('usia_max', selectedUsiaMax.value);
        }
        if (selectedStatusPerkawinan.value) {
            params.set('status_perkawinan', selectedStatusPerkawinan.value);
        }
        if (selectedJenisBpjs.value) {
            params.set('jenis_bpjs', selectedJenisBpjs.value);
        }
        if (selectedPesertaKipPip.value) {
            params.set('peserta_kip_pip', selectedPesertaKipPip.value);
        }
        if (selectedSort.value) {
            params.set('sort', selectedSort.value);
        }
    } else {
        if (selectedStatusKepemilikanRumah.value) {
            params.set(
                'status_kepemilikan_rumah',
                selectedStatusKepemilikanRumah.value,
            );
        }
        if (selectedKondisiRumah.value) {
            params.set('kondisi_rumah', selectedKondisiRumah.value);
        }
        if (selectedKamarMandi.value) {
            params.set('kamar_mandi', selectedKamarMandi.value);
        }
        if (selectedKepemilikanUsaha.value) {
            params.set('kepemilikan_usaha', selectedKepemilikanUsaha.value);
        }
        if (selectedSortKk.value) {
            params.set('sort_kk', selectedSortKk.value);
        }
    }
    const qs = params.toString();
    return qs ? `${base}?${qs}` : base;
});

const primaryExportLabel = computed(() =>
    activeTab.value === 'individu'
        ? 'Export Daftar Individu'
        : 'Export Laporan KK',
);

function handleExportKependudukanExcel() {
    const isIndividu = activeTab.value === 'individu';
    downloadFile(exportExcelUrl.value, {
        key: 'export-kependudukan-excel',
        fallbackFilename: isIndividu
            ? 'Daftar_Penduduk_Individu_Tamarenja.xlsx'
            : 'Laporan_KK_dan_Anggota_Tamarenja.xlsx',
    });
}

function applyFilters(overrides = {}) {
    const targetTab =
        overrides.tab !== undefined ? overrides.tab : activeTab.value;
    const cleanSearch = String(
        overrides.search !== undefined ? overrides.search : searchQuery.value,
    ).trim();

    const payload = {
        tab: targetTab === 'individu' ? 'individu' : undefined,
        search: cleanSearch || undefined,
        dusun: selectedDusun.value || undefined,
        status_kesejahteraan: selectedStatusKesejahteraan.value || undefined,
        ...(targetTab === 'individu'
            ? {
                  status_kependudukan:
                      selectedStatusKependudukan.value || undefined,
                  jenis_kelamin: selectedJenisKelamin.value || undefined,
                  hubungan_keluarga:
                      selectedHubunganKeluarga.value || undefined,
                  usia_min:
                      selectedUsiaMin.value !== ''
                          ? selectedUsiaMin.value
                          : undefined,
                  usia_max:
                      selectedUsiaMax.value !== ''
                          ? selectedUsiaMax.value
                          : undefined,
                  status_perkawinan:
                      selectedStatusPerkawinan.value || undefined,
                  jenis_bpjs: selectedJenisBpjs.value || undefined,
                  peserta_kip_pip: selectedPesertaKipPip.value || undefined,
                  sort: selectedSort.value || undefined,
              }
            : {
                  status_kepemilikan_rumah:
                      selectedStatusKepemilikanRumah.value || undefined,
                  kondisi_rumah: selectedKondisiRumah.value || undefined,
                  kamar_mandi: selectedKamarMandi.value || undefined,
                  kepemilikan_usaha:
                      selectedKepemilikanUsaha.value || undefined,
                  sort_kk: selectedSortKk.value || undefined,
              }),
        ...overrides,
    };

    if (payload.tab === 'kk') {
        delete payload.tab;
    }

    if (typeof payload.search === 'string') {
        payload.search = payload.search.trim() || undefined;
    }

    Object.keys(payload).forEach((k) => {
        if (payload[k] === '' || payload[k] === null || payload[k] === undefined) {
            delete payload[k];
        }
    });

    router.get('/panel/kependudukan', payload, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function handleTabChange(nextTab) {
    if (nextTab === activeTab.value) return;
    activeTab.value = nextTab;
    applyFilters({ tab: nextTab });
}

function handleSearch(val) {
    const cleanVal = String(val ?? '').trim();
    searchQuery.value = val ?? '';
    applyFilters({ search: cleanVal || undefined });
}

function handleFilterUpdate({ key, value }) {
    if (key === 'dusun') selectedDusun.value = value;
    if (key === 'status_kesejahteraan')
        selectedStatusKesejahteraan.value = value;
    if (key === 'status_kependudukan') selectedStatusKependudukan.value = value;
    if (key === 'jenis_kelamin') selectedJenisKelamin.value = value;
    if (key === 'hubungan_keluarga') selectedHubunganKeluarga.value = value;
    if (key === 'status_perkawinan') selectedStatusPerkawinan.value = value;
    if (key === 'jenis_bpjs') selectedJenisBpjs.value = value;
    if (key === 'peserta_kip_pip') selectedPesertaKipPip.value = value;
    if (key === 'sort') selectedSort.value = value;
    if (key === 'status_kepemilikan_rumah')
        selectedStatusKepemilikanRumah.value = value;
    if (key === 'kondisi_rumah') selectedKondisiRumah.value = value;
    if (key === 'kamar_mandi') selectedKamarMandi.value = value;
    if (key === 'kepemilikan_usaha') selectedKepemilikanUsaha.value = value;
    if (key === 'sort_kk') selectedSortKk.value = value;
    applyFilters();
}

function applyCustomUsia() {
    selectedUsiaMin.value = String(localUsiaMin.value ?? '').trim();
    selectedUsiaMax.value = String(localUsiaMax.value ?? '').trim();
    applyFilters();
}

function handleResetFilters() {
    searchQuery.value = '';
    selectedDusun.value = '';
    selectedStatusKesejahteraan.value = '';
    selectedStatusKependudukan.value = '';
    selectedJenisKelamin.value = '';
    selectedHubunganKeluarga.value = '';
    selectedUsiaMin.value = '';
    selectedUsiaMax.value = '';
    localUsiaMin.value = '';
    localUsiaMax.value = '';
    selectedStatusPerkawinan.value = '';
    selectedJenisBpjs.value = '';
    selectedPesertaKipPip.value = '';
    selectedSort.value = '';
    selectedStatusKepemilikanRumah.value = '';
    selectedKondisiRumah.value = '';
    selectedKamarMandi.value = '';
    selectedKepemilikanUsaha.value = '';
    selectedSortKk.value = '';
    applyFilters({
        search: undefined,
        dusun: undefined,
        status_kesejahteraan: undefined,
        status_kependudukan: undefined,
        jenis_kelamin: undefined,
        hubungan_keluarga: undefined,
        usia_min: undefined,
        usia_max: undefined,
        status_perkawinan: undefined,
        jenis_bpjs: undefined,
        peserta_kip_pip: undefined,
        sort: undefined,
        status_kepemilikan_rumah: undefined,
        kondisi_rumah: undefined,
        kamar_mandi: undefined,
        kepemilikan_usaha: undefined,
        sort_kk: undefined,
    });
}

// --- Orkestrasi 5 Modal ---
const isDetailKkModalOpen = ref(false);
const isLoadingDetailKk = ref(false);
const detailKkSnapshot = ref(null);
const highlightedMemberId = ref(null);

const activeDetailKk = computed(() => {
    if (!detailKkSnapshot.value) return null;
    const rows = Array.isArray(props.kartu_keluarga?.data)
        ? props.kartu_keluarga.data
        : [];
    const fresh = rows.find((r) => r.id === detailKkSnapshot.value.id);
    return fresh || detailKkSnapshot.value;
});

watch(
    () => props.kartu_keluarga,
    async () => {
        if (!isDetailKkModalOpen.value || !detailKkSnapshot.value?.id) {
            return;
        }
        const rows = Array.isArray(props.kartu_keluarga?.data)
            ? props.kartu_keluarga.data
            : [];
        const existsOnPage = rows.some(
            (r) => r.id === detailKkSnapshot.value.id,
        );
        if (!existsOnPage) {
            try {
                const res = await axios.get(
                    `/panel/kependudukan/kartu-keluarga/${detailKkSnapshot.value.id}`,
                );
                if (res?.data?.data) {
                    detailKkSnapshot.value = res.data.data;
                }
            } catch {
                // Abaikan bila gagal memuat ulang snapshot KK
            }
        }
    },
);

function openDetailKkModal(row, focusMemberId = null) {
    if (!row) return;
    isLoadingDetailKk.value = false;
    highlightedMemberId.value = focusMemberId;
    detailKkSnapshot.value = row;
    isDetailKkModalOpen.value = true;
}

function closeDetailKkModal() {
    isDetailKkModalOpen.value = false;
    isLoadingDetailKk.value = false;
    highlightedMemberId.value = null;
}

async function handleShowKkFromIndividu(person) {
    if (!person) return;
    const memberId = person.id || null;

    const kkRows = Array.isArray(props.kartu_keluarga?.data)
        ? props.kartu_keluarga.data
        : [];
    const targetKkId = person.kartu_keluarga_id || person.kartu_keluarga?.id;
    const existingKk = kkRows.find(
        (r) =>
            (targetKkId && r.id === targetKkId) ||
            (person.nomor_kk && r.nomor_kk === person.nomor_kk),
    );

    if (existingKk) {
        openDetailKkModal(existingKk, memberId);
        return;
    }

    if (
        person.kartu_keluarga &&
        Array.isArray(person.kartu_keluarga.anggota)
    ) {
        openDetailKkModal(person.kartu_keluarga, memberId);
        return;
    }

    if (targetKkId) {
        detailKkSnapshot.value = null;
        highlightedMemberId.value = memberId;
        isLoadingDetailKk.value = true;
        isDetailKkModalOpen.value = true;
        try {
            const res = await axios.get(
                `/panel/kependudukan/kartu-keluarga/${targetKkId}`,
            );
            if (res?.data?.data) {
                detailKkSnapshot.value = res.data.data;
            } else {
                isDetailKkModalOpen.value = false;
            }
        } catch {
            isDetailKkModalOpen.value = false;
        } finally {
            isLoadingDetailKk.value = false;
        }
    }
}

const isKkModalOpen = ref(false);
const editingKk = ref(null);

function openCreateKkModal() {
    editingKk.value = null;
    isKkModalOpen.value = true;
}

function openEditKkModal(kkRow) {
    editingKk.value = kkRow;
    isKkModalOpen.value = true;
}

function closeKkModal() {
    isKkModalOpen.value = false;
    editingKk.value = null;
}

const isPendudukModalOpen = ref(false);
const editingPenduduk = ref(null);
const targetKkForNewMember = ref(null);

function openCreatePendudukModal(kkRowOrId = null) {
    editingPenduduk.value = null;
    targetKkForNewMember.value =
        kkRowOrId && typeof kkRowOrId === 'object'
            ? kkRowOrId
            : (props.kartu_keluarga?.data || []).find(
                  (k) => k.id === kkRowOrId,
              ) || null;
    isPendudukModalOpen.value = true;
}

function openEditPendudukModal(row) {
    editingPenduduk.value = row;
    targetKkForNewMember.value = null;
    isPendudukModalOpen.value = true;
}

function closePendudukModal() {
    isPendudukModalOpen.value = false;
    editingPenduduk.value = null;
}

const isMutasiModalOpen = ref(false);
const mutasiTarget = ref(null);

function resolveKkMembersByKkId(kkId, fallbackRecord = null) {
    if (Array.isArray(fallbackRecord?.kartu_keluarga?.anggota)) {
        return fallbackRecord.kartu_keluarga.anggota;
    }
    if (!kkId) return [];
    if (
        activeDetailKk.value &&
        Number(activeDetailKk.value.id) === Number(kkId) &&
        Array.isArray(activeDetailKk.value.anggota)
    ) {
        return activeDetailKk.value.anggota;
    }
    const found = (props.kartu_keluarga?.data || []).find(
        (k) => Number(k.id) === Number(kkId),
    );
    return Array.isArray(found?.anggota) ? found.anggota : [];
}

const activePendudukModalKkMembers = computed(() => {
    if (editingPenduduk.value) {
        return resolveKkMembersByKkId(
            editingPenduduk.value.kartu_keluarga_id,
            editingPenduduk.value,
        );
    }
    if (targetKkForNewMember.value) {
        return Array.isArray(targetKkForNewMember.value.anggota)
            ? targetKkForNewMember.value.anggota
            : resolveKkMembersByKkId(targetKkForNewMember.value.id);
    }
    return [];
});

const activeMutasiModalKkMembers = computed(() => {
    if (!mutasiTarget.value) return [];
    return resolveKkMembersByKkId(
        mutasiTarget.value.kartu_keluarga_id,
        mutasiTarget.value,
    );
});

function openMutasiModal(row) {
    mutasiTarget.value = row;
    isMutasiModalOpen.value = true;
}

function closeMutasiModal() {
    isMutasiModalOpen.value = false;
    mutasiTarget.value = null;
}

const importModalRef = ref(null);

function openImportModal() {
    importModalRef.value?.openFresh();
}

// --- Aksi Hapus KK & Penduduk ---
async function handleDeleteKk(kkRow) {
    const ok = await confirm.ask({
        title: 'Hapus Kartu Keluarga?',
        message: `Apakah Anda yakin ingin menghapus Kartu Keluarga No. ${kkRow.nomor_kk}? KK yang masih memiliki anggota keluarga tidak dapat dihapus.`,
        confirmText: 'Ya, Hapus KK',
        variant: 'danger',
    });

    if (!ok) return;

    router.delete(`/panel/kependudukan/kartu-keluarga/${kkRow.id}`, {
        preserveScroll: true,
    });
}

async function handleDeletePenduduk(row) {
    const ok = await confirm.ask({
        title: 'Hapus Data Penduduk?',
        message: `Apakah Anda yakin ingin menghapus data penduduk "${row.nama_lengkap}" (NIK: ${row.nik})? Data akan diarsipkan (soft delete) agar histori surat dan Bansos tetap terjaga.`,
        confirmText: 'Ya, Hapus Penduduk',
        variant: 'danger',
    });

    if (!ok) return;

    router.delete(`/panel/kependudukan/penduduk/${row.id}`, {
        preserveScroll: true,
    });
}

// --- Kolom & Aksi Tabel Kartu Keluarga (5 Kolom Dasar + Kolom Kondisional Saat Filter Hunian/Usaha Aktif) ---
const kkColumns = computed(() => {
    const cols = [
        { key: 'nomor_kk', label: 'Nomor KK' },
        { key: 'kepala_keluarga', label: 'Kepala Keluarga' },
        { key: 'dusun', label: 'Wilayah & Alamat' },
    ];

    if (selectedStatusKepemilikanRumah.value) {
        cols.push({
            key: 'status_kepemilikan_rumah',
            label: 'Kepemilikan Rumah',
        });
    }
    if (selectedKondisiRumah.value) {
        cols.push({ key: 'kondisi_rumah', label: 'Kondisi Rumah' });
    }
    if (selectedKamarMandi.value) {
        cols.push({ key: 'kamar_mandi', label: 'Kamar Mandi' });
    }
    if (selectedKepemilikanUsaha.value) {
        cols.push({ key: 'kepemilikan_usaha', label: 'Kepemilikan Usaha' });
    }

    cols.push(
        { key: 'status_kesejahteraan', label: 'Kategori DTSEN' },
        { key: 'jumlah_anggota', label: 'Anggota Keluarga' },
    );

    return cols;
});

function getKkRowActions(row) {
    return [
        {
            key: 'detail',
            label: 'Detail',
            icon: Eye,
            operatorOnly: false,
            onClick: () => openDetailKkModal(row),
        },
        {
            key: 'hapus',
            label: 'Hapus KK',
            icon: Trash2,
            variant: 'danger',
            operatorOnly: true,
            permission: 'manage_kependudukan',
            onClick: () => handleDeleteKk(row),
        },
    ];
}

// --- Kolom & Aksi Tabel Individu ---
const individuColumns = computed(() => {
    const cols = [
        { key: 'warga', label: 'Nama & NIK' },
        { key: 'kk_wilayah', label: 'Nomor KK & Wilayah' },
        { key: 'hubungan_keluarga', label: 'Hubungan Keluarga' },
        { key: 'status_perkawinan', label: 'Status Perkawinan' },
        { key: 'jenis_bpjs', label: 'Status BPJS' },
    ];

    if (selectedPesertaKipPip.value) {
        cols.push({ key: 'peserta_kip_pip', label: 'Status KIP/PIP' });
    }

    cols.push(
        { key: 'status_kesejahteraan', label: 'Kategori DTSEN' },
        { key: 'status_kependudukan', label: 'Status Warga' },
    );

    return cols;
});

function getIndividuRowActions(row) {
    return [
        {
            key: 'lihat-kk',
            label: 'Lihat KK',
            icon: Eye,
            operatorOnly: false,
            menuOnly: true,
            onClick: () => handleShowKkFromIndividu(row),
        },
        {
            key: 'ubah',
            label: 'Ubah',
            icon: Pencil,
            operatorOnly: true,
            menuOnly: true,
            permission: 'manage_kependudukan',
            onClick: () => openEditPendudukModal(row),
        },
        {
            key: 'mutasi',
            label: 'Mutasi',
            icon: RefreshCw,
            operatorOnly: true,
            menuOnly: true,
            permission: 'manage_kependudukan',
            onClick: () => openMutasiModal(row),
        },
        {
            key: 'hapus',
            label: 'Hapus',
            icon: Trash2,
            variant: 'danger',
            operatorOnly: true,
            menuOnly: true,
            permission: 'manage_kependudukan',
            onClick: () => handleDeletePenduduk(row),
        },
    ];
}
</script>

<template>
    <Head title="Master Data Kependudukan" />

    <AppLayout>
        <div class="space-y-6">
            <!-- Header Halaman & Aksi Utama (Khusus Operator Desa) -->
            <PageHeader title="Master Data Kependudukan">
                <template v-if="isOperator" #actions>
                    <BaseButton
                        variant="secondary"
                        :loading="isDownloading('export-kependudukan-excel')"
                        data-testid="btn-export-excel"
                        :data-download-url="exportExcelUrl"
                        @click="handleExportKependudukanExcel"
                    >
                        <Download
                            v-if="!isDownloading('export-kependudukan-excel')"
                            class="h-4 w-4 text-slate-500"
                        />
                        <span>{{
                            isDownloading('export-kependudukan-excel')
                                ? 'Menyiapkan Excel...'
                                : primaryExportLabel
                        }}</span>
                    </BaseButton>

                    <BaseButton
                        variant="secondary"
                        :icon="Upload"
                        data-testid="btn-open-import-modal"
                        @click="openImportModal"
                    >
                        Import Excel
                    </BaseButton>

                    <BaseButton
                        variant="primary"
                        :icon="Plus"
                        data-testid="btn-open-create-kk"
                        @click="openCreateKkModal"
                    >
                        Tambah KK
                    </BaseButton>
                </template>
            </PageHeader>

            <!-- Ringkasan Kartu Statistik -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Penduduk Aktif"
                    :value="ringkasan?.total_penduduk_aktif ?? 0"
                    :subtext="`${formatNumber(ringkasan?.total_mutasi ?? 0)} warga berstatus mutasi non-aktif`"
                />
                <StatCard
                    label="Total Kartu Keluarga"
                    :value="ringkasan?.total_kk ?? ringkasan?.total_kk_aktif ?? 0"
                    :subtext="
                        (ringkasan?.total_kk_nonaktif ?? ((ringkasan?.total_kk ?? 0) - (ringkasan?.total_kk_aktif ?? 0))) > 0
                            ? `${formatNumber(ringkasan?.total_kk_aktif ?? 0)} KK aktif • ${formatNumber(ringkasan?.total_kk_nonaktif ?? ((ringkasan?.total_kk ?? 0) - (ringkasan?.total_kk_aktif ?? 0)))} KK keluarga mutasi`
                            : 'Seluruh KK berdomisili aktif di desa'
                    "
                />
                <StatCard
                    label="Prioritas DTSEN (Desil 1–5)"
                    :value="ringkasan?.total_prioritas_dtsen_aktif ?? 0"
                    subtext="Warga aktif sasaran prioritas bantuan"
                />
                <StatCard
                    label="Pengingat Struktur KK"
                    :value="ringkasan?.jumlah_kk_perlu_update_kepala ?? 0"
                    subtext="KK dengan Kepala Keluarga non-aktif"
                />
            </div>

            <!-- Callout Pengingat Kepala Keluarga Non-Aktif -->
            <BaseCallout
                v-if="
                    (ringkasan?.jumlah_kk_perlu_update_kepala ?? 0) > 0 ||
                    page.props?.flash?.kepala_keluarga_reminder
                "
                variant="warning"
                data-testid="callout-kepala-keluarga-reminder"
                title="Pengingat Pembaruan Kepala Keluarga"
            >
                <p>
                    {{
                        page.props?.flash?.kepala_keluarga_reminder ||
                        `Terdapat ${ringkasan.jumlah_kk_perlu_update_kepala} Kartu Keluarga yang Kepala Keluarganya berstatus Meninggal Dunia atau Pindah Keluar sementara masih memiliki anggota keluarga aktif. Silakan perbarui struktur Kepala Keluarga pada KK terkait.`
                    }}
                </p>
            </BaseCallout>

            <!-- 2 Tab Kontekstual: Kartu Keluarga (KK) & Individu -->
            <ContextualTabs
                :model-value="activeTab"
                :tabs="kependudukanTabs"
                aria-label="Tab Data Kependudukan"
                @change="handleTabChange"
            />

            <!-- Filter Terpadu (1 Grup UnifiedFilterBar) menyesuaikan Tab Aktif -->
            <UnifiedFilterBar
                :model-value="searchQuery"
                :search-placeholder="
                    activeTab === 'individu'
                        ? 'Cari Nama Lengkap, NIK, atau Nomor KK warga...'
                        : 'Cari Nomor KK, Nama / NIK Warga, atau Wilayah...'
                "
                :filters="filterBarConfig"
                :has-custom-active-filter="
                    activeTab === 'individu' && hasCustomAgeFilter
                "
                @search="handleSearch"
                @update:filter="handleFilterUpdate"
                @reset="handleResetFilters"
            >
                <div
                    v-if="activeTab === 'individu'"
                    data-testid="filter-usia-section"
                    class="inline-flex h-10 items-center overflow-hidden rounded-md border border-slate-300 bg-white focus-within:border-blue-700 focus-within:ring-1 focus-within:ring-blue-700"
                >
                    <input
                        v-model="localUsiaMin"
                        type="number"
                        min="0"
                        max="150"
                        inputmode="numeric"
                        aria-label="Usia Minimal"
                        data-testid="input-filter-usia-min"
                        placeholder="Umur min"
                        class="h-full w-24 border-0 bg-transparent px-2.5 text-sm tabular-nums text-slate-700 placeholder:text-slate-400 focus:ring-0"
                        @keydown.enter.prevent="applyCustomUsia"
                    />
                    <span class="text-xs text-slate-400">&ndash;</span>
                    <input
                        v-model="localUsiaMax"
                        type="number"
                        min="0"
                        max="150"
                        inputmode="numeric"
                        aria-label="Usia Maksimal"
                        data-testid="input-filter-usia-max"
                        placeholder="Umur max"
                        class="h-full w-24 border-0 bg-transparent px-2.5 text-sm tabular-nums text-slate-700 placeholder:text-slate-400 focus:ring-0"
                        @keydown.enter.prevent="applyCustomUsia"
                    />
                    <button
                        type="button"
                        data-testid="btn-apply-usia"
                        class="h-full border-l border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-blue-700 transition-colors hover:bg-blue-50"
                        @click="applyCustomUsia"
                    >
                        Terapkan
                    </button>
                </div>
            </UnifiedFilterBar>

            <!-- TAB 1: TABEL KARTU KELUARGA (5 Kolom Bersih + Modal Detail KK) -->
            <div v-if="activeTab === 'kk'" data-testid="table-kk-terpadu">
                <DataTable
                    :columns="kkColumns"
                    :rows="kartu_keluarga"
                    :row-actions="getKkRowActions"
                    :can-manage="isOperator"
                    :loading="isInPageLoading"
                    :responsive-actions="true"
                    empty-text="Belum ada data Kartu Keluarga atau Penduduk yang sesuai dengan pencarian/filter."
                    :empty-action-label="isOperator ? '+ Tambah KK' : ''"
                    @empty-action="openCreateKkModal"
                >
                    <template #cell-nomor_kk="{ row }">
                        <div class="space-y-1">
                            <button
                                type="button"
                                :data-testid="`btn-detail-kk-${row.id}`"
                                class="text-left font-semibold tabular-nums text-slate-900 transition-colors hover:text-blue-700 hover:underline"
                                @click="openDetailKkModal(row)"
                            >
                                {{ row.nomor_kk }}
                            </button>
                            <div v-if="row.perlu_update_kepala_keluarga">
                                <span
                                    data-testid="badge-kk-warning"
                                    class="inline-flex items-center gap-1 text-[11px] font-medium text-amber-700"
                                >
                                    <AlertTriangle class="h-3 w-3" />
                                    <span>Perlu Update Kepala KK</span>
                                </span>
                            </div>
                        </div>
                    </template>

                    <template #cell-kepala_keluarga="{ row }">
                        <div v-if="row.kepala_keluarga" class="space-y-0.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-medium text-slate-900">
                                    {{ row.kepala_keluarga.nama_lengkap }}
                                </span>
                                <span
                                    v-if="
                                        row.kepala_keluarga
                                            .status_kependudukan !== 'aktif'
                                    "
                                    :class="[
                                        'text-xs whitespace-nowrap',
                                        getStatusKependudukanTextClass(
                                            row.kepala_keluarga
                                                .status_kependudukan,
                                        ),
                                    ]"
                                >
                                    ({{
                                        formatStatusKependudukan(
                                            row.kepala_keluarga
                                                .status_kependudukan,
                                        )
                                    }})
                                </span>
                            </div>
                            <p class="text-xs tabular-nums text-slate-500">
                                NIK: {{ row.kepala_keluarga.nik }}
                            </p>
                        </div>
                        <span v-else class="text-xs italic text-slate-400">
                            Belum ada Kepala Keluarga
                        </span>
                    </template>

                    <template #cell-dusun="{ row }">
                        <div class="space-y-0.5">
                            <p class="font-medium text-slate-800">
                                {{ row.dusun }}
                                <span
                                    class="text-xs font-normal tabular-nums text-slate-500"
                                >
                                    (RT {{ row.rt }} / RW {{ row.rw }})
                                </span>
                            </p>
                            <p class="text-xs text-slate-500">
                                {{ row.alamat || '-' }}
                            </p>
                        </div>
                    </template>

                    <template #cell-status_kepemilikan_rumah="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getStatusRumahTextClass(
                                    row.status_kepemilikan_rumah,
                                ),
                            ]"
                        >
                            {{
                                row.status_kepemilikan_rumah || 'Belum Terdata'
                            }}
                        </span>
                    </template>

                    <template #cell-kondisi_rumah="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getKondisiRumahTextClass(row.kondisi_rumah),
                            ]"
                        >
                            {{ row.kondisi_rumah || 'Belum Terdata' }}
                        </span>
                    </template>

                    <template #cell-kamar_mandi="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getKamarMandiTextClass(row.kamar_mandi),
                            ]"
                        >
                            {{ row.kamar_mandi || 'Belum Terdata' }}
                        </span>
                    </template>

                    <template #cell-kepemilikan_usaha="{ row }">
                        <span
                            :class="[
                                'text-sm',
                                hasActiveUsaha(row.kepemilikan_usaha)
                                    ? 'font-medium text-blue-700'
                                    : 'text-slate-400',
                            ]"
                        >
                            {{
                                hasActiveUsaha(row.kepemilikan_usaha)
                                    ? row.kepemilikan_usaha
                                    : 'Tidak Ada'
                            }}
                        </span>
                    </template>

                    <template #cell-status_kesejahteraan="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getDtsenTextClass(row.status_kesejahteraan),
                            ]"
                        >
                            {{
                                formatDtsenTableLabel(
                                    row.status_kesejahteraan,
                                ) || '-'
                            }}
                        </span>
                    </template>

                    <template #cell-jumlah_anggota="{ row }">
                        <div class="tabular-nums">
                            <span class="font-semibold text-slate-900">
                                {{ row.jumlah_anggota_aktif ?? 0 }} Aktif
                            </span>
                            <span class="text-xs text-slate-500">
                                / {{ row.jumlah_anggota ?? 0 }} Total Anggota
                            </span>
                        </div>
                    </template>
                </DataTable>
            </div>

            <!-- TAB 2: TABEL DATA INDIVIDU (Paginasi Server-Side + Aksi Menu Titik Tiga) -->
            <div v-else data-testid="table-individu-terpadu">
                <DataTable
                    :columns="individuColumns"
                    :rows="penduduk"
                    :row-actions="getIndividuRowActions"
                    :can-manage="isOperator"
                    :loading="isInPageLoading"
                    empty-text="Belum ada data individu yang sesuai dengan pencarian atau filter yang dipilih."
                >
                    <template #cell-warga="{ row }">
                        <div class="space-y-0.5">
                            <p class="font-semibold text-slate-900">
                                {{ row.nama_lengkap }}
                            </p>
                            <p class="text-xs tabular-nums text-slate-500">
                                NIK: {{ row.nik }}
                            </p>
                            <p class="text-xs text-slate-500">
                                {{
                                    row.jenis_kelamin === 'P'
                                        ? 'Perempuan'
                                        : 'Laki-laki'
                                }}
                                <template v-if="calculateAge(row.tanggal_lahir)">
                                    &bull;
                                    {{ calculateAge(row.tanggal_lahir) }}
                                </template>
                            </p>
                        </div>
                    </template>

                    <template #cell-kk_wilayah="{ row }">
                        <div class="space-y-0.5">
                            <button
                                type="button"
                                :data-testid="`btn-lihat-kk-individu-${row.id}`"
                                class="text-left font-semibold tabular-nums text-slate-900 transition-colors hover:text-blue-700 hover:underline"
                                @click="handleShowKkFromIndividu(row)"
                            >
                                {{
                                    row.nomor_kk ||
                                    row.kartu_keluarga?.nomor_kk ||
                                    '-'
                                }}
                            </button>
                            <p class="text-xs text-slate-600">
                                {{
                                    row.dusun ||
                                    row.kartu_keluarga?.dusun ||
                                    '-'
                                }}
                                <span class="tabular-nums text-slate-500">
                                    (RT
                                    {{
                                        row.rt ||
                                        row.kartu_keluarga?.rt ||
                                        '-'
                                    }}
                                    / RW
                                    {{
                                        row.rw ||
                                        row.kartu_keluarga?.rw ||
                                        '-'
                                    }})
                                </span>
                            </p>
                        </div>
                    </template>

                    <template #cell-hubungan_keluarga="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getHubunganTextClass(
                                    row.hubungan_keluarga,
                                    row.status_kependudukan,
                                ),
                            ]"
                        >
                            {{ formatHubungan(row.hubungan_keluarga)
                            }}{{
                                (row.hubungan_keluarga === 'kepala_keluarga' ||
                                    row.hubungan_keluarga === 'istri') &&
                                row.status_kependudukan !== 'aktif'
                                    ? ' (Non-Aktif)'
                                    : ''
                            }}
                        </span>
                    </template>

                    <template #cell-status_perkawinan="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                row.status_perkawinan === 'cerai_hidup'
                                    ? 'font-medium text-amber-700'
                                    : row.status_perkawinan === 'cerai_mati'
                                      ? 'font-medium text-slate-500'
                                      : row.status_perkawinan === 'kawin'
                                        ? 'font-medium text-slate-800'
                                        : 'text-slate-600',
                            ]"
                        >
                            {{ formatPerkawinan(row.status_perkawinan) }}
                        </span>
                    </template>

                    <template #cell-jenis_bpjs="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getBpjsTextClass(row.jenis_bpjs),
                            ]"
                        >
                            {{
                                row.jenis_bpjs === 'Pemerintah'
                                    ? 'Pemerintah (PBI)'
                                    : row.jenis_bpjs || 'Belum Terdata'
                            }}
                        </span>
                    </template>

                    <template #cell-peserta_kip_pip="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                row.peserta_kip_pip &&
                                row.peserta_kip_pip !== 'Tidak'
                                    ? 'font-medium text-blue-700'
                                    : 'text-slate-400',
                            ]"
                        >
                            {{ row.peserta_kip_pip || 'Tidak' }}
                        </span>
                    </template>

                    <template #cell-status_kesejahteraan="{ row }">
                        <span
                            :class="[
                                'whitespace-nowrap text-sm',
                                getDtsenTextClass(row.status_kesejahteraan),
                            ]"
                        >
                            {{
                                formatDtsenTableLabel(
                                    row.status_kesejahteraan,
                                ) || '-'
                            }}
                        </span>
                    </template>

                    <template #cell-status_kependudukan="{ row }">
                        <div class="space-y-0.5">
                            <span
                                :class="[
                                    'whitespace-nowrap text-sm',
                                    getStatusKependudukanTextClass(
                                        row.status_kependudukan,
                                    ),
                                ]"
                            >
                                {{
                                    formatStatusKependudukan(
                                        row.status_kependudukan,
                                    )
                                }}
                            </span>
                            <p
                                v-if="
                                    row.tanggal_mutasi &&
                                    row.status_kependudukan !== 'aktif'
                                "
                                class="text-[11px] tabular-nums text-slate-500"
                            >
                                Tgl:
                                {{ formatDateId(row.tanggal_mutasi, 'medium') }}
                            </p>
                        </div>
                    </template>
                </DataTable>
            </div>
        </div>

        <KkDetailModal
            :show="isDetailKkModalOpen"
            :kk="activeDetailKk"
            :loading="isLoadingDetailKk"
            :is-operator="isOperator"
            :highlighted-member-id="highlightedMemberId"
            @close="closeDetailKkModal"
            @edit-kk="openEditKkModal"
            @add-member="openCreatePendudukModal"
            @edit-member="openEditPendudukModal"
            @mutate-member="openMutasiModal"
            @delete-member="handleDeletePenduduk"
        />

        <KkFormModal
            :show="isKkModalOpen"
            :editing-kk="editingKk"
            :daftar-dusun="daftar_dusun"
            @close="closeKkModal"
        />

        <PendudukFormModal
            :show="isPendudukModalOpen"
            :editing-penduduk="editingPenduduk"
            :target-kk="targetKkForNewMember"
            :kk-members="activePendudukModalKkMembers"
            @close="closePendudukModal"
        />

        <MutasiPendudukModal
            :show="isMutasiModalOpen"
            :target="mutasiTarget"
            :kk-members="activeMutasiModalKkMembers"
            @close="closeMutasiModal"
        />

        <ImportPendudukModal ref="importModalRef" />
    </AppLayout>
</template>
