<?php

namespace Database\Seeders;

use App\Enums\JenisDokumenApbdes;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\Apbdes;
use App\Models\ApbdesRincian;
use App\Models\DokumenPpid;
use App\Models\KartuKeluarga;
use App\Models\KegiatanDesa;
use App\Models\KegiatanDesaFoto;
use App\Models\Penduduk;
use App\Models\PenerimaBansos;
use App\Models\ProfilDesa;
use App\Models\ProyekPembangunan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Support\ApbdesPosCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataAwalSeeder extends Seeder
{
    /**
     * Tahun anggaran yang disimulasikan. Jika null, akan menggunakan tahun aktif saat ini.
     */
    protected ?int $targetTahun = null;

    public function __construct(?int $targetTahun = null)
    {
        $this->targetTahun = $targetTahun;
    }

    /**
     * Jalankan seeder untuk menyiapkan kondisi data awal / fresh periode baru.
     * Mempertahankan data master (Akun, Profil Desa, SOTK Perangkat Desa, Master Kependudukan)
     * dan mengosongkan seluruh data transaksional (APBDes, Proyek, Persuratan, Bansos, Kegiatan).
     */
    public function run(): void
    {
        $this->command?->info('Menyiapkan lingkungan data awal untuk simulasi periode baru...');

        // 1. Bersihkan seluruh data transaksional
        $this->cleanTransactionalData();

        // 2. Siapkan Master Inti (4 Akun RBAC, Profil & Kop, Tahun Anggaran, 13 SOTK)
        (new MasterDesaSeeder($this->targetTahun))->run();
        $operator = User::query()->where('email', 'sekdes@desa.id')->firstOrFail();
        $this->command?->line('  - Master Inti (4 Akun RBAC, Profil & Kop, Tahun Anggaran, 13 SOTK) siap.');

        // 3. Siapkan Master Data Kependudukan (KK & Penduduk)
        $this->seedMasterKependudukan();

        // 4. Inisialisasi APBDes Murni Awal Bersih (Pagu & Realisasi Rp 0)
        $this->seedFreshApbdes($operator);

        $this->command?->info('✓ Data awal berhasil disiapkan. Sistem siap digunakan untuk simulasi periode baru.');
    }

    /**
     * Bersihkan seluruh tabel data transaksional.
     */
    protected function cleanTransactionalData(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        }

        ProyekPembangunan::query()->forceDelete();
        SuratKeluar::query()->forceDelete();
        SuratMasuk::query()->forceDelete();
        PenerimaBansos::query()->forceDelete();
        KegiatanDesaFoto::query()->forceDelete();
        KegiatanDesa::query()->forceDelete();
        DokumenPpid::query()->forceDelete();
        ApbdesRincian::query()->forceDelete();
        Apbdes::query()->forceDelete();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $this->command?->line('  - Data transaksional (APBDes, Proyek, Persuratan, Bansos, Kegiatan) telah dibersihkan.');
    }

    /**
     * Siapkan Master Kependudukan (28 KK, ~100 Penduduk).
     */
    protected function seedMasterKependudukan(): void
    {
        $daftarDusun = ProfilDesa::singleton()?->daftar_dusun ?? ['Dusun I', 'Dusun II', 'Dusun III', 'Dusun IV'];

        $namaKepala = [
            'Ahmad Fauzi', 'Baharuddin', 'Choirul Anwar', 'Darmawan', 'Edi Sucipto', 'Firmansyah',
            'Gunawan Wibowo', 'Hasanuddin', 'Irwan Setiawan', 'Joko Susilo', 'Kamaruddin', 'Lukman Hakim',
            'Muhammad Saleh', 'Nasrullah', 'Oki Pratama', 'Purnomo', 'Qomaruddin', 'Rahmat Hidayat',
            'Supardi', 'Taufik Ismail', 'Usman Ali', 'Viktor Tampubolon', 'Wahyudi', 'Yusuf Mansyur',
            'Zainal Abidin', 'Abdul Kadir', 'Bambang Sutrisno', 'Syamsul Bahri',
        ];

        $namaIstri = [
            'Siti Aminah', 'Nurhayati', 'Fatimah Zahra', 'Ratna Sari', 'Dewi Sartika', 'Sri Wahyuni',
            'Nurlaila', 'Hasnah', 'Indah Permata', 'Juariah', 'Khadijah', 'Lilis Suryani',
            'Maryam', 'Nurbaya', 'Oktaviani', 'Puji Astuti', 'Qoriah', 'Ramlah',
            'Sulastri', 'Tuti Alawiyah', 'Umi Kalsum', 'Veronika', 'Wati Ningsih', 'Yuniarti',
            'Zubaedah', 'Aisyah Putri', 'Bunga Citra', 'Sartika Dewi',
        ];

        for ($i = 1; $i <= 28; $i++) {
            $idx = $i - 1;
            $suffixKk = str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $dusun = $daftarDusun[$idx % count($daftarDusun)];

            $desil = match (true) {
                $i <= 6 => StatusKesejahteraan::DtsenDesil1,
                $i <= 12 => StatusKesejahteraan::DtsenDesil2,
                $i <= 15 => StatusKesejahteraan::DtsenDesil3,
                $i <= 17 => StatusKesejahteraan::DtsenDesil4,
                $i === 18 => StatusKesejahteraan::DtsenDesil5,
                default => StatusKesejahteraan::NonPrioritas,
            };

            $kk = KartuKeluarga::withTrashed()->updateOrCreate(
                ['nomor_kk' => '720319010126'.$suffixKk],
                [
                    'dusun' => $dusun,
                    'rt' => str_pad((string) (($idx % 3) + 1), 3, '0', STR_PAD_LEFT),
                    'rw' => '001',
                    'alamat' => "Jl. Poros {$dusun} No. {$i}",
                    'status_kesejahteraan' => $desil,
                    'deleted_at' => null,
                ]
            );

            // Kepala Keluarga
            $usiaKepala = $i >= 25 ? 66 : 38;
            Penduduk::withTrashed()->updateOrCreate(
                ['nik' => '7203191001'.$suffixKk.'01'],
                [
                    'kartu_keluarga_id' => $kk->id,
                    'nama_lengkap' => $namaKepala[$idx],
                    'tempat_lahir' => 'Donggala',
                    'tanggal_lahir' => now()->subYears($usiaKepala)->subDays($i)->format('Y-m-d'),
                    'jenis_kelamin' => 'L',
                    'agama' => $i === 22 ? 'Kristen' : 'Islam',
                    'pendidikan' => $i <= 12 ? 'SLTP' : 'SLTA',
                    'pekerjaan' => $i % 3 === 0 ? 'Nelayan' : 'Petani/Pekebun',
                    'status_perkawinan' => 'kawin',
                    'hubungan_keluarga' => 'kepala_keluarga',
                    'status_kesejahteraan' => $desil,
                    'status_kependudukan' => StatusKependudukan::Aktif,
                    'tanggal_mutasi' => null,
                    'catatan_mutasi' => null,
                    'deleted_at' => null,
                ]
            );

            // Istri
            Penduduk::withTrashed()->updateOrCreate(
                ['nik' => '7203195002'.$suffixKk.'02'],
                [
                    'kartu_keluarga_id' => $kk->id,
                    'nama_lengkap' => $namaIstri[$idx],
                    'tempat_lahir' => 'Palu',
                    'tanggal_lahir' => now()->subYears(33)->subDays($i)->format('Y-m-d'),
                    'jenis_kelamin' => 'P',
                    'agama' => $i === 22 ? 'Kristen' : 'Islam',
                    'pendidikan' => 'SLTA',
                    'pekerjaan' => 'Mengurus Rumah Tangga',
                    'status_perkawinan' => 'kawin',
                    'hubungan_keluarga' => 'istri',
                    'status_kesejahteraan' => $desil,
                    'status_kependudukan' => StatusKependudukan::Aktif,
                    'tanggal_mutasi' => null,
                    'catatan_mutasi' => null,
                    'deleted_at' => null,
                ]
            );

            // Anak 1
            $usiaAnak1 = ($i % 2 === 0) ? 19 : 10;
            $statusAnak1 = match ($i) {
                20, 21 => StatusKependudukan::MeninggalDunia,
                22, 23 => StatusKependudukan::PindahKeluar,
                default => StatusKependudukan::Aktif,
            };

            Penduduk::withTrashed()->updateOrCreate(
                ['nik' => '7203191503'.$suffixKk.'03'],
                [
                    'kartu_keluarga_id' => $kk->id,
                    'nama_lengkap' => 'Putra Pratama '.$namaKepala[$idx],
                    'tempat_lahir' => 'Tamarenja',
                    'tanggal_lahir' => now()->subYears($usiaAnak1)->subDays($i)->format('Y-m-d'),
                    'jenis_kelamin' => 'L',
                    'agama' => $i === 22 ? 'Kristen' : 'Islam',
                    'pendidikan' => $usiaAnak1 >= 18 ? 'SLTA' : 'SD',
                    'pekerjaan' => 'Pelajar/Mahasiswa',
                    'status_perkawinan' => 'belum_kawin',
                    'hubungan_keluarga' => 'anak',
                    'status_kesejahteraan' => $desil,
                    'status_kependudukan' => $statusAnak1,
                    'tanggal_mutasi' => $statusAnak1 === StatusKependudukan::Aktif ? null : now()->subDays(15)->format('Y-m-d'),
                    'catatan_mutasi' => match ($statusAnak1) {
                        StatusKependudukan::MeninggalDunia => 'Meninggal dunia karena sakit',
                        StatusKependudukan::PindahKeluar => 'Pindah domisili ke Kota Palu',
                        default => null,
                    },
                    'deleted_at' => null,
                ]
            );

            // Anggota 4 (khusus KK 1..16 agar total genap 100 warga)
            if ($i <= 16) {
                $isBalita = $i <= 10;
                $usiaKe4 = $isBalita ? 2 : 68;
                Penduduk::withTrashed()->updateOrCreate(
                    ['nik' => '7203195504'.$suffixKk.'04'],
                    [
                        'kartu_keluarga_id' => $kk->id,
                        'nama_lengkap' => ($isBalita ? 'Alya Zahra ' : 'Hj. Halimah ').$namaKepala[$idx],
                        'tempat_lahir' => 'Tamarenja',
                        'tanggal_lahir' => now()->subYears($usiaKe4)->subDays($i)->format('Y-m-d'),
                        'jenis_kelamin' => 'P',
                        'agama' => 'Islam',
                        'pendidikan' => $isBalita ? 'Tidak/Belum Sekolah' : 'SD',
                        'pekerjaan' => $isBalita ? 'Belum/Tidak Bekerja' : 'Mengurus Rumah Tangga',
                        'status_perkawinan' => $isBalita ? 'belum_kawin' : 'cerai_mati',
                        'hubungan_keluarga' => $isBalita ? 'anak' : 'lainnya',
                        'status_kesejahteraan' => $desil,
                        'status_kependudukan' => StatusKependudukan::Aktif,
                        'tanggal_mutasi' => null,
                        'catatan_mutasi' => null,
                        'deleted_at' => null,
                    ]
                );
            }
        }

        $this->command?->line('  - Master Kependudukan (28 Kartu Keluarga, 100 Penduduk terdaftar) siap.');
    }

    /**
     * Inisialisasi APBDes Murni Awal dalam kondisi bersih (Pagu & Realisasi Rp 0).
     */
    protected function seedFreshApbdes(User $operator): void
    {
        $profil = ProfilDesa::singleton();
        $tahunAktif = $this->targetTahun ?? $profil?->tahun_anggaran_aktif ?? (int) date('Y');

        $apbdes = Apbdes::query()->create([
            'tahun_anggaran' => $tahunAktif,
            'jenis_dokumen' => JenisDokumenApbdes::Murni,
            'is_aktif_publik' => true,
            'is_terkunci' => false,
            'nomor_perdes' => null,
            'tanggal_penetapan' => null,
            'created_by' => $operator->id,
        ]);

        foreach (ApbdesPosCatalog::all() as $pos) {
            ApbdesRincian::query()->create([
                'apbdes_id' => $apbdes->id,
                'kelompok' => $pos['kelompok'],
                'kode_pos' => $pos['kode_pos'],
                'nama_pos' => $pos['nama_pos'],
                'pagu_anggaran' => 0,
                'realisasi_tahap_1' => 0,
                'realisasi_tahap_2' => 0,
                'realisasi_tahap_3' => 0,
                'total_realisasi' => 0,
                'urutan' => (int) $pos['urutan'],
            ]);
        }

        $this->command?->line("  - Dokumen APBDes Murni TA {$tahunAktif} disiapkan dalam kondisi bersih (14 pos bernilai Rp 0).");
    }
}
