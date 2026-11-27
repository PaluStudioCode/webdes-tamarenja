<?php

namespace Tests\Feature\Panel;

use App\Models\Apbdes;
use App\Models\ProfilDesa;
use App\Models\ProyekPembangunan;
use App\Models\TahunAnggaran;
use App\Models\User;
use App\Services\TahunAnggaranService;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TahunAnggaranManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(EssentialDesaSeeder::class);

        $this->operator = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $this->kades = User::query()->where('email', 'kades@desa.id')->firstOrFail();
    }

    public function test_operator_can_crud_activate_and_protect_deletion_of_tahun_anggaran(): void
    {
        $profil = ProfilDesa::singleton();
        $tahunAktifAwal = (int) $profil->tahun_anggaran_aktif;
        $tahunBaru = $tahunAktifAwal + 1;
        $tahunArsipKosong = $tahunAktifAwal - 2;
        $tahunArsipBerdata = $tahunAktifAwal - 1;

        // 1. Halaman index menampilkan tahun aktif awal beserta ringkasan penggunaan data
        $this->actingAs($this->operator)
            ->get('/panel/pengaturan/tahun-anggaran')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Pengaturan/TahunAnggaran')
                ->has('tahunAnggaranList', 1)
                ->where('tahunAnggaranList.0.tahun', $tahunAktifAwal)
                ->where('tahunAnggaranList.0.is_aktif', true)
                ->where('tahunAnggaranList.0.can_delete', false)
                ->where('available_tahun', [$tahunAktifAwal])
                ->has('filter_tahun_detail')
            );

        // 2. Validasi menolak tanggal_selesai <= tanggal_mulai
        $this->actingAs($this->operator)
            ->post('/panel/pengaturan/tahun-anggaran', [
                'tahun' => $tahunBaru,
                'tanggal_mulai' => "{$tahunBaru}-12-31",
                'tanggal_selesai' => "{$tahunBaru}-01-01",
            ])
            ->assertSessionHasErrors('tanggal_selesai');

        // 3. Tambah tahun baru dengan periode tanggal eksplisit
        $this->actingAs($this->operator)
            ->post('/panel/pengaturan/tahun-anggaran', [
                'tahun' => $tahunBaru,
                'tanggal_mulai' => "{$tahunBaru}-01-01",
                'tanggal_selesai' => "{$tahunBaru}-12-31",
                'keterangan' => 'Rencana Tahun Anggaran Mendatang',
                'is_aktif' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $taBaru = TahunAnggaran::query()->where('tahun', $tahunBaru)->firstOrFail();
        $this->assertFalse($taBaru->is_aktif);
        $this->assertSame("{$tahunBaru}-01-01", $taBaru->tanggal_mulai->format('Y-m-d'));
        $this->assertSame("{$tahunBaru}-12-31", $taBaru->tanggal_selesai->format('Y-m-d'));

        // Duplikasi tahun ditolak
        $this->actingAs($this->operator)
            ->post('/panel/pengaturan/tahun-anggaran', [
                'tahun' => $tahunBaru,
                'tanggal_mulai' => "{$tahunBaru}-01-01",
                'tanggal_selesai' => "{$tahunBaru}-12-31",
            ])
            ->assertSessionHasErrors('tahun');

        // 4. Update rentang tanggal kustom pada TA baru
        $this->actingAs($this->operator)
            ->put("/panel/pengaturan/tahun-anggaran/{$taBaru->id}", [
                'tanggal_mulai' => "{$tahunBaru}-01-05",
                'tanggal_selesai' => "{$tahunBaru}-12-28",
                'keterangan' => 'Periode Disesuaikan',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $taBaru->refresh();
        $this->assertSame("{$tahunBaru}-01-05", $taBaru->tanggal_mulai->format('Y-m-d'));
        $this->assertSame("{$tahunBaru}-12-28", $taBaru->tanggal_selesai->format('Y-m-d'));
        $this->assertSame("5 Jan – 28 Des {$tahunBaru}", $taBaru->periodeLabel());

        // 5. Aktifkan TA baru -> is_aktif berpindah & profil_desa.tahun_anggaran_aktif ikut sinkron
        $this->actingAs($this->operator)
            ->patch("/panel/pengaturan/tahun-anggaran/{$taBaru->id}/aktifkan")
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($taBaru->fresh()->is_aktif);
        $this->assertFalse(TahunAnggaran::query()->where('tahun', $tahunAktifAwal)->firstOrFail()->is_aktif);
        $this->assertSame($tahunBaru, $profil->fresh()->tahun_anggaran_aktif);

        // 6. Proteksi Hapus #1: Tahun yang sedang aktif DITOLAK dihapus
        $this->actingAs($this->operator)
            ->delete("/panel/pengaturan/tahun-anggaran/{$taBaru->id}")
            ->assertSessionHasErrors('tahun_anggaran');
        $this->assertDatabaseHas('tahun_anggaran', ['id' => $taBaru->id]);

        // 7. Proteksi Hapus #2: Tahun arsip yang masih punya data (APBDes/Proyek) DITOLAK dihapus
        $taBerdata = app(TahunAnggaranService::class)->ensureYearExists($tahunArsipBerdata, false);
        ProyekPembangunan::create([
            'tahun_anggaran' => $tahunArsipBerdata,
            'nama_kegiatan' => 'Proyek Uji Proteksi Tahun',
            'lokasi_dusun' => 'Dusun I',
            'pagu_anggaran' => 50_000_000,
            'realisasi_anggaran' => 25_000_000,
            'sumber_dana' => 'dds',
            'progres_fisik' => 50,
            'status_proyek' => 'sedang_dikerjakan',
            'created_by' => $this->operator->id,
        ]);

        $this->actingAs($this->operator)
            ->delete("/panel/pengaturan/tahun-anggaran/{$taBerdata->id}")
            ->assertSessionHasErrors('tahun_anggaran');
        $this->assertDatabaseHas('tahun_anggaran', ['id' => $taBerdata->id]);

        // 8. Tahun arsip tanpa data transaksi BOLEH dihapus
        $taKosong = app(TahunAnggaranService::class)->ensureYearExists($tahunArsipKosong, false);
        $this->actingAs($this->operator)
            ->delete("/panel/pengaturan/tahun-anggaran/{$taKosong->id}")
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('tahun_anggaran', ['id' => $taKosong->id]);
    }

    public function test_shared_available_tahun_excludes_unregistered_future_year_and_filter_tahun_rejects_unregistered_year(): void
    {
        $tahunAktif = (int) ProfilDesa::singleton()->tahun_anggaran_aktif;
        $unregisteredFuture = $tahunAktif + 1;

        // Dropdown Topbar tidak menyuntikkan TA+1 kosong secara otomatis
        $this->actingAs($this->operator)
            ->get('/panel/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('available_tahun', [$tahunAktif])
                ->has('tahun_anggaran_list', 1)
                ->where('filter_tahun_detail.tahun', $tahunAktif)
                ->where('filter_tahun_detail.periode_label', "1 Jan – 31 Des {$tahunAktif}")
            );

        // POST /panel/filter-tahun menolak tahun yang tidak terdaftar pada master
        $this->actingAs($this->operator)
            ->from('/panel/dashboard')
            ->post('/panel/filter-tahun', ['tahun' => $unregisteredFuture])
            ->assertSessionHasErrors('tahun');

        // Setelah didaftarkan, filter-tahun berhasil diterima dan memunculkan periode di notifikasi
        app(TahunAnggaranService::class)->ensureYearExists($unregisteredFuture, false);

        $this->actingAs($this->operator)
            ->from('/panel/dashboard')
            ->post('/panel/filter-tahun', ['tahun' => $unregisteredFuture])
            ->assertRedirect('/panel/dashboard')
            ->assertSessionHas('filter_tahun', $unregisteredFuture)
            ->assertSessionHas('notification.type', 'info');
    }

    public function test_kepala_desa_is_forbidden_from_tahun_anggaran_settings_routes(): void
    {
        $ta = TahunAnggaran::query()->firstOrFail();

        $this->actingAs($this->kades)->get('/panel/pengaturan/tahun-anggaran')->assertForbidden();
        $this->actingAs($this->kades)->post('/panel/pengaturan/tahun-anggaran', [])->assertForbidden();
        $this->actingAs($this->kades)->put("/panel/pengaturan/tahun-anggaran/{$ta->id}", [])->assertForbidden();
        $this->actingAs($this->kades)->patch("/panel/pengaturan/tahun-anggaran/{$ta->id}/aktifkan")->assertForbidden();
        $this->actingAs($this->kades)->delete("/panel/pengaturan/tahun-anggaran/{$ta->id}")->assertForbidden();
    }
}
