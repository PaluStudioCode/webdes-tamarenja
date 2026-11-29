<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Power, Shield, Trash2, Users } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import ContextualTabs from '@/Components/ContextualTabs.vue';
import DataTable from '@/Components/DataTable.vue';
import PageHeader from '@/Components/PageHeader.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import UnifiedFilterBar from '@/Components/UnifiedFilterBar.vue';
import { useConfirm } from '@/Composables/useConfirm';
import { usePageLoading } from '@/Composables/usePageLoading';
import {
    DEFAULT_ROLE_OPTIONS,
    resolveRoleLabel,
} from '@/Composables/usePermissions';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatDateTime } from '@/Utils/formatters';
import { PENGATURAN_TABS } from '@/Utils/pengaturanTabs';
import PeranHakAksesTab from './Partials/PeranHakAksesTab.vue';

const props = defineProps({
    activeTab: {
        type: String,
        default: 'pengguna',
    },
    users: {
        type: [Array, Object],
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ search: '', role: '' }),
    },
    roleOptions: {
        type: Array,
        default: () => DEFAULT_ROLE_OPTIONS,
    },
    roles: {
        type: Array,
        default: () => [],
    },
    permissionGroups: {
        type: Array,
        default: () => [],
    },
    activeAdminCount: {
        type: Number,
        default: null,
    },
    activeOperatorCount: {
        type: Number,
        default: 1,
    },
});

const page = usePage();
const confirm = useConfirm();
const { isInPageLoading } = usePageLoading();

const currentUserId = computed(() => Number(page.props?.auth?.user?.id || 0));

const pengaturanTabs = PENGATURAN_TABS;

const currentSubTab = ref(props.activeTab === 'peran' ? 'peran' : 'pengguna');
const peranTabRef = ref(null);

watch(
    () => props.activeTab,
    (nextTab) => {
        if (nextTab === 'pengguna' || nextTab === 'peran') {
            currentSubTab.value = nextTab;
        }
    },
);

function switchSubTab(tab) {
    if (currentSubTab.value === tab) {
        return;
    }

    currentSubTab.value = tab;

    router.get(
        '/panel/pengaturan/pengguna',
        tab === 'peran'
            ? { tab: 'peran' }
            : {
                  tab: 'pengguna',
                  search: searchQuery.value || undefined,
                  role: roleFilter.value || undefined,
              },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function openCreateRoleModal() {
    peranTabRef.value?.openCreateModal();
}

const columns = [
    { key: 'name', label: 'Nama & Email' },
    { key: 'role', label: 'Peran Akses' },
    { key: 'is_active', label: 'Status Akun' },
    { key: 'last_login_at', label: 'Login Terakhir' },
];

const searchQuery = ref(props.filters?.search || '');
const roleFilter = ref(props.filters?.role || '');

const resolvedRoleOptions = computed(() =>
    Array.isArray(props.roleOptions) && props.roleOptions.length > 0
        ? props.roleOptions
        : DEFAULT_ROLE_OPTIONS,
);

const resolvedActiveAdminCount = computed(() =>
    props.activeAdminCount !== null && props.activeAdminCount !== undefined
        ? Number(props.activeAdminCount)
        : Number(props.activeOperatorCount ?? 1),
);

const filterDefinitions = computed(() => [
    {
        key: 'role',
        label: 'Peran',
        value: roleFilter.value,
        allLabel: 'Semua Peran',
        options: resolvedRoleOptions.value.map((opt) => ({
            value: opt.value,
            label: opt.label,
        })),
    },
]);

function applyFilters() {
    router.get(
        '/panel/pengaturan/pengguna',
        {
            search: searchQuery.value || undefined,
            role: roleFilter.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function handleFilterChange({ key, value }) {
    if (key === 'role') {
        roleFilter.value = value;
        applyFilters();
    }
}

function handleResetFilter() {
    searchQuery.value = '';
    roleFilter.value = '';
    applyFilters();
}

// Modal Tambah / Edit Pengguna
const isModalOpen = ref(false);
const editingUser = ref(null);

const userForm = useForm({
    name: '',
    email: '',
    role: 'operator_pelayanan',
    is_active: true,
    password: '',
    password_confirmation: '',
});

function resolveDefaultNewUserRole() {
    const options = resolvedRoleOptions.value;
    if (options.some((opt) => opt.value === 'operator_pelayanan')) {
        return 'operator_pelayanan';
    }
    const nonAdmin = options.find((opt) => !opt.is_super_admin);
    return nonAdmin?.value || options[0]?.value || '';
}

function openCreateModal() {
    editingUser.value = null;
    userForm.reset();
    userForm.clearErrors();
    userForm.name = '';
    userForm.email = '';
    userForm.role = resolveDefaultNewUserRole();
    userForm.is_active = true;
    userForm.password = '';
    userForm.password_confirmation = '';
    isModalOpen.value = true;
}

function openEditModal(row) {
    editingUser.value = row;
    userForm.clearErrors();
    userForm.name = row.name;
    userForm.email = row.email;
    userForm.role = row.role;
    userForm.is_active = Boolean(row.is_active);
    userForm.password = '';
    userForm.password_confirmation = '';
    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    editingUser.value = null;
}

function submitUserForm() {
    if (userForm.processing) {
        return;
    }

    if (editingUser.value) {
        userForm.put(`/panel/pengaturan/pengguna/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    } else {
        userForm.post('/panel/pengaturan/pengguna', {
            preserveScroll: true,
            onSuccess: () => closeModal(),
        });
    }
}

function isSelfRow(row) {
    return Number(row.id) === currentUserId.value;
}

function isLastActiveAdminRow(row) {
    const hasAdminPrivilege =
        row.has_manage_settings !== undefined
            ? Boolean(row.has_manage_settings)
            : row.role === 'sekdes';

    return (
        hasAdminPrivilege &&
        Boolean(row.is_active) &&
        resolvedActiveAdminCount.value <= 1
    );
}

function isLockoutProtected(row) {
    return isSelfRow(row) || isLastActiveAdminRow(row);
}

async function handleToggleStatus(row) {
    if (isLockoutProtected(row)) {
        return;
    }

    const actionWord = row.is_active ? 'Nonaktifkan' : 'Aktifkan';
    const ok = await confirm.ask({
        title: `${actionWord} Akun Pengguna?`,
        message: row.is_active
            ? `Akun ${row.name} akan langsung dikeluarkan dari sesi aktif dan tidak dapat masuk ke panel internal.`
            : `Akun ${row.name} akan diizinkan kembali masuk ke panel internal desa.`,
        variant: row.is_active ? 'warning' : 'primary',
        confirmText: `${actionWord} Akun`,
    });

    if (!ok) {
        return;
    }

    router.patch(
        `/panel/pengaturan/pengguna/${row.id}/toggle-status`,
        {},
        { preserveScroll: true },
    );
}

async function handleDeleteUser(row) {
    if (isLockoutProtected(row)) {
        return;
    }

    const ok = await confirm.ask({
        title: 'Hapus Akun Pengguna?',
        message: `Akun ${row.name} (${row.email}) akan dihapus permanen apabila belum memiliki riwayat pencatatan dokumen.`,
        variant: 'danger',
        confirmText: 'Hapus Akun',
    });

    if (!ok) {
        return;
    }

    router.delete(`/panel/pengaturan/pengguna/${row.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <AppLayout>
        <Head title="Manajemen Pengguna Internal" />

        <PageHeader
            title="Pengaturan Sistem"
            description="Kelola akun perangkat desa internal, peran akses dinamis, matriks hak akses per modul, serta pemulihan kata sandi."
        >
            <template #actions>
                <BaseButton
                    v-if="currentSubTab === 'pengguna'"
                    variant="primary"
                    data-testid="add-user-btn"
                    @click="openCreateModal"
                >
                    <Plus class="h-4 w-4" :stroke-width="2" />
                    <span>Tambah Pengguna</span>
                </BaseButton>
                <BaseButton
                    v-else
                    variant="primary"
                    data-testid="add-role-btn"
                    @click="openCreateRoleModal"
                >
                    <Plus class="h-4 w-4" :stroke-width="2" />
                    <span>Tambah Peran</span>
                </BaseButton>
            </template>
        </PageHeader>

        <ContextualTabs :tabs="pengaturanTabs" />

        <!-- Sub-tab Pilihan 3B: Daftar Pengguna | Peran & Hak Akses -->
        <div
            class="flex flex-wrap items-center justify-between gap-3"
            role="tablist"
            aria-label="Sub-tab Manajemen Pengguna dan Peran"
        >
            <div
                class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-1"
            >
                <button
                    type="button"
                    role="tab"
                    data-testid="subtab-pengguna"
                    :aria-selected="currentSubTab === 'pengguna'"
                    :class="[
                        'inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors',
                        currentSubTab === 'pengguna'
                            ? 'bg-white text-slate-900 shadow-xs'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                    @click="switchSubTab('pengguna')"
                >
                    <Users class="h-4 w-4" :stroke-width="1.75" />
                    <span>Daftar Pengguna</span>
                </button>

                <button
                    type="button"
                    role="tab"
                    data-testid="subtab-peran"
                    :aria-selected="currentSubTab === 'peran'"
                    :class="[
                        'inline-flex items-center gap-2 rounded-md px-3.5 py-1.5 text-sm font-medium transition-colors',
                        currentSubTab === 'peran'
                            ? 'bg-white text-slate-900 shadow-xs'
                            : 'text-slate-600 hover:text-slate-900',
                    ]"
                    @click="switchSubTab('peran')"
                >
                    <Shield class="h-4 w-4" :stroke-width="1.75" />
                    <span>Peran &amp; Hak Akses</span>
                    <span
                        v-if="roles.length > 0"
                        class="inline-flex min-w-[20px] items-center justify-center rounded-full bg-slate-200/80 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-700"
                    >
                        {{ roles.length }}
                    </span>
                </button>
            </div>
        </div>

        <template v-if="currentSubTab === 'pengguna'">
            <UnifiedFilterBar
                v-model="searchQuery"
                search-placeholder="Cari nama atau email perangkat desa..."
                :filters="filterDefinitions"
                @search="applyFilters"
                @update:filter="handleFilterChange"
                @reset="handleResetFilter"
            />

            <DataTable
                :columns="columns"
                :rows="users"
                :loading="isInPageLoading"
                empty-text="Belum ada akun pengguna yang sesuai kriteria pencarian."
            >
            <template #cell-name="{ row }">
                <div>
                    <span class="font-semibold text-slate-900">
                        {{ row.name }}
                    </span>
                    <p class="text-xs text-slate-500">
                        {{ row.email }}
                    </p>
                </div>
            </template>

            <template #cell-role="{ row }">
                <span class="text-sm font-medium text-slate-700">
                    {{ resolveRoleLabel(row.role, row.role_label) }}
                </span>
            </template>

            <template #cell-is_active="{ row }">
                <StatusBadge :status="row.is_active ? 'aktif' : 'nonaktif'" />
            </template>

            <template #cell-last_login_at="{ row }">
                <span class="text-xs tabular-nums text-slate-600">
                    {{
                        row.last_login_at
                            ? formatDateTime(row.last_login_at)
                            : 'Belum pernah login'
                    }}
                </span>
            </template>

            <template #actions="{ row }">
                <div class="inline-flex items-center justify-end gap-1.5">
                    <button
                        type="button"
                        :data-testid="`edit-user-btn-${row.id}`"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                        @click="openEditModal(row)"
                    >
                        <Pencil class="h-3.5 w-3.5" :stroke-width="1.75" />
                        <span>Edit / Sandi</span>
                    </button>

                    <button
                        type="button"
                        :disabled="isLockoutProtected(row)"
                        :data-testid="`toggle-status-btn-${row.id}`"
                        :title="
                            isSelfRow(row)
                                ? 'Akun yang sedang digunakan tidak dapat dinonaktifkan'
                                : undefined
                        "
                        :class="[
                            'inline-flex h-8 items-center gap-1.5 rounded-md border px-2.5 text-xs font-medium shadow-xs transition-colors',
                            isLockoutProtected(row)
                                ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-400'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 hover:text-slate-900',
                        ]"
                        @click="handleToggleStatus(row)"
                    >
                        <Power class="h-3.5 w-3.5" :stroke-width="1.75" />
                        <span>{{
                            row.is_active ? 'Nonaktifkan' : 'Aktifkan'
                        }}</span>
                    </button>

                    <button
                        type="button"
                        :disabled="isLockoutProtected(row)"
                        :data-testid="`delete-user-btn-${row.id}`"
                        :aria-label="`Hapus akun ${row.name}`"
                        :title="
                            isSelfRow(row)
                                ? 'Akun yang sedang digunakan tidak dapat dihapus'
                                : undefined
                        "
                        :class="[
                            'inline-flex h-8 items-center gap-1.5 rounded-md border px-2.5 text-xs font-medium shadow-xs transition-colors',
                            isLockoutProtected(row)
                                ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300'
                                : 'border-red-200 bg-white text-red-600 hover:bg-red-50 hover:text-red-700',
                        ]"
                        @click="handleDeleteUser(row)"
                    >
                        <Trash2 class="h-3.5 w-3.5" :stroke-width="1.75" />
                        <span>Hapus</span>
                    </button>
                </div>
            </template>
        </DataTable>
        </template>

        <PeranHakAksesTab
            v-else
            ref="peranTabRef"
            :roles="roles"
            :permission-groups="permissionGroups"
            :loading="isInPageLoading"
        />

        <!-- Modal Tambah / Edit Pengguna & Reset Kata Sandi -->
        <BaseModal
            :show="isModalOpen"
            :title="
                editingUser
                    ? `Edit Akun: ${editingUser.name}`
                    : 'Tambah Akun Pengguna Internal'
            "
            subtitle="Tentukan peran akses dan kata sandi bagi perangkat desa"
            max-width="lg"
            @close="closeModal"
        >
            <form
                id="pengguna-modal-form"
                data-testid="pengguna-modal-form"
                class="space-y-4"
                @submit.prevent="submitUserForm"
            >
                <div class="space-y-1.5">
                    <label
                        for="user-name"
                        class="block text-sm font-medium text-slate-700"
                    >
                        <span>Nama Lengkap</span>
                        <span class="ml-0.5 text-red-600">*</span>
                    </label>
                    <input
                        id="user-name"
                        v-model="userForm.name"
                        type="text"
                        required
                        data-testid="modal-user-name"
                        placeholder="Contoh: Siti Aminah, S.Sos"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    />
                    <p
                        v-if="userForm.errors.name"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ userForm.errors.name }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="user-email"
                        class="block text-sm font-medium text-slate-700"
                    >
                        <span>Email Kedinasan</span>
                        <span class="ml-0.5 text-red-600">*</span>
                    </label>
                    <input
                        id="user-email"
                        v-model="userForm.email"
                        type="email"
                        required
                        data-testid="modal-user-email"
                        placeholder="Contoh: sekdes@tamarenja.desa.id"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    />
                    <p
                        v-if="userForm.errors.email"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ userForm.errors.email }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label
                            for="user-role"
                            class="block text-sm font-medium text-slate-700"
                        >
                            <span>Peran Akses</span>
                            <span class="ml-0.5 text-red-600">*</span>
                        </label>
                        <select
                            id="user-role"
                            v-model="userForm.role"
                            data-testid="modal-user-role"
                            :disabled="
                                editingUser && isLockoutProtected(editingUser)
                            "
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 disabled:bg-slate-100"
                        >
                            <option
                                v-for="opt in resolvedRoleOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <p
                            v-if="userForm.errors.role"
                            class="text-xs font-medium text-red-600"
                        >
                            {{ userForm.errors.role }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="user-status"
                            class="block text-sm font-medium text-slate-700"
                        >
                            <span>Status Akun</span>
                        </label>
                        <select
                            id="user-status"
                            v-model="userForm.is_active"
                            data-testid="modal-user-active"
                            :disabled="
                                editingUser && isLockoutProtected(editingUser)
                            "
                            class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20 disabled:bg-slate-100"
                        >
                            <option :value="true">Aktif</option>
                            <option :value="false">Nonaktif</option>
                        </select>
                        <p
                            v-if="userForm.errors.is_active"
                            class="text-xs font-medium text-red-600"
                        >
                            {{ userForm.errors.is_active }}
                        </p>
                    </div>
                </div>

                <div class="border-t border-slate-200 pt-3">
                    <p class="mb-3 text-xs font-medium text-slate-500">
                        {{
                            editingUser
                                ? 'Kosongkan kolom kata sandi di bawah apabila tidak ingin mengubah kata sandi akun ini.'
                                : 'Tetapkan kata sandi awal minimal 8 karakter.'
                        }}
                    </p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="user-password"
                                class="block text-sm font-medium text-slate-700"
                            >
                                <span>{{
                                    editingUser
                                        ? 'Kata Sandi Baru'
                                        : 'Kata Sandi Awal'
                                }}</span>
                                <span
                                    v-if="!editingUser"
                                    class="ml-0.5 text-red-600"
                                    >*</span
                                >
                            </label>
                            <input
                                id="user-password"
                                v-model="userForm.password"
                                type="password"
                                autocomplete="new-password"
                                :required="!editingUser"
                                data-testid="modal-user-password"
                                placeholder="Minimal 8 karakter"
                                class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                            />
                            <p
                                v-if="userForm.errors.password"
                                class="text-xs font-medium text-red-600"
                            >
                                {{ userForm.errors.password }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="user-password-confirm"
                                class="block text-sm font-medium text-slate-700"
                            >
                                <span>Konfirmasi Kata Sandi</span>
                                <span
                                    v-if="!editingUser"
                                    class="ml-0.5 text-red-600"
                                    >*</span
                                >
                            </label>
                            <input
                                id="user-password-confirm"
                                v-model="userForm.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                :required="!editingUser"
                                data-testid="modal-user-password-confirmation"
                                placeholder="Ulangi kata sandi"
                                class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                            />
                        </div>
                    </div>
                </div>
            </form>

            <template #footer>
                <BaseButton variant="secondary" @click="closeModal">
                    Batal
                </BaseButton>
                <BaseButton
                    type="button"
                    variant="primary"
                    data-testid="modal-user-submit"
                    :loading="userForm.processing"
                    @click="submitUserForm"
                >
                    {{ editingUser ? 'Simpan Perubahan' : 'Tambah Akun' }}
                </BaseButton>
            </template>
        </BaseModal>
    </AppLayout>
</template>
