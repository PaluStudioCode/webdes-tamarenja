<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'display_name',
        'description',
        'is_system',
        'is_super_admin',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_super_admin' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function resolvedDisplayName(): string
    {
        $display = trim((string) ($this->display_name ?? ''));

        return $display !== '' ? $display : (string) $this->name;
    }

    public function hasManageSettingsPermission(): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        if ($this->relationLoaded('permissions')) {
            return $this->permissions->contains('name', 'manage_settings');
        }

        try {
            return $this->hasPermissionTo('manage_settings', $this->guard_name ?: PermissionCatalog::GUARD);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    /**
     * @return array<string, bool>
     */
    public function permissionBooleanMap(): array
    {
        $granted = $this->relationLoaded('permissions')
            ? $this->permissions->pluck('name')->all()
            : $this->permissions()->pluck('name')->all();

        return PermissionCatalog::toBooleanMap($granted);
    }
}
