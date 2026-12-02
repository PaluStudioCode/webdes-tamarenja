<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RbacService;
use App\Support\PermissionCatalog;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PenggunaController extends Controller
{
    public function __construct(
        private readonly RbacService $rbacService,
    ) {}

    /**
     * Tampilkan halaman Pengaturan Pengguna (Sub-tab: Daftar Pengguna & Peran & Hak Akses).
     */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-village-settings');

        $this->rbacService->ensureSeeded();

        $activeTab = in_array($request->query('tab'), ['pengguna', 'peran'], true)
            ? (string) $request->query('tab')
            : 'pengguna';

        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $roleOptions = $this->rbacService->roleOptions();
        $validRoleNames = array_column($roleOptions, 'value');

        $users = User::query()
            ->desa()
            ->with('roles.permissions')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, $validRoleNames, true), function ($query) use ($roleFilter) {
                $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'role' => $u->roleName(),
                'role_label' => $u->roleLabel(),
                'has_manage_settings' => $u->canManageSettings(),
                'is_active' => (bool) $u->is_active,
                'last_login_at' => $u->last_login_at?->toIso8601String(),
                'created_at' => $u->created_at?->toIso8601String(),
            ]);

        $activeAdminCount = $this->rbacService->countActiveAdminUsers();

        return Inertia::render('Pengaturan/Pengguna', [
            'activeTab' => $activeTab,
            'users' => $users,
            'filters' => [
                'search' => $search,
                'role' => $roleFilter,
            ],
            'roleOptions' => $roleOptions,
            'roles' => $this->rbacService->rolesWithMetadata(),
            'permissionGroups' => $this->rbacService->permissionGroups(),
            'activeAdminCount' => $activeAdminCount,
            'activeOperatorCount' => $activeAdminCount,
        ]);
    }

    /**
     * Tambah akun pengguna internal baru.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $this->rbacService->ensureSeeded();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')->where('guard_name', PermissionCatalog::GUARD),
            ],
            'password' => ['required', Password::min(8), 'confirmed'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Nama lengkap perangkat desa wajib diisi.',
            'email.required' => 'Alamat email kedinasan wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah terdaftar.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.exists' => 'Peran pengguna yang dipilih tidak ditemukan.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ]);

        $user->syncRoles([$validated['role']]);

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Akun pengguna {$validated['name']} berhasil ditambahkan.",
        ]);
    }

    /**
     * Perbarui data akun internal, peran, status aktif, atau setel ulang kata sandi.
     */
    public function update(Request $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('manage-village-settings');
        abort_if($pengguna->isBillingOwner(), 404);

        $this->rbacService->ensureSeeded();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique(User::class, 'email')->ignore($pengguna->id),
            ],
            'role' => [
                'required',
                'string',
                Rule::exists('roles', 'name')->where('guard_name', PermissionCatalog::GUARD),
            ],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', Password::min(8), 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap perangkat desa wajib diisi.',
            'email.required' => 'Alamat email kedinasan wajib diisi.',
            'email.unique' => 'Alamat email ini sudah digunakan oleh akun lain.',
            'role.required' => 'Peran pengguna wajib dipilih.',
            'role.exists' => 'Peran pengguna yang dipilih tidak ditemukan.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $authUser = $request->user();
        $nextRoleName = (string) $validated['role'];
        $nextActive = (bool) $validated['is_active'];
        $nextRoleIsAdmin = $this->rbacService->roleHasManageSettings($nextRoleName);
        $wasActiveAdmin = $pengguna->is_active && $pengguna->canManageSettings();

        // Proteksi anti self-lockout: dilarang menonaktifkan atau mencabut akses admin akun sendiri
        if ((int) $authUser->id === (int) $pengguna->id) {
            if (! $nextActive) {
                throw ValidationException::withMessages([
                    'is_active' => 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan sendiri.',
                ]);
            }

            if ($pengguna->canManageSettings() && ! $nextRoleIsAdmin) {
                throw ValidationException::withMessages([
                    'role' => 'Anda tidak dapat menurunkan peran akun Anda sendiri hingga kehilangan akses Pengaturan Sistem.',
                ]);
            }
        }

        // Pastikan selalu tersisa minimal 1 akun aktif dengan izin Pengaturan Sistem
        $willRemainActiveAdmin = $nextRoleIsAdmin && $nextActive;
        if ($wasActiveAdmin && ! $willRemainActiveAdmin) {
            $this->ensureAnotherActiveAdminExists($pengguna);
        }

        $pengguna->name = $validated['name'];
        $pengguna->email = $validated['email'];
        $pengguna->is_active = $nextActive;

        if (! empty($validated['password'])) {
            $pengguna->password = Hash::make($validated['password']);
        }

        $pengguna->save();
        $pengguna->syncRoles([$nextRoleName]);

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Data akun {$pengguna->name} berhasil diperbarui.",
        ]);
    }

    /**
     * Aktifkan atau nonaktifkan status akun pengguna internal.
     */
    public function toggleStatus(Request $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('manage-village-settings');
        abort_if($pengguna->isBillingOwner(), 404);

        $authUser = $request->user();
        $nextActive = ! $pengguna->is_active;

        if ((int) $authUser->id === (int) $pengguna->id && ! $nextActive) {
            return back()->with('notification', [
                'type' => 'error',
                'message' => 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan sendiri.',
            ]);
        }

        if ($pengguna->canManageSettings() && $pengguna->is_active && ! $nextActive) {
            if (! $this->hasOtherActiveAdmin($pengguna)) {
                return back()->with('notification', [
                    'type' => 'error',
                    'message' => 'Sistem wajib menyisakan minimal 1 akun aktif yang memiliki izin Pengaturan Sistem.',
                ]);
            }
        }

        $pengguna->update(['is_active' => $nextActive]);

        $statusText = $nextActive ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Akun {$pengguna->name} berhasil {$statusText}.",
        ]);
    }

    /**
     * Hapus akun pengguna internal dengan proteksi anti self-lockout & minimal 1 admin aktif.
     */
    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        Gate::authorize('manage-village-settings');
        abort_if($pengguna->isBillingOwner(), 404);

        $authUser = $request->user();

        if ((int) $authUser->id === (int) $pengguna->id) {
            return back()->with('notification', [
                'type' => 'error',
                'message' => 'Anda tidak dapat menghapus akun yang sedang Anda gunakan sendiri.',
            ]);
        }

        if ($pengguna->canManageSettings() && $pengguna->is_active && ! $this->hasOtherActiveAdmin($pengguna)) {
            return back()->with('notification', [
                'type' => 'error',
                'message' => 'Tidak dapat menghapus satu-satunya akun aktif yang memiliki izin Pengaturan Sistem.',
            ]);
        }

        try {
            $nama = $pengguna->name;
            $pengguna->syncRoles([]);
            $pengguna->delete();

            return back()->with('notification', [
                'type' => 'success',
                'message' => "Akun {$nama} berhasil dihapus.",
            ]);
        } catch (QueryException) {
            return back()->with('notification', [
                'type' => 'error',
                'message' => 'Akun ini sudah memiliki riwayat data operasional desa. Silakan nonaktifkan status akun tanpa menghapusnya.',
            ]);
        }
    }

    private function hasOtherActiveAdmin(User $target): bool
    {
        return $this->rbacService->countActiveAdminUsers($target->id) > 0;
    }

    private function ensureAnotherActiveAdminExists(User $target): void
    {
        if (! $this->hasOtherActiveAdmin($target)) {
            throw ValidationException::withMessages([
                'role' => 'Sistem wajib menyisakan minimal 1 akun aktif yang memiliki izin Pengaturan Sistem.',
            ]);
        }
    }
}
