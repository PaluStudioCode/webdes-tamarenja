<?php

namespace Tests\Feature\Panel;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleAndPermissionDynamicTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekdes_can_open_peran_subtab_and_create_custom_role_with_auto_dependencies(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        // 1. Buka sub-tab Peran & Hak Akses
        $this->actingAs($sekdes)
            ->get('/panel/pengaturan/pengguna?tab=peran')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengaturan/Pengguna')
                ->where('activeTab', 'peran')
                ->has('roles', 4)
                ->has('roleOptions', 4)
                ->has('permissionGroups', 8)
            );

        // 2. Buat peran kustom "Kasi Pemerintahan" hanya dengan key manage_* + print_reports
        //    untuk memverifikasi auto-dependensi (view_* otomatis ikut aktif)
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->post('/panel/pengaturan/peran', [
                'display_name' => 'Kasi Pemerintahan',
                'description' => 'Fokus pelayanan kependudukan dan persuratan desa',
                'permissions' => [
                    'manage_kependudukan',
                    'manage_persuratan',
                    'print_reports',
                ],
            ])
            ->assertRedirect('/panel/pengaturan/pengguna?tab=peran')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('notification.type', 'success');

        $role = Role::query()->where('name', 'kasi_pemerintahan')->firstOrFail();
        $this->assertSame('Kasi Pemerintahan', $role->display_name);
        $this->assertFalse((bool) $role->is_system);
        $this->assertFalse((bool) $role->is_super_admin);
        $this->assertSame(
            [
                'view_kependudukan',
                'manage_kependudukan',
                'view_persuratan',
                'manage_persuratan',
                'print_reports',
            ],
            $role->permissions()->orderBy('urutan')->pluck('name')->all()
        );

        // 3. Halaman pengguna kini memunculkan 5 peran di sub-tab & dropdown
        $this->actingAs($sekdes)
            ->get('/panel/pengaturan/pengguna?tab=peran')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengaturan/Pengguna')
                ->has('roles', 5)
                ->has('roleOptions', 5)
            );
    }

    public function test_custom_role_user_can_login_access_permitted_modules_and_gets_403_on_forbidden_modules(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        // 1. Sekdes membuat peran kustom "Kasi Pemerintahan"
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->post('/panel/pengaturan/peran', [
                'display_name' => 'Kasi Pemerintahan',
                'description' => 'Kelola kependudukan dan persuratan',
                'permissions' => [
                    'manage_kependudukan',
                    'manage_persuratan',
                    'print_reports',
                ],
            ])
            ->assertSessionHasNoErrors();

        // 2. Sekdes membuat user baru dengan peran kustom tersebut
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna')
            ->post('/panel/pengaturan/pengguna', [
                'name' => 'Budi Santoso',
                'email' => 'kasipem@tamarenja.desa.id',
                'role' => 'kasi_pemerintahan',
                'password' => 'kasipem12345',
                'password_confirmation' => 'kasipem12345',
            ])
            ->assertSessionHasNoErrors();

        // 3. Logout sekdes, lalu login sebagai user peran kustom melalui alur /login nyata
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'kasipem@tamarenja.desa.id',
            'password' => 'kasipem12345',
        ])->assertRedirect('/panel/dashboard');

        // 4. Verifikasi Inertia props auth.user & auth.permissions dinamis
        $this->get('/panel/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Dashboard')
                ->where('auth.user.role', 'kasi_pemerintahan')
                ->where('auth.user.role_label', 'Kasi Pemerintahan')
                ->where('auth.permissions.view_kependudukan', true)
                ->where('auth.permissions.manage_kependudukan', true)
                ->where('auth.permissions.view_persuratan', true)
                ->where('auth.permissions.manage_persuratan', true)
                ->where('auth.permissions.print_reports', true)
                ->where('auth.permissions.view_apbdes', false)
                ->where('auth.permissions.view_pembangunan', false)
                ->where('auth.permissions.view_bansos', false)
                ->where('auth.permissions.view_kegiatan', false)
                ->where('auth.permissions.manage_settings', false)
            );

        // 5. Modul yang diizinkan mengembalikan 200 OK (termasuk cetak PDF F4)
        $this->get('/panel/kependudukan')->assertOk();
        $this->get('/panel/persuratan/surat-keluar')->assertOk();
        $this->get('/panel/persuratan/surat-masuk')->assertOk();
        $this->get('/panel/persuratan/surat-keluar/cetak-agenda')->assertOk();

        // 6. Modul di luar hak akses mengembalikan 403 Forbidden
        $this->get('/panel/apbdes')->assertStatus(403);
        $this->get('/panel/pembangunan')->assertStatus(403);
        $this->get('/panel/sosial/bansos')->assertStatus(403);
        $this->get('/panel/sosial/kegiatan')->assertStatus(403);
        $this->get('/panel/pengaturan/pengguna')->assertStatus(403);
        $this->get('/panel/pengaturan/profil-desa')->assertStatus(403);
        $this->post('/panel/pengaturan/peran', [
            'display_name' => 'Peran Ilegal',
            'permissions' => ['view_apbdes'],
        ])->assertStatus(403);
    }

    public function test_updating_role_permissions_takes_effect_immediately_and_blocks_pdf_when_print_reports_revoked(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        // Buat peran awal dengan view_persuratan, view_apbdes, print_reports
        $this->actingAs($sekdes)
            ->post('/panel/pengaturan/peran', [
                'display_name' => 'Staf Monitoring',
                'permissions' => ['view_persuratan', 'view_apbdes', 'print_reports'],
            ])
            ->assertSessionHasNoErrors();

        $role = Role::query()->where('name', 'staf_monitoring')->firstOrFail();
        $staf = User::factory()->withRole('staf_monitoring')->create([
            'email' => 'monitoring@tamarenja.desa.id',
            'is_active' => true,
        ]);

        // Sebelum diubah: boleh baca APBDes, baca Persuratan, cetak Agenda PDF; dilarang baca Bansos
        $this->actingAs($staf)->get('/panel/apbdes')->assertOk();
        $this->actingAs($staf)->get('/panel/persuratan/surat-keluar')->assertOk();
        $this->actingAs($staf)->get('/panel/persuratan/surat-keluar/cetak-agenda')->assertOk();
        $this->actingAs($staf)->get('/panel/sosial/bansos')->assertStatus(403);

        // Sekdes memperbarui izin peran secara real-time: cabut view_apbdes & print_reports, tambah view_bansos
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->put("/panel/pengaturan/peran/{$role->id}", [
                'display_name' => 'Staf Monitoring Sosial',
                'description' => 'Tanpa izin cetak PDF F4',
                'permissions' => ['view_persuratan', 'view_bansos'],
            ])
            ->assertRedirect('/panel/pengaturan/pengguna?tab=peran')
            ->assertSessionHasNoErrors();

        // Tanpa login ulang, perubahan izin langsung aktif pada user terkait
        $freshStaf = $staf->fresh();
        $this->actingAs($freshStaf)->get('/panel/sosial/bansos')->assertOk();
        $this->actingAs($freshStaf)->get('/panel/apbdes')->assertStatus(403);
        $this->actingAs($freshStaf)->get('/panel/persuratan/surat-keluar')->assertOk();

        // Enforcement print_reports: rute cetak PDF F4 langsung mengembalikan 403
        $this->actingAs($freshStaf)->get('/panel/persuratan/surat-keluar/cetak-agenda')->assertStatus(403);
        $this->actingAs($freshStaf)->get('/panel/sosial/bansos/cetak-pdf')->assertStatus(403);
    }

    public function test_role_protections_enforce_system_guard_used_role_guard_and_custom_admin_lockout(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $kaur = User::query()->where('email', 'keuangan@desa.id')->firstOrFail();
        $sekdesRole = Role::query()->where('name', 'sekdes')->firstOrFail();

        // 1. Non-admin (kaur_keuangan) mendapat 403 pada seluruh endpoint CRUD peran
        $this->actingAs($kaur)->post('/panel/pengaturan/peran', [
            'display_name' => 'Peran Baru',
            'permissions' => ['view_apbdes'],
        ])->assertStatus(403);
        $this->actingAs($kaur)->put("/panel/pengaturan/peran/{$sekdesRole->id}", [
            'display_name' => 'Ubah Sekdes',
            'permissions' => ['manage_settings'],
        ])->assertStatus(403);
        $this->actingAs($kaur)->delete("/panel/pengaturan/peran/{$sekdesRole->id}")->assertStatus(403);

        // 2. Peran sistem sekdes tidak boleh dihapus
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->delete("/panel/pengaturan/peran/{$sekdesRole->id}")
            ->assertRedirect('/panel/pengaturan/pengguna?tab=peran')
            ->assertSessionHas('notification.type', 'error');
        $this->assertDatabaseHas('roles', ['id' => $sekdesRole->id]);

        // 3. Izin manage_settings tidak boleh dicabut dari peran super admin sekdes
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->put("/panel/pengaturan/peran/{$sekdesRole->id}", [
                'display_name' => 'Sekretaris Desa (Admin)',
                'permissions' => ['view_kependudukan', 'print_reports'],
            ])
            ->assertSessionHasErrors('permissions');
        $this->assertTrue($sekdesRole->fresh()->hasManageSettingsPermission());

        // 4. Validasi minimal 1 permission wajib dipilih
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->post('/panel/pengaturan/peran', [
                'display_name' => 'Peran Kosong',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('permissions');

        // 5. Peran kustom yang masih dipakai pengguna tidak boleh dihapus
        $this->actingAs($sekdes)
            ->post('/panel/pengaturan/peran', [
                'display_name' => 'Admin Cadangan',
                'permissions' => ['manage_settings', 'view_kependudukan'],
            ])
            ->assertSessionHasNoErrors();

        $adminCadanganRole = Role::query()->where('name', 'admin_cadangan')->firstOrFail();
        $userCadangan = User::factory()->withRole('admin_cadangan')->create([
            'name' => 'Operator Admin Cadangan',
            'email' => 'cadangan@tamarenja.desa.id',
            'is_active' => true,
        ]);

        // Cek proteksi anti-self-lockout bagi peran admin kustom: userCadangan tidak boleh mencabut manage_settings dari perannya sendiri
        $this->actingAs($userCadangan)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->put("/panel/pengaturan/peran/{$adminCadanganRole->id}", [
                'display_name' => 'Admin Cadangan',
                'permissions' => ['view_kependudukan'],
            ])
            ->assertSessionHasErrors('permissions');

        // Sekdes mencoba menghapus peran admin_cadangan yang masih dipakai -> ditolak
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->delete("/panel/pengaturan/peran/{$adminCadanganRole->id}")
            ->assertSessionHas('notification.type', 'error');
        $this->assertDatabaseHas('roles', ['id' => $adminCadanganRole->id]);

        // Setelah userCadangan dipindah ke kepala_desa, peran admin_cadangan berhasil dihapus
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna')
            ->put("/panel/pengaturan/pengguna/{$userCadangan->id}", [
                'name' => 'Operator Admin Cadangan',
                'email' => 'cadangan@tamarenja.desa.id',
                'role' => 'kepala_desa',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna?tab=peran')
            ->delete("/panel/pengaturan/peran/{$adminCadanganRole->id}")
            ->assertRedirect('/panel/pengaturan/pengguna?tab=peran')
            ->assertSessionHas('notification.type', 'success');
        $this->assertDatabaseMissing('roles', ['id' => $adminCadanganRole->id]);
    }
}
