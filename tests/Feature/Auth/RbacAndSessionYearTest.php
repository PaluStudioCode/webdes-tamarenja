<?php

namespace Tests\Feature\Auth;

use App\Enums\StatusSuratKeluar;
use App\Enums\UserRole;
use App\Models\ProfilDesa;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Services\TahunAnggaranService;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RbacAndSessionYearTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rute uji representatif untuk halaman form GET & tulis POST ber-middleware can:manage-pembangunan
        Route::middleware(['web', 'auth', 'active', 'can:manage-pembangunan'])->group(function () {
            Route::get('/panel/_test/proyek/tambah', fn () => response('form-tambah'));
            Route::post('/panel/_test/proyek', fn () => response('simpan-proyek'));
            Route::delete('/panel/_test/proyek/1', fn () => response('hapus-proyek'));
        });
    }

    public function test_deactivated_user_is_automatically_logged_out_on_internal_routes(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $user = User::factory()->create([
            'role' => UserRole::Sekdes,
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/panel/dashboard')->assertOk();

        // Nonaktifkan akun saat sesi sedang berjalan
        $user->update(['is_active' => false]);

        $response = $this->actingAs($user->fresh())->get('/panel/dashboard');

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHas('notification.type', 'error');
    }

    public function test_kepala_desa_is_forbidden_from_write_form_and_settings_routes(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $kades = User::factory()->kepalaDesa()->create();
        $sekdes = User::factory()->sekdes()->create();

        // Kepala Desa diizinkan membuka dashboard baca
        $this->actingAs($kades)->get('/panel/dashboard')->assertOk();

        // Kepala Desa ditolak 403 Forbidden (merender ErrorPage via Inertia) pada pengaturan, form tambah, dan tulis/hapus
        $this->actingAs($kades)
            ->get('/panel/pengaturan/pengguna')
            ->assertStatus(403)
            ->assertInertia(fn (Assert $page) => $page
                ->component('ErrorPage')
                ->where('status', 403)
            );

        $this->actingAs($kades)->get('/panel/_test/proyek/tambah')->assertStatus(403);
        $this->actingAs($kades)->post('/panel/_test/proyek', [])->assertStatus(403);
        $this->actingAs($kades)->delete('/panel/_test/proyek/1')->assertStatus(403);

        // Sekretaris Desa diizinkan penuh
        $this->actingAs($sekdes)->get('/panel/pengaturan/pengguna')->assertOk();
        $this->actingAs($sekdes)->get('/panel/_test/proyek/tambah')->assertOk();
        $this->actingAs($sekdes)->post('/panel/_test/proyek', [])->assertOk();
        $this->actingAs($sekdes)->delete('/panel/_test/proyek/1')->assertOk();
    }

    public function test_four_role_strict_module_isolation_enforces_403_on_out_of_scope_modules(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $sekdes = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $keuangan = User::query()->where('email', 'keuangan@desa.id')->firstOrFail();
        $pelayanan = User::query()->where('email', 'pelayanan@desa.id')->firstOrFail();
        $kades = User::query()->where('email', 'kades@desa.id')->firstOrFail();

        // 1. Kaur Keuangan: boleh Pembangunan & APBDes, ditolak 403 di Kependudukan, Persuratan, Bansos, Kegiatan, Pengaturan
        $this->actingAs($keuangan)->get('/panel/dashboard')->assertOk();
        $this->actingAs($keuangan)->get('/panel/pembangunan')->assertOk();
        $this->actingAs($keuangan)->get('/panel/apbdes')->assertOk();
        $this->actingAs($keuangan)->get('/panel/_test/proyek/tambah')->assertOk();

        $this->actingAs($keuangan)->get('/panel/kependudukan')->assertStatus(403);
        $this->actingAs($keuangan)->post('/panel/kependudukan/kartu-keluarga', [])->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/persuratan/antrean')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/persuratan/surat-keluar')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/persuratan/surat-masuk')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/sosial/bansos')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/sosial/kegiatan')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/pengaturan/profil-desa')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/pengaturan/pengguna')->assertStatus(403);
        $this->actingAs($keuangan)->get('/panel/pengaturan/tahun-anggaran')->assertStatus(403);

        // 2. Operator Pelayanan: boleh Kependudukan, Persuratan, Bansos, Kegiatan; ditolak 403 di Pembangunan, APBDes, Pengaturan
        $this->actingAs($pelayanan)->get('/panel/dashboard')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/kependudukan')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/persuratan/antrean')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/persuratan/surat-keluar')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/persuratan/surat-masuk')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/sosial/bansos')->assertOk();
        $this->actingAs($pelayanan)->get('/panel/sosial/kegiatan')->assertOk();

        $this->actingAs($pelayanan)->get('/panel/pembangunan')->assertStatus(403);
        $this->actingAs($pelayanan)->post('/panel/pembangunan', [])->assertStatus(403);
        $this->actingAs($pelayanan)->get('/panel/apbdes')->assertStatus(403);
        $this->actingAs($pelayanan)->get('/panel/pengaturan/profil-desa')->assertStatus(403);
        $this->actingAs($pelayanan)->get('/panel/pengaturan/pengguna')->assertStatus(403);

        // 3. Kepala Desa: Read-Only pada seluruh 6 modul operasional, 403 pada aksi tulis & pengaturan
        $this->actingAs($kades)->get('/panel/kependudukan')->assertOk();
        $this->actingAs($kades)->get('/panel/pembangunan')->assertOk();
        $this->actingAs($kades)->get('/panel/apbdes')->assertOk();
        $this->actingAs($kades)->get('/panel/persuratan/antrean')->assertOk();
        $this->actingAs($kades)->get('/panel/sosial/bansos')->assertOk();
        $this->actingAs($kades)->get('/panel/sosial/kegiatan')->assertOk();

        $this->actingAs($kades)->post('/panel/kependudukan/kartu-keluarga', [])->assertStatus(403);
        $this->actingAs($kades)->post('/panel/pembangunan', [])->assertStatus(403);
        $this->actingAs($kades)->post('/panel/sosial/bansos', [])->assertStatus(403);
        $this->actingAs($kades)->get('/panel/pengaturan/profil-desa')->assertStatus(403);

        // 4. Sekretaris Desa: akses penuh seluruh modul termasuk pengaturan
        $this->actingAs($sekdes)->get('/panel/kependudukan')->assertOk();
        $this->actingAs($sekdes)->get('/panel/pembangunan')->assertOk();
        $this->actingAs($sekdes)->get('/panel/apbdes')->assertOk();
        $this->actingAs($sekdes)->get('/panel/persuratan/antrean')->assertOk();
        $this->actingAs($sekdes)->get('/panel/sosial/bansos')->assertOk();
        $this->actingAs($sekdes)->get('/panel/sosial/kegiatan')->assertOk();
        $this->actingAs($sekdes)->get('/panel/pengaturan/profil-desa')->assertOk();
        $this->actingAs($sekdes)->get('/panel/pengaturan/tahun-anggaran')->assertOk();
    }

    public function test_kepala_desa_can_change_session_filter_tahun_without_mutating_profil_desa(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        $profilBefore = ProfilDesa::singleton();
        $tahunAktifPublik = $profilBefore->tahun_anggaran_aktif;
        $tahunSesi = $tahunAktifPublik - 1;

        app(TahunAnggaranService::class)->ensureYearExists($tahunSesi, false);

        $kades = User::factory()->kepalaDesa()->create();

        $response = $this->actingAs($kades)
            ->from('/panel/dashboard')
            ->post('/panel/filter-tahun', [
                'tahun' => $tahunSesi,
            ]);

        $response->assertRedirect('/panel/dashboard');
        $response->assertSessionHas('filter_tahun', $tahunSesi);

        // Pastikan profil_desa.tahun_anggaran_aktif publik sama sekali tidak berubah
        $this->assertSame($tahunAktifPublik, $profilBefore->fresh()->tahun_anggaran_aktif);
    }

    public function test_granular_gates_follow_four_role_rbac_matrix(): void
    {
        $sekdes = User::factory()->sekdes()->create(['is_active' => true]);
        $keuangan = User::factory()->kaurKeuangan()->create(['is_active' => true]);
        $pelayanan = User::factory()->operatorPelayanan()->create(['is_active' => true]);
        $kades = User::factory()->kepalaDesa()->create(['is_active' => true]);
        $inactiveSekdes = User::factory()->sekdes()->inactive()->create();

        // Sekdes: semua gate aktif
        foreach ([
            'view-kependudukan', 'manage-kependudukan', 'manage-master-penduduk',
            'view-pembangunan', 'manage-pembangunan', 'manage-budget-and-projects',
            'view-apbdes', 'manage-apbdes',
            'view-persuratan', 'manage-persuratan', 'issue-official-letter',
            'view-bansos', 'manage-bansos',
            'view-kegiatan', 'manage-kegiatan',
            'manage-village-settings', 'print-official-reports',
        ] as $gate) {
            $this->assertTrue(Gate::forUser($sekdes)->allows($gate), "Sekdes wajib diizinkan pada {$gate}");
            $this->assertFalse(Gate::forUser($inactiveSekdes)->allows($gate), "Akun nonaktif wajib ditolak pada {$gate}");
        }

        // Kaur Keuangan: hanya Pembangunan & APBDes + print
        $this->assertTrue(Gate::forUser($keuangan)->allows('view-pembangunan'));
        $this->assertTrue(Gate::forUser($keuangan)->allows('manage-pembangunan'));
        $this->assertTrue(Gate::forUser($keuangan)->allows('view-apbdes'));
        $this->assertTrue(Gate::forUser($keuangan)->allows('manage-apbdes'));
        $this->assertTrue(Gate::forUser($keuangan)->allows('manage-budget-and-projects'));
        $this->assertTrue(Gate::forUser($keuangan)->allows('print-official-reports'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('view-kependudukan'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('manage-kependudukan'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('view-persuratan'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('view-bansos'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('view-kegiatan'));
        $this->assertFalse(Gate::forUser($keuangan)->allows('manage-village-settings'));

        // Operator Pelayanan: hanya Kependudukan, Persuratan, Bansos, Kegiatan + print
        $this->assertTrue(Gate::forUser($pelayanan)->allows('view-kependudukan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('manage-kependudukan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('manage-master-penduduk'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('view-persuratan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('manage-persuratan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('issue-official-letter'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('view-bansos'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('manage-bansos'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('view-kegiatan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('manage-kegiatan'));
        $this->assertTrue(Gate::forUser($pelayanan)->allows('print-official-reports'));
        $this->assertFalse(Gate::forUser($pelayanan)->allows('view-pembangunan'));
        $this->assertFalse(Gate::forUser($pelayanan)->allows('manage-pembangunan'));
        $this->assertFalse(Gate::forUser($pelayanan)->allows('view-apbdes'));
        $this->assertFalse(Gate::forUser($pelayanan)->allows('manage-apbdes'));
        $this->assertFalse(Gate::forUser($pelayanan)->allows('manage-village-settings'));

        // Kepala Desa: hanya view-* dan print-official-reports
        foreach (['view-kependudukan', 'view-pembangunan', 'view-apbdes', 'view-persuratan', 'view-bansos', 'view-kegiatan', 'print-official-reports'] as $gate) {
            $this->assertTrue(Gate::forUser($kades)->allows($gate), "Kepala Desa wajib boleh baca pada {$gate}");
        }
        foreach (['manage-kependudukan', 'manage-pembangunan', 'manage-apbdes', 'manage-persuratan', 'manage-bansos', 'manage-kegiatan', 'manage-village-settings'] as $gate) {
            $this->assertFalse(Gate::forUser($kades)->allows($gate), "Kepala Desa wajib ditolak tulis pada {$gate}");
        }
    }

    public function test_handle_inertia_requests_shares_auth_role_permissions_profil_antrean_and_filter_tahun(): void
    {
        $this->seed(EssentialDesaSeeder::class);

        SuratKeluar::factory()->count(2)->create([
            'status' => StatusSuratKeluar::MenungguVerifikasi,
        ]);

        $kades = User::factory()->kepalaDesa()->create([
            'name' => 'H. Ahmad Darwis',
        ]);

        $this->actingAs($kades)
            ->withSession(['filter_tahun' => 2025])
            ->get('/panel/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Panel/Dashboard')
                ->where('auth.user.name', 'H. Ahmad Darwis')
                ->where('auth.user.role', 'kepala_desa')
                ->where('auth.permissions', UserRole::KepalaDesa->permissions())
                ->where('profil_desa.nama_desa', 'Tamarenja')
                ->where('antrean_surat_count', 2)
                ->where('filter_tahun', 2025)
            );

        // Kaur Keuangan tidak punya izin view_persuratan, sehingga badge antrean surat tetap 0
        $keuangan = User::query()->where('email', 'keuangan@desa.id')->firstOrFail();

        $this->actingAs($keuangan)
            ->get('/panel/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.role', 'kaur_keuangan')
                ->where('auth.permissions', UserRole::KaurKeuangan->permissions())
                ->where('antrean_surat_count', 0)
            );
    }
}
