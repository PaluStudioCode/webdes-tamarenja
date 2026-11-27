<?php

namespace Tests\Feature\Panel;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PenggunaAndResetPasswordCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekdes_can_manage_users_across_four_roles_and_reset_other_user_password(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();

        // 1. Buka halaman daftar pengguna
        $this->actingAs($sekdes)
            ->get('/panel/pengaturan/pengguna')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengaturan/Pengguna')
                ->where('activeAdminCount', 1)
                ->where('activeOperatorCount', 1)
                ->has('roleOptions', 4)
            );

        // 2. Tambah akun Operator Pelayanan baru
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna')
            ->post('/panel/pengaturan/pengguna', [
                'name' => 'Staf Pelayanan Loket',
                'email' => 'loket@tamarenja.desa.id',
                'role' => 'operator_pelayanan',
                'password' => 'loket12345',
                'password_confirmation' => 'loket12345',
            ])
            ->assertRedirect('/panel/pengaturan/pengguna')
            ->assertSessionHasNoErrors();

        $staf = User::query()->where('email', 'loket@tamarenja.desa.id')->firstOrFail();
        $this->assertTrue($staf->isOperatorPelayanan());
        $this->assertTrue($staf->is_active);

        // 3. Ubah peran ke Kaur Keuangan & reset kata sandi akun lain
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna')
            ->put("/panel/pengaturan/pengguna/{$staf->id}", [
                'name' => 'Staf Keuangan Senior',
                'email' => 'loket@tamarenja.desa.id',
                'role' => 'kaur_keuangan',
                'is_active' => true,
                'password' => 'sandi-reset-99',
                'password_confirmation' => 'sandi-reset-99',
            ])
            ->assertRedirect('/panel/pengaturan/pengguna')
            ->assertSessionHasNoErrors();

        $staf->refresh();
        $this->assertSame('Staf Keuangan Senior', $staf->name);
        $this->assertTrue($staf->isKaurKeuangan());
        $this->assertTrue(Hash::check('sandi-reset-99', $staf->password));

        // 4. Hapus akun lain yang belum memiliki arsip dokumen
        $this->actingAs($sekdes)
            ->from('/panel/pengaturan/pengguna')
            ->delete("/panel/pengaturan/pengguna/{$staf->id}")
            ->assertRedirect('/panel/pengaturan/pengguna');

        $this->assertDatabaseMissing('users', ['id' => $staf->id]);
    }

    public function test_non_sekdes_roles_are_forbidden_from_all_pengguna_endpoints(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $nonAdminUsers = [
            User::query()->where('email', 'kades@desa.id')->firstOrFail(),
            User::query()->where('email', 'keuangan@desa.id')->firstOrFail(),
            User::query()->where('email', 'pelayanan@desa.id')->firstOrFail(),
        ];

        foreach ($nonAdminUsers as $user) {
            $this->actingAs($user)->get('/panel/pengaturan/pengguna')->assertStatus(403);
            $this->actingAs($user)->post('/panel/pengaturan/pengguna', [])->assertStatus(403);
            $this->actingAs($user)->put("/panel/pengaturan/pengguna/{$sekdes->id}", [])->assertStatus(403);
            $this->actingAs($user)->patch("/panel/pengaturan/pengguna/{$sekdes->id}/toggle-status")->assertStatus(403);
            $this->actingAs($user)->delete("/panel/pengaturan/pengguna/{$sekdes->id}")->assertStatus(403);
        }
    }

    public function test_anti_self_lockout_prevents_self_deactivation_self_demotion_and_deleting_last_sekdes(): void
    {
        $sekdesUtama = User::factory()->create([
            'name' => 'Sekretaris Desa Utama',
            'email' => 'sekdes1@desa.id',
            'role' => UserRole::Sekdes,
            'is_active' => true,
        ]);

        // 1. Tolak menonaktifkan akun sendiri via toggleStatus
        $this->actingAs($sekdesUtama)
            ->from('/panel/pengaturan/pengguna')
            ->patch("/panel/pengaturan/pengguna/{$sekdesUtama->id}/toggle-status")
            ->assertRedirect('/panel/pengaturan/pengguna')
            ->assertSessionHas('notification.type', 'error');
        $this->assertTrue($sekdesUtama->fresh()->is_active);

        // 2. Tolak menonaktifkan atau menurunkan role akun sendiri via update
        $this->actingAs($sekdesUtama)
            ->from('/panel/pengaturan/pengguna')
            ->put("/panel/pengaturan/pengguna/{$sekdesUtama->id}", [
                'name' => 'Sekretaris Desa Utama',
                'email' => 'sekdes1@desa.id',
                'role' => 'sekdes',
                'is_active' => false,
            ])
            ->assertSessionHasErrors('is_active');

        $this->actingAs($sekdesUtama)
            ->from('/panel/pengaturan/pengguna')
            ->put("/panel/pengaturan/pengguna/{$sekdesUtama->id}", [
                'name' => 'Sekretaris Desa Utama',
                'email' => 'sekdes1@desa.id',
                'role' => 'kepala_desa',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('role');

        // 3. Tolak menghapus akun sendiri
        $this->actingAs($sekdesUtama)
            ->from('/panel/pengaturan/pengguna')
            ->delete("/panel/pengaturan/pengguna/{$sekdesUtama->id}")
            ->assertRedirect('/panel/pengaturan/pengguna')
            ->assertSessionHas('notification.type', 'error');
        $this->assertNotNull($sekdesUtama->fresh());
    }

    public function test_desa_reset_password_cli_command_resets_password_and_reactivates_user(): void
    {
        $sekdes = User::factory()->inactive()->create([
            'email' => 'darurat@tamarenja.desa.id',
            'role' => UserRole::Sekdes,
        ]);

        // Gagal jika email tidak terdaftar
        $this->artisan('desa:reset-password', [
            'email' => 'tidak-ada@tamarenja.desa.id',
            '--password' => 'sandi-aman-123',
        ])->assertExitCode(1);

        // Berhasil menyetel ulang kata sandi & mengaktifkan kembali akun
        $this->artisan('desa:reset-password', [
            'email' => 'darurat@tamarenja.desa.id',
            '--password' => 'pemulihan2026',
        ])
            ->expectsOutputToContain('berhasil disetel ulang')
            ->assertExitCode(0);

        $sekdes->refresh();
        $this->assertTrue($sekdes->is_active);
        $this->assertTrue(Hash::check('pemulihan2026', $sekdes->password));
    }
}
