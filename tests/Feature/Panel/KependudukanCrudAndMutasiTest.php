<?php

namespace Tests\Feature\Panel;

use App\Enums\JenisBansos;
use App\Enums\JenisSurat;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Enums\StatusSuratKeluar;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PenerimaBansos;
use App\Models\SuratKeluar;
use App\Models\User;
use App\Support\KartuKeluargaOptions;
use App\Support\PendudukOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KependudukanCrudAndMutasiTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operatorPelayanan()->create([
            'is_active' => true,
        ]);

        $this->kades = User::factory()->kepalaDesa()->create([
            'is_active' => true,
        ]);
    }

    public function test_operator_and_kepala_desa_can_access_kependudukan_index_and_read_endpoints(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101200001',
            'dusun' => 'Dusun I',
        ]);

        $penduduk = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081205850001',
            'nama_lengkap' => 'Ahmad Tamarenja',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // Operator akses GET
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index'))
            ->assertOk();

        // Kepala Desa akses GET (Read-Only)
        $this->actingAs($this->kades)
            ->get(route('panel.kependudukan.index'))
            ->assertOk();

        $this->actingAs($this->kades)
            ->getJson(route('panel.kependudukan.kk.show', $kk))
            ->assertOk()
            ->assertJsonPath('data.nomor_kk', '7203080101200001');

        $this->actingAs($this->kades)
            ->getJson(route('panel.kependudukan.penduduk.show', $penduduk))
            ->assertOk()
            ->assertJsonPath('data.nik', '7203081205850001');

        $this->actingAs($this->kades)
            ->getJson(route('panel.kependudukan.cari-nik', ['q' => '720308']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_lengkap', 'Ahmad Tamarenja');
    }

    public function test_kepala_desa_is_forbidden_from_all_write_and_mutasi_endpoints(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '7203080101200002']);
        $penduduk = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081205850002',
        ]);

        $this->actingAs($this->kades)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '7203080101200099',
                'dusun' => 'Dusun I',
                'rt' => '001',
                'rw' => '001',
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->put(route('panel.kependudukan.kk.update', $kk), [
                'nomor_kk' => '7203080101200002',
                'dusun' => 'Dusun II',
                'rt' => '002',
                'rw' => '001',
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->delete(route('panel.kependudukan.kk.destroy', $kk))
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203081205850099',
                'nama_lengkap' => 'Warga Baru',
                'tempat_lahir' => 'Palu',
                'tanggal_lahir' => '1990-01-01',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
                'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->put(route('panel.kependudukan.penduduk.update', $penduduk), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => $penduduk->nik,
                'nama_lengkap' => 'Ubah Nama',
                'tempat_lahir' => 'Palu',
                'tanggal_lahir' => '1990-01-01',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
                'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $penduduk), [
                'status_kependudukan' => StatusKependudukan::PindahKeluar->value,
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->delete(route('panel.kependudukan.penduduk.destroy', $penduduk))
            ->assertForbidden();
    }

    public function test_kartu_keluarga_crud_validation_and_soft_delete_restoration(): void
    {
        // 1. Tolak nomor_kk yang bukan 16 digit numerik
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '12345ABC',
                'dusun' => 'Dusun I',
                'rt' => '001',
                'rw' => '001',
            ])
            ->assertSessionHasErrors('nomor_kk');

        // 2. Buat KK baru (termasuk pembersihan kutip tunggal pembuka '7203...)
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => "'7203080101260001",
                'dusun' => 'Dusun I',
                'rt' => '001',
                'rw' => '002',
                'alamat' => 'Jl. Trans Palu-Donggala No. 10',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('notification.type', 'success');

        $kk = KartuKeluarga::where('nomor_kk', '7203080101260001')->firstOrFail();
        $this->assertSame('Dusun I', $kk->dusun);

        // 3. Tolak duplikasi nomor_kk yang masih aktif
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '7203080101260001',
                'dusun' => 'Dusun II',
                'rt' => '002',
                'rw' => '002',
            ])
            ->assertSessionHasErrors('nomor_kk');

        // 4. Update KK (termasuk field hunian, ekonomi, dan aset keluarga)
        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.kk.update', $kk), [
                'nomor_kk' => '7203080101260001',
                'dusun' => 'Dusun III',
                'rt' => '003',
                'rw' => '001',
                'alamat' => 'Alamat Baru Dusun III',
                'status_kepemilikan_rumah' => 'Milik Sendiri',
                'kondisi_rumah' => 'Permanen',
                'jenis_listrik' => 'Manual 900 Watt',
                'kamar_mandi' => 'Ada',
                'penghasilan_bulanan' => 'Rp 2.500.000',
                'kepemilikan_usaha' => 'Warung Sembako',
                'kepemilikan_hewan_ternak' => 'Sapi 2 ekor, Ayam 15 ekor',
                'kepemilikan_kendaraan_elektronik' => 'Motor 1, TV 1, HP 2',
                'kepemilikan_shml' => '1',
                'kepemilikan_tanah_bidang' => '2',
                'kepemilikan_tanah_sawah' => '1 Bidang',
                'tanaman' => 'Kelapa 50 Pohon, Coklat 40 Pohon',
            ])
            ->assertSessionHasNoErrors();

        $freshKk = $kk->fresh();
        $this->assertSame('Dusun III', $freshKk->dusun);
        $this->assertSame('Milik Sendiri', $freshKk->status_kepemilikan_rumah);
        $this->assertSame('Permanen', $freshKk->kondisi_rumah);
        $this->assertSame('Manual 900 Watt', $freshKk->jenis_listrik);
        $this->assertSame('Ada', $freshKk->kamar_mandi);
        $this->assertSame('Rp 2.500.000', $freshKk->penghasilan_bulanan);
        $this->assertSame('Warung Sembako', $freshKk->kepemilikan_usaha);
        $this->assertSame('Sapi 2 ekor, Ayam 15 ekor', $freshKk->kepemilikan_hewan_ternak);
        $this->assertSame('Motor 1, TV 1, HP 2', $freshKk->kepemilikan_kendaraan_elektronik);
        $this->assertSame('1', $freshKk->kepemilikan_shml);
        $this->assertSame('2', $freshKk->kepemilikan_tanah_bidang);
        $this->assertSame('1 Bidang', $freshKk->kepemilikan_tanah_sawah);
        $this->assertSame('Kelapa 50 Pohon, Coklat 40 Pohon', $freshKk->tanaman);

        // 5. Soft delete KK tanpa anggota -> berhasil
        $this->actingAs($this->operator)
            ->delete(route('panel.kependudukan.kk.destroy', $kk))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('kartu_keluarga', ['id' => $kk->id]);

        // 6. Input ulang nomor_kk yang pernah di-soft-delete -> otomatis restore & update (withTrashed)
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '7203080101260001',
                'dusun' => 'Dusun I Pulih',
                'rt' => '004',
                'rw' => '002',
                'alamat' => 'Alamat Setelah Dipulihkan',
            ])
            ->assertSessionHasNoErrors();

        $restoredKk = KartuKeluarga::withTrashed()->findOrFail($kk->id);
        $this->assertFalse($restoredKk->trashed());
        $this->assertSame('Dusun I Pulih', $restoredKk->dusun);
        $this->assertSame('004', $restoredKk->rt);
    }

    public function test_cannot_delete_kartu_keluarga_that_still_has_members(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '7203080101260005']);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081505800005',
        ]);

        $this->actingAs($this->operator)
            ->delete(route('panel.kependudukan.kk.destroy', $kk))
            ->assertSessionHasErrors('kartu_keluarga')
            ->assertSessionHas('notification.type', 'error');

        $this->assertNotSoftDeleted('kartu_keluarga', ['id' => $kk->id]);
    }

    public function test_penduduk_crud_validation_and_soft_delete_restoration(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '7203080101260010']);

        // 1. Tolak NIK bukan 16 digit numerik
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '720308123',
                'nama_lengkap' => 'Budi Santoso',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '1988-05-12',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
                'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2->value,
            ])
            ->assertSessionHasErrors('nik');

        // 2. Buat penduduk baru (dengan kutip tunggal pembuka '7203... serta field suku, kewarganegaraan, KIP/PIP, kelas sekolah, dan BPJS)
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => "'7203081205880010",
                'nama_lengkap' => 'Budi Santoso',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '1988-05-12',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'suku' => 'Kaili',
                'kewarganegaraan' => 'WNI',
                'pendidikan' => 'SLTA/Sederajat',
                'peserta_kip_pip' => 'Tidak',
                'kelas_sekolah' => null,
                'pekerjaan' => 'Petani/Pekebun',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
                'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2->value,
                'jenis_bpjs' => 'Pemerintah',
            ])
            ->assertSessionHasNoErrors();

        $penduduk = Penduduk::where('nik', '7203081205880010')->firstOrFail();
        $this->assertSame(StatusKependudukan::Aktif, $penduduk->status_kependudukan);
        $this->assertSame(StatusKesejahteraan::DtsenDesil2, $penduduk->status_kesejahteraan);
        $this->assertSame('Kaili', $penduduk->suku);
        $this->assertSame('WNI', $penduduk->kewarganegaraan);
        $this->assertSame('Tidak', $penduduk->peserta_kip_pip);
        $this->assertSame('Pemerintah', $penduduk->jenis_bpjs);

        // 3. Soft delete penduduk
        $this->actingAs($this->operator)
            ->delete(route('panel.kependudukan.penduduk.destroy', $penduduk))
            ->assertSessionHasNoErrors();

        $this->assertSoftDeleted('penduduk', ['id' => $penduduk->id]);

        // 4. Input ulang NIK yang sama -> otomatis restore & update (withTrashed)
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203081205880010',
                'nama_lengkap' => 'Budi Santoso Dipulihkan',
                'tempat_lahir' => 'Palu',
                'tanggal_lahir' => '1988-05-12',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'pekerjaan' => 'Nelayan',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
                'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1->value,
            ])
            ->assertSessionHasNoErrors();

        $restored = Penduduk::withTrashed()->findOrFail($penduduk->id);
        $this->assertFalse($restored->trashed());
        $this->assertSame('Budi Santoso Dipulihkan', $restored->nama_lengkap);
        $this->assertSame(StatusKesejahteraan::DtsenDesil1, $restored->status_kesejahteraan);
    }

    public function test_mutasi_pindah_keluar_updates_active_bansos_and_reactivation_requires_catatan_mutasi(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260020',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);

        $kepala = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081010800020',
            'nama_lengkap' => 'Hasanuddin',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $istri = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203085010820021',
            'nama_lengkap' => 'Siti Aminah',
            'hubungan_keluarga' => 'istri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $bansosAktif = PenerimaBansos::create([
            'penduduk_id' => $kepala->id,
            'jenis_bantuan' => JenisBansos::Pkh,
            'bentuk_nominal' => 'Rp 750.000 / Tahap',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // 1. Mutasi Aktif -> Pindah Keluar pada Kepala Keluarga
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $kepala), [
                'status_kependudukan' => StatusKependudukan::PindahKeluar->value,
                'tanggal_mutasi' => '2026-03-15',
                'catatan_mutasi' => 'Pindah domisili ke Kota Palu',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('kepala_keluarga_reminder');

        $this->assertSame(StatusKependudukan::PindahKeluar, $kepala->fresh()->status_kependudukan);
        $this->assertFalse(PenerimaBansos::query()->aktif()->whereKey($bansosAktif->id)->exists());

        // Pastikan endpoint detail KK juga mendeteksi peringatan Kepala Keluarga non-aktif sementara Istri masih aktif
        $this->actingAs($this->operator)
            ->getJson(route('panel.kependudukan.kk.show', $kk))
            ->assertOk()
            ->assertJsonPath('data.perlu_update_kepala_keluarga', true);

        // 2. Reaktivasi Pindah Keluar -> Aktif TANPA catatan_mutasi -> DITOLAK
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $kepala), [
                'status_kependudukan' => StatusKependudukan::Aktif->value,
                'catatan_mutasi' => '   ',
            ])
            ->assertSessionHasErrors('catatan_mutasi');

        $this->assertSame(StatusKependudukan::PindahKeluar, $kepala->fresh()->status_kependudukan);

        // 3. Reaktivasi Pindah Keluar -> Aktif DENGAN catatan_mutasi -> BERHASIL
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $kepala), [
                'status_kependudukan' => StatusKependudukan::Aktif->value,
                'tanggal_mutasi' => '2026-04-01',
                'catatan_mutasi' => 'Kembali menetap di Desa Tamarenja berdasarkan SKPWNI',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusKependudukan::Aktif, $kepala->fresh()->status_kependudukan);
        $this->assertSame('Kembali menetap di Desa Tamarenja berdasarkan SKPWNI', $kepala->fresh()->catatan_mutasi);
    }

    public function test_mutasi_meninggal_dunia_updates_active_bansos_and_blocks_reactivation_if_terbit_surat_kematian_exists(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260030',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2,
        ]);

        $warga = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081111700030',
            'nama_lengkap' => 'Darwis',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $bansosAktif = PenerimaBansos::create([
            'penduduk_id' => $warga->id,
            'jenis_bantuan' => JenisBansos::Bpnt,
            'bentuk_nominal' => 'Rp 200.000 / Bulan',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // 1. Mutasi manual Aktif -> Meninggal Dunia
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $warga), [
                'status_kependudukan' => StatusKependudukan::MeninggalDunia->value,
                'tanggal_mutasi' => '2026-03-20',
                'catatan_mutasi' => 'Wafat di RSUD Undata',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusKependudukan::MeninggalDunia, $warga->fresh()->status_kependudukan);
        $this->assertFalse(PenerimaBansos::query()->aktif()->whereKey($bansosAktif->id)->exists());

        // 2. Koreksi Meninggal Dunia -> Aktif ketika BELUM ada Surat Kematian terbit -> DIIZINKAN
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $warga), [
                'status_kependudukan' => StatusKependudukan::Aktif->value,
                'catatan_mutasi' => 'Koreksi salah klik baris penduduk',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusKependudukan::Aktif, $warga->fresh()->status_kependudukan);
        $this->assertTrue(PenerimaBansos::query()->aktif()->whereKey($bansosAktif->id)->exists());

        // 3. Ubah kembali ke Meninggal Dunia & buat Surat Kematian berstatus Terbit
        $warga->update(['status_kependudukan' => StatusKependudukan::MeninggalDunia]);

        SuratKeluar::create([
            'qr_token' => (string) Str::uuid(),
            'penduduk_id' => $warga->id,
            'sumber_pengajuan' => 'loket',
            'jenis_surat' => JenisSurat::Kematian,
            'kode_klasifikasi' => '474.3',
            'tahun_surat' => 2026,
            'nomor_urut' => 1,
            'nomor_surat' => '474.3/001/72.03.08.2011/III/2026',
            'tanggal_surat' => '2026-03-21',
            'keperluan' => 'Pengurusan Akta Kematian',
            'data_khusus' => [
                'hari_meninggal' => 'Jumat',
                'tanggal_meninggal' => '2026-03-20',
                'tempat_meninggal' => 'RSUD Undata',
                'penyebab_meninggal' => 'Sakit',
                'lokasi_makam' => 'TPU Desa Tamarenja',
                'nama_pelapor' => 'Anak Kandung',
                'hubungan_pelapor' => 'Anak',
            ],
            'status' => StatusSuratKeluar::Terbit,
            'processed_by' => $this->operator->id,
        ]);

        // 4. Koreksi Meninggal Dunia -> Aktif ketika ADA Surat Kematian berstatus Terbit -> WAJIB DITOLAK
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $warga), [
                'status_kependudukan' => StatusKependudukan::Aktif->value,
                'catatan_mutasi' => 'Percobaan aktifkan kembali tanpa batalkan surat',
            ])
            ->assertSessionHasErrors('status_kependudukan');

        $this->assertSame(StatusKependudukan::MeninggalDunia, $warga->fresh()->status_kependudukan);
    }

    public function test_cari_nik_autocomplete_filters_active_by_default_and_supports_kematian_exception(): void
    {
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '7203080101260040']);

        $wargaAktif = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001900041',
            'nama_lengkap' => 'Rizky Aktif',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $wargaMeninggalBelumSurat = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001900042',
            'nama_lengkap' => 'Rizky Wafat Manual',
            'status_kependudukan' => StatusKependudukan::MeninggalDunia,
        ]);

        // Default pencarian hanya mengembalikan penduduk Aktif
        $this->actingAs($this->operator)
            ->getJson(route('panel.kependudukan.cari-nik', ['q' => 'Rizky']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nik', $wargaAktif->nik);

        // Dengan parameter jenis_surat=kematian, warga yang baru diubah manual ke Meninggal Dunia (belum ada Surat Kematian terbit) ikut muncul
        $this->actingAs($this->operator)
            ->getJson(route('panel.kependudukan.cari-nik', [
                'q' => 'Rizky',
                'jenis_surat' => 'kematian',
            ]))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_kependudukan_index_search_matches_kk_by_any_family_member_name_nik_nomor_kk_dusun_and_combined_filters(): void
    {
        $kk1 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101261111',
            'dusun' => 'Dusun I (Katandona)',
            'alamat' => 'Jl. Trans Sulawesi No. 11',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nik' => '7203081001801111',
            'nama_lengkap' => 'Hendra Kepala',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nik' => '7203085202842222',
            'nama_lengkap' => 'Marlina Istri',
            'hubungan_keluarga' => 'istri',
            'jenis_kelamin' => 'P',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $kk2 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101262222',
            'dusun' => 'Dusun II (Sinente)',
            'alamat' => 'Jl. Kebun Salak No. 22',
            'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk2->id,
            'nik' => '7203081503783333',
            'nama_lengkap' => 'Rahmat Sinente',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 1. Cari berdasarkan NAMA ISTRI (anggota non-kepala keluarga) -> menemukan KK 1 saja
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['search' => 'Marlina']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kependudukan/Index')
                ->where('filters.search', 'Marlina')
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101261111')
            );

        // 2. Cari berdasarkan NIK ISTRI -> menemukan KK 1 saja
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['search' => '7203085202842222']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101261111')
            );

        // 3. Cari berdasarkan alamat & kombinasi filter dusun + DTSEN (default tab = kk)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'search' => 'Kebun Salak',
                'dusun' => 'Dusun II (Sinente)',
                'status_kesejahteraan' => 'non_prioritas',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'kk')
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101262222')
            );

        // 3B. Tab Individu (?tab=individu) mendukung filter jenis_kelamin, hubungan_keluarga, dan status_kependudukan
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'tab' => 'individu',
                'jenis_kelamin' => 'P',
                'hubungan_keluarga' => 'istri',
                'status_kependudukan' => 'aktif',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'individu')
                ->where('filters.jenis_kelamin', 'P')
                ->where('filters.hubungan_keluarga', 'istri')
                ->has('penduduk.data', 1)
                ->where('penduduk.data.0.nama_lengkap', 'Marlina Istri')
            );

        // 4. Cari Individu (/cari-nik) mengembalikan meta.total & menghormati parameter limit + filter
        $this->actingAs($this->operator)
            ->getJson(route('panel.kependudukan.cari-nik', [
                'dusun' => 'Dusun I (Katandona)',
                'all_status' => 1,
                'limit' => 1,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.limit', 1);
    }

    public function test_enforces_at_most_one_active_kepala_keluarga_and_one_active_istri_across_kk_penduduk_and_mutasi(): void
    {
        // 1. Tambah KK baru dengan 2 Kepala Keluarga atau 2 Istri dalam 1 form -> DITOLAK
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '7203080101269001',
                'dusun' => 'Dusun I',
                'rt' => '001',
                'rw' => '001',
                'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas->value,
                'anggota' => [
                    [
                        'nik' => '7203081001809001',
                        'nama_lengkap' => 'Kepala Pertama',
                        'tempat_lahir' => 'Palu',
                        'tanggal_lahir' => '1980-01-10',
                        'jenis_kelamin' => 'L',
                        'agama' => 'Islam',
                        'status_perkawinan' => 'kawin',
                        'hubungan_keluarga' => 'kepala_keluarga',
                    ],
                    [
                        'nik' => '7203081001829002',
                        'nama_lengkap' => 'Kepala Kedua',
                        'tempat_lahir' => 'Palu',
                        'tanggal_lahir' => '1982-01-10',
                        'jenis_kelamin' => 'L',
                        'agama' => 'Islam',
                        'status_perkawinan' => 'kawin',
                        'hubungan_keluarga' => 'kepala_keluarga',
                    ],
                ],
            ])
            ->assertSessionHasErrors('anggota.1.hubungan_keluarga');

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.kk.store'), [
                'nomor_kk' => '7203080101269002',
                'dusun' => 'Dusun I',
                'rt' => '001',
                'rw' => '001',
                'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas->value,
                'anggota' => [
                    [
                        'nik' => '7203081001809011',
                        'nama_lengkap' => 'Suami Sah',
                        'tempat_lahir' => 'Palu',
                        'tanggal_lahir' => '1980-01-10',
                        'jenis_kelamin' => 'L',
                        'agama' => 'Islam',
                        'status_perkawinan' => 'kawin',
                        'hubungan_keluarga' => 'kepala_keluarga',
                    ],
                    [
                        'nik' => '7203085001849012',
                        'nama_lengkap' => 'Istri Pertama',
                        'tempat_lahir' => 'Palu',
                        'tanggal_lahir' => '1984-01-10',
                        'jenis_kelamin' => 'P',
                        'agama' => 'Islam',
                        'status_perkawinan' => 'kawin',
                        'hubungan_keluarga' => 'istri',
                    ],
                    [
                        'nik' => '7203085001889013',
                        'nama_lengkap' => 'Istri Kedua',
                        'tempat_lahir' => 'Palu',
                        'tanggal_lahir' => '1988-01-10',
                        'jenis_kelamin' => 'P',
                        'agama' => 'Islam',
                        'status_perkawinan' => 'kawin',
                        'hubungan_keluarga' => 'istri',
                    ],
                ],
            ])
            ->assertSessionHasErrors('anggota.2.hubungan_keluarga');

        // 2. Buat KK sah dengan 1 Kepala Keluarga aktif, 1 Istri aktif, dan 1 Anak aktif
        $kk = KartuKeluarga::factory()->create(['nomor_kk' => '7203080101269009']);

        $suami = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001809091',
            'nama_lengkap' => 'Suami Aktif',
            'tanggal_lahir' => '1980-01-10',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $istri = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203085001849092',
            'nama_lengkap' => 'Istri Aktif',
            'tanggal_lahir' => '1984-01-10',
            'jenis_kelamin' => 'P',
            'hubungan_keluarga' => 'istri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $anak = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001059093',
            'nama_lengkap' => 'Anak Aktif',
            'tanggal_lahir' => '2005-01-10',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 3. Tambah penduduk baru sebagai Kepala Keluarga / Istri aktif di KK yang sudah punya -> DITOLAK
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203081001909094',
                'nama_lengkap' => 'Calon Kepala Ganda',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '1990-01-10',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
            ])
            ->assertSessionHasErrors('hubungan_keluarga');

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203085001929095',
                'nama_lengkap' => 'Calon Istri Ganda',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '1992-01-10',
                'jenis_kelamin' => 'P',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'istri',
            ])
            ->assertSessionHasErrors('hubungan_keluarga');

        // 4. Ubah Anak menjadi Kepala Keluarga atau Istri saat sudah ada pemegang aktif -> DITOLAK
        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.penduduk.update', $anak), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => $anak->nik,
                'nama_lengkap' => $anak->nama_lengkap,
                'tempat_lahir' => $anak->tempat_lahir,
                'tanggal_lahir' => '2005-01-10',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'belum_kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
            ])
            ->assertSessionHasErrors('hubungan_keluarga');

        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.penduduk.update', $anak), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => $anak->nik,
                'nama_lengkap' => $anak->nama_lengkap,
                'tempat_lahir' => $anak->tempat_lahir,
                'tanggal_lahir' => '2005-01-10',
                'jenis_kelamin' => 'P',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'istri',
            ])
            ->assertSessionHasErrors('hubungan_keluarga');

        // Edit biodata Kepala Keluarga sendiri tetap BERHASIL
        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.penduduk.update', $suami), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => $suami->nik,
                'nama_lengkap' => 'Suami Aktif Diperbarui',
                'tempat_lahir' => $suami->tempat_lahir,
                'tanggal_lahir' => '1980-01-10',
                'jenis_kelamin' => 'L',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
            ])
            ->assertSessionHasNoErrors();

        // 5. Mutasi Kepala Keluarga (Suami) -> Pindah Keluar, lalu angkat Istri menjadi Kepala Keluarga baru -> BERHASIL
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $suami), [
                'status_kependudukan' => StatusKependudukan::PindahKeluar->value,
                'tanggal_mutasi' => '2026-04-01',
                'catatan_mutasi' => 'Pindah kerja ke luar kota',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.penduduk.update', $istri), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => $istri->nik,
                'nama_lengkap' => $istri->nama_lengkap,
                'tempat_lahir' => $istri->tempat_lahir,
                'tanggal_lahir' => '1984-01-10',
                'jenis_kelamin' => 'P',
                'agama' => 'Islam',
                'status_perkawinan' => 'kawin',
                'hubungan_keluarga' => 'kepala_keluarga',
            ])
            ->assertSessionHasNoErrors();

        // Header KK & relasi kepalaKeluarga() wajib memprioritaskan Kepala Keluarga AKTIF (Istri) dan warning hilang
        $this->actingAs($this->operator)
            ->getJson(route('panel.kependudukan.kk.show', $kk))
            ->assertOk()
            ->assertJsonPath('data.kepala_keluarga.id', $istri->id)
            ->assertJsonPath('data.kepala_keluarga.status_kependudukan', 'aktif')
            ->assertJsonPath('data.perlu_update_kepala_keluarga', false);

        $this->assertSame($istri->id, $kk->fresh()->kepalaKeluarga?->id);

        // 6. Percobaan reaktivasi Suami (mantan Kepala Keluarga) kembali ke Aktif saat Istri sudah Kepala Keluarga aktif -> DITOLAK
        $this->actingAs($this->operator)
            ->patch(route('panel.kependudukan.penduduk.mutasi', $suami), [
                'status_kependudukan' => StatusKependudukan::Aktif->value,
                'tanggal_mutasi' => '2026-04-10',
                'catatan_mutasi' => 'Kembali ke desa',
            ])
            ->assertSessionHasErrors('status_kependudukan');

        $this->assertSame(StatusKependudukan::PindahKeluar, $suami->fresh()->status_kependudukan);
    }

    public function test_individu_tab_supports_age_range_marital_bpjs_kip_pip_filters_and_sorting(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101267777',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);

        // 1. Balita (3 tahun) — nama 'Ahmad', belum_kawin, BPJS null, KIP/PIP null
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001237701',
            'nama_lengkap' => 'Ahmad Balita',
            'tanggal_lahir' => now()->subYears(3)->toDateString(),
            'jenis_kelamin' => 'L',
            'status_perkawinan' => 'belum_kawin',
            'hubungan_keluarga' => 'anak',
            'jenis_bpjs' => null,
            'peserta_kip_pip' => null,
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 2. Remaja (tepat 17 tahun hari ini) — nama 'Bunga', belum_kawin, BPJS typo 'Pemerintahan', PIP
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203085001097702',
            'nama_lengkap' => 'Bunga Remaja',
            'tanggal_lahir' => now()->subYears(17)->toDateString(),
            'jenis_kelamin' => 'P',
            'status_perkawinan' => 'belum_kawin',
            'hubungan_keluarga' => 'anak',
            'jenis_bpjs' => 'Pemerintahan',
            'peserta_kip_pip' => 'PIP',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 3. Lansia (65 tahun) — nama 'Zainal', cerai_mati, BPJS 'Mandiri', KIP/PIP 'Tidak'
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001617703',
            'nama_lengkap' => 'Zainal Lansia',
            'tanggal_lahir' => now()->subYears(65)->toDateString(),
            'jenis_kelamin' => 'L',
            'status_perkawinan' => 'cerai_mati',
            'hubungan_keluarga' => 'kepala_keluarga',
            'jenis_bpjs' => 'Mandiri',
            'peserta_kip_pip' => 'Tidak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // Filter Range Usia 17..30 (Bunga tepat 17 tahun hari ini wajib masuk, Balita & Lansia tidak)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['tab' => 'individu', 'usia_min' => 17, 'usia_max' => 30]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('penduduk.data', 1)
                ->where('penduduk.data.0.nama_lengkap', 'Bunga Remaja')
            );

        // Filter Lansia (usia_min = 60) + status_perkawinan = cerai_mati -> hanya Zainal Lansia
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'tab' => 'individu',
                'usia_min' => 60,
                'status_perkawinan' => 'cerai_mati',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('penduduk.data', 1)
                ->where('penduduk.data.0.nama_lengkap', 'Zainal Lansia')
            );

        // Filter BPJS Pemerintah (mencocokkan variasi 'Pemerintahan') & KIP/PIP = 'pip' -> Bunga Remaja
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'tab' => 'individu',
                'jenis_bpjs' => 'pemerintah',
                'peserta_kip_pip' => 'pip',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('penduduk.data', 1)
                ->where('penduduk.data.0.nama_lengkap', 'Bunga Remaja')
            );

        // Filter BPJS Tidak Ada / Belum Terdata -> Ahmad Balita (null)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'tab' => 'individu',
                'jenis_bpjs' => 'tidak_ada',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('penduduk.data', 1)
                ->where('penduduk.data.0.nama_lengkap', 'Ahmad Balita')
            );

        // Sortir Nama Z-A -> Zainal, Bunga, Ahmad
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['tab' => 'individu', 'sort' => 'nama_desc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('penduduk.data.0.nama_lengkap', 'Zainal Lansia')
                ->where('penduduk.data.1.nama_lengkap', 'Bunga Remaja')
                ->where('penduduk.data.2.nama_lengkap', 'Ahmad Balita')
            );

        // Sortir Usia Termuda -> Ahmad (3), Bunga (17), Zainal (65)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['tab' => 'individu', 'sort' => 'usia_termuda']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('penduduk.data.0.nama_lengkap', 'Ahmad Balita')
                ->where('penduduk.data.2.nama_lengkap', 'Zainal Lansia')
            );

        // Sortir Usia Tertua -> Zainal (65), Bunga (17), Ahmad (3)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['tab' => 'individu', 'sort' => 'usia_tertua']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('penduduk.data.0.nama_lengkap', 'Zainal Lansia')
                ->where('penduduk.data.2.nama_lengkap', 'Ahmad Balita')
            );
    }

    public function test_penduduk_options_normalizer_dan_validasi_opsi_standar_pada_store_dan_update(): void
    {
        // 1. Uji normalizer typo & variasi lama
        $this->assertSame('Tamat SD/Sederajat', PendudukOptions::normalizePendidikan('Tamat SD/Sederajad'));
        $this->assertSame('SLTP/Sederajat', PendudukOptions::normalizePendidikan('Sedang SLTA/Sederajad'));
        $this->assertSame('SLTA/Sederajat', PendudukOptions::normalizePendidikan('Sedang S1'));
        $this->assertSame('Diploma IV/Strata I', PendudukOptions::normalizePendidikan('Tamat s1'));
        $this->assertSame('Tidak/Belum Sekolah', PendudukOptions::normalizePendidikan('Blum skolah'));
        $this->assertSame('Tamat SD/Sederajat', PendudukOptions::normalizePendidikan('Sedang Bersekolah', '2 SMP'));
        $this->assertSame('Tidak/Belum Sekolah', PendudukOptions::normalizePendidikan('Sedang Bersekolah', null, now()->subYears(3)->toDateString()));
        $this->assertNull(PendudukOptions::normalizePendidikan('Sedang Bersekolah', null, now()->subYears(18)->toDateString()));
        $this->assertSame('SLTA/Sederajat', PendudukOptions::derivePendidikanFromKelas('Kuliah'));

        $this->assertSame('1 SMA/SMK', PendudukOptions::normalizeKelasSekolah('1 SMA'));
        $this->assertSame('Kuliah', PendudukOptions::normalizeKelasSekolah('Semeseter Akhir'));
        $this->assertSame('TK', PendudukOptions::normalizeKelasSekolah('B TK'));
        $this->assertSame('PAUD', PendudukOptions::normalizeKelasSekolah('Paud'));

        $this->assertSame('Belum/Tidak Bekerja', PendudukOptions::normalizePekerjaan('B.bkrja'));
        $this->assertSame('Mengurus Rumah Tangga', PendudukOptions::normalizePekerjaan('U R T'));
        $this->assertSame('Petani/Pekebun', PendudukOptions::normalizePekerjaan('Petani/Peekebun'));
        $this->assertSame('Guru Mengaji', PendudukOptions::normalizePekerjaan('Guru Mengaji'));
        $this->assertSame('Masamba', PendudukOptions::normalizeSuku('Masamba'));

        $this->assertSame('Pemerintah', PendudukOptions::normalizeJenisBpjs('Pemerintahan'));
        $this->assertSame('Ketenagakerjaan', PendudukOptions::normalizeJenisBpjs('Ketenagakerjaan dan Mandiri'));
        $this->assertNull(PendudukOptions::normalizeJenisBpjs('kelapa 70, salat 200, pala 10, pisang 20'));
        $this->assertSame('KIP Kuliah', PendudukOptions::normalizePesertaKipPip('kip kuliah'));

        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269101',
            'dusun' => 'Dusun I',
        ]);

        // 2. Store menolak opsi tidak valid pada agama, pendidikan, kelas_sekolah, jenis_bpjs
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203080101999101',
                'nama_lengkap' => 'Uji Validasi Opsi',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '2004-05-01',
                'jenis_kelamin' => 'L',
                'agama' => 'Agama Tidak Dikenal',
                'pendidikan' => 'Jenjang Tidak Dikenal',
                'kelas_sekolah' => 'Kelas Tidak Dikenal',
                'jenis_bpjs' => 'Asuransi Tidak Dikenal',
                'status_perkawinan' => 'belum_kawin',
                'hubungan_keluarga' => 'anak',
            ])
            ->assertSessionHasErrors(['agama', 'pendidikan', 'kelas_sekolah', 'jenis_bpjs']);

        // 3. Store menerima opsi standar baru (Ketenagakerjaan, KIP Kuliah, Kuliah, Kepercayaan) + normalisasi alias + pekerjaan/suku kustom
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.penduduk.store'), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203080101999102',
                'nama_lengkap' => 'Mahasiswa Kustom',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '2005-05-01',
                'jenis_kelamin' => 'P',
                'agama' => 'Kristen',
                'suku' => 'Masamba',
                'pendidikan' => 'Tamat SLTA/Sederajad',
                'kelas_sekolah' => 'Kuliah',
                'peserta_kip_pip' => 'KIP Kuliah',
                'pekerjaan' => 'Guru Mengaji',
                'jenis_bpjs' => 'Ketenagakerjaan',
                'status_perkawinan' => 'belum_kawin',
                'hubungan_keluarga' => 'anak',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $saved = Penduduk::where('nik', '7203080101999102')->firstOrFail();
        $this->assertSame('Kristen', $saved->agama);
        $this->assertSame('SLTA/Sederajat', $saved->pendidikan);
        $this->assertSame('Kuliah', $saved->kelas_sekolah);
        $this->assertSame('KIP Kuliah', $saved->peserta_kip_pip);
        $this->assertSame('Ketenagakerjaan', $saved->jenis_bpjs);
        $this->assertSame('Guru Mengaji', $saved->pekerjaan);
        $this->assertSame('Masamba', $saved->suku);

        // 4. Update menormalisasi alias kelas '1 SMA' -> '1 SMA/SMK' & 'Pemerintahan' -> 'Pemerintah'
        $this->actingAs($this->operator)
            ->put(route('panel.kependudukan.penduduk.update', $saved), [
                'kartu_keluarga_id' => $kk->id,
                'nik' => '7203080101999102',
                'nama_lengkap' => 'Mahasiswa Kustom',
                'tempat_lahir' => 'Donggala',
                'tanggal_lahir' => '2005-05-01',
                'jenis_kelamin' => 'P',
                'agama' => 'Islam',
                'suku' => 'Kaili',
                'pendidikan' => 'SLTP/Sederajat',
                'kelas_sekolah' => '1 SMA',
                'peserta_kip_pip' => 'PIP',
                'pekerjaan' => 'Pelajar/Mahasiswa',
                'jenis_bpjs' => 'Pemerintahan',
                'status_perkawinan' => 'belum_kawin',
                'hubungan_keluarga' => 'anak',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $saved->refresh();
        $this->assertSame('1 SMA/SMK', $saved->kelas_sekolah);
        $this->assertSame('Pemerintah', $saved->jenis_bpjs);
    }

    public function test_kk_tab_supports_housing_usaha_filters_sorting_and_normalizer(): void
    {
        // 1. Uji normalizer typo hunian KartuKeluargaOptions
        $this->assertSame('Milik Sendiri', KartuKeluargaOptions::normalizeStatusKepemilikanRumah('Milik Sendir'));
        $this->assertSame('Milik Sendiri', KartuKeluargaOptions::normalizeStatusKepemilikanRumah('Milik endiri'));
        $this->assertSame('Menumpang', KartuKeluargaOptions::normalizeStatusKepemilikanRumah('Numpang Tinggal'));
        $this->assertSame('Menumpang', KartuKeluargaOptions::normalizeStatusKepemilikanRumah('Mnumpang'));
        $this->assertSame('Permanen', KartuKeluargaOptions::normalizeKondisiRumah('prmanen'));
        $this->assertSame('Semi Permanen', KartuKeluargaOptions::normalizeKondisiRumah('Sem9 permsnen'));
        $this->assertSame('Rumah Kayu', KartuKeluargaOptions::normalizeKondisiRumah('kayu'));
        $this->assertSame('Rumah Kayu', KartuKeluargaOptions::normalizeKondisiRumah('Rumah kaytu'));
        $this->assertSame('Rumah Panggung', KartuKeluargaOptions::normalizeKondisiRumah('Panggung/Kayu'));
        $this->assertSame('Baik', KartuKeluargaOptions::normalizeKondisiRumah('Baik'));
        $this->assertSame('Ada', KartuKeluargaOptions::normalizeKamarMandi('ya'));
        $this->assertSame('Tidak Ada', KartuKeluargaOptions::normalizeKamarMandi('Tdak ada'));

        // 2. Siapkan 3 KK dengan profil hunian, usaha, & jumlah anggota berbeda
        // KK A: 3 anggota aktif, Milik Sendiri, Permanen, Ada kamar mandi, Punya usaha, Kepala: Zainal
        $kkA = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269201',
            'dusun' => 'Dusun I',
            'status_kepemilikan_rumah' => 'Milik Sendiri',
            'kondisi_rumah' => 'Permanen',
            'kamar_mandi' => 'Ada',
            'kepemilikan_usaha' => 'Kios Sembako',
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkA->id,
            'nama_lengkap' => 'Zainal Kepala',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkA->id,
            'nama_lengkap' => 'Istri Zainal',
            'hubungan_keluarga' => 'istri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkA->id,
            'nama_lengkap' => 'Anak Zainal',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // KK B: 1 anggota aktif, Menumpang, Baik (data lama), Tidak Ada kamar mandi, Tidak punya usaha, Kepala: Ahmad
        $kkB = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269202',
            'dusun' => 'Dusun I',
            'status_kepemilikan_rumah' => 'Menumpang',
            'kondisi_rumah' => 'Baik',
            'kamar_mandi' => 'Tidak Ada',
            'kepemilikan_usaha' => null,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkB->id,
            'nama_lengkap' => 'Ahmad Kepala',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // KK C: 2 anggota aktif, hunian belum terdata, usaha '-', Kepala: Budi
        $kkC = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269203',
            'dusun' => 'Dusun II',
            'status_kepemilikan_rumah' => null,
            'kondisi_rumah' => null,
            'kamar_mandi' => null,
            'kepemilikan_usaha' => '-',
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkC->id,
            'nama_lengkap' => 'Budi Kepala',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkC->id,
            'nama_lengkap' => 'Anak Budi',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // Filter kepemilikan rumah + kondisi + kamar mandi + usaha -> hanya KK A
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'status_kepemilikan_rumah' => 'milik_sendiri',
                'kondisi_rumah' => 'permanen',
                'kamar_mandi' => 'ada',
                'kepemilikan_usaha' => 'punya',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269201')
            );

        // Filter kondisi_rumah = baik & kamar_mandi = tidak_ada & kepemilikan_usaha = tidak_punya -> KK B
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'kondisi_rumah' => 'baik',
                'kamar_mandi' => 'tidak_ada',
                'kepemilikan_usaha' => 'tidak_punya',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269202')
            );

        // Filter belum_terdata -> KK C
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', [
                'status_kepemilikan_rumah' => 'belum_terdata',
                'kondisi_rumah' => 'belum_terdata',
                'kamar_mandi' => 'belum_terdata',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('kartu_keluarga.data', 1)
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269203')
            );

        // Urutkan Anggota Terbanyak -> KK A (3), KK C (2), KK B (1)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['sort_kk' => 'anggota_terbanyak']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269201')
                ->where('kartu_keluarga.data.1.nomor_kk', '7203080101269203')
                ->where('kartu_keluarga.data.2.nomor_kk', '7203080101269202')
            );

        // Urutkan Anggota Tersedikit -> KK B (1), KK C (2), KK A (3)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['sort_kk' => 'anggota_tersedikit']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269202')
                ->where('kartu_keluarga.data.2.nomor_kk', '7203080101269201')
            );

        // Urutkan Nama Kepala A-Z -> Ahmad (KK B), Budi (KK C), Zainal (KK A)
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.index', ['sort_kk' => 'nama_kepala_asc']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('kartu_keluarga.data.0.nomor_kk', '7203080101269202')
                ->where('kartu_keluarga.data.1.nomor_kk', '7203080101269203')
                ->where('kartu_keluarga.data.2.nomor_kk', '7203080101269201')
            );
    }
}
