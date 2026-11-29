<?php

namespace Tests\Feature;

use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\ProfilDesa;
use Database\Seeders\PendudukTamarenjaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PendudukTamarenjaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_parses_markdown_upserts_idempotently_and_restores_soft_deleted_records(): void
    {
        Storage::fake('public');

        $fixturePath = storage_path('framework/testing/test-hasil-saring-penduduk.md');
        if (! is_dir(dirname($fixturePath))) {
            mkdir(dirname($fixturePath), 0777, true);
        }

        $markdown = <<<'MD'
# Hasil Penyaringan Data Penduduk

## Bagian 2 — Data Bersih Tabel `kartu_keluarga` (2 KK)

| No | Baris Excel | `nomor_kk` | `dusun` | `rt` | `rw` | `status_kesejahteraan` | `status_kepemilikan_rumah` | `kondisi_rumah` | `jenis_listrik` | `kamar_mandi` | `penghasilan_bulanan` | `kepemilikan_usaha` | `kepemilikan_hewan_ternak` | `kepemilikan_kendaraan_elektronik` | `kepemilikan_shml` | `kepemilikan_tanah_bidang` | `kepemilikan_tanah_sawah` | `tanaman` |
| ---: | ---: | :--- | :--- | :---: | :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | 5 | `9999010101010001` | Dusun I (Katandona) | 001 | 001 | `dtsen_desil_2` | Menumpang | Rumah Panggung | Manual 450 watt | Ada | - | - | - | Motor 1 | 1 | 1 | - | Kelapa 10 Pohon |
| 2 | 45 | `9999010101010002` | Dusun II (Sinente) | 001 | 001 | `non_prioritas` | Milik Sendiri | Permanen | Manual 900 watt | Ada | Rp 2.000.000 | Kios | Sapi 2 | Motor 1 | - | 2 | - | Salak 100 Pohon |

## Bagian 3 — Data Bersih Tabel `penduduk` (3 Jiwa)

### 3.1 Dusun I (Katandona) (2 Jiwa)

| No | Baris Excel | `nomor_kk` | `nik` | `nama_lengkap` | `tempat_lahir` | `tanggal_lahir` | `jenis_kelamin` | `agama` | `suku` | `kewarganegaraan` | `pendidikan` | `peserta_kip_pip` | `kelas_sekolah` | `pekerjaan` | `status_perkawinan` | `hubungan_keluarga` | `status_kesejahteraan` | `jenis_bpjs` | `status_kependudukan` |
| ---: | ---: | :--- | :--- | :--- | :--- | :---: | :---: | :--- | :--- | :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | 5 | `9999010101010001` | `9999010101800001` | WARGA SIMULASI SATU | Tamarenja | 1980-01-01 | L | Islam | Kaili | WNI | Tamat SD/Sederajat | - | - | Petani/Pekebun | `kawin` | `kepala_keluarga` | `dtsen_desil_2` | Pemerintah | `aktif` |
| 2 | 6 | `9999010101010001` | `9999015101850002` | WARGA SIMULASI DUA | Tamarenja | 1985-01-11 | P | Islam | Kaili | WNI | Tamat SLTP/Sederajat | - | - | Mengurus Rumah Tangga | `kawin` | `istri` | `dtsen_desil_2` | Pemerintah | `aktif` |

### 3.2 Dusun II (Sinente) (1 Jiwa)

| No | Baris Excel | `nomor_kk` | `nik` | `nama_lengkap` | `tempat_lahir` | `tanggal_lahir` | `jenis_kelamin` | `agama` | `suku` | `kewarganegaraan` | `pendidikan` | `peserta_kip_pip` | `kelas_sekolah` | `pekerjaan` | `status_perkawinan` | `hubungan_keluarga` | `status_kesejahteraan` | `jenis_bpjs` | `status_kependudukan` |
| ---: | ---: | :--- | :--- | :--- | :--- | :---: | :---: | :--- | :--- | :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | 47 | `9999010101010002` | `9999015508900003` | WARGA SIMULASI TIGA | Tamarenja | 1990-08-15 | P | Islam | Bugis | WNI | Tamat SLTP/Sederajat | - | - | Mengurus Rumah Tangga | `kawin` | `kepala_keluarga` | `non_prioritas` | - | `meninggal_dunia` |

## Bagian 4 — Daftar Lengkap Baris Bermasalah / Dilewati (1 Baris)

| No | Baris Excel | Blok Wilayah | Kode Keluarga Mentah (`F`) | NIK Mentah (`G`) | Nama pada Excel (`B`) | Alasan Dilewati |
| ---: | ---: | :--- | :--- | :--- | :--- | :--- |
| 1 | 18 | Dusun I (Katandona) | `9999010101010001` | `-` | WARGA TANPA NIK | NIK kosong |
MD;

        file_put_contents($fixturePath, $markdown);

        try {
            (new PendudukTamarenjaSeeder($fixturePath))->run();

            $this->assertSame(2, KartuKeluarga::count());
            $this->assertSame(3, Penduduk::count());

            $wargaSatu = Penduduk::where('nik', '9999010101800001')->firstOrFail();
            $this->assertSame(StatusKesejahteraan::DtsenDesil2, $wargaSatu->status_kesejahteraan);
            $this->assertSame(StatusKependudukan::Aktif, $wargaSatu->status_kependudukan);
            $this->assertNull($wargaSatu->tanggal_mutasi);

            $wargaTiga = Penduduk::where('nik', '9999015508900003')->firstOrFail();
            $this->assertSame(StatusKependudukan::MeninggalDunia, $wargaTiga->status_kependudukan);
            $this->assertNotNull($wargaTiga->tanggal_mutasi);
            $this->assertNotNull($wargaTiga->catatan_mutasi);

            // Soft-delete 1 penduduk lalu jalankan ulang seeder -> wajib pulih & jumlah tetap idempoten
            $wargaSatu->delete();
            $this->assertSoftDeleted('penduduk', ['nik' => '9999010101800001']);

            (new PendudukTamarenjaSeeder($fixturePath))->run();

            $this->assertSame(2, KartuKeluarga::count());
            $this->assertSame(3, Penduduk::count());
            $this->assertNull($wargaSatu->fresh()->deleted_at);
        } finally {
            @unlink($fixturePath);
        }
    }

    public function test_seeder_throws_clear_exception_when_markdown_file_missing(): void
    {
        $this->expectException(RuntimeException::class);

        (new PendudukTamarenjaSeeder(storage_path('framework/testing/non-existent.md')))->run();
    }

    public function test_seeder_loads_real_filtered_tamarenja_markdown_when_present(): void
    {
        $realPath = base_path('agents/hasil-saring-penduduk-tab2.md');
        if (! is_file($realPath)) {
            $this->markTestSkipped('Berkas lokal agents/hasil-saring-penduduk-tab2.md tidak tersedia di environment ini.');
        }

        Storage::fake('public');

        $this->seed(PendudukTamarenjaSeeder::class);
        $this->seed(PendudukTamarenjaSeeder::class); // Uji idempotensi 2x berturut-turut

        $this->assertSame(380, KartuKeluarga::count());
        $this->assertSame(1230, Penduduk::count());
        $this->assertSame(1229, Penduduk::aktif()->count());
        $this->assertSame(1, Penduduk::where('status_kependudukan', StatusKependudukan::MeninggalDunia)->count());

        $profil = ProfilDesa::singleton();
        $this->assertNotNull($profil);
        foreach (['Dusun I (Katandona)', 'Dusun II (Sinente)', 'Dusun III (Irigasi)'] as $dusun) {
            $this->assertContains($dusun, $profil->daftar_dusun);
        }
    }
}
