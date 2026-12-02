<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected string $guard_name = PermissionCatalog::GUARD;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
        'is_billing_owner',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_billing_owner' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDesa(Builder $query): Builder
    {
        return $query->where('is_billing_owner', false);
    }

    public function isBillingOwner(): bool
    {
        return (bool) $this->is_billing_owner;
    }

    /**
     * Peran utama pengguna dari tabel `roles` Spatie.
     */
    public function primaryRole(): ?Role
    {
        $role = $this->roles->first();

        return $role instanceof Role ? $role : null;
    }

    /**
     * Slug peran utama pengguna (mis. `sekdes`, `kasi_pemerintahan`).
     */
    public function roleName(): ?string
    {
        if ($this->isBillingOwner()) {
            return 'billing_owner';
        }

        return $this->primaryRole()?->name;
    }

    /**
     * Label tampilan ramah Bahasa Indonesia untuk peran utama pengguna.
     */
    public function roleLabel(): string
    {
        if ($this->isBillingOwner()) {
            return 'Pengelola Layanan (Billing)';
        }

        return $this->primaryRole()?->resolvedDisplayName() ?? 'Perangkat Desa';
    }

    public function isSekdes(): bool
    {
        return $this->hasRole('sekdes', PermissionCatalog::GUARD);
    }

    public function isKaurKeuangan(): bool
    {
        return $this->hasRole('kaur_keuangan', PermissionCatalog::GUARD);
    }

    public function isOperatorPelayanan(): bool
    {
        return $this->hasRole('operator_pelayanan', PermissionCatalog::GUARD);
    }

    public function isKepalaDesa(): bool
    {
        return $this->hasRole('kepala_desa', PermissionCatalog::GUARD);
    }

    public function canManageSettings(): bool
    {
        return $this->hasPermission('manage_settings');
    }

    /**
     * Peta boolean 14 permission resmi dari Spatie (untuk dibagikan ke Inertia `auth.permissions`).
     *
     * @return array<string, bool>
     */
    public function permissionMap(): array
    {
        if (! $this->is_active) {
            return [];
        }

        if ($this->roles->isEmpty() && $this->permissions->isEmpty()) {
            return [];
        }

        $granted = $this->getAllPermissions()
            ->pluck('name')
            ->all();

        return PermissionCatalog::toBooleanMap($granted);
    }

    /**
     * Cek kapabilitas izin pengguna secara dinamis melalui Spatie Permission (ter-cache otomatis).
     */
    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        try {
            return $this->hasPermissionTo($permission, PermissionCatalog::GUARD);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }

    public function proyekPembangunan(): HasMany
    {
        return $this->hasMany(ProyekPembangunan::class, 'created_by');
    }

    public function apbdes(): HasMany
    {
        return $this->hasMany(Apbdes::class, 'created_by');
    }

    public function suratKeluarDiproses(): HasMany
    {
        return $this->hasMany(SuratKeluar::class, 'processed_by');
    }

    public function suratMasuk(): HasMany
    {
        return $this->hasMany(SuratMasuk::class, 'created_by');
    }

    public function penerimaBansos(): HasMany
    {
        return $this->hasMany(PenerimaBansos::class, 'created_by');
    }

    public function kegiatanDesa(): HasMany
    {
        return $this->hasMany(KegiatanDesa::class, 'created_by');
    }

    public function dokumenPpid(): HasMany
    {
        return $this->hasMany(DokumenPpid::class, 'uploaded_by');
    }
}
