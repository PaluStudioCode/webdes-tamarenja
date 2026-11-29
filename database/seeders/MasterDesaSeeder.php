<?php

namespace Database\Seeders;

use App\Models\PerangkatDesa;
use App\Models\ProfilDesa;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TahunAnggaranService;
use App\Support\DummyAssetGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MasterDesaSeeder extends Seeder
{
    /**
     * Tahun anggaran target opsional (default: tahun aktif profil atau tahun kalender saat ini).
     */
    protected ?int $targetTahun = null;

    public function __construct(?int $targetTahun = null)
    {
        $this->targetTahun = $targetTahun;
    }

    /**
     * Seeder data master inti Desa Tamarenja (100% idempoten):
     * 1. Akun Pengguna Internal (4 Peran Resmi RBAC)
     * 2. Profil Desa & Kop Surat (+ aset logo)
     * 3. Master Periode Tahun Anggaran Aktif
     * 4. Struktur Organisasi & Tata Kerja / SOTK (13 Perangkat Desa & BPD + foto profil)
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->seedAccounts();
            $profil = $this->seedProfilDanKop();
            $this->seedTahunAnggaran($profil->tahun_anggaran_aktif);
            $this->seedSotk();
        });
    }

    /**
     * 1. Siapkan katalog 14 permission, 4 peran bawaan Spatie, dan 4 akun internal (password default: `password`).
     */
    protected function seedAccounts(): void
    {
        app(RbacService::class)->ensureSeeded();

        $accounts = [
            [
                'email' => 'sekdes@desa.id',
                'name' => 'Sekretaris Desa Tamarenja',
                'role' => 'sekdes',
            ],
            [
                'email' => 'keuangan@desa.id',
                'name' => 'Kaur Keuangan & Pembangunan',
                'role' => 'kaur_keuangan',
            ],
            [
                'email' => 'pelayanan@desa.id',
                'name' => 'Operator Pelayanan & Sosial',
                'role' => 'operator_pelayanan',
            ],
            [
                'email' => 'kades@desa.id',
                'name' => 'Kepala Desa Tamarenja',
                'role' => 'kepala_desa',
            ],
        ];

        foreach ($accounts as $account) {
            $existing = User::query()->where('email', $account['email'])->first();

            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $existing?->name ?? $account['name'],
                    'password' => $existing?->password ?? Hash::make('password'),
                    'is_active' => true,
                ]
            );

            if ($user->roles()->doesntExist()) {
                $user->syncRoles([$account['role']]);
            }
        }
    }

    /**
     * 2. Siapkan Profil Desa, Kop Surat, Pejabat Penandatangan & aset logo desa.
     */
    protected function seedProfilDanKop(): ProfilDesa
    {
        $existingProfil = ProfilDesa::query()->first();
        $tahunAktif = $this->targetTahun
            ?? $existingProfil?->tahun_anggaran_aktif
            ?? (int) date('Y');

        $logoPath = DummyAssetGenerator::putPng('logo/logo-desa-tamarenja.png', 'public');
        $logoKabupatenPath = DummyAssetGenerator::putPng('logo/logo-kabupaten.png', 'public');

        return ProfilDesa::query()->updateOrCreate(
            ['id' => $existingProfil?->id ?? 1],
            [
                'nama_desa' => $existingProfil?->nama_desa ?? 'Tamarenja',
                'kode_desa_surat' => $existingProfil?->kode_desa_surat ?? 'DS-TMR',
                'kecamatan' => $existingProfil?->kecamatan ?? 'Sindue Tobata',
                'kabupaten' => $existingProfil?->kabupaten ?? 'Donggala',
                'provinsi' => $existingProfil?->provinsi ?? 'Sulawesi Tengah',
                'kode_wilayah' => $existingProfil?->kode_wilayah ?? '72.03.25.2004',
                'daftar_dusun' => $existingProfil?->daftar_dusun ?? [
                    'Dusun I (Katandona)',
                    'Dusun II (Sinente)',
                    'Dusun III (Irigasi)',
                ],
                'alamat_kantor' => ($existingProfil && $existingProfil->alamat_kantor && ! str_contains($existingProfil->alamat_kantor, 'Jl. Trans Sulawesi'))
                    ? $existingProfil->alamat_kantor
                    : 'Jl. Hi. Paggaru No. 80 Tamarenja Kode Pos 94343',
                'logo_desa_path' => $existingProfil?->logo_desa_path ?? $logoPath,
                'logo_kabupaten_path' => $existingProfil?->logo_kabupaten_path ?? $logoKabupatenPath,
                'jam_pelayanan' => $existingProfil?->jam_pelayanan ?? 'Senin - Jumat, 08.00 - 15.30 WITA',
                'email_desa' => $existingProfil?->email_desa ?? 'pemdes@tamarenja.desa.id',
                'no_wa_pelayanan' => $existingProfil?->no_wa_pelayanan ?? '6281245001122',
                'nama_kepala_desa' => ($existingProfil && $existingProfil->nama_kepala_desa !== 'H. Moh. Ridwan, S.Sos.')
                    ? $existingProfil->nama_kepala_desa
                    : 'Baswan Laramang',
                'nip_kepala_desa' => $existingProfil?->nip_kepala_desa,
                'sambutan_kepala_desa' => $existingProfil?->sambutan_kepala_desa
                    ?? 'Selamat datang di Portal Resmi Pemerintah Desa Tamarenja sebagai wujud pelayanan cepat dan keterbukaan informasi publik bagi seluruh masyarakat.',
                'nama_sekdes' => ($existingProfil && $existingProfil->nama_sekdes !== 'Andi Saputra, S.AP.')
                    ? $existingProfil->nama_sekdes
                    : 'Arif Sandi',
                'nip_sekdes' => $existingProfil?->nip_sekdes ?? '198604122010011008',
                'visi' => $existingProfil?->visi
                    ?? 'Terwujudnya Desa Tamarenja yang Mandiri, Maju, dan Sejahtera Berbasis Potensi Pertanian dan Agrowisata Salak yang Berkelanjutan.',
                'misi' => $existingProfil?->misi ?? [
                    'Meningkatkan kualitas pelayanan administrasi desa yang cepat, transparan, dan berkeadilan bagi seluruh warga.',
                    'Membangun dan memelihara infrastruktur jalan usaha tani serta sarana publik desa secara merata.',
                    'Mengembangkan potensi perkebunan salak dan komoditas lokal menuju kemandirian ekonomi desa.',
                    'Memperkuat tata kelola pemerintahan desa yang akuntabel dan berlandaskan gotong royong.',
                ],
                'sejarah_singkat' => ($existingProfil && ! str_contains($existingProfil->sejarah_singkat ?? '', 'pesisir dan pertanian'))
                    ? $existingProfil->sejarah_singkat
                    : 'Desa Tamarenja merupakan desa pedalaman berbasis perkebunan yang terletak di kawasan lembah perbukitan Kecamatan Sindue Tobata, Kabupaten Donggala, diapit oleh dua aliran sungai besar pada ketinggian 100–300 mdpl. Diresmikan sebagai desa definitif pada tahun 1961, perekonomian desa mengalami transformasi besar sejak masuknya bibit salak pada tahun 1982 yang kemudian berkembang pesat menjadi komoditas unggulan utama daerah. Berkat kerja keras dan gotong royong warganya dalam mengelola potensi perkebunan, Desa Tamarenja berhasil meraih predikat Desa Terbaik se-Sulawesi Tengah dan Desa Percontohan Nasional Kementerian Desa pada tahun 2015.',
                'potensi_unggulan' => ($existingProfil && ! str_contains($existingProfil->potensi_unggulan ?? '', 'Selat Makassar'))
                    ? $existingProfil->potensi_unggulan
                    : 'Sentra perkebunan Salak Tamarenja seluas 300–350 hektare dengan cita rasa manis renyah yang dipasarkan lintas provinsi, potensi agrowisata petik salak di lembah perbukitan asri, komoditas perkebunan pisang dan kelapa, serta ketersediaan sumber air melimpah dari dua sungai besar desa.',
                'indikator_desa' => $existingProfil?->indikator_desa ?? ProfilDesa::defaultIndikatorDesa(),
                'tahun_anggaran_aktif' => $tahunAktif,
            ]
        );
    }

    /**
     * 3. Siapkan Master Periode Tahun Anggaran aktif berjalan.
     */
    protected function seedTahunAnggaran(int $tahunAktif): void
    {
        $service = app(TahunAnggaranService::class);
        $service->ensureYearExists($tahunAktif, true, 'Tahun Anggaran Berjalan');

        if ($this->targetTahun !== null) {
            $service->setActiveYear($tahunAktif);
        }
    }

    /**
     * 4. Siapkan 13 Perangkat Desa & BPD (SOTK) dengan foto seragam `sotk/profile.jpeg`.
     */
    protected function seedSotk(): void
    {
        $daftarPerangkat = [
            ['urutan' => 1, 'nama' => 'Baswan Laramang', 'jabatan' => 'Kepala Desa', 'kelompok' => 'pimpinan', 'nip' => null],
            ['urutan' => 2, 'nama' => 'Arif Sandi', 'jabatan' => 'Sekretaris Desa', 'kelompok' => 'sekretariat', 'nip' => '198604122010011008'],
            ['urutan' => 3, 'nama' => 'Efendi', 'jabatan' => 'Kepala Urusan Keuangan', 'kelompok' => 'sekretariat', 'nip' => null],
            ['urutan' => 4, 'nama' => 'Andri', 'jabatan' => 'Kepala Urusan Tata Usaha dan Umum', 'kelompok' => 'sekretariat', 'nip' => null],
            ['urutan' => 5, 'nama' => 'Kisman', 'jabatan' => 'Kepala Urusan Perencanaan', 'kelompok' => 'sekretariat', 'nip' => null],
            ['urutan' => 6, 'nama' => 'Arifain', 'jabatan' => 'Kepala Seksi Pemerintahan', 'kelompok' => 'pelaksana_teknis', 'nip' => null],
            ['urutan' => 7, 'nama' => 'Alwin', 'jabatan' => 'Kepala Seksi Kesejahteraan', 'kelompok' => 'pelaksana_teknis', 'nip' => null],
            ['urutan' => 8, 'nama' => 'Sandra', 'jabatan' => 'Kepala Seksi Pelayanan', 'kelompok' => 'pelaksana_teknis', 'nip' => null],
            ['urutan' => 9, 'nama' => 'Sharil', 'jabatan' => 'Kepala Dusun I', 'kelompok' => 'kewilayahan_dusun', 'nip' => null],
            ['urutan' => 10, 'nama' => 'Moh. Irfan', 'jabatan' => 'Kepala Dusun II', 'kelompok' => 'kewilayahan_dusun', 'nip' => null],
            ['urutan' => 11, 'nama' => 'Taufik. E', 'jabatan' => 'Kepala Dusun III', 'kelompok' => 'kewilayahan_dusun', 'nip' => null],
            ['urutan' => 12, 'nama' => 'Drs. H. Mahmud Lamakarate', 'jabatan' => 'Ketua BPD', 'kelompok' => 'bpd', 'nip' => null],
            ['urutan' => 13, 'nama' => 'Hj. Rostina', 'jabatan' => 'Sekretaris BPD', 'kelompok' => 'bpd', 'nip' => null],
        ];

        $fotoSotk = DummyAssetGenerator::putJpg(
            'sotk/profile.jpeg',
            'FOTO PROFIL SOTK',
            'public',
            400,
            500
        );

        foreach ($daftarPerangkat as $p) {
            PerangkatDesa::query()->updateOrCreate(
                ['urutan' => $p['urutan']],
                [
                    'nama_lengkap' => $p['nama'],
                    'jabatan' => $p['jabatan'],
                    'kelompok_sotk' => $p['kelompok'],
                    'nip_niap' => $p['nip'],
                    'foto_path' => $fotoSotk,
                    'is_aktif' => true,
                ]
            );
        }
    }
}
