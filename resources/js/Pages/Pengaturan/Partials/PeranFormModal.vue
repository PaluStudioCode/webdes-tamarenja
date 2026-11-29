<script setup>
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Lock, ShieldCheck } from 'lucide-vue-next';
import BaseButton from '@/Components/BaseButton.vue';
import BaseModal from '@/Components/BaseModal.vue';
import { DEFAULT_PERMISSION_GROUPS } from '@/Composables/usePermissions';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    editingRole: {
        type: Object,
        default: null,
    },
    permissionGroups: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close']);

const resolvedGroups = computed(() =>
    Array.isArray(props.permissionGroups) && props.permissionGroups.length > 0
        ? props.permissionGroups
        : DEFAULT_PERMISSION_GROUPS,
);

const allPermissionsFlat = computed(() =>
    resolvedGroups.value.flatMap((group) => group.permissions || []),
);

const isSuperAdminRole = computed(() => Boolean(props.editingRole?.is_super_admin));

const roleForm = useForm({
    display_name: '',
    description: '',
    permissions: [],
});

watch(
    () => [props.show, props.editingRole],
    ([isOpen]) => {
        if (!isOpen) {
            return;
        }
        roleForm.clearErrors();
        if (props.editingRole) {
            roleForm.display_name = props.editingRole.display_name || '';
            roleForm.description = props.editingRole.description || '';
            roleForm.permissions = Array.isArray(props.editingRole.permissions)
                ? [...props.editingRole.permissions]
                : [];
        } else {
            roleForm.display_name = '';
            roleForm.description = '';
            roleForm.permissions = ['print_reports'];
        }
    },
    { immediate: true },
);

function hasPerm(name) {
    return roleForm.permissions.includes(name);
}

function isLockedPermission(name) {
    return isSuperAdminRole.value && name === 'manage_settings';
}

function togglePermission(perm) {
    if (!perm?.name || isLockedPermission(perm.name)) {
        return;
    }

    const next = new Set(roleForm.permissions);

    if (next.has(perm.name)) {
        next.delete(perm.name);
        // Auto-uncheck izin lain yang bergantung pada izin ini (mis. lepas view_* -> lepas manage_*)
        allPermissionsFlat.value.forEach((other) => {
            if (other.depends_on === perm.name && !isLockedPermission(other.name)) {
                next.delete(other.name);
            }
        });
    } else {
        next.add(perm.name);
        // Auto-check izin prasyarat (mis. centang manage_* -> otomatis centang view_*)
        if (perm.depends_on) {
            next.add(perm.depends_on);
        }
    }

    if (isSuperAdminRole.value) {
        next.add('manage_settings');
    }

    roleForm.permissions = Array.from(next);
}

function selectAllPermissions() {
    roleForm.permissions = allPermissionsFlat.value.map((p) => p.name);
}

function selectReadOnlyPreset() {
    const next = allPermissionsFlat.value
        .filter((p) => p.action_type === 'view' || p.action_type === 'print')
        .map((p) => p.name);

    if (isSuperAdminRole.value && !next.includes('manage_settings')) {
        next.push('manage_settings');
    }

    roleForm.permissions = next;
}

function clearPermissions() {
    roleForm.permissions = isSuperAdminRole.value ? ['manage_settings'] : [];
}

function submitRoleForm() {
    if (roleForm.processing) {
        return;
    }

    if (props.editingRole) {
        roleForm.put(`/panel/pengaturan/peran/${props.editingRole.id}`, {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    } else {
        roleForm.post('/panel/pengaturan/peran', {
            preserveScroll: true,
            onSuccess: () => emit('close'),
        });
    }
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="
            editingRole
                ? `Atur Hak Akses Peran: ${editingRole.display_name}`
                : 'Tambah Peran & Hak Akses Baru'
        "
        subtitle="Tentukan nama peran perangkat desa dan centang modul yang boleh diakses"
        max-width="2xl"
        @close="emit('close')"
    >
        <form
            id="peran-modal-form"
            data-testid="peran-modal-form"
            class="space-y-5"
            @submit.prevent="submitRoleForm"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label
                        for="role-display-name"
                        class="block text-sm font-medium text-slate-700"
                    >
                        <span>Nama Peran</span>
                        <span class="ml-0.5 text-red-600">*</span>
                    </label>
                    <input
                        id="role-display-name"
                        v-model="roleForm.display_name"
                        type="text"
                        required
                        data-testid="modal-role-name"
                        placeholder="Contoh: Kasi Pemerintahan"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    />
                    <p
                        v-if="roleForm.errors.display_name"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ roleForm.errors.display_name }}
                    </p>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="role-description"
                        class="block text-sm font-medium text-slate-700"
                    >
                        <span>Deskripsi Singkat</span>
                    </label>
                    <input
                        id="role-description"
                        v-model="roleForm.description"
                        type="text"
                        data-testid="modal-role-description"
                        placeholder="Ringkasan tugas atau batasan peran"
                        class="h-10 w-full rounded-md border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-700/20"
                    />
                    <p
                        v-if="roleForm.errors.description"
                        class="text-xs font-medium text-red-600"
                    >
                        {{ roleForm.errors.description }}
                    </p>
                </div>
            </div>

            <!-- Matriks Centang 14 Permission per Modul -->
            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5">
                        <ShieldCheck class="h-4 w-4 text-blue-700" />
                        <span class="text-sm font-semibold text-slate-900">
                            Matriks Hak Akses Modul
                        </span>
                        <span class="text-xs tabular-nums text-slate-500">
                            ({{ roleForm.permissions.length }} /
                            {{ allPermissionsFlat.length }} dipilih)
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            type="button"
                            data-testid="preset-role-all"
                            class="rounded border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            @click="selectAllPermissions"
                        >
                            Pilih Semua
                        </button>
                        <button
                            type="button"
                            data-testid="preset-role-readonly"
                            class="rounded border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            @click="selectReadOnlyPreset"
                        >
                            Mode Baca Saja
                        </button>
                        <button
                            type="button"
                            data-testid="preset-role-clear"
                            class="rounded border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-slate-50"
                            @click="clearPermissions"
                        >
                            Kosongkan
                        </button>
                    </div>
                </div>

                <div
                    class="overflow-hidden rounded-lg border border-slate-200 bg-white"
                >
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th
                                    class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600"
                                >
                                    Modul / Fitur
                                </th>
                                <th
                                    class="w-36 px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-wide text-slate-600"
                                >
                                    Lihat (Baca)
                                </th>
                                <th
                                    class="w-44 px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-wide text-slate-600"
                                >
                                    Kelola / Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="group in resolvedGroups"
                                :key="group.group_key"
                                class="hover:bg-slate-50/70"
                            >
                                <td class="px-4 py-2.5">
                                    <p class="font-medium text-slate-800">
                                        {{ group.group_label }}
                                    </p>
                                </td>

                                <td class="px-3 py-2.5 text-center">
                                    <label
                                        v-if="group.view_permission"
                                        class="inline-flex cursor-pointer items-center justify-center gap-1.5"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                hasPerm(
                                                    group.view_permission.name,
                                                )
                                            "
                                            :data-testid="`perm-checkbox-${group.view_permission.name}`"
                                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700"
                                            @change="
                                                togglePermission(
                                                    group.view_permission,
                                                )
                                            "
                                        />
                                        <span class="sr-only">
                                            {{ group.view_permission.label }}
                                        </span>
                                    </label>
                                    <span
                                        v-else
                                        class="text-xs text-slate-300"
                                    >
                                        &mdash;
                                    </span>
                                </td>

                                <td class="px-3 py-2.5 text-center">
                                    <label
                                        v-if="group.manage_permission"
                                        :class="[
                                            'inline-flex items-center justify-center gap-1.5',
                                            isLockedPermission(
                                                group.manage_permission.name,
                                            )
                                                ? 'cursor-not-allowed opacity-75'
                                                : 'cursor-pointer',
                                        ]"
                                        :title="
                                            isLockedPermission(
                                                group.manage_permission.name,
                                            )
                                                ? 'Terkunci aktif pada peran Admin Utama untuk mencegah terkunci keluar sistem'
                                                : group.manage_permission.label
                                        "
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="
                                                hasPerm(
                                                    group.manage_permission
                                                        .name,
                                                )
                                            "
                                            :disabled="
                                                isLockedPermission(
                                                    group.manage_permission
                                                        .name,
                                                )
                                            "
                                            :data-testid="`perm-checkbox-${group.manage_permission.name}`"
                                            class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-700 disabled:cursor-not-allowed"
                                            @change="
                                                togglePermission(
                                                    group.manage_permission,
                                                )
                                            "
                                        />
                                        <Lock
                                            v-if="
                                                isLockedPermission(
                                                    group.manage_permission
                                                        .name,
                                                )
                                            "
                                            class="h-3.5 w-3.5 text-slate-400"
                                        />
                                        <span
                                            v-else-if="
                                                group.manage_permission
                                                    .action_type === 'print'
                                            "
                                            class="text-xs text-slate-600"
                                        >
                                            Cetak PDF
                                        </span>
                                        <span
                                            v-else-if="
                                                group.manage_permission
                                                    .action_type === 'system'
                                            "
                                            class="text-xs text-slate-600"
                                        >
                                            Admin Sistem
                                        </span>
                                    </label>
                                    <span
                                        v-else
                                        class="text-xs text-slate-300"
                                    >
                                        &mdash;
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="text-[11px] text-slate-500">
                    Mencentang <strong>Kelola</strong> otomatis mengaktifkan
                    izin <strong>Lihat (Baca)</strong> pada modul yang sama.
                    Perubahan hak akses langsung berlaku tanpa perlu pengguna
                    login ulang.
                </p>

                <p
                    v-if="roleForm.errors.permissions"
                    data-testid="modal-role-permissions-error"
                    class="text-xs font-medium text-red-600"
                >
                    {{ roleForm.errors.permissions }}
                </p>
            </div>
        </form>

        <template #footer>
            <BaseButton variant="secondary" @click="emit('close')">
                Batal
            </BaseButton>
            <BaseButton
                type="button"
                variant="primary"
                data-testid="modal-role-submit"
                :loading="roleForm.processing"
                @click="submitRoleForm"
            >
                {{ editingRole ? 'Simpan Hak Akses' : 'Tambah Peran' }}
            </BaseButton>
        </template>
    </BaseModal>
</template>
