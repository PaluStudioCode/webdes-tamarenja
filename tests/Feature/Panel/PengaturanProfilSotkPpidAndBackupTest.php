<?php

namespace Tests\Feature\Panel;

use App\Models\DokumenPpid;
use App\Models\PerangkatDesa;
use App\Models\ProfilDesa;
use App\Models\User;
use App\Services\PdfService;
use Database\Seeders\EssentialDesaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanProfilSotkPpidAndBackupTest extends TestCase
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

    public function test_operator_can_update_profil_desa_and_convert_jpg_or_webp_logo_to_png_with_old_file_cleanup(): void
    {
        Storage::fake('public');

        // Unggah pertama menggunakan .jpg (logo desa + logo kabupaten + gambar latar Hero Beranda)
        $jpgLogo = UploadedFile::fake()->image('logo-awal.jpg', 240, 240);
        $jpgLogoKabupaten = UploadedFile::fake()->image('logo-kab-awal.jpg', 240, 280);
        $heroAwal = UploadedFile::fake()->image('hero-awal.jpg', 1800, 1000);

        $response = $this->actingAs($this->operator)->put('/panel/pengaturan/profil-desa', [
            'nama_desa' => 'Tamarenja Maju',
            'kode_desa_surat' => 'DS-TMR',
            'kecamatan' => 'Sindue Tobata',
            'kabupaten' => 'Donggala',
            'provinsi' => 'Sulawesi Tengah',
            'kode_wilayah' => '72.03.19.2003',
            'daftar_dusun' => ['Dusun I', 'Dusun II', 'Dusun V Pesisir'],
            'alamat_kantor' => 'Jl. Trans Sulawesi No. 10, Desa Tamarenja',
            'jam_pelayanan' => 'Senin - Jumat, 08.00 - 15.30 WITA',
            'email_desa' => 'kontak@tamarenja.desa.id',
            'no_wa_pelayanan' => '081245009988',
            'nama_kepala_desa' => 'H. Moh. Ridwan, S.Sos.',
            'nip_kepala_desa' => '197501012005011002',
            'sambutan_kepala_desa' => 'Sambutan resmi Kepala Desa Tamarenja.',
            'nama_sekdes' => 'Andi Saputra, S.AP.',
            'nip_sekdes' => '198604122010011008',
            'visi' => 'Visi Desa Tamarenja Maju & Mandiri',
            'misi' => ['Misi Pertama', 'Misi Kedua', 'Misi Ketiga'],
            'sejarah_singkat' => 'Sejarah singkat Desa Tamarenja.',
            'potensi_unggulan' => 'Perkebunan kelapa dan perikanan pesisir.',
            'indikator_desa' => [
                'idm' => [
                    'status' => 'Desa Mandiri',
                    'skor' => '0,8350',
                    'iks' => '0,8800',
                    'ike' => '0,8400',
                    'ikl' => '0,7850',
                ],
                'podeskel' => [
                    'tingkat_perkembangan' => 'Desa Swasembada',
                    'fasilitas_kesehatan' => '2 Poskesdes & 4 Posyandu',
                    'fasilitas_pendidikan' => 'PAUD, SD, & SMP Negeri',
                    'modal_sosial' => 'Desa Digital Percontohan',
                    'komoditas_utama' => 'Sentra Salak 400 Ha',
                    'akses_pasar' => 'Ekspor Regional Sulawesi & Kalimantan',
                    'potensi_ekonomi' => 'Agrowisata Terpadu',
                    'topografi' => 'Lembah Subur 100-300 mdpl',
                    'sumber_air' => 'Irigasi Teknis Sinente',
                    'akses_wilayah' => 'Seluruh Dusun Teraspal',
                ],
                'sdgs' => [
                    'skor_total' => '70,50',
                    'goals' => [
                        ['nomor' => 1, 'skor' => '80,10'],
                        ['nomor' => 8, 'skor' => '88,40'],
                    ],
                ],
            ],
            'tahun_anggaran_aktif' => 2027,
            'logo_desa' => $jpgLogo,
            'logo_kabupaten' => $jpgLogoKabupaten,
            'hero_background' => $heroAwal,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $profil = ProfilDesa::singleton();
        $this->assertNotNull($profil);
        $this->assertSame('Tamarenja Maju', $profil->nama_desa);
        $this->assertSame('6281245009988', $profil->no_wa_pelayanan);
        $this->assertSame(['Dusun I', 'Dusun II', 'Dusun V Pesisir'], $profil->daftar_dusun);
        $this->assertSame(['Misi Pertama', 'Misi Kedua', 'Misi Ketiga'], $profil->misi);
        $this->assertSame('Desa Mandiri', $profil->resolvedIndikatorDesa()['idm']['status']);
        $this->assertSame('0,8350', $profil->resolvedIndikatorDesa()['idm']['skor']);
        $this->assertSame('Sentra Salak 400 Ha', $profil->resolvedIndikatorDesa()['podeskel']['komoditas_utama']);
        $this->assertSame('70,50', $profil->resolvedIndikatorDesa()['sdgs']['skor_total']);
        $this->assertSame('80,10', $profil->resolvedIndikatorDesa()['sdgs']['goals'][0]['skor']);
        $this->assertSame('88,40', $profil->resolvedIndikatorDesa()['sdgs']['goals'][7]['skor']);
        $this->assertCount(18, $profil->resolvedIndikatorDesa()['sdgs']['goals']);
        $this->assertSame(2027, $profil->tahun_anggaran_aktif);
        $this->assertDatabaseHas('tahun_anggaran', [
            'tahun' => 2027,
            'is_aktif' => true,
        ]);

        $firstLogoPath = $profil->logo_desa_path;
        $firstLogoKabupatenPath = $profil->logo_kabupaten_path;
        $firstHeroPath = $profil->hero_background_path;

        $this->assertNotNull($firstLogoPath);
        $this->assertStringEndsWith('.png', $firstLogoPath);
        Storage::disk('public')->assertExists($firstLogoPath);

        $this->assertNotNull($firstLogoKabupatenPath);
        $this->assertStringEndsWith('.png', $firstLogoKabupatenPath);
        Storage::disk('public')->assertExists($firstLogoKabupatenPath);

        $this->assertNotNull($firstHeroPath);
        $this->assertStringStartsWith('hero/', $firstHeroPath);
        $this->assertStringEndsWith('.webp', $firstHeroPath);
        Storage::disk('public')->assertExists($firstHeroPath);

        // Pastikan Beranda Publik menerima hero_background_url kustom
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Publik/Beranda')
                ->where('profil.hero_background_url', Storage::disk('public')->url($firstHeroPath))
            );

        // Unggah kedua menggunakan .webp (logo desa + logo kabupaten + hero baru) -> wajib menghapus berkas lama masing-masing
        $webpLogo = UploadedFile::fake()->image('logo-baru.webp', 300, 300);
        $webpLogoKabupaten = UploadedFile::fake()->image('logo-kab-baru.webp', 300, 350);
        $heroBaru = UploadedFile::fake()->image('hero-baru.png', 1600, 900);

        $this->actingAs($this->operator)->put('/panel/pengaturan/profil-desa', [
            'nama_desa' => 'Tamarenja',
            'kode_desa_surat' => 'DS-TMR',
            'kecamatan' => 'Sindue Tobata',
            'kabupaten' => 'Donggala',
            'provinsi' => 'Sulawesi Tengah',
            'daftar_dusun' => ['Dusun I', 'Dusun II'],
            'alamat_kantor' => 'Jl. Trans Sulawesi No. 10, Desa Tamarenja',
            'nama_kepala_desa' => 'H. Moh. Ridwan, S.Sos.',
            'nama_sekdes' => 'Andi Saputra, S.AP.',
            'tahun_anggaran_aktif' => 2026,
            'logo_desa' => $webpLogo,
            'logo_kabupaten' => $webpLogoKabupaten,
            'hero_background' => $heroBaru,
        ])->assertRedirect();

        $profil->refresh();
        $this->assertNotSame($firstLogoPath, $profil->logo_desa_path);
        $this->assertStringEndsWith('.png', (string) $profil->logo_desa_path);

        Storage::disk('public')->assertMissing($firstLogoPath);
        Storage::disk('public')->assertExists((string) $profil->logo_desa_path);

        $this->assertNotSame($firstLogoKabupatenPath, $profil->logo_kabupaten_path);
        $this->assertStringEndsWith('.png', (string) $profil->logo_kabupaten_path);

        Storage::disk('public')->assertMissing($firstLogoKabupatenPath);
        Storage::disk('public')->assertExists((string) $profil->logo_kabupaten_path);

        $secondHeroPath = (string) $profil->hero_background_path;
        $this->assertNotSame($firstHeroPath, $secondHeroPath);
        $this->assertStringEndsWith('.webp', $secondHeroPath);
        Storage::disk('public')->assertMissing($firstHeroPath);
        Storage::disk('public')->assertExists($secondHeroPath);

        // Reset gambar latar Hero ke gambar bawaan desa -> berkas kustom dihapus & path menjadi null
        $this->actingAs($this->operator)->put('/panel/pengaturan/profil-desa', [
            'nama_desa' => 'Tamarenja',
            'kode_desa_surat' => 'DS-TMR',
            'kecamatan' => 'Sindue Tobata',
            'kabupaten' => 'Donggala',
            'provinsi' => 'Sulawesi Tengah',
            'daftar_dusun' => ['Dusun I', 'Dusun II'],
            'alamat_kantor' => 'Jl. Trans Sulawesi No. 10, Desa Tamarenja',
            'nama_kepala_desa' => 'H. Moh. Ridwan, S.Sos.',
            'nama_sekdes' => 'Andi Saputra, S.AP.',
            'tahun_anggaran_aktif' => 2026,
            'hapus_hero_background' => true,
        ])->assertRedirect();

        $profil->refresh();
        $this->assertNull($profil->hero_background_path);
        Storage::disk('public')->assertMissing($secondHeroPath);
    }

    public function test_pdf_kop_surat_resolves_and_renders_logo_kabupaten_left_and_logo_garuda_right(): void
    {
        $profil = ProfilDesa::singleton();
        $this->assertNotNull($profil);

        $logoKabupatenBase64 = PdfService::resolveLogoKabupatenBase64($profil);
        $logoGarudaBase64 = PdfService::resolveLogoBase64($profil);

        $this->assertNotNull($logoKabupatenBase64);
        $this->assertStringStartsWith('data:image/png;base64,', $logoKabupatenBase64);
        $this->assertNotNull($logoGarudaBase64);
        $this->assertStringStartsWith('data:image/png;base64,', $logoGarudaBase64);
        $this->assertNotSame($logoKabupatenBase64, $logoGarudaBase64);

        $htmlAgendaKab = view('pdf.agenda-surat-masuk', [
            ...PdfService::resolveSingleKopLogoData($profil, 'kabupaten'),
            'tahun' => 2026,
            'periodeTahun' => '1 Januari 2026 s/d 31 Desember 2026',
            'suratMasukList' => collect(),
            'profilDesa' => $profil,
        ])->render();

        $posKabLeft = strpos($htmlAgendaKab, 'alt="Logo Kabupaten"');
        $posKabText = strpos($htmlAgendaKab, 'class="kop-text"');
        $this->assertNotFalse($posKabLeft);
        $this->assertNotFalse($posKabText);
        $this->assertLessThan($posKabText, $posKabLeft);
        $this->assertStringContainsString($logoKabupatenBase64, $htmlAgendaKab);
        $this->assertStringNotContainsString('alt="Logo Garuda"', $htmlAgendaKab);

        $htmlAgendaGaruda = view('pdf.agenda-surat-masuk', [
            ...PdfService::resolveSingleKopLogoData($profil, 'garuda'),
            'tahun' => 2026,
            'periodeTahun' => '1 Januari 2026 s/d 31 Desember 2026',
            'suratMasukList' => collect(),
            'profilDesa' => $profil,
        ])->render();

        $posGarudaLeft = strpos($htmlAgendaGaruda, 'alt="Logo Garuda"');
        $posGarudaText = strpos($htmlAgendaGaruda, 'class="kop-text"');
        $this->assertNotFalse($posGarudaLeft);
        $this->assertNotFalse($posGarudaText);
        $this->assertLessThan($posGarudaText, $posGarudaLeft);
        $this->assertStringContainsString($logoGarudaBase64, $htmlAgendaGaruda);
        $this->assertStringNotContainsString('alt="Logo Kabupaten"', $htmlAgendaGaruda);
    }

    public function test_operator_can_crud_perangkat_desa_sotk_with_photo_cleanup(): void
    {
        Storage::fake('public');

        $fotoAwal = UploadedFile::fake()->image('kaur-keuangan.jpg', 400, 400);

        $this->actingAs($this->operator)->post('/panel/pengaturan/sotk', [
            'nama_lengkap' => 'Siti Aminah, S.E.',
            'jabatan' => 'Kaur Keuangan',
            'kelompok_sotk' => 'sekretariat',
            'nip_niap' => '199203102020122001',
            'urutan' => 2,
            'is_aktif' => true,
            'foto' => $fotoAwal,
        ])->assertRedirect();

        $perangkat = PerangkatDesa::query()->where('nama_lengkap', 'Siti Aminah, S.E.')->firstOrFail();
        $firstFoto = $perangkat->foto_path;
        $this->assertNotNull($firstFoto);
        Storage::disk('public')->assertExists($firstFoto);

        // Update dengan foto baru -> foto lama wajib dihapus
        $fotoBaru = UploadedFile::fake()->image('kaur-keuangan-baru.png', 500, 500);
        $this->actingAs($this->operator)->put("/panel/pengaturan/sotk/{$perangkat->id}", [
            'nama_lengkap' => 'Siti Aminah, S.E., M.Si.',
            'jabatan' => 'Kaur Keuangan',
            'kelompok_sotk' => 'sekretariat',
            'nip_niap' => '199203102020122001',
            'urutan' => 3,
            'is_aktif' => true,
            'foto' => $fotoBaru,
        ])->assertRedirect();

        $perangkat->refresh();
        $this->assertSame('Siti Aminah, S.E., M.Si.', $perangkat->nama_lengkap);
        $this->assertSame(3, $perangkat->urutan);
        Storage::disk('public')->assertMissing($firstFoto);
        Storage::disk('public')->assertExists((string) $perangkat->foto_path);

        $secondFoto = (string) $perangkat->foto_path;

        // Toggle status tayang (aktif -> nonaktif -> aktif)
        $this->actingAs($this->operator)
            ->patch("/panel/pengaturan/sotk/{$perangkat->id}/status")
            ->assertRedirect();

        $perangkat->refresh();
        $this->assertFalse($perangkat->is_aktif);

        // Hapus foto saat update tanpa mengunggah foto baru
        $this->actingAs($this->operator)->put("/panel/pengaturan/sotk/{$perangkat->id}", [
            'nama_lengkap' => 'Siti Aminah, S.E., M.Si.',
            'jabatan' => 'Kaur Keuangan',
            'kelompok_sotk' => 'sekretariat',
            'nip_niap' => '199203102020122001',
            'urutan' => 3,
            'is_aktif' => true,
            'hapus_foto' => true,
        ])->assertRedirect();

        $perangkat->refresh();
        $this->assertTrue($perangkat->is_aktif);
        $this->assertNull($perangkat->foto_path);
        Storage::disk('public')->assertMissing($secondFoto);

        // Halaman index mengirim prop sinkronisasi bagan publik (allAktifSotk, nonaktifSotk, daftarDusun, nextUrutan)
        $this->actingAs($this->operator)
            ->get('/panel/pengaturan/sotk')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Pengaturan/Sotk')
                ->has('allAktifSotk')
                ->has('nonaktifSotk')
                ->has('daftarDusun')
                ->where('nextUrutan', fn ($val) => (int) $val >= 4)
            );

        // Destroy -> baris database terhapus
        $this->actingAs($this->operator)
            ->delete("/panel/pengaturan/sotk/{$perangkat->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('perangkat_desa', ['id' => $perangkat->id]);

        // Proteksi shared-file: menghapus / mengganti foto 1 perangkat yang memakai path bersama
        // TIDAK boleh menghapus berkas fisik selama masih direferensikan oleh perangkat lain
        $sharedPath = 'sotk/shared-test-profile.jpeg';
        Storage::disk('public')->put($sharedPath, 'fake-jpeg-bytes');
        $p1 = PerangkatDesa::query()->create([
            'nama_lengkap' => 'Perangkat Bersama 1',
            'jabatan' => 'Kasi Pemerintahan',
            'kelompok_sotk' => 'pelaksana_teknis',
            'foto_path' => $sharedPath,
            'urutan' => 20,
            'is_aktif' => true,
        ]);
        $p2 = PerangkatDesa::query()->create([
            'nama_lengkap' => 'Perangkat Bersama 2',
            'jabatan' => 'Kasi Pelayanan',
            'kelompok_sotk' => 'pelaksana_teknis',
            'foto_path' => $sharedPath,
            'urutan' => 21,
            'is_aktif' => true,
        ]);

        // Hapus foto pada p1 -> berkas bersama wajib tetap ada karena masih dipakai p2
        $this->actingAs($this->operator)->put("/panel/pengaturan/sotk/{$p1->id}", [
            'nama_lengkap' => 'Perangkat Bersama 1',
            'jabatan' => 'Kasi Pemerintahan',
            'kelompok_sotk' => 'pelaksana_teknis',
            'urutan' => 20,
            'is_aktif' => true,
            'hapus_foto' => true,
        ])->assertRedirect();

        $this->assertNull($p1->fresh()->foto_path);
        Storage::disk('public')->assertExists($sharedPath);

        // Setelah p2 juga dihapus (tidak ada lagi referensi) -> berkas ikut dibersihkan
        $this->actingAs($this->operator)->delete("/panel/pengaturan/sotk/{$p2->id}")->assertRedirect();
        Storage::disk('public')->assertMissing($sharedPath);
    }

    public function test_operator_can_crud_dokumen_ppid_and_validate_pdf_max_10mb_and_auto_calculate_size_kb(): void
    {
        Storage::fake('public');

        // 1. Validasi tolak jika berkas > 10 MB (10240 KB) atau bukan PDF
        $oversizedPdf = UploadedFile::fake()->create('perdes-besar.pdf', 10500, 'application/pdf');

        $this->actingAs($this->operator)->post('/panel/pengaturan/ppid', [
            'judul_dokumen' => 'Perdes Terlalu Besar',
            'kategori' => 'perdes_apbdes',
            'tahun_dokumen' => 2026,
            'is_publik' => true,
            'file_pdf' => $oversizedPdf,
        ])->assertSessionHasErrors('file_pdf');

        $nonPdf = UploadedFile::fake()->image('bukan-pdf.jpg', 200, 200);
        $this->actingAs($this->operator)->post('/panel/pengaturan/ppid', [
            'judul_dokumen' => 'Berkas Gambar',
            'kategori' => 'perdes_apbdes',
            'tahun_dokumen' => 2026,
            'is_publik' => true,
            'file_pdf' => $nonPdf,
        ])->assertSessionHasErrors('file_pdf');

        // 2. Unggah PDF valid (350 KB) -> ukuran_file_kb dihitung otomatis
        $validPdf = UploadedFile::fake()->create('perdes-apbdes-2026.pdf', 350, 'application/pdf');

        $this->actingAs($this->operator)->post('/panel/pengaturan/ppid', [
            'judul_dokumen' => 'Perdes APBDes Tahun Anggaran 2026',
            'kategori' => 'perdes_apbdes',
            'tahun_dokumen' => 2026,
            'is_publik' => true,
            'file_pdf' => $validPdf,
        ])->assertRedirect();

        $dokumen = DokumenPpid::query()
            ->where('judul_dokumen', 'Perdes APBDes Tahun Anggaran 2026')
            ->firstOrFail();

        $this->assertSame(350, $dokumen->ukuran_file_kb);
        $this->assertTrue($dokumen->is_publik);
        $this->assertSame($this->operator->id, $dokumen->uploaded_by);
        Storage::disk('public')->assertExists($dokumen->file_pdf_path);

        // 3. Toggle status publikasi
        $this->actingAs($this->operator)
            ->patch("/panel/pengaturan/ppid/{$dokumen->id}/publikasi")
            ->assertRedirect();

        $dokumen->refresh();
        $this->assertFalse($dokumen->is_publik);

        // 4. Update ganti PDF baru (512 KB) -> PDF lama dihapus
        $oldPdfPath = $dokumen->file_pdf_path;
        $replacementPdf = UploadedFile::fake()->create('perdes-revisi.pdf', 512, 'application/pdf');

        $this->actingAs($this->operator)->put("/panel/pengaturan/ppid/{$dokumen->id}", [
            'judul_dokumen' => 'Perdes Perubahan APBDes 2026',
            'kategori' => 'perdes_apbdes',
            'tahun_dokumen' => 2026,
            'is_publik' => true,
            'file_pdf' => $replacementPdf,
        ])->assertRedirect();

        $dokumen->refresh();
        $this->assertSame(512, $dokumen->ukuran_file_kb);
        $this->assertTrue($dokumen->is_publik);
        Storage::disk('public')->assertMissing($oldPdfPath);
        Storage::disk('public')->assertExists($dokumen->file_pdf_path);
    }

    public function test_kepala_desa_receives_403_forbidden_on_all_pengaturan_routes(): void
    {
        $routes = [
            ['GET', '/panel/pengaturan/profil-desa'],
            ['PUT', '/panel/pengaturan/profil-desa'],
            ['GET', '/panel/pengaturan/tahun-anggaran'],
            ['POST', '/panel/pengaturan/tahun-anggaran'],
            ['GET', '/panel/pengaturan/sotk'],
            ['POST', '/panel/pengaturan/sotk'],
            ['GET', '/panel/pengaturan/ppid'],
            ['POST', '/panel/pengaturan/ppid'],
            ['GET', '/panel/pengaturan/pengguna'],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->actingAs($this->kades)
                ->json($method, $uri)
                ->assertForbidden();
        }

        // Fitur Backup Data telah dihapus permanen -> harus mengembalikan 404 Not Found
        $this->actingAs($this->operator)
            ->get('/panel/pengaturan/backup')
            ->assertNotFound();
    }
}
