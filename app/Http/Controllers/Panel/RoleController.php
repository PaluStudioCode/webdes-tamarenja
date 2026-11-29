<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\SaveRoleRequest;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function __construct(
        private readonly RbacService $rbacService,
    ) {}

    /**
     * Simpan peran RBAC kustom baru beserta matriks permission-nya.
     */
    public function store(SaveRoleRequest $request): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $role = $this->rbacService->createRole($request->validated());

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Peran \"{$role->resolvedDisplayName()}\" berhasil ditambahkan.",
        ]);
    }

    /**
     * Perbarui nama, deskripsi, dan matriks permission peran yang ada.
     */
    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $updated = $this->rbacService->updateRole($role, $request->validated(), $request->user());

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Hak akses peran \"{$updated->resolvedDisplayName()}\" berhasil diperbarui.",
        ]);
    }

    /**
     * Hapus peran kustom yang tidak sedang digunakan oleh pengguna mana pun.
     */
    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $label = $role->resolvedDisplayName();

        try {
            $this->rbacService->deleteRole($role);

            return back()->with('notification', [
                'type' => 'success',
                'message' => "Peran \"{$label}\" berhasil dihapus.",
            ]);
        } catch (ValidationException $e) {
            $firstMessage = collect($e->errors())->flatten()->first()
                ?: 'Peran tidak dapat dihapus.';

            return back()->with('notification', [
                'type' => 'error',
                'message' => (string) $firstMessage,
            ]);
        }
    }
}
