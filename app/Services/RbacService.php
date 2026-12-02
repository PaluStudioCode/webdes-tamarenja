<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

class RbacService
{
    /**
     * Sinkronisasi idempoten katalog 14 permission resmi & 4 peran bawaan desa.
     * Perubahan kustomisasi admin pada peran yang sudah ada TIDAK akan ditimpa.
     */
    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('permissions')) {
            return;
        }

        $mutated = false;

        DB::transaction(function () use (&$mutated): void {
            foreach (PermissionCatalog::definitions() as $def) {
                $existing = Permission::query()
                    ->where('name', $def['name'])
                    ->where('guard_name', PermissionCatalog::GUARD)
                    ->first();

                if (! $existing) {
                    Permission::query()->create([
                        'name' => $def['name'],
                        'guard_name' => PermissionCatalog::GUARD,
                        'label' => $def['label'],
                        'group_key' => $def['group_key'],
                        'group_label' => $def['group_label'],
                        'action_type' => $def['action_type'],
                        'depends_on' => $def['depends_on'],
                        'urutan' => $def['urutan'],
                    ]);
                    $mutated = true;
                } else {
                    $needsMetaUpdate = $existing->label !== $def['label']
                        || $existing->group_key !== $def['group_key']
                        || $existing->group_label !== $def['group_label']
                        || $existing->action_type !== $def['action_type']
                        || $existing->depends_on !== $def['depends_on']
                        || (int) $existing->urutan !== $def['urutan'];

                    if ($needsMetaUpdate) {
                        $existing->update([
                            'label' => $def['label'],
                            'group_key' => $def['group_key'],
                            'group_label' => $def['group_label'],
                            'action_type' => $def['action_type'],
                            'depends_on' => $def['depends_on'],
                            'urutan' => $def['urutan'],
                        ]);
                        $mutated = true;
                    }
                }
            }

            foreach (PermissionCatalog::defaultRoles() as $roleDef) {
                $role = Role::query()
                    ->where('name', $roleDef['name'])
                    ->where('guard_name', PermissionCatalog::GUARD)
                    ->first();

                if (! $role) {
                    $role = Role::query()->create([
                        'name' => $roleDef['name'],
                        'guard_name' => PermissionCatalog::GUARD,
                        'display_name' => $roleDef['display_name'],
                        'description' => $roleDef['description'],
                        'is_system' => $roleDef['is_system'],
                        'is_super_admin' => $roleDef['is_super_admin'],
                        'urutan' => $roleDef['urutan'],
                    ]);
                    $role->syncPermissions($roleDef['permissions']);
                    $mutated = true;
                } else {
                    // Pastikan flag sistem & super_admin pada `sekdes` selalu terjaga
                    if ($roleDef['is_super_admin'] && (! $role->is_system || ! $role->is_super_admin)) {
                        $role->update([
                            'is_system' => true,
                            'is_super_admin' => true,
                        ]);
                        $mutated = true;
                    }

                    if ($roleDef['is_super_admin'] && ! $role->hasPermissionTo('manage_settings', PermissionCatalog::GUARD)) {
                        $role->givePermissionTo('manage_settings');
                        $mutated = true;
                    }
                }
            }
        });

        if ($mutated) {
            $this->forgetCache();
        }
    }

    /**
     * Hapus cache Spatie Permission agar perubahan peran/izin langsung aktif real-time.
     */
    public function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Daftar opsi peran untuk dropdown & filter pengguna.
     *
     * @return list<array{
     *     id: int,
     *     value: string,
     *     label: string,
     *     description: string,
     *     is_system: bool,
     *     is_super_admin: bool,
     *     has_manage_settings: bool
     * }>
     */
    public function roleOptions(): array
    {
        $this->ensureSeeded();

        return Role::query()
            ->with('permissions')
            ->where('guard_name', PermissionCatalog::GUARD)
            ->orderBy('urutan')
            ->orderBy('display_name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => (int) $role->id,
                'value' => (string) $role->name,
                'label' => $role->resolvedDisplayName(),
                'description' => (string) ($role->description ?? ''),
                'is_system' => (bool) $role->is_system,
                'is_super_admin' => (bool) $role->is_super_admin,
                'has_manage_settings' => $role->hasManageSettingsPermission(),
            ])
            ->values()
            ->all();
    }

    /**
     * Daftar peran lengkap beserta jumlah pengguna dan daftar izin untuk UI Peran & Hak Akses.
     *
     * @return list<array<string, mixed>>
     */
    public function rolesWithMetadata(): array
    {
        $this->ensureSeeded();

        $userCountsByRoleId = DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where('model_type', User::class)
            ->selectRaw('role_id, COUNT(*) as total')
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        return Role::query()
            ->with('permissions')
            ->where('guard_name', PermissionCatalog::GUARD)
            ->orderBy('urutan')
            ->orderBy('display_name')
            ->orderBy('name')
            ->get()
            ->map(function (Role $role) use ($userCountsByRoleId): array {
                $permNames = $role->permissions->pluck('name')->values()->all();
                $groupLabels = $role->permissions
                    ->sortBy('urutan')
                    ->pluck('group_label')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return [
                    'id' => (int) $role->id,
                    'name' => (string) $role->name,
                    'display_name' => $role->resolvedDisplayName(),
                    'description' => (string) ($role->description ?? ''),
                    'is_system' => (bool) $role->is_system,
                    'is_super_admin' => (bool) $role->is_super_admin,
                    'urutan' => (int) $role->urutan,
                    'users_count' => (int) ($userCountsByRoleId[$role->id] ?? 0),
                    'permissions' => $permNames,
                    'permission_count' => count($permNames),
                    'group_labels' => $groupLabels,
                    'has_manage_settings' => $role->hasManageSettingsPermission(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Daftar grup permission untuk merender matriks centang di UI.
     *
     * @return list<array<string, mixed>>
     */
    public function permissionGroups(): array
    {
        return PermissionCatalog::groups();
    }

    /**
     * Buat peran kustom baru beserta sinkronisasi matriks permission.
     *
     * @param  array{display_name: string, name?: ?string, description?: ?string, permissions?: array<int, string>}  $data
     */
    public function createRole(array $data): Role
    {
        $this->ensureSeeded();

        $displayName = trim((string) $data['display_name']);
        $slug = $this->resolveUniqueSlug($data['name'] ?? null, $displayName);
        $normalizedPermissions = PermissionCatalog::normalizeWithDependencies($data['permissions'] ?? []);

        $nextUrutan = ((int) Role::query()->max('urutan')) + 1;

        $role = DB::transaction(function () use ($slug, $displayName, $data, $normalizedPermissions, $nextUrutan): Role {
            /** @var Role $created */
            $created = Role::query()->create([
                'name' => $slug,
                'guard_name' => PermissionCatalog::GUARD,
                'display_name' => $displayName,
                'description' => isset($data['description']) && trim((string) $data['description']) !== ''
                    ? trim((string) $data['description'])
                    : null,
                'is_system' => false,
                'is_super_admin' => false,
                'urutan' => $nextUrutan,
            ]);

            $created->syncPermissions($normalizedPermissions);

            return $created;
        });

        $this->forgetCache();

        return $role->fresh('permissions');
    }

    /**
     * Perbarui nama/deskripsi/matriks izin suatu peran dengan proteksi anti-lockout.
     *
     * @param  array{display_name: string, description?: ?string, permissions?: array<int, string>}  $data
     */
    public function updateRole(Role $role, array $data, ?User $actor = null): Role
    {
        $this->ensureSeeded();

        $displayName = trim((string) $data['display_name']);
        $normalizedPermissions = PermissionCatalog::normalizeWithDependencies($data['permissions'] ?? []);
        $willHaveManageSettings = in_array('manage_settings', $normalizedPermissions, true);

        // Proteksi 1: Peran super admin bawaan (`sekdes`) wajib selalu memiliki `manage_settings`
        if ($role->is_super_admin && ! $willHaveManageSettings) {
            throw ValidationException::withMessages([
                'permissions' => 'Izin Pengaturan Sistem tidak dapat dicabut dari peran admin utama (Sekretaris Desa).',
            ]);
        }

        // Proteksi 2: Anti self-lockout & jaminan minimal 1 admin aktif pada sistem
        if ($role->hasManageSettingsPermission() && ! $willHaveManageSettings) {
            if ($actor && $actor->hasRole($role->name)) {
                $actorHasOtherAdminRole = $actor->roles()
                    ->where('roles.id', '!=', $role->id)
                    ->whereHas('permissions', fn ($q) => $q->where('name', 'manage_settings'))
                    ->exists();

                if (! $actorHasOtherAdminRole) {
                    throw ValidationException::withMessages([
                        'permissions' => 'Anda tidak dapat mencabut izin Pengaturan Sistem dari peran yang sedang Anda gunakan sendiri.',
                    ]);
                }
            }

            $otherAdminUsersExist = User::query()
                ->desa()
                ->where('is_active', true)
                ->whereHas('roles', function ($q) use ($role): void {
                    $q->where('roles.id', '!=', $role->id)
                        ->whereHas('permissions', fn ($p) => $p->where('name', 'manage_settings'));
                })
                ->exists();

            if (! $otherAdminUsersExist) {
                throw ValidationException::withMessages([
                    'permissions' => 'Sistem wajib menyisakan minimal 1 pengguna aktif yang memiliki izin Pengaturan Sistem.',
                ]);
            }
        }

        DB::transaction(function () use ($role, $displayName, $data, $normalizedPermissions): void {
            $role->display_name = $displayName;
            $role->description = isset($data['description']) && trim((string) $data['description']) !== ''
                ? trim((string) $data['description'])
                : null;
            $role->save();

            $role->syncPermissions($normalizedPermissions);
        });

        $this->forgetCache();

        return $role->fresh('permissions');
    }

    /**
     * Hapus peran kustom (menolak peran sistem atau peran yang masih digunakan oleh pengguna).
     */
    public function deleteRole(Role $role): void
    {
        if ($role->is_system || $role->is_super_admin) {
            throw ValidationException::withMessages([
                'role' => 'Peran sistem bawaan tidak dapat dihapus.',
            ]);
        }

        $usedCount = DB::table(config('permission.table_names.model_has_roles', 'model_has_roles'))
            ->where('role_id', $role->id)
            ->where('model_type', User::class)
            ->count();

        if ($usedCount > 0) {
            throw ValidationException::withMessages([
                'role' => "Peran \"{$role->resolvedDisplayName()}\" masih digunakan oleh {$usedCount} pengguna. Pindahkan pengguna ke peran lain terlebih dahulu sebelum menghapusnya.",
            ]);
        }

        DB::transaction(function () use ($role): void {
            $role->syncPermissions([]);
            $role->delete();
        });

        $this->forgetCache();
    }

    /**
     * Hitung jumlah pengguna aktif yang memiliki izin `manage_settings`.
     */
    public function countActiveAdminUsers(?int $excludeUserId = null): int
    {
        $this->ensureSeeded();

        return User::query()
            ->desa()
            ->where('is_active', true)
            ->when($excludeUserId !== null, fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->whereHas('roles', function ($q): void {
                $q->where('is_super_admin', true)
                    ->orWhereHas('permissions', fn ($p) => $p->where('name', 'manage_settings'));
            })
            ->count();
    }

    /**
     * Periksa apakah nama peran tertentu memiliki izin `manage_settings`.
     */
    public function roleHasManageSettings(string $roleName): bool
    {
        $role = Role::query()
            ->with('permissions')
            ->where('name', $roleName)
            ->where('guard_name', PermissionCatalog::GUARD)
            ->first();

        return $role?->hasManageSettingsPermission() ?? false;
    }

    /**
     * Bentuk slug snake_case unik dari nama peran.
     */
    protected function resolveUniqueSlug(?string $explicitSlug, string $displayName, ?int $ignoreId = null): string
    {
        $raw = trim((string) ($explicitSlug ?? ''));
        $base = Str::slug($raw !== '' ? $raw : $displayName, '_');
        if ($base === '') {
            $base = 'peran_kustom';
        }
        $base = Str::substr($base, 0, 80);

        $candidate = $base;
        $counter = 2;

        while (
            Role::query()
                ->where('name', $candidate)
                ->where('guard_name', PermissionCatalog::GUARD)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $candidate = Str::substr($base, 0, 74).'_'.$counter;
            $counter++;
        }

        return $candidate;
    }
}
