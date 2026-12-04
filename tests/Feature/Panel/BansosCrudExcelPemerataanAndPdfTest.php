<?php

namespace Tests\Feature\Panel;

use App\Enums\JenisBansos;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PenerimaBansos;
use App\Models\ProfilDesa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BansosCrudExcelPemerataanAndPdfTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operatorPelayanan()->create([
            'is_active' => true,
        ]);

        $this->kades = User::factory()->kepalaDesa()->create([
            'is_active' => true,
        ]);

        ProfilDesa::create([
            'id' => 1,
            'nama_desa' => 'Tamarenja',
            'kecamatan' => 'Sindue Tobata',
            'kabupaten' => 'Donggala',
            'provinsi' => 'Sulawesi Tengah',
            'alamat_kantor' => 'Jl. Trans Palu - Sabang',
            'kode_desa_surat' => 'PEMDES-TMR',
            'nama_kepala_desa' => 'Moh. Rizal, S.Sos',
            'nama_sekdes' => 'Irfan, S.AP',
            'tahun_anggaran_aktif' => 2026,
            'daftar_dusun' => ['Dusun I', 'Dusun II', 'Dusun III'],
        ]);
    }

    #[Test]
    public function menolak_bansos_baru_bagi_warga_wafat_atau_pindah_dan_mencatat_penerima_aktif_dengan_akurat(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);

        $wargaAktifDesil1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $wargaWafat = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'status_kependudukan' => StatusKependudukan::MeninggalDunia,
        ]);

        $wargaPindah = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'status_kependudukan' => StatusKependudukan::PindahKeluar,
        ]);

        // 1. Warga wafat ditolak
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $wargaWafat->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertSessionHasErrors('penduduk_id');

        // 2. Warga pindah ditolak
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $wargaPindah->id,
                'jenis_bantuan' => JenisBansos::Pkh->value,
                'bentuk_nominal' => 'Rp 500.000 / Tahap',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertSessionHasErrors('penduduk_id');

        // 3. Warga aktif Desil 1 berhasil disimpan dan status kesejahteraan dibaca langsung dari relasi KK
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $wargaAktifDesil1->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
                'keterangan' => 'Penyaluran Balai Desa',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $bansos = PenerimaBansos::query()->with('penduduk.kartuKeluarga')->where('penduduk_id', $wargaAktifDesil1->id)->firstOrFail();
        $this->assertSame(StatusKesejahteraan::DtsenDesil1, $bansos->penduduk->status_kesejahteraan);
        $this->assertTrue(PenerimaBansos::query()->aktif()->whereKey($bansos->id)->exists());
    }

    #[Test]
    public function ketepatan_filter_pemerataan_kk_dan_mode_individu_mengecualikan_kk_yang_sudah_menerima(): void
    {
        // KK 1: Kepala keluarga sudah menerima BLT-DD di 2026 -> Istri & Anak Desil 1 di KK 1 TIDAK BOLEH muncul di Pemerataan KK
        $kk1 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101200001',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $kepalaKk1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nama_lengkap' => 'Kepala KK Satu',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        $istriKk1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nama_lengkap' => 'Istri KK Satu',
            'hubungan_keluarga' => 'istri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        $anakKk1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nama_lengkap' => 'Anak KK Satu',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        PenerimaBansos::create([
            'penduduk_id' => $kepalaKk1->id,
            'jenis_bantuan' => JenisBansos::BltDd,
            'bentuk_nominal' => 'Rp 300.000',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // KK 2: Memiliki catatan penerima_bansos di tahun 2026 -> Tetap dikecualikan di tahun 2026
        $kk2 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101200002',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2,
        ]);
        $kepalaKk2 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk2->id,
            'nama_lengkap' => 'Kepala KK Dua Sudah Terima',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        PenerimaBansos::create([
            'penduduk_id' => $kepalaKk2->id,
            'jenis_bantuan' => JenisBansos::Pkh,
            'bentuk_nominal' => 'Rp 500.000',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // KK 3: Desil 3, belum menerima bantuan apa pun di tahun 2026 (hanya pernah di tahun 2025) -> WAJIB MUNCUL di Pemerataan KK
        $kk3 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101200003',
            'dusun' => 'Dusun II',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil34,
        ]);
        $kepalaKk3 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk3->id,
            'nama_lengkap' => 'Kepala KK Tiga Belum Terima',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        PenerimaBansos::create([
            'penduduk_id' => $kepalaKk3->id,
            'jenis_bantuan' => JenisBansos::Bpnt,
            'bentuk_nominal' => 'Beras 10 Kg',
            'tahun_anggaran' => 2025,
            'tahap_penyaluran' => 'Tahap IV',
            'created_by' => $this->operator->id,
        ]);

        // KK 4: Non-prioritas (Mampu) -> TIDAK BOLEH muncul
        $kk4 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101200004',
            'dusun' => 'Dusun III',
            'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk4->id,
            'nama_lengkap' => 'Kepala KK Empat Mampu',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $response = $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos?tahun=2026');

        $response->assertOk();
        $props = $response->viewData('page')['props'];

        // Mode Berbasis KK: Hanya KK 3 yang boleh muncul! KK 1 (anak/istri), KK 2 (graduasi 2026), dan KK 4 (non_prioritas) dikecualikan.
        $pemerataanKk = collect($props['pemerataan_kk']);
        $this->assertCount(1, $pemerataanKk);
        $this->assertSame('7203080101200003', $pemerataanKk->first()['nomor_kk']);
        $this->assertSame('Kepala KK Tiga Belum Terima', $pemerataanKk->first()['nama_kepala_keluarga']);

        // Mode Per Individu: Istri KK 1, Anak KK 1, dan Kepala KK 3 belum punya baris penerima_bansos pribadi di 2026,
        // sedangkan Kepala KK 1 dan Kepala KK 2 (graduasi) sudah punya baris di 2026.
        $pemerataanIndividu = collect($props['pemerataan_individu']);
        $individuIds = $pemerataanIndividu->pluck('penduduk_id')->all();

        $this->assertContains($istriKk1->id, $individuIds);
        $this->assertContains($anakKk1->id, $individuIds);
        $this->assertContains($kepalaKk3->id, $individuIds);
        $this->assertNotContains($kepalaKk1->id, $individuIds);
        $this->assertNotContains($kepalaKk2->id, $individuIds);
    }

    #[Test]
    public function import_excel_mengizinkan_baris_duplikat_satu_kk_atau_nik_sama_dan_tetap_menolak_warga_wafat(): void
    {
        Storage::fake('private');

        $kk = KartuKeluarga::factory()->create([
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $warga1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081111110001',
            'nama_lengkap' => 'Warga Satu Aktif',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        $warga2 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081111110002',
            'nama_lengkap' => 'Warga Dua Satu KK',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        $wargaWafat = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081111110003',
            'nama_lengkap' => 'Warga Tiga Wafat',
            'status_kependudukan' => StatusKependudukan::MeninggalDunia,
        ]);

        // Buat baris soft-deleted untuk warga2 pada (blt_dd, 2026, Tahap I) -> tidak boleh menghalangi import baru
        $trashedRecord = PenerimaBansos::create([
            'penduduk_id' => $warga2->id,
            'jenis_bantuan' => JenisBansos::BltDd,
            'bentuk_nominal' => 'Rp 300.000',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);
        $trashedRecord->delete();
        $this->assertSoftDeleted('penerima_bansos', ['id' => $trashedRecord->id]);

        // Buat CSV dengan:
        // Baris 2: warga1 (blt_dd, dengan tanda kutip tunggal di depan NIK)
        // Baris 3: warga2 (1 KK yang sama dengan warga1, program sama blt_dd 2026 Tahap I -> DIIZINKAN)
        // Baris 4: wargaWafat (gagal validasi karena wafat)
        $csvContent = implode("\n", [
            'nik,nama_lengkap,jenis_bantuan,bentuk_nominal,tahun_anggaran,tahap_penyaluran,keterangan',
            "'7203081111110001,Warga Satu Aktif,blt_dd,Rp 300.000 / Bulan,2026,Tahap I,BLT Tahap I",
            '7203081111110002,Warga Dua Satu KK,blt_dd,Rp 900.000 / Triwulan,2026,Tahap I,Satu KK Diizinkan',
            '7203081111110003,Warga Tiga Wafat,bpnt,Beras 10 Kg,2026,Tahap I,Harus ditolak',
        ]);

        $file = UploadedFile::fake()->createWithContent('import_bansos.csv', $csvContent);

        $response = $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos/import-excel', [
                'file' => $file,
                'tahun_anggaran' => 2026,
            ]);

        $response->assertRedirect();
        $summary = session('import_summary');
        $this->assertSame(2, $summary['berhasil']);
        $this->assertSame(2, $summary['ditambahkan']);
        $this->assertSame(1, $summary['gagal']);

        // Pastikan kedua anggota 1 KK berhasil masuk sebagai baris aktif
        $this->assertSame(
            1,
            PenerimaBansos::query()->where('penduduk_id', $warga1->id)->where('jenis_bantuan', JenisBansos::BltDd)->count()
        );
        $this->assertSame(
            1,
            PenerimaBansos::query()->where('penduduk_id', $warga2->id)->where('jenis_bantuan', JenisBansos::BltDd)->count()
        );

        // Unggah ulang file yang sama -> diizinkan menambah baris duplikat baru tanpa error
        $fileRepeat = UploadedFile::fake()->createWithContent('import_bansos_repeat.csv', $csvContent);
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos/import-excel', [
                'file' => $fileRepeat,
                'tahun_anggaran' => 2026,
            ])
            ->assertRedirect();

        $repeatSummary = session('import_summary');
        $this->assertSame(2, $repeatSummary['berhasil']);
        $this->assertSame(2, $repeatSummary['ditambahkan']);
        $this->assertSame(
            2,
            PenerimaBansos::query()->where('penduduk_id', $warga1->id)->where('jenis_bantuan', JenisBansos::BltDd)->count()
        );
        $this->assertSame(
            2,
            PenerimaBansos::query()->where('penduduk_id', $warga2->id)->where('jenis_bantuan', JenisBansos::BltDd)->count()
        );
    }

    #[Test]
    public function export_excel_cetak_pdf_f4_landscape_dan_proteksi_rbac_kepala_desa(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $warga = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Siti Rahmawati',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $bansos = PenerimaBansos::create([
            'penduduk_id' => $warga->id,
            'jenis_bantuan' => JenisBansos::BltDd,
            'bentuk_nominal' => 'Rp 300.000 / Bulan',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // 1. Operator dapat mengunduh Template Excel & Export Excel
        $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos/template-excel')
            ->assertOk();

        $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos/export-excel?tahun=2026&jenis_bantuan=blt_dd')
            ->assertOk();

        // 2. Operator & Kepala Desa dapat mengunduh PDF Daftar Hadir & Tanda Terima F4 Landscape (pilihan logo kabupaten / garuda)
        $pdfOp = $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos/cetak-pdf?tahun=2026&logo_kop=kabupaten');
        $pdfOp->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfOp->headers->get('Content-Type'));

        $pdfKades = $this->actingAs($this->kades)
            ->get('/panel/sosial/bansos/cetak-pdf?tahun=2026&logo_kop=garuda');
        $pdfKades->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfKades->headers->get('Content-Type'));

        // 3. Kepala Desa ditolak (403) pada seluruh rute tulis / import / export Excel
        $this->actingAs($this->kades)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $warga->id,
                'jenis_bantuan' => JenisBansos::Pkh->value,
                'bentuk_nominal' => 'Rp 500.000',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->put("/panel/sosial/bansos/{$bansos->id}", [
                'penduduk_id' => $warga->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 400.000',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->delete("/panel/sosial/bansos/{$bansos->id}")
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->get('/panel/sosial/bansos/export-excel')
            ->assertForbidden();
    }

    #[Test]
    public function mengizinkan_bantuan_ganda_satu_kk_dan_duplikat_nik_program_tahap_sama(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101990001',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);

        $suami = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Budi Suami',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $istri = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Siti Istri',
            'hubungan_keluarga' => 'istri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 1. Daftarkan suami untuk BLT-DD 2026 Tahap I -> Berhasil
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $suami->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 2. Daftarkan istri untuk BLT-DD 2026 Tahap I (program sama, 1 KK) -> DIIZINKAN
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $istri->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // 3. Daftarkan lagi suami pada program, tahun & tahap yang sama persis -> DIIZINKAN sebagai baris baru
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $suami->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(2, PenerimaBansos::query()->where('penduduk_id', $suami->id)->count());
        $this->assertSame(1, PenerimaBansos::query()->where('penduduk_id', $istri->id)->count());

        // 4. Input batch berisi NIK sama & 1 KK sekaligus -> DIIZINKAN semua
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_ids' => [$suami->id, $suami->id, $istri->id],
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(4, PenerimaBansos::query()->where('penduduk_id', $suami->id)->count());
        $this->assertSame(2, PenerimaBansos::query()->where('penduduk_id', $istri->id)->count());

        // 5. Edit 1 data suami untuk ganti nominal walau ada baris kembar -> Harus berhasil
        $bansosSuami = PenerimaBansos::query()->where('penduduk_id', $suami->id)->firstOrFail();
        $this->actingAs($this->operator)
            ->put("/panel/sosial/bansos/{$bansosSuami->id}", [
                'penduduk_id' => $suami->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 600.000 / 2 Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame('Rp 600.000 / 2 Bulan', $bansosSuami->fresh()->bentuk_nominal);
    }

    #[Test]
    public function pencatatan_tiga_kategori_bansos_mengizinkan_lebih_dari_satu_anggota_kk_pada_bansos_perorangan_dan_mewajibkan_nama_kelompok_pada_bantuan_kelompok(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101990088',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2,
        ]);

        $kepala = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Ahmad Petani',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $anak1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Rina Anak Pertama',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $anak2 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nama_lengkap' => 'Dodi Anak Kedua',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 1. Kategori Perorangan (PIP): Anak 1 & Anak 2 dalam 1 KK yang sama BOLEH sama-sama menerima PIP aktif
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $anak1->id,
                'jenis_bantuan' => JenisBansos::Pip->value,
                'bentuk_nominal' => 'Rp 450.000 / Tahun',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $anak2->id,
                'jenis_bantuan' => JenisBansos::Pip->value,
                'bentuk_nominal' => 'Rp 1.000.000 / Tahun',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $pipAnak1 = PenerimaBansos::query()
            ->where('penduduk_id', $anak1->id)
            ->where('jenis_bantuan', JenisBansos::Pip->value)
            ->firstOrFail();
        $this->assertSame('perorangan', $pipAnak1->kategori_bantuan);

        // 2. Kategori Kelompok (Bantuan Kelompok Tani): Tanpa nama_kelompok harus gagal validasi
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $kepala->id,
                'jenis_bantuan' => JenisBansos::BantuanKelompokTani->value,
                'nama_kelompok' => '',
                'bentuk_nominal' => 'Bibit Jagung & Pupuk NPK',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertSessionHasErrors('nama_kelompok');

        // Dengan nama_kelompok berhasil disimpan dengan kategori_bantuan = 'kelompok'
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $kepala->id,
                'jenis_bantuan' => JenisBansos::BantuanKelompokTani->value,
                'nama_kelompok' => 'Kelompok Tani Harapan Makmur',
                'bentuk_nominal' => 'Bibit Jagung & Pupuk NPK',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $poktanRecord = PenerimaBansos::query()
            ->where('penduduk_id', $kepala->id)
            ->where('jenis_bantuan', JenisBansos::BantuanKelompokTani->value)
            ->firstOrFail();
        $this->assertSame('kelompok', $poktanRecord->kategori_bantuan);
        $this->assertSame('Kelompok Tani Harapan Makmur', $poktanRecord->nama_kelompok);

        // 3. Cetak PDF dengan filter kategori_bantuan=kelompok
        $pdfKelompok = $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos/cetak-pdf?tahun=2026&kategori_bantuan=kelompok');
        $pdfKelompok->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfKelompok->headers->get('Content-Type'));
    }

    #[Test]
    public function input_banyak_penerima_sekaligus_mewajibkan_nik_desil_1_sampai_5_dan_mengizinkan_input_ulang_nik(): void
    {
        $kk1 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101880001',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $kk2 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101880002',
            'dusun' => 'Dusun II',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil5,
        ]);
        $kk3 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101880003',
            'dusun' => 'Dusun III',
            'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas,
        ]);

        $wargaDesil1 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nik' => '7203081205990001',
            'nama_lengkap' => 'Warga Batch Desil Satu',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $wargaDesil5 = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk2->id,
            'nik' => '7203081205990005',
            'nama_lengkap' => 'Warga Batch Desil Lima',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $wargaMampu = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk3->id,
            'nik' => '7203081205990009',
            'nama_lengkap' => 'Warga Batch Non Prioritas',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 1. Endpoint cari-nik dengan filter Desil 1-5 hanya mengembalikan warga Desil 1 & Desil 5
        $searchRes = $this->actingAs($this->operator)
            ->getJson('/panel/kependudukan/cari-nik?q=Warga%20Batch&status_kesejahteraan=dtsen_desil_1,dtsen_desil_2,dtsen_desil_3,dtsen_desil_4,dtsen_desil_5');
        $searchRes->assertOk();
        $returnedNiks = collect($searchRes->json('data'))->pluck('nik')->all();
        $this->assertContains('7203081205990001', $returnedNiks);
        $this->assertContains('7203081205990005', $returnedNiks);
        $this->assertNotContains('7203081205990009', $returnedNiks);

        // 2. Submit batch dengan warga NonPrioritas (bukan Desil 1-5) -> DITOLAK
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_ids' => [$wargaDesil1->id, $wargaMampu->id],
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertSessionHasErrors('penduduk_id');

        // 3. Submit batch 2 warga Desil 1 & Desil 5 sekaligus -> BERHASIL menyimpan keduanya
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_ids' => [$wargaDesil1->id, $wargaDesil5->id],
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penerima_bansos', [
            'penduduk_id' => $wargaDesil1->id,
            'jenis_bantuan' => JenisBansos::BltDd->value,
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
        ]);
        $this->assertDatabaseHas('penerima_bansos', [
            'penduduk_id' => $wargaDesil5->id,
            'jenis_bantuan' => JenisBansos::BltDd->value,
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
        ]);

        // 4. Submit ulang NIK yang sudah menerima bantuan pada program, tahap, & tahun yang sama -> DIIZINKAN sebagai baris baru
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_ids' => [$wargaDesil1->id],
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2026,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            PenerimaBansos::query()
                ->where('penduduk_id', $wargaDesil1->id)
                ->where('jenis_bantuan', JenisBansos::BltDd->value)
                ->where('tahun_anggaran', 2026)
                ->where('tahap_penyaluran', 'Tahap I')
                ->count()
        );
    }

    #[Test]
    public function menolak_tahun_anggaran_tidak_terdaftar_di_master_periode_dan_menyaring_penerima_sesuai_tahun_sesi_navbar(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $warga = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // Siapkan data penerima di tahun 2025 dan tahun 2026
        PenerimaBansos::create([
            'penduduk_id' => $warga->id,
            'jenis_bantuan' => JenisBansos::BltDd,
            'bentuk_nominal' => 'Rp 300.000 / Bulan',
            'tahun_anggaran' => 2025,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);
        PenerimaBansos::create([
            'penduduk_id' => $warga->id,
            'jenis_bantuan' => JenisBansos::Pkh,
            'bentuk_nominal' => 'Rp 500.000 / Tahap',
            'tahun_anggaran' => 2026,
            'tahap_penyaluran' => 'Tahap I',
            'created_by' => $this->operator->id,
        ]);

        // 1. Submit tahun anggaran 2030 yang tidak ada pada tabel master tahun_anggaran -> ditolak
        $this->actingAs($this->operator)
            ->post('/panel/sosial/bansos', [
                'penduduk_id' => $warga->id,
                'jenis_bantuan' => JenisBansos::BltDd->value,
                'bentuk_nominal' => 'Rp 300.000 / Bulan',
                'tahun_anggaran' => 2030,
                'tahap_penyaluran' => 'Tahap I',
            ])
            ->assertSessionHasErrors('tahun_anggaran');

        // 2. Halaman index menyaring penerima sesuai tahun sesi navbar (2026) & shared available_tahun tidak menyuntikkan 2027
        $response = $this->actingAs($this->operator)
            ->get('/panel/sosial/bansos?tahun=2026');

        $response->assertOk();
        $props = $response->viewData('page')['props'];
        $this->assertSame(2026, $props['tahun_anggaran']);
        $this->assertCount(1, $props['penerima_bansos']);
        $this->assertSame(2026, $props['penerima_bansos'][0]['tahun_anggaran']);
        $this->assertSame(1, $props['ringkasan']['total_penerima']);
        $this->assertContains(2026, $props['available_tahun']);
        $this->assertNotContains(2027, $props['available_tahun']);

        // 3. Saat filter sesi navbar beralih ke 2025, tabel & ringkasan hanya memuat data TA 2025
        $response2025 = $this->actingAs($this->operator)
            ->withSession(['filter_tahun' => 2025])
            ->get('/panel/sosial/bansos');

        $response2025->assertOk();
        $props2025 = $response2025->viewData('page')['props'];
        $this->assertSame(2025, $props2025['tahun_anggaran']);
        $this->assertCount(1, $props2025['penerima_bansos']);
        $this->assertSame(2025, $props2025['penerima_bansos'][0]['tahun_anggaran']);
    }
}
