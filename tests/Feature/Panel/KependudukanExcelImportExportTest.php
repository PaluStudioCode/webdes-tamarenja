<?php

namespace Tests\Feature\Panel;

use App\Enums\JenisSurat;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Enums\StatusSuratKeluar;
use App\Exports\IndividuDaftarExport;
use App\Exports\KartuKeluargaHierarkiExport;
use App\Exports\PendudukExport;
use App\Exports\PendudukTemplateExport;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\SuratKeluar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class KependudukanExcelImportExportTest extends TestCase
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

    public function test_operator_can_download_template_and_export_excel_while_kepala_desa_is_forbidden(): void
    {
        $kk1 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260001',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
        ]);
        $kk2 = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260002',
            'dusun' => 'Dusun II',
            'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk1->id,
            'nik' => '7203081205850001',
            'nama_lengkap' => 'Warga Dusun Satu',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk2->id,
            'nik' => '7203081205850002',
            'nama_lengkap' => 'Warga Dusun Dua',
            'status_kependudukan' => StatusKependudukan::PindahKeluar,
        ]);

        // Operator unduh template SIAK
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.template-excel'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=Template_Import_Penduduk_SIAK.xlsx');

        // Operator export Excel dengan filter Dusun & Status
        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'dusun' => 'Dusun I',
                'status_kependudukan' => 'aktif',
                'status_kesejahteraan' => 'dtsen_desil_1',
            ]))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=Data_Penduduk_Tamarenja.xlsx');

        // Kepala Desa ditolak 403 untuk template, export, dan import Excel
        $this->actingAs($this->kades)
            ->get(route('panel.kependudukan.template-excel'))
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->get(route('panel.kependudukan.export-excel'))
            ->assertForbidden();

        $this->actingAs($this->kades)
            ->post(route('panel.kependudukan.import-excel'), [])
            ->assertForbidden();
    }

    public function test_import_excel_handles_new_rows_idempotent_updates_soft_deleted_restoration_single_quotes_excel_serial_dates_and_row_error_summary(): void
    {
        Storage::fake('private');

        // 1. Siapkan 1 warga aktif untuk diuji pembaruan (update) idempoten
        $existingKk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260101',
            'dusun' => 'Dusun I',
            'rt' => '001',
            'rw' => '001',
            'status_kesejahteraan' => StatusKesejahteraan::NonPrioritas,
        ]);
        $existingPenduduk = Penduduk::factory()->create([
            'kartu_keluarga_id' => $existingKk->id,
            'nik' => '7203081001800101',
            'nama_lengkap' => 'Nama Sebelum Update',
            'pekerjaan' => 'Petani',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 2. Siapkan 1 KK & 1 warga yang sudah di-soft-delete untuk diuji pemulihan otomatis (restore withTrashed)
        $trashedKk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260102',
            'dusun' => 'Dusun Lama',
        ]);
        $trashedPenduduk = Penduduk::factory()->create([
            'kartu_keluarga_id' => $trashedKk->id,
            'nik' => '7203082002820102',
            'nama_lengkap' => 'Warga Terhapus Lama',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        $trashedPenduduk->delete();
        $trashedKk->delete();

        $this->assertSoftDeleted('kartu_keluarga', ['id' => $trashedKk->id]);
        $this->assertSoftDeleted('penduduk', ['id' => $trashedPenduduk->id]);

        // Hitung nilai serial tanggal Excel untuk 1990-06-15
        $excelSerialDate = ExcelDate::PHPToExcel(strtotime('1990-06-15 UTC'));

        // 3. Buat berkas .xlsx asli di memori menggunakan PhpSpreadsheet
        $rows = [
            [
                'nomor_kk',
                'dusun',
                'rt',
                'rw',
                'alamat',
                'nik',
                'nama_lengkap',
                'tempat_lahir',
                'tanggal_lahir',
                'jenis_kelamin',
                'agama',
                'pendidikan',
                'pekerjaan',
                'status_perkawinan',
                'hubungan_keluarga',
                'status_kesejahteraan',
                'status_kependudukan',
            ],
            // Baris 2: Baris BARU + kutip tunggal pembuka ('7203...) + spasi tepi + tanggal serial Excel
            [
                "  '7203080101260103  ",
                '  Dusun III  ',
                '1',
                '2',
                'Jl. Poros Desa No. 5',
                " '7203081506900103 ",
                '  Andi Pratama Baru  ',
                'Donggala',
                $excelSerialDate,
                'Laki-laki',
                'Islam',
                'S1',
                'Wiraswasta',
                'Kawin',
                'Kepala Keluarga',
                'Desil 1',
                'Aktif',
            ],
            // Baris 3: Baris UPDATE pada warga aktif yang sudah ada
            [
                '7203080101260101',
                'Dusun I',
                '001',
                '001',
                'Alamat Diperbarui',
                '7203081001800101',
                'Nama Sesudah Update Excel',
                'Palu',
                '1980-01-10',
                'L',
                'Islam',
                'SLTA',
                'Nelayan',
                'kawin',
                'kepala_keluarga',
                'dtsen_desil_2',
                'aktif',
            ],
            // Baris 4: Baris RESTORE pada KK & NIK yang pernah di-soft-delete
            [
                "'7203080101260102",
                'Dusun II Pulih',
                '003',
                '001',
                'Alamat Pulih',
                "'7203082002820102",
                'Warga Berhasil Dipulihkan',
                'Donggala',
                '1982-02-20',
                'P',
                'Islam',
                'SMP',
                'Pedagang',
                'cerai_hidup',
                'kepala_keluarga',
                'dtsen_desil_3_4',
                'aktif',
            ],
            // Baris 5: Baris RUSAK (NIK hanya 10 digit & nama_lengkap kosong) -> wajib masuk daftar gagal tanpa merusak baris 2-4
            [
                '7203080101260103',
                'Dusun III',
                '001',
                '002',
                'Jl. Rusak',
                '7203089999',
                '',
                'Palu',
                '1995-01-01',
                'L',
                'Islam',
                'SMA',
                'Pelajar',
                'belum_kawin',
                'anak',
                'non_prioritas',
                'aktif',
            ],
        ];

        $uploadedFile = $this->createUploadedXlsx($rows, 'import_penduduk_siak.xlsx');

        // 4. Jalankan Import Pertama
        $response = $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $uploadedFile,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('notification.type', 'warning');

        $summary = session('import_summary');
        $this->assertNotNull($summary);
        $this->assertSame(3, $summary['berhasil']);
        $this->assertSame(1, $summary['ditambahkan']);
        $this->assertSame(1, $summary['diperbarui']);
        $this->assertSame(1, $summary['dipulihkan']);
        $this->assertSame(1, $summary['gagal']);
        $this->assertCount(1, $summary['failed_rows']);
        $this->assertSame(5, $summary['failed_rows'][0]['baris']);
        $this->assertStringContainsString('NIK harus tepat 16 digit angka.', $summary['failed_rows'][0]['pesan']);
        $this->assertStringContainsString('Nama lengkap wajib diisi.', $summary['failed_rows'][0]['pesan']);

        // Verifikasi Baris 2 (Baru + kutip tunggal dibersihkan + tanggal serial Excel -> 1990-06-15 + RT/RW 001/002)
        $newResident = Penduduk::where('nik', '7203081506900103')->firstOrFail();
        $this->assertSame('Andi Pratama Baru', $newResident->nama_lengkap);
        $this->assertSame('1990-06-15', $newResident->tanggal_lahir->format('Y-m-d'));
        $this->assertSame(StatusKesejahteraan::DtsenDesil1, $newResident->status_kesejahteraan);
        $this->assertSame('7203080101260103', $newResident->kartuKeluarga->nomor_kk);
        $this->assertSame('Dusun III', $newResident->kartuKeluarga->dusun);
        $this->assertSame('001', $newResident->kartuKeluarga->rt);
        $this->assertSame('002', $newResident->kartuKeluarga->rw);

        // Verifikasi Baris 3 (Update pada warga aktif)
        $this->assertSame('Nama Sesudah Update Excel', $existingPenduduk->fresh()->nama_lengkap);
        $this->assertSame('Nelayan', $existingPenduduk->fresh()->pekerjaan);
        $this->assertSame(StatusKesejahteraan::DtsenDesil2, $existingPenduduk->fresh()->status_kesejahteraan);

        // Verifikasi Baris 4 (Restore withTrashed pada KK & Penduduk)
        $this->assertFalse($trashedKk->fresh()->trashed());
        $this->assertSame('Dusun II Pulih', $trashedKk->fresh()->dusun);
        $this->assertFalse($trashedPenduduk->fresh()->trashed());
        $this->assertSame('Warga Berhasil Dipulihkan', $trashedPenduduk->fresh()->nama_lengkap);

        // Verifikasi file sementara di private disk telah dihapus bersih pasca-import
        $this->assertEmpty(Storage::disk('private')->files('temp-imports'));

        // 5. Unggah ulang baris valid yang sama untuk membuktikan Idempotensi (tidak ada error UNIQUE constraint)
        $validRowsOnly = array_slice($rows, 0, 4);
        $reuploadFile = $this->createUploadedXlsx($validRowsOnly, 'reupload_idempotent.xlsx');

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $reuploadFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('notification.type', 'success');

        $secondSummary = session('import_summary');
        $this->assertSame(3, $secondSummary['berhasil']);
        $this->assertSame(0, $secondSummary['ditambahkan']);
        $this->assertSame(3, $secondSummary['diperbarui']);
        $this->assertSame(0, $secondSummary['gagal']);
    }

    public function test_export_excel_formats_clean_indonesian_headings_labels_orders_by_family_hierarchy_and_supports_reimport(): void
    {
        Storage::fake('private');

        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260999',
            'dusun' => 'Dusun I',
            'rt' => '002',
            'rw' => '001',
            'alamat' => 'Jl. Trans Sulawesi No. 99',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
            'status_kepemilikan_rumah' => 'Milik Sendiri',
            'kondisi_rumah' => 'Semi Permanen',
            'jenis_listrik' => 'PLS 450 watt',
            'kamar_mandi' => 'Ada',
            'penghasilan_bulanan' => 'Rp 1.000.000',
            'kepemilikan_usaha' => 'Warung',
            'kepemilikan_hewan_ternak' => 'Ayam Kampung 10 ekor',
            'kepemilikan_kendaraan_elektronik' => 'Motor 1, HP 1',
            'kepemilikan_shml' => '1',
            'kepemilikan_tanah_bidang' => '2',
            'kepemilikan_tanah_sawah' => '1 Bidang',
            'tanaman' => 'Kelapa 50 Pohon, Salak 100 Pohon',
        ]);

        // Buat Anak terlebih dahulu dengan nama berawalan huruf 'A'
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001100993',
            'nama_lengkap' => 'Ahmad Putra',
            'suku' => 'Kaili',
            'kewarganegaraan' => 'WNI',
            'peserta_kip_pip' => 'PIP',
            'kelas_sekolah' => '4 SD',
            'jenis_bpjs' => 'Pemerintah',
            'hubungan_keluarga' => 'anak',
            'status_perkawinan' => 'belum_kawin',
            'tanggal_lahir' => '2010-01-10',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // Buat Kepala Keluarga dengan nama berawalan huruf 'Z'
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001800991',
            'nama_lengkap' => 'Zulkifli Kepala',
            'suku' => 'Kaili',
            'kewarganegaraan' => 'WNI',
            'peserta_kip_pip' => 'Tidak',
            'kelas_sekolah' => null,
            'jenis_bpjs' => 'Pemerintah',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_perkawinan' => 'kawin',
            'tanggal_lahir' => '1980-01-10',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $export = new PendudukExport;
        $headings = $export->headings();

        $this->assertContains('Nomor KK', $headings);
        $this->assertContains('Nama Lengkap', $headings);
        $this->assertContains('Hubungan Keluarga', $headings);
        $this->assertContains('Kategori DTSEN', $headings);
        $this->assertContains('Status Warga', $headings);
        $this->assertContains('Suku', $headings);
        $this->assertContains('Kewarganegaraan', $headings);
        $this->assertContains('Peserta KIP/PIP', $headings);
        $this->assertContains('Kelas Sekolah', $headings);
        $this->assertContains('Jenis BPJS', $headings);
        $this->assertContains('Status Kepemilikan Rumah', $headings);
        $this->assertContains('Kondisi Rumah', $headings);
        $this->assertContains('Jenis Listrik', $headings);
        $this->assertContains('Tanaman', $headings);

        $collection = $export->collection()->values();
        $this->assertCount(2, $collection);

        // Pastikan Kepala Keluarga berada di urutan pertama meskipun namanya huruf 'Z'
        $firstMapped = $export->map($collection[0]);
        $secondMapped = $export->map($collection[1]);

        $this->assertSame('Zulkifli Kepala', $firstMapped[6]);
        $this->assertSame('Kawin', $firstMapped[13]);
        $this->assertSame('Kepala Keluarga', $firstMapped[14]);
        $this->assertSame('Desil 1', $firstMapped[15]);
        $this->assertSame('Aktif', $firstMapped[16]);

        $this->assertSame('Ahmad Putra', $secondMapped[6]);
        $this->assertSame('Belum Kawin', $secondMapped[13]);
        $this->assertSame('Anak', $secondMapped[14]);
        $this->assertSame('Desil 1', $secondMapped[15]);
        $this->assertSame('Aktif', $secondMapped[16]);
        $this->assertSame('Kaili', $secondMapped[17]);
        $this->assertSame('WNI', $secondMapped[18]);
        $this->assertSame('PIP', $secondMapped[19]);
        $this->assertSame('4 SD', $secondMapped[20]);
        $this->assertSame('Pemerintah', $secondMapped[21]);
        $this->assertSame('Milik Sendiri', $secondMapped[22]);
        $this->assertSame('Semi Permanen', $secondMapped[23]);
        $this->assertSame('PLS 450 watt', $secondMapped[24]);
        $this->assertSame('Kelapa 50 Pohon, Salak 100 Pohon', $secondMapped[33]);

        // Uji Round-Trip: Hasil Export di-import kembali ke sistem
        $roundTripFile = $this->createUploadedXlsx(
            [$headings, $firstMapped, $secondMapped],
            'roundtrip_export.xlsx'
        );

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $roundTripFile,
            ])
            ->assertRedirect()
            ->assertSessionHas('notification.type', 'success');

        $summary = session('import_summary');
        $this->assertSame(2, $summary['berhasil']);
        $this->assertSame(0, $summary['gagal']);
    }

    public function test_import_excel_supports_preview_mode_preserves_kk_welfare_when_child_row_is_blank_and_blocks_reactivating_deceased_with_terbit_surat_kematian(): void
    {
        Storage::fake('private');

        $kkDeceased = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260777',
            'dusun' => 'Dusun I',
        ]);
        $deceasedResident = Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkDeceased->id,
            'nik' => '7203081001600777',
            'nama_lengkap' => 'Almarhum Warga',
            'status_kependudukan' => StatusKependudukan::MeninggalDunia,
        ]);

        SuratKeluar::factory()->create([
            'penduduk_id' => $deceasedResident->id,
            'jenis_surat' => JenisSurat::Kematian,
            'status' => StatusSuratKeluar::Terbit,
        ]);

        $rows = [
            [
                'Nomor KK',
                'Dusun',
                'RT',
                'RW',
                'Alamat',
                'NIK',
                'Nama Lengkap',
                'Tempat Lahir',
                'Tanggal Lahir',
                'Jenis Kelamin',
                'Agama',
                'Pendidikan',
                'Pekerjaan',
                'Status Perkawinan',
                'Hubungan Keluarga',
                'Kategori DTSEN',
                'Status Warga',
            ],
            // Baris 2: Kepala Keluarga dengan Kategori DTSEN = Desil 1
            [
                '7203080101260888',
                'Dusun II',
                '001',
                '001',
                'Jl. Desa No. 8',
                '7203081001800881',
                'Kepala Keluarga Desil Satu',
                'Donggala',
                '1980-01-10',
                'L',
                'Islam',
                'SLTA',
                'Petani',
                'Kawin',
                'Kepala Keluarga',
                'Desil 1',
                'Aktif',
            ],
            // Baris 3: Anak di KK yang sama dengan kolom Kategori DTSEN dikosongkan -> tidak boleh menimpa Desil 1 KK menjadi Non-Prioritas
            [
                '7203080101260888',
                'Dusun II',
                '001',
                '001',
                'Jl. Desa No. 8',
                '7203081001100882',
                'Anak Mewarisi Desil Satu',
                'Donggala',
                '2010-01-10',
                'L',
                'Islam',
                'SD',
                'Pelajar',
                'Belum Kawin',
                'Anak',
                '',
                'Aktif',
            ],
            // Baris 4: Warga Meninggal Dunia yang sudah terbit Surat Kematian dicoba diubah menjadi Aktif -> wajib ditolak
            [
                '7203080101260777',
                'Dusun I',
                '001',
                '001',
                'Jl. Desa No. 7',
                '7203081001600777',
                'Almarhum Warga',
                'Donggala',
                '1960-01-10',
                'L',
                'Islam',
                'SLTA',
                'Petani',
                'Kawin',
                'Kepala Keluarga',
                'Non-Prioritas',
                'Aktif',
            ],
        ];

        // 1. Uji Tahap 1: Mode Preview (Dry-Run) -> Belum masuk ke database
        $previewFile = $this->createUploadedXlsx($rows, 'preview_test.xlsx');
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $previewFile,
                'mode' => 'preview',
            ])
            ->assertRedirect();

        $previewSummary = session('import_summary');
        $this->assertTrue($previewSummary['is_preview']);
        $this->assertSame(2, $previewSummary['berhasil']);
        $this->assertSame(2, $previewSummary['ditambahkan']);
        $this->assertSame(1, $previewSummary['gagal']);
        $this->assertCount(3, $previewSummary['preview_rows']);

        // Pastikan di mode preview belum ada KK 7203080101260888 di DB
        $this->assertDatabaseMissing('kartu_keluarga', [
            'nomor_kk' => '7203080101260888',
        ]);

        // 2. Uji Tahap 2: Mode Commit -> Simpan baris valid ke database
        $commitFile = $this->createUploadedXlsx($rows, 'commit_test.xlsx');
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $commitFile,
                'mode' => 'commit',
            ])
            ->assertRedirect();

        $commitSummary = session('import_summary');
        $this->assertFalse($commitSummary['is_preview']);
        $this->assertSame(2, $commitSummary['berhasil']);
        $this->assertSame(1, $commitSummary['gagal']);
        $this->assertStringContainsString(
            'Surat Kematian Terbit',
            $commitSummary['failed_rows'][0]['pesan']
        );

        // Pastikan KK dan kedua anggota tetap berstatus Desil 1 (tidak tertimpa kosong oleh baris Anak)
        $savedKk = KartuKeluarga::where('nomor_kk', '7203080101260888')->firstOrFail();
        $this->assertSame(StatusKesejahteraan::DtsenDesil1, $savedKk->status_kesejahteraan);

        $savedChild = Penduduk::where('nik', '7203081001100882')->firstOrFail();
        $this->assertSame(StatusKesejahteraan::DtsenDesil1, $savedChild->status_kesejahteraan);

        // Pastikan warga almarhum tetap berstatus Meninggal Dunia
        $this->assertSame(
            StatusKependudukan::MeninggalDunia,
            $deceasedResident->fresh()->status_kependudukan
        );
    }

    public function test_import_excel_rejects_duplicate_active_kepala_keluarga_or_istri_in_preview_and_commit_and_allows_handover(): void
    {
        Storage::fake('private');

        // KK eksisting dengan Kepala Keluarga aktif
        $existingKk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101260991',
            'dusun' => 'Dusun I',
        ]);
        $oldKepala = Penduduk::factory()->create([
            'kartu_keluarga_id' => $existingKk->id,
            'nik' => '7203081001750991',
            'nama_lengkap' => 'Kepala Lama DB',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $header = [
            'nomor_kk',
            'dusun',
            'rt',
            'rw',
            'alamat',
            'nik',
            'nama_lengkap',
            'tempat_lahir',
            'tanggal_lahir',
            'jenis_kelamin',
            'agama',
            'pendidikan',
            'pekerjaan',
            'status_perkawinan',
            'hubungan_keluarga',
            'status_kesejahteraan',
            'status_kependudukan',
        ];

        // 1. File dengan konflik 2 Kepala Keluarga & 2 Istri aktif dalam 1 KK baru + konflik dengan Kepala Keluarga DB
        $conflictRows = [
            $header,
            ['7203080101260992', 'Dusun II', '001', '001', 'Jl. A', '7203081001800992', 'Kepala KK Baru', 'Palu', '1980-01-10', 'L', 'Islam', 'SMA', 'Petani', 'kawin', 'kepala_keluarga', 'non_prioritas', 'aktif'],
            ['7203080101260992', 'Dusun II', '001', '001', 'Jl. A', '7203081001820993', 'Kepala KK Duplikat', 'Palu', '1982-01-10', 'L', 'Islam', 'SMA', 'Petani', 'kawin', 'kepala_keluarga', 'non_prioritas', 'aktif'],
            ['7203080101260992', 'Dusun II', '001', '001', 'Jl. A', '7203085001850994', 'Istri Pertama', 'Palu', '1985-01-10', 'P', 'Islam', 'SMA', 'IRT', 'kawin', 'istri', 'non_prioritas', 'aktif'],
            ['7203080101260992', 'Dusun II', '001', '001', 'Jl. A', '7203085001880995', 'Istri Duplikat', 'Palu', '1988-01-10', 'P', 'Islam', 'SMA', 'IRT', 'kawin', 'istri', 'non_prioritas', 'aktif'],
            ['7203080101260991', 'Dusun I', '001', '001', 'Jl. B', '7203081001900996', 'Penyusup Kepala DB', 'Palu', '1990-01-10', 'L', 'Islam', 'SMA', 'Petani', 'kawin', 'kepala_keluarga', 'non_prioritas', 'aktif'],
        ];

        // Uji Dry-Run Preview
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $this->createUploadedXlsx($conflictRows, 'conflict_preview.xlsx'),
                'mode' => 'preview',
            ])
            ->assertRedirect();

        $previewSummary = session('import_summary');
        $this->assertTrue($previewSummary['is_preview']);
        $this->assertSame(2, $previewSummary['berhasil']);
        $this->assertSame(3, $previewSummary['gagal']);
        $this->assertStringContainsString('Kepala Keluarga aktif', $previewSummary['failed_rows'][0]['pesan']);
        $this->assertStringContainsString('Istri aktif', $previewSummary['failed_rows'][1]['pesan']);
        $this->assertStringContainsString('Kepala Lama DB', $previewSummary['failed_rows'][2]['pesan']);

        // Uji Commit aktual
        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $this->createUploadedXlsx($conflictRows, 'conflict_commit.xlsx'),
                'mode' => 'commit',
            ])
            ->assertRedirect();

        $commitSummary = session('import_summary');
        $this->assertSame(2, $commitSummary['berhasil']);
        $this->assertSame(3, $commitSummary['gagal']);
        $this->assertDatabaseMissing('penduduk', ['nik' => '7203081001820993']);
        $this->assertDatabaseMissing('penduduk', ['nik' => '7203085001880995']);
        $this->assertDatabaseMissing('penduduk', ['nik' => '7203081001900996']);

        // 2. Pergantian Kepala Keluarga dalam 1 file Excel (baris 2 mutasi kepala lama pindah_keluar, baris 3 angkat kepala baru) -> BERHASIL
        $handoverRows = [
            $header,
            ['7203080101260991', 'Dusun I', '001', '001', 'Jl. B', $oldKepala->nik, 'Kepala Lama DB', 'Palu', '1975-01-10', 'L', 'Islam', 'SMA', 'Petani', 'kawin', 'kepala_keluarga', 'non_prioritas', 'pindah_keluar'],
            ['7203080101260991', 'Dusun I', '001', '001', 'Jl. B', '7203085001800997', 'Kepala Baru Pengganti', 'Palu', '1980-05-10', 'P', 'Islam', 'SMA', 'IRT', 'kawin', 'kepala_keluarga', 'non_prioritas', 'aktif'],
        ];

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $this->createUploadedXlsx($handoverRows, 'handover_commit.xlsx'),
                'mode' => 'commit',
            ])
            ->assertRedirect();

        $handoverSummary = session('import_summary');
        $this->assertSame(2, $handoverSummary['berhasil']);
        $this->assertSame(0, $handoverSummary['gagal']);
        $this->assertSame(StatusKependudukan::PindahKeluar, $oldKepala->fresh()->status_kependudukan);
        $this->assertDatabaseHas('penduduk', [
            'nik' => '7203085001800997',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => 'aktif',
        ]);
    }

    public function test_export_excel_respects_advanced_individu_filters_and_sorting(): void
    {
        $kk = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101268811',
            'dusun' => 'Dusun I',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil2,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203081001608801',
            'nama_lengkap' => 'Samsudin Lansia',
            'tanggal_lahir' => now()->subYears(66)->toDateString(),
            'status_perkawinan' => 'cerai_mati',
            'jenis_bpjs' => 'Pemerintah',
            'peserta_kip_pip' => 'Tidak',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '7203085001108802',
            'nama_lengkap' => 'Siti Pelajar',
            'tanggal_lahir' => now()->subYears(15)->toDateString(),
            'status_perkawinan' => 'belum_kawin',
            'jenis_bpjs' => 'Mandiri',
            'peserta_kip_pip' => 'PIP',
            'hubungan_keluarga' => 'anak',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $export = new PendudukExport([
            'usia_min' => '60',
            'status_perkawinan' => 'cerai_mati',
            'jenis_bpjs' => 'pemerintah',
            'sort' => 'usia_tertua',
        ]);

        $rows = $export->collection();
        $this->assertCount(1, $rows);
        $this->assertSame('Samsudin Lansia', $rows->first()->nama_lengkap);

        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'usia_min' => 60,
                'status_perkawinan' => 'cerai_mati',
                'jenis_bpjs' => 'pemerintah',
                'peserta_kip_pip' => 'tidak',
                'sort' => 'usia_tertua',
            ]))
            ->assertOk();
    }

    public function test_export_excel_respects_kk_housing_and_usaha_filters(): void
    {
        $kkUsaha = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269301',
            'status_kepemilikan_rumah' => 'Milik Sendiri',
            'kondisi_rumah' => 'Permanen',
            'kamar_mandi' => 'Ada',
            'kepemilikan_usaha' => 'Warung Kopi',
        ]);
        $kkTanpaUsaha = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269302',
            'status_kepemilikan_rumah' => 'Menumpang',
            'kondisi_rumah' => 'Rumah Kayu',
            'kamar_mandi' => 'Tidak Ada',
            'kepemilikan_usaha' => null,
        ]);

        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkUsaha->id,
            'nama_lengkap' => 'Warga UMKM',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkTanpaUsaha->id,
            'nama_lengkap' => 'Warga Menumpang',
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        $export = new PendudukExport([
            'status_kepemilikan_rumah' => 'milik_sendiri',
            'kondisi_rumah' => 'permanen',
            'kamar_mandi' => 'ada',
            'kepemilikan_usaha' => 'punya',
        ]);

        $rows = $export->collection();
        $this->assertCount(1, $rows);
        $this->assertSame('Warga UMKM', $rows->first()->nama_lengkap);

        $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'status_kepemilikan_rumah' => 'milik_sendiri',
                'kepemilikan_usaha' => 'punya',
            ]))
            ->assertOk();
    }

    public function test_export_excel_supports_kk_hierarki_individu_daftar_and_raw_formats(): void
    {
        // KK 1 (1 anggota) — nomor KK lebih kecil
        $kkKecil = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269401',
            'dusun' => 'Dusun I',
            'status_kepemilikan_rumah' => 'Menumpang',
            'kondisi_rumah' => 'Rumah Kayu',
            'kamar_mandi' => 'Tidak Ada',
            'kepemilikan_usaha' => null,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkKecil->id,
            'nik' => '7203081001809401',
            'nama_lengkap' => 'Kepala Tunggal',
            'tanggal_lahir' => now()->subYears(40)->toDateString(),
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_perkawinan' => 'cerai_mati',
            'jenis_bpjs' => 'Mandiri',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // KK 2 (2 anggota) — nomor KK lebih besar, tapi anggota lebih banyak
        $kkBesar = KartuKeluarga::factory()->create([
            'nomor_kk' => '7203080101269402',
            'dusun' => 'Dusun II',
            'alamat' => 'Jl. Melati No. 5',
            'status_kesejahteraan' => StatusKesejahteraan::DtsenDesil1,
            'status_kepemilikan_rumah' => 'Milik Sendiri',
            'kondisi_rumah' => 'Permanen',
            'kamar_mandi' => 'Ada',
            'kepemilikan_usaha' => 'Warung Sembako',
            'tanaman' => null,
        ]);
        // Anak dimasukkan lebih dulu dari Kepala untuk memastikan hierarki keluarga terjaga
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkBesar->id,
            'nik' => '7203081001129403',
            'nama_lengkap' => 'Anak Pertama',
            'tanggal_lahir' => now()->subYears(12)->toDateString(),
            'hubungan_keluarga' => 'anak',
            'status_perkawinan' => 'belum_kawin',
            'pendidikan' => 'Belum Tamat SD/Sederajat',
            'kelas_sekolah' => '6 SD',
            'peserta_kip_pip' => 'PIP',
            'jenis_bpjs' => 'Pemerintah',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);
        Penduduk::factory()->create([
            'kartu_keluarga_id' => $kkBesar->id,
            'nik' => '7203081001829402',
            'nama_lengkap' => 'Zul Kepala Besar',
            'tanggal_lahir' => now()->subYears(44)->toDateString(),
            'hubungan_keluarga' => 'kepala_keluarga',
            'status_perkawinan' => 'kawin',
            'jenis_bpjs' => 'Pemerintah',
            'status_kependudukan' => StatusKependudukan::Aktif,
        ]);

        // 1. Uji KartuKeluargaHierarkiExport (urutan anggota_terbanyak -> KK 2 tampil lebih dulu dari KK 1)
        $kkExport = new KartuKeluargaHierarkiExport(['sort_kk' => 'anggota_terbanyak']);
        $kkRows = $kkExport->array();

        $this->assertStringContainsString('DATA KARTU KELUARGA & ANGGOTA KELUARGA', $kkRows[0][0]);
        $this->assertStringContainsString('Total: 2 KK (3 Jiwa; 3 Aktif)', $kkRows[1][0]);
        $this->assertStringContainsString('Urutkan: Anggota Terbanyak', $kkRows[2][0]);
        // Baris 5 (index 4): 14 header kolom anggota
        $this->assertCount(14, $kkRows[4]);
        $this->assertSame('NIK', $kkRows[4][1]);
        $this->assertSame('Status Warga', $kkRows[4][13]);

        // Blok KK #1 adalah KK 2 (7203080101269402, 2 anggota aktif)
        $this->assertStringContainsString('KK #1', $kkRows[5][0]);
        $this->assertStringContainsString('7203080101269402', $kkRows[5][0]);
        $this->assertStringContainsString('Anggota: 2 Aktif / 2 Total', $kkRows[5][0]);
        // Baris ringkasan hunian & aset hanya memuat item yang terisi
        $this->assertStringContainsString('Hunian & Aset:', $kkRows[6][0]);
        $this->assertStringContainsString('Usaha: Warung Sembako', $kkRows[6][0]);
        $this->assertStringNotContainsString('Tanaman:', $kkRows[6][0]);
        // Urutan anggota KK #1: Kepala Keluarga dulu, lalu Anak (dengan info Kelas 6 SD)
        $this->assertSame('Zul Kepala Besar', $kkRows[7][2]);
        $this->assertSame('Kepala Keluarga', $kkRows[7][4]);
        $this->assertSame('Anak Pertama', $kkRows[8][2]);
        $this->assertStringContainsString('Kelas 6 SD', $kkRows[8][9]);
        $this->assertSame('PIP', $kkRows[8][12]);

        // 2. Uji IndividuDaftarExport (17 kolom ramping tanpa kolom aset KK, hormati filter & urutan)
        $individuExport = new IndividuDaftarExport([
            'jenis_bpjs' => 'pemerintah',
            'sort' => 'usia_termuda',
        ]);
        $indRows = $individuExport->array();

        $this->assertStringContainsString('DAFTAR DATA PENDUDUK INDIVIDU', $indRows[0][0]);
        $this->assertStringContainsString('BPJS: Pemerintah (PBI)', $indRows[2][0]);
        $this->assertCount(17, $indRows[4]);
        $this->assertNotContains('Tanaman', $indRows[4]);
        $this->assertNotContains('Kondisi Rumah', $indRows[4]);
        // 2 baris data terurut usia termuda -> Anak Pertama (12 thn) lalu Zul Kepala Besar (44 thn)
        $this->assertCount(7, $indRows);
        $this->assertSame('Anak Pertama', $indRows[5][2]);
        $this->assertSame('Zul Kepala Besar', $indRows[6][2]);

        // 3. Uji endpoint HTTP untuk ketiga mode format (kk_hierarki, individu, raw)
        $resKk = $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'format' => 'kk_hierarki',
                'sort_kk' => 'anggota_terbanyak',
            ]));
        $resKk->assertOk();
        $this->assertStringContainsString(
            'Laporan_KK_dan_Anggota_Tamarenja.xlsx',
            (string) $resKk->headers->get('content-disposition')
        );

        $resInd = $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'format' => 'individu',
                'jenis_bpjs' => 'pemerintah',
            ]));
        $resInd->assertOk();
        $this->assertStringContainsString(
            'Daftar_Penduduk_Individu_Tamarenja.xlsx',
            (string) $resInd->headers->get('content-disposition')
        );

        $resRaw = $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.export-excel', [
                'format' => 'raw',
            ]));
        $resRaw->assertOk();
        $this->assertStringContainsString(
            'Data_Penduduk_Siap_Import_Tamarenja.xlsx',
            (string) $resRaw->headers->get('content-disposition')
        );
    }

    public function test_template_excel_contains_only_17_core_columns_with_dropdown_validations_and_can_be_imported(): void
    {
        Storage::fake('private');

        $template = new PendudukTemplateExport;
        $headings = $template->headings();
        $sampleRows = $template->array();

        // 1. Tepat 17 kolom data utama (tanpa kolom pelengkap & aset/tanaman)
        $this->assertCount(17, $headings);
        $this->assertSame('Nomor KK', $headings[0]);
        $this->assertSame('Status Warga', $headings[16]);
        $this->assertNotContains('Tanaman', $headings);
        $this->assertNotContains('Kondisi Rumah', $headings);
        $this->assertNotContains('Jenis BPJS', $headings);
        $this->assertNotContains('Suku', $headings);
        $this->assertNotContains('Kepemilikan SHML', $headings);
        $this->assertCount(2, $sampleRows);
        $this->assertCount(17, $sampleRows[0]);

        // 2. Unduh berkas .xlsx asli dari endpoint lalu inspeksi via PhpSpreadsheet
        $response = $this->actingAs($this->operator)
            ->get(route('panel.kependudukan.template-excel'));
        $response->assertOk();

        $filePath = $response->baseResponse->getFile()->getPathname();
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('Q', $sheet->getHighestColumn());
        $this->assertSame('1F2937', $sheet->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('A2')->getNumberFormat()->getFormatCode());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('F2')->getNumberFormat()->getFormatCode());

        foreach (['J', 'K', 'L', 'N', 'O', 'P', 'Q'] as $col) {
            $dv = $sheet->getCell("{$col}2")->getDataValidation();
            $this->assertSame(DataValidation::TYPE_LIST, $dv->getType(), "Kolom {$col} harus memiliki DataValidation LIST.");
            $this->assertNotEmpty($dv->getFormula1(), "Formula dropdown kolom {$col} tidak boleh kosong.");
            $this->assertLessThanOrEqual(255, mb_strlen($dv->getFormula1()), "Formula dropdown kolom {$col} tidak boleh melebihi batas 255 karakter OOXML.");
        }

        // 3. Unggah langsung isi 17 kolom template ke endpoint import -> wajib berhasil 100% tanpa error
        $uploadedTemplate = $this->createUploadedXlsx(
            [$headings, ...$sampleRows],
            'template_17_kolom.xlsx'
        );

        $this->actingAs($this->operator)
            ->post(route('panel.kependudukan.import-excel'), [
                'file' => $uploadedTemplate,
                'mode' => 'commit',
            ])
            ->assertRedirect()
            ->assertSessionHas('notification.type', 'success');

        $summary = session('import_summary');
        $this->assertSame(2, $summary['berhasil']);
        $this->assertSame(0, $summary['gagal']);

        $budi = Penduduk::where('nik', '7203081205850001')->firstOrFail();
        $this->assertSame('Budi Santoso', $budi->nama_lengkap);
        $this->assertSame('WNI', $budi->kewarganegaraan);
        $this->assertSame('SLTA/Sederajat', $budi->pendidikan);
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function createUploadedXlsx(array $rows, string $filename): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1', true);

        $tempPath = tempnam(sys_get_temp_dir(), 'test_siak_').'.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        return new UploadedFile(
            $tempPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }
}
