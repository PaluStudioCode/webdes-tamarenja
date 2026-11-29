<script setup>
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Lock, Pencil, Trash2 } from 'lucide-vue-next';
import DataTable from '@/Components/DataTable.vue';
import { useConfirm } from '@/Composables/useConfirm';
import PeranFormModal from './PeranFormModal.vue';

const props = defineProps({
    roles: {
        type: Array,
        default: () => [],
    },
    permissionGroups: {
        type: Array,
        default: () => [],
    },
    loading: {
        type: Boolean,
        default: false,
    },
});

const confirm = useConfirm();

const columns = [
    { key: 'display_name', label: 'Nama & Deskripsi Peran' },
    { key: 'permissions', label: 'Cakupan Hak Akses' },
    { key: 'users_count', label: 'Pengguna', align: 'right' },
];

const isModalOpen = ref(false);
const editingRole = ref(null);

function openCreateModal() {
    editingRole.value = null;
    isModalOpen.value = true;
}

function openEditModal(role) {
    editingRole.value = role;
    isModalOpen.value = true;
}

function closeModal() {
    isModalOpen.value = false;
    editingRole.value = null;
}

function isDeleteDisabled(role) {
    return Boolean(role.is_system) || Number(role.users_count || 0) > 0;
}

function resolveDeleteTooltip(role) {
    if (role.is_system) {
        return 'Peran sistem bawaan tidak dapat dihapus';
    }
    if (Number(role.users_count || 0) > 0) {
        return `Masih digunakan oleh ${role.users_count} akun pengguna`;
    }
    return undefined;
}

async function handleDeleteRole(role) {
    if (isDeleteDisabled(role)) {
        return;
    }

    const ok = await confirm.ask({
        title: 'Hapus Peran Akses?',
        message: `Peran "${role.display_name}" akan dihapus permanen dari sistem.`,
        variant: 'danger',
        confirmText: 'Ya, Hapus Peran',
    });

    if (!ok) {
        return;
    }

    router.delete(`/panel/pengaturan/peran/${role.id}`, {
        preserveScroll: true,
    });
}

defineExpose({
    openCreateModal,
});
</script>

<template>
    <div data-testid="peran-hak-akses-section">
        <DataTable
            :columns="columns"
            :rows="roles"
            :loading="loading"
            empty-text="Belum ada peran akses terdaftar."
        >
            <template #cell-display_name="{ row }">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-slate-900">
                            {{ row.display_name }}
                        </span>
                        <span
                            v-if="row.is_system"
                            class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600"
                        >
                            <Lock class="h-3 w-3" />
                            <span>Sistem</span>
                        </span>
                    </div>
                    <p
                        v-if="row.description"
                        class="mt-0.5 text-xs text-slate-500"
                    >
                        {{ row.description }}
                    </p>
                </div>
            </template>

            <template #cell-permissions="{ row }">
                <div class="space-y-1">
                    <p class="text-xs font-medium tabular-nums text-slate-700">
                        {{ row.permission_count ?? row.permissions?.length ?? 0 }}
                        hak akses aktif
                    </p>
                    <div
                        v-if="
                            Array.isArray(row.group_labels) &&
                            row.group_labels.length > 0
                        "
                        class="flex flex-wrap gap-1"
                    >
                        <span
                            v-for="label in row.group_labels"
                            :key="label"
                            class="inline-flex rounded border border-slate-200 bg-slate-50 px-1.5 py-0.5 text-[11px] text-slate-600"
                        >
                            {{ label }}
                        </span>
                    </div>
                </div>
            </template>

            <template #cell-users_count="{ row }">
                <span class="text-sm font-medium tabular-nums text-slate-700">
                    {{ row.users_count ?? 0 }} akun
                </span>
            </template>

            <template #actions="{ row }">
                <div class="inline-flex items-center justify-end gap-1.5">
                    <button
                        type="button"
                        :data-testid="`edit-role-btn-${row.id}`"
                        class="inline-flex h-8 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 shadow-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                        @click="openEditModal(row)"
                    >
                        <Pencil class="h-3.5 w-3.5" :stroke-width="1.75" />
                        <span>Atur Izin</span>
                    </button>

                    <button
                        type="button"
                        :disabled="isDeleteDisabled(row)"
                        :data-testid="`delete-role-btn-${row.id}`"
                        :title="resolveDeleteTooltip(row)"
                        :class="[
                            'inline-flex h-8 items-center gap-1.5 rounded-md border px-2.5 text-xs font-medium shadow-xs transition-colors',
                            isDeleteDisabled(row)
                                ? 'cursor-not-allowed border-slate-200 bg-slate-50 text-slate-300'
                                : 'border-red-200 bg-white text-red-600 hover:bg-red-50 hover:text-red-700',
                        ]"
                        @click="handleDeleteRole(row)"
                    >
                        <Trash2 class="h-3.5 w-3.5" :stroke-width="1.75" />
                        <span>Hapus</span>
                    </button>
                </div>
            </template>
        </DataTable>

        <PeranFormModal
            :show="isModalOpen"
            :editing-role="editingRole"
            :permission-groups="permissionGroups"
            @close="closeModal"
        />
    </div>
</template>
