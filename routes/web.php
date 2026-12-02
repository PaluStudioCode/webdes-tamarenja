<?php

use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Billing\BillingAdminController;
use App\Http\Controllers\Billing\BillingAuthController;
use App\Http\Controllers\Billing\BillingPublicController;
use App\Http\Controllers\Panel\ApbdesController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\DokumenPpidController;
use App\Http\Controllers\Panel\FilterTahunController;
use App\Http\Controllers\Panel\KartuKeluargaController;
use App\Http\Controllers\Panel\KegiatanDesaController;
use App\Http\Controllers\Panel\PendudukController;
use App\Http\Controllers\Panel\PenerimaBansosController;
use App\Http\Controllers\Panel\PenggunaController;
use App\Http\Controllers\Panel\PerangkatDesaController;
use App\Http\Controllers\Panel\ProfilDesaController;
use App\Http\Controllers\Panel\ProyekPembangunanController;
use App\Http\Controllers\Panel\RoleController;
use App\Http\Controllers\Panel\SuratKeluarController;
use App\Http\Controllers\Panel\SuratMasukController;
use App\Http\Controllers\Panel\TahunAnggaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Publik\LayananMandiriController;
use App\Http\Controllers\Publik\PortalPublikController;
use Illuminate\Support\Facades\Route;

// Rute Portal Halaman Publik Desa (Tanpa Login — Patuh UU PDP No. 27/2022)
Route::get('/', [PortalPublikController::class, 'beranda'])
    ->name('beranda');

Route::get('/profil', [PortalPublikController::class, 'profil'])
    ->name('publik.profil');

Route::prefix('transparansi')
    ->name('publik.transparansi.')
    ->group(function () {
        Route::get('/apbdes', [PortalPublikController::class, 'transparansiApbdes'])
            ->name('apbdes');

        Route::get('/pembangunan', [PortalPublikController::class, 'transparansiPembangunan'])
            ->name('pembangunan');

        Route::get('/pembangunan/cetak-pdf', [PortalPublikController::class, 'cetakRekapPembangunanPdf'])
            ->name('pembangunan.pdf');

        Route::get('/statistik-penduduk', [PortalPublikController::class, 'statistikPenduduk'])
            ->name('statistik-penduduk');
    });

Route::get('/kegiatan', [PortalPublikController::class, 'kegiatanIndex'])
    ->name('publik.kegiatan.index');

Route::get('/kegiatan/{slug}', [PortalPublikController::class, 'kegiatanShow'])
    ->name('publik.kegiatan.show');

Route::get('/unduhan', [PortalPublikController::class, 'unduhanIndex'])
    ->name('publik.unduhan.index');

Route::get('/unduhan/{dokumenPpid}/file', [PortalPublikController::class, 'unduhanDownload'])
    ->whereNumber('dokumenPpid')
    ->name('publik.unduhan.download');

Route::prefix('layanan-mandiri')
    ->name('publik.layanan-mandiri.')
    ->group(function () {
        Route::get('/', [LayananMandiriController::class, 'index'])
            ->name('index');

        Route::post('/ajukan-surat', [LayananMandiriController::class, 'ajukanSurat'])
            ->middleware('throttle:10,1')
            ->name('ajukan-surat');

        Route::post('/cek-bansos', [LayananMandiriController::class, 'cekBansos'])
            ->middleware('throttle:10,1')
            ->name('cek-bansos');

        Route::get('/verifikasi-surat/{qr_token}', [LayananMandiriController::class, 'verifikasiSurat'])
            ->name('verifikasi-surat');
    });

// Rute Halaman Tagihan Tahunan Publik (Selalu Terbuka bagi Kantor Desa meski Website Terkunci)
Route::prefix('tagihan')
    ->name('publik.tagihan.')
    ->group(function () {
        Route::get('/', [BillingPublicController::class, 'index'])
            ->name('index');

        Route::post('/{tagihan}/bukti-transfer', [BillingPublicController::class, 'uploadProof'])
            ->whereNumber('tagihan')
            ->middleware('throttle:10,1')
            ->name('upload');

        Route::get('/{tagihan}/invoice', [BillingPublicController::class, 'downloadInvoice'])
            ->whereNumber('tagihan')
            ->name('invoice');
    });

// Halaman Login Khusus 1 Akun Konfirmasi Pembayaran (Tidak pernah redirect ke /tagihan)
Route::get('/billing/login', [BillingAuthController::class, 'create'])
    ->name('billing.login');

Route::post('/billing/login', [BillingAuthController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('billing.login.store');

// Rute Panel Konfirmasi Pembayaran Khusus 1 Akun Pengelola Layanan (Terisolasi dari Perangkat Desa)
Route::prefix('billing')
    ->name('billing.')
    ->middleware(['auth', 'active', 'can:manage-billing'])
    ->group(function () {
        Route::get('/', [BillingAdminController::class, 'index'])
            ->name('index');

        Route::post('/tagihan', [BillingAdminController::class, 'storeInvoice'])
            ->name('tagihan.store');

        Route::put('/tagihan/{tagihan}', [BillingAdminController::class, 'updateInvoice'])
            ->whereNumber('tagihan')
            ->name('tagihan.update');

        Route::delete('/tagihan/{tagihan}', [BillingAdminController::class, 'destroyInvoice'])
            ->whereNumber('tagihan')
            ->name('tagihan.destroy');

        Route::post('/tagihan/{tagihan}/konfirmasi', [BillingAdminController::class, 'approve'])
            ->whereNumber('tagihan')
            ->name('tagihan.approve');

        Route::post('/tagihan/{tagihan}/tolak', [BillingAdminController::class, 'reject'])
            ->whereNumber('tagihan')
            ->name('tagihan.reject');

        Route::get('/tagihan/{tagihan}/bukti', [BillingAdminController::class, 'streamProof'])
            ->whereNumber('tagihan')
            ->name('tagihan.bukti');

        Route::put('/pengaturan', [BillingAdminController::class, 'updateSettings'])
            ->name('pengaturan.update');
    });

// Rute Panel Operasional Internal Desa
Route::prefix('panel')
    ->name('panel.')
    ->middleware(['auth', 'active'])
    ->group(function () {
        // Rute Dasar Panel, Profil Akun Pribadi & Sesi Bersama (Seluruh Pengguna Internal Aktif / RBAC Dinamis)
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        Route::post('/filter-tahun', FilterTahunController::class)
            ->name('filter-tahun');

        Route::get('/akun', [ProfileController::class, 'edit'])
            ->name('akun.edit');

        Route::patch('/akun', [ProfileController::class, 'update'])
            ->name('akun.update');

        Route::put('/akun/password', [PasswordController::class, 'update'])
            ->name('akun.password.update');

        // Master Data Kependudukan — Rute Baca & Autocomplete
        Route::prefix('kependudukan')
            ->name('kependudukan.')
            ->middleware('can:view-kependudukan')
            ->group(function () {
                Route::get('/', [PendudukController::class, 'index'])
                    ->name('index');

                Route::get('/cari-nik', [PendudukController::class, 'searchNik'])
                    ->name('cari-nik');

                Route::get('/kartu-keluarga/{kartuKeluarga}', [KartuKeluargaController::class, 'show'])
                    ->name('kk.show');

                Route::get('/penduduk/{penduduk}', [PendudukController::class, 'show'])
                    ->name('penduduk.show');
            });

        // Modul 1: Monitoring Pembangunan Fisik — Rute Baca & Cetak PDF F4 Landscape
        Route::prefix('pembangunan')
            ->name('pembangunan.')
            ->middleware('can:view-pembangunan')
            ->group(function () {
                Route::get('/', [ProyekPembangunanController::class, 'index'])
                    ->name('index');

                Route::get('/cetak-pdf', [ProyekPembangunanController::class, 'cetakPdf'])
                    ->middleware('can:print-official-reports')
                    ->name('cetak-pdf');
            });

        // Modul 2: APBDes Multi-Tahun — Rute Baca & Cetak PDF F4 Portrait
        Route::prefix('apbdes')
            ->name('apbdes.')
            ->middleware('can:view-apbdes')
            ->group(function () {
                Route::get('/', [ApbdesController::class, 'index'])
                    ->name('index');

                Route::get('/cetak-pdf', [ApbdesController::class, 'cetakPdf'])
                    ->middleware('can:print-official-reports')
                    ->name('cetak-pdf');

                Route::get('/{apbdes}/cetak-pdf', [ApbdesController::class, 'cetakPdf'])
                    ->middleware('can:print-official-reports')
                    ->name('dokumen.cetak-pdf');
            });

        // Modul 3: Administrasi & Persuratan — Rute Baca & Cetak PDF F4
        Route::prefix('persuratan')
            ->name('persuratan.')
            ->middleware('can:view-persuratan')
            ->group(function () {
                Route::get('/antrean', [SuratKeluarController::class, 'antrean'])
                    ->name('antrean');

                Route::get('/surat-keluar', [SuratKeluarController::class, 'index'])
                    ->name('surat-keluar.index');

                Route::get('/surat-keluar/cetak-agenda', [SuratKeluarController::class, 'cetakAgendaPdf'])
                    ->middleware('can:print-official-reports')
                    ->name('surat-keluar.cetak-agenda');

                Route::get('/surat-keluar/{suratKeluar}/pdf', [SuratKeluarController::class, 'cetakPdf'])
                    ->whereNumber('suratKeluar')
                    ->middleware('can:print-official-reports')
                    ->name('surat-keluar.pdf');

                Route::get('/cek-bansos-kk/{penduduk}', [SuratKeluarController::class, 'cekBansosKk'])
                    ->whereNumber('penduduk')
                    ->name('cek-bansos-kk');

                Route::get('/surat-masuk', [SuratMasukController::class, 'index'])
                    ->name('surat-masuk.index');

                Route::get('/surat-masuk/cetak-agenda', [SuratMasukController::class, 'cetakAgendaPdf'])
                    ->middleware('can:print-official-reports')
                    ->name('surat-masuk.cetak-agenda');

                Route::get('/surat-masuk/{suratMasuk}/berkas', [SuratMasukController::class, 'streamBerkas'])
                    ->whereNumber('suratMasuk')
                    ->name('surat-masuk.berkas');
            });

        // Modul 4: Data Sosial (Bansos) & Kegiatan Desa — Rute Baca & Cetak PDF
        Route::prefix('sosial')
            ->name('sosial.')
            ->group(function () {
                Route::middleware('can:view-bansos')->group(function () {
                    Route::get('/bansos', [PenerimaBansosController::class, 'index'])
                        ->name('bansos.index');

                    Route::get('/bansos/cetak-pdf', [PenerimaBansosController::class, 'cetakDaftarHadirPdf'])
                        ->middleware('can:print-official-reports')
                        ->name('bansos.cetak-pdf');

                    Route::get('/bansos/cek-kk/{penduduk}', [PenerimaBansosController::class, 'cekBansosKk'])
                        ->whereNumber('penduduk')
                        ->name('bansos.cek-kk');
                });

                Route::get('/kegiatan', [KegiatanDesaController::class, 'index'])
                    ->middleware('can:view-kegiatan')
                    ->name('kegiatan.index');
            });

        // Modul 4: Data Sosial (Bansos) & Kegiatan Desa — Rute Tulis & Import/Export Excel (Sekdes & Operator Pelayanan)
        Route::prefix('sosial')
            ->name('sosial.')
            ->group(function () {
                Route::middleware('can:manage-bansos')->group(function () {
                    Route::post('/bansos', [PenerimaBansosController::class, 'store'])
                        ->name('bansos.store');

                    Route::put('/bansos/{bansos}', [PenerimaBansosController::class, 'update'])
                        ->whereNumber('bansos')
                        ->name('bansos.update');

                    Route::delete('/bansos/{bansos}', [PenerimaBansosController::class, 'destroy'])
                        ->whereNumber('bansos')
                        ->name('bansos.destroy');

                    Route::get('/bansos/template-excel', [PenerimaBansosController::class, 'downloadTemplate'])
                        ->name('bansos.template-excel');

                    Route::get('/bansos/export-excel', [PenerimaBansosController::class, 'exportExcel'])
                        ->name('bansos.export-excel');

                    Route::post('/bansos/import-excel', [PenerimaBansosController::class, 'importExcel'])
                        ->name('bansos.import-excel');
                });

                Route::middleware('can:manage-kegiatan')->group(function () {
                    Route::post('/kegiatan', [KegiatanDesaController::class, 'store'])
                        ->name('kegiatan.store');

                    Route::match(['put', 'post'], '/kegiatan/{kegiatan}', [KegiatanDesaController::class, 'update'])
                        ->whereNumber('kegiatan')
                        ->name('kegiatan.update');

                    Route::patch('/kegiatan/{kegiatan}/publikasi', [KegiatanDesaController::class, 'togglePublikasi'])
                        ->whereNumber('kegiatan')
                        ->name('kegiatan.toggle-publikasi');

                    Route::delete('/kegiatan/{kegiatan}', [KegiatanDesaController::class, 'destroy'])
                        ->whereNumber('kegiatan')
                        ->name('kegiatan.destroy');
                });
            });

        // Modul 3: Administrasi & Persuratan — Rute Tulis / Verifikasi / Pembatalan (Sekdes & Operator Pelayanan)
        Route::prefix('persuratan')
            ->name('persuratan.')
            ->middleware('can:manage-persuratan')
            ->group(function () {
                Route::get('/surat-keluar/buat', [SuratKeluarController::class, 'create'])
                    ->name('surat-keluar.create');

                Route::post('/surat-keluar', [SuratKeluarController::class, 'store'])
                    ->name('surat-keluar.store');

                Route::post('/antrean/{suratKeluar}/verifikasi', [SuratKeluarController::class, 'verifikasi'])
                    ->whereNumber('suratKeluar')
                    ->name('antrean.verifikasi');

                Route::patch('/antrean/{suratKeluar}/tolak', [SuratKeluarController::class, 'tolak'])
                    ->whereNumber('suratKeluar')
                    ->name('antrean.tolak');

                Route::patch('/surat-keluar/{suratKeluar}/batalkan', [SuratKeluarController::class, 'batalkan'])
                    ->whereNumber('suratKeluar')
                    ->name('surat-keluar.batalkan');

                Route::delete('/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'destroy'])
                    ->whereNumber('suratKeluar')
                    ->name('surat-keluar.destroy');

                Route::post('/surat-masuk', [SuratMasukController::class, 'store'])
                    ->name('surat-masuk.store');

                Route::match(['put', 'post'], '/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'update'])
                    ->whereNumber('suratMasuk')
                    ->name('surat-masuk.update');

                Route::delete('/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'destroy'])
                    ->whereNumber('suratMasuk')
                    ->name('surat-masuk.destroy');
            });

        // Modul 1: Monitoring Pembangunan Fisik — Rute Tulis (Sekdes & Kaur Keuangan)
        Route::prefix('pembangunan')
            ->name('pembangunan.')
            ->middleware('can:manage-pembangunan')
            ->group(function () {
                Route::post('/', [ProyekPembangunanController::class, 'store'])
                    ->name('store');

                Route::match(['put', 'post'], '/{proyek}', [ProyekPembangunanController::class, 'update'])
                    ->name('update');

                Route::delete('/{proyek}', [ProyekPembangunanController::class, 'destroy'])
                    ->name('destroy');
            });

        // Modul 2: APBDes Multi-Tahun — Rute Tulis / Clone & Freeze (Sekdes & Kaur Keuangan)
        Route::prefix('apbdes')
            ->name('apbdes.')
            ->middleware('can:manage-apbdes')
            ->group(function () {
                Route::post('/', [ApbdesController::class, 'store'])
                    ->name('store');

                Route::post('/buat-perubahan', [ApbdesController::class, 'createPerubahan'])
                    ->name('buat-perubahan');

                Route::put('/{apbdes}', [ApbdesController::class, 'update'])
                    ->name('update');

                Route::put('/rincian/{rincian}', [ApbdesController::class, 'updateRincianRow'])
                    ->name('rincian.update');
            });

        // Master Data Kependudukan — Rute Tulis / Mutasi (Sekdes & Operator Pelayanan)
        Route::prefix('kependudukan')
            ->name('kependudukan.')
            ->middleware('can:manage-kependudukan')
            ->group(function () {
                Route::post('/kartu-keluarga', [KartuKeluargaController::class, 'store'])
                    ->name('kk.store');

                Route::put('/kartu-keluarga/{kartuKeluarga}', [KartuKeluargaController::class, 'update'])
                    ->name('kk.update');

                Route::delete('/kartu-keluarga/{kartuKeluarga}', [KartuKeluargaController::class, 'destroy'])
                    ->name('kk.destroy');

                Route::post('/penduduk', [PendudukController::class, 'store'])
                    ->name('penduduk.store');

                Route::put('/penduduk/{penduduk}', [PendudukController::class, 'update'])
                    ->name('penduduk.update');

                Route::patch('/penduduk/{penduduk}/mutasi', [PendudukController::class, 'mutasi'])
                    ->name('penduduk.mutasi');

                Route::delete('/penduduk/{penduduk}', [PendudukController::class, 'destroy'])
                    ->name('penduduk.destroy');

                Route::get('/template-excel', [PendudukController::class, 'downloadTemplate'])
                    ->name('template-excel');

                Route::get('/export-excel', [PendudukController::class, 'exportExcel'])
                    ->name('export-excel');

                Route::post('/import-excel', [PendudukController::class, 'importExcel'])
                    ->name('import-excel');
            });

        // Rute Pengaturan Sistem (Khusus Sekretaris Desa / Admin)
        Route::prefix('pengaturan')
            ->name('pengaturan.')
            ->middleware('can:manage-village-settings')
            ->group(function () {
                Route::redirect('/', '/panel/pengaturan/profil-desa')
                    ->name('index');

                // Tab 1: Profil Desa, Kop Surat, Daftar Dusun, Pejabat & Tahun Aktif
                Route::get('/profil-desa', [ProfilDesaController::class, 'edit'])
                    ->name('profil-desa.edit');

                Route::match(['put', 'post'], '/profil-desa', [ProfilDesaController::class, 'update'])
                    ->name('profil-desa.update');

                // Tab 2: Master Periode Tahun Anggaran
                Route::get('/tahun-anggaran', [TahunAnggaranController::class, 'index'])
                    ->name('tahun-anggaran.index');

                Route::post('/tahun-anggaran', [TahunAnggaranController::class, 'store'])
                    ->name('tahun-anggaran.store');

                Route::put('/tahun-anggaran/{tahunAnggaran}', [TahunAnggaranController::class, 'update'])
                    ->whereNumber('tahunAnggaran')
                    ->name('tahun-anggaran.update');

                Route::patch('/tahun-anggaran/{tahunAnggaran}/aktifkan', [TahunAnggaranController::class, 'activate'])
                    ->whereNumber('tahunAnggaran')
                    ->name('tahun-anggaran.activate');

                Route::delete('/tahun-anggaran/{tahunAnggaran}', [TahunAnggaranController::class, 'destroy'])
                    ->whereNumber('tahunAnggaran')
                    ->name('tahun-anggaran.destroy');

                // Tab 3: Struktur Organisasi & Tata Kerja (SOTK & BPD)
                Route::get('/sotk', [PerangkatDesaController::class, 'index'])
                    ->name('sotk.index');

                Route::post('/sotk', [PerangkatDesaController::class, 'store'])
                    ->name('sotk.store');

                Route::match(['put', 'post'], '/sotk/{perangkatDesa}', [PerangkatDesaController::class, 'update'])
                    ->whereNumber('perangkatDesa')
                    ->name('sotk.update');

                Route::patch('/sotk/{perangkatDesa}/status', [PerangkatDesaController::class, 'toggleStatus'])
                    ->whereNumber('perangkatDesa')
                    ->name('sotk.toggle-status');

                Route::delete('/sotk/{perangkatDesa}', [PerangkatDesaController::class, 'destroy'])
                    ->whereNumber('perangkatDesa')
                    ->name('sotk.destroy');

                // Tab 3: Dokumen Resmi Pusat Unduhan (PPID)
                Route::get('/ppid', [DokumenPpidController::class, 'index'])
                    ->name('ppid.index');

                Route::post('/ppid', [DokumenPpidController::class, 'store'])
                    ->name('ppid.store');

                Route::match(['put', 'post'], '/ppid/{dokumenPpid}', [DokumenPpidController::class, 'update'])
                    ->whereNumber('dokumenPpid')
                    ->name('ppid.update');

                Route::patch('/ppid/{dokumenPpid}/publikasi', [DokumenPpidController::class, 'togglePublikasi'])
                    ->whereNumber('dokumenPpid')
                    ->name('ppid.toggle-publikasi');

                Route::delete('/ppid/{dokumenPpid}', [DokumenPpidController::class, 'destroy'])
                    ->whereNumber('dokumenPpid')
                    ->name('ppid.destroy');

                // Tab 5: Manajemen Pengguna Internal & Sub-Tab Peran & Hak Akses Dinamis
                Route::get('/pengguna', [PenggunaController::class, 'index'])
                    ->name('pengguna.index');

                Route::post('/pengguna', [PenggunaController::class, 'store'])
                    ->name('pengguna.store');

                Route::put('/pengguna/{pengguna}', [PenggunaController::class, 'update'])
                    ->name('pengguna.update');

                Route::patch('/pengguna/{pengguna}/toggle-status', [PenggunaController::class, 'toggleStatus'])
                    ->name('pengguna.toggle-status');

                Route::delete('/pengguna/{pengguna}', [PenggunaController::class, 'destroy'])
                    ->name('pengguna.destroy');

                Route::post('/peran', [RoleController::class, 'store'])
                    ->name('peran.store');

                Route::put('/peran/{role}', [RoleController::class, 'update'])
                    ->whereNumber('role')
                    ->name('peran.update');

                Route::delete('/peran/{role}', [RoleController::class, 'destroy'])
                    ->whereNumber('role')
                    ->name('peran.destroy');
            });
    });

require __DIR__.'/auth.php';
