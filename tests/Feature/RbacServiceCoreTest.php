<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RbacService;
use App\Support\PermissionCatalog;
use Database\Seeders\MasterDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RbacServiceCoreTest extends TestCase
{
    use RefreshDatabase;

    private RbacService $rbac;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rbac = app(RbacService::class);
    }

    public function test_permission_catalog_normalizes_manage_dependencies_and_filters_unknown_keys(): void
    {
        $normalized = PermissionCatalog::normalizeWithDependencies([
            'manage_apbdes',
            'manage_persuratan',
            'izin_tidak_valid',
            'print_reports',
        ]);

        $this->assertSame([
            'view_apbdes',
            'manage_apbdes',
            'view_persuratan',
            'manage_persuratan',
            'print_reports',
        ], $normalized);
    }

    public function test_ensure_seeded_creates_14_permissions_and_4_default_roles_without_overwriting_admin_customizations(): void
    {
        $this->rbac->ensureSeeded();

        $this->assertSame(14, Permission::count());
        $this->assertSame(4, Role::count());

        // Ubah izin peran kaur_keuangan secara dinamis
        $kaur = Role::query()->where('name', 'kaur_keuangan')->firstOrFail();
        $this->rbac->updateRole($kaur, [
            'display_name' => 'Kaur Keuangan Khusus',
            'description' => 'Diubah oleh admin',
            'permissions' => ['view_apbdes', 'manage_apbdes'],
        ]);

        // Re-seed ulang harus tetap mempertahankan kustomisasi admin
        $this->rbac->ensureSeeded();
        $kaur->refresh();

        $this->assertSame('Kaur Keuangan Khusus', $kaur->display_name);
        $this->assertSame(['view_apbdes', 'manage_apbdes'], $kaur->permissions()->orderBy('urutan')->pluck('name')->all());
    }

    public function test_custom_role_crud_updates_user_permissions_dynamically_via_spatie(): void
    {
        $this->seed(MasterDesaSeeder::class);

        $customRole = $this->rbac->createRole([
            'display_name' => 'Kasi Pemerintahan',
            'description' => 'Kelola kependudukan dan layanan surat',
            'permissions' => ['manage_kependudukan', 'manage_persuratan'],
        ]);

        $this->assertSame('kasi_pemerintahan', $customRole->name);
        // Auto-dependensi: view_kependudukan & view_persuratan otomatis ikut dicentang
        $this->assertSame(
            ['view_kependudukan', 'manage_kependudukan', 'view_persuratan', 'manage_persuratan'],
            $customRole->permissions()->orderBy('urutan')->pluck('name')->all()
        );

        $user = User::factory()->withRole('kasi_pemerintahan')->create([
            'email' => 'kasipem@desa.id',
        ]);

        $this->assertTrue($user->hasPermission('view_kependudukan'));
        $this->assertTrue($user->hasPermission('manage_kependudukan'));
        $this->assertTrue($user->hasPermission('view_persuratan'));
        $this->assertFalse($user->hasPermission('view_apbdes'));
        $this->assertFalse($user->hasPermission('manage_settings'));
        $this->assertSame('Kasi Pemerintahan', $user->roleLabel());

        // Tambahkan izin view_bansos secara real-time -> cache Spatie langsung ter-flush
        $this->rbac->updateRole($customRole, [
            'display_name' => 'Kasi Pemerintahan & Sosial',
            'description' => 'Diperbarui',
            'permissions' => ['manage_kependudukan', 'view_bansos'],
        ]);

        $freshUser = $user->fresh();
        $this->assertTrue($freshUser->hasPermission('view_bansos'));
        $this->assertFalse($freshUser->hasPermission('view_persuratan'));
        $this->assertSame('Kasi Pemerintahan & Sosial', $freshUser->roleLabel());

        // Peran yang masih dipakai user tidak boleh dihapus
        try {
            $this->rbac->deleteRole($customRole);
            $this->fail('Seharusnya gagal menghapus peran yang masih dipakai pengguna.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role', $e->errors());
        }

        // Pindahkan user ke kepala_desa -> peran kustom kini boleh dihapus
        $freshUser->syncRoles(['kepala_desa']);
        $this->rbac->deleteRole($customRole);
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_protects_sekdes_system_role_from_deletion_and_settings_revocation(): void
    {
        $this->seed(MasterDesaSeeder::class);

        $sekdesRole = Role::query()->where('name', 'sekdes')->firstOrFail();
        $sekdesUser = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        // Tidak boleh menghapus peran sistem sekdes
        try {
            $this->rbac->deleteRole($sekdesRole);
            $this->fail('Peran sekdes tidak boleh bisa dihapus.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role', $e->errors());
        }

        // Tidak boleh mencabut izin manage_settings dari peran sekdes
        try {
            $this->rbac->updateRole($sekdesRole, [
                'display_name' => 'Sekretaris Desa (Admin)',
                'permissions' => ['view_kependudukan'],
            ], $sekdesUser);
            $this->fail('Izin manage_settings tidak boleh dicabut dari sekdes.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('permissions', $e->errors());
        }
    }
}
