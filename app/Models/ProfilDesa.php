<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProfilDesa extends Model
{
    protected $table = 'profil_desa';

    protected $fillable = [
        'nama_desa',
        'kode_desa_surat',
        'kecamatan',
        'kabupaten',
        'provinsi',
        'kode_wilayah',
        'daftar_dusun',
        'alamat_kantor',
        'jam_pelayanan',
        'email_desa',
        'no_wa_pelayanan',
        'logo_desa_path',
        'logo_kabupaten_path',
        'hero_background_path',
        'nama_kepala_desa',
        'nip_kepala_desa',
        'sambutan_kepala_desa',
        'nama_sekdes',
        'nip_sekdes',
        'visi',
        'misi',
        'sejarah_singkat',
        'potensi_unggulan',
        'indikator_desa',
        'tahun_anggaran_aktif',
    ];

    protected function casts(): array
    {
        return [
            'daftar_dusun' => 'array',
            'misi' => 'array',
            'indikator_desa' => 'array',
            'tahun_anggaran_aktif' => 'integer',
        ];
    }

    /**
     * @return list<array{nomor: int, judul: string, skor: string}>
     */
    public static function defaultSdgsGoals(): array
    {
        return [
            ['nomor' => 1, 'judul' => 'Desa Tanpa Kemiskinan', 'skor' => '72,40'],
            ['nomor' => 2, 'judul' => 'Desa Tanpa Kelaparan', 'skor' => '76,80'],
            ['nomor' => 3, 'judul' => 'Desa Sehat dan Sejahtera', 'skor' => '74,20'],
            ['nomor' => 4, 'judul' => 'Pendidikan Desa Berkualitas', 'skor' => '69,50'],
            ['nomor' => 5, 'judul' => 'Keterlibatan Perempuan Desa', 'skor' => '66,30'],
            ['nomor' => 6, 'judul' => 'Desa Layak Air Bersih dan Sanitasi', 'skor' => '71,60'],
            ['nomor' => 7, 'judul' => 'Desa Berenergi Bersih dan Terbarukan', 'skor' => '82,10'],
            ['nomor' => 8, 'judul' => 'Pertumbuhan Ekonomi Desa Merata', 'skor' => '79,40'],
            ['nomor' => 9, 'judul' => 'Infrastruktur dan Inovasi Desa', 'skor' => '68,75'],
            ['nomor' => 10, 'judul' => 'Desa Tanpa Kesenjangan', 'skor' => '70,20'],
            ['nomor' => 11, 'judul' => 'Kawasan Permukiman Desa Aman dan Nyaman', 'skor' => '73,15'],
            ['nomor' => 12, 'judul' => 'Konsumsi dan Produksi Desa Sadar Lingkungan', 'skor' => '65,40'],
            ['nomor' => 13, 'judul' => 'Desa Tanggap Perubahan Iklim', 'skor' => '61,20'],
            ['nomor' => 14, 'judul' => 'Desa Peduli Lingkungan Laut', 'skor' => '0,00'],
            ['nomor' => 15, 'judul' => 'Desa Peduli Lingkungan Darat', 'skor' => '75,60'],
            ['nomor' => 16, 'judul' => 'Desa Damai Berkeadilan', 'skor' => '81,30'],
            ['nomor' => 17, 'judul' => 'Kemitraan untuk Pembangunan Desa', 'skor' => '64,90'],
            ['nomor' => 18, 'judul' => 'Kelembagaan Desa Dinamis dan Budaya Desa Adaptif', 'skor' => '84,50'],
        ];
    }

    /**
     * @return array{idm: array<string, string>, podeskel: array<string, string>, sdgs: array{skor_total: string, goals: list<array{nomor: int, judul: string, skor: string}>}}
     */
    public static function defaultIndikatorDesa(): array
    {
        return [
            'idm' => [
                'status' => 'Desa Maju',
                'skor' => '0,7143',
                'iks' => '0,8214',
                'ike' => '0,7550',
                'ikl' => '0,5667',
                'indeks_desa_skor' => '74,20',
            ],
            'podeskel' => [
                'tingkat_perkembangan' => 'Desa Swasembada',
                'tipologi' => 'Perkebunan & Irigasi',
                'fasilitas_kesehatan' => 'Poskesdes & 3 Posyandu Dusun',
                'fasilitas_pendidikan' => 'PAUD/TK & SD Negeri Tamarenja',
                'modal_sosial' => 'Percontohan Nasional Kemendes (2015)',
                'komoditas_utama' => 'Kebun Salak Tamarenja seluas 300–350 Ha',
                'akses_pasar' => 'Pemasaran lintas provinsi (Sulbar, Sulsel, Sulteng, Sulut)',
                'potensi_ekonomi' => 'Potensi agrowisata petik buah perbukitan',
                'topografi' => 'Topografi 100–300 mdpl diapit dua sungai alami',
                'sumber_air' => 'Daerah Irigasi (D.I) Sinente & Katandona',
                'akses_wilayah' => 'Akses 3 dusun: Katandona, Sinente, Irigasi',
            ],
            'sdgs' => [
                'skor_total' => '64,85',
                'goals' => self::defaultSdgsGoals(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $incoming
     * @return array{idm: array<string, string>, podeskel: array<string, string>, sdgs: array{skor_total: string, goals: list<array{nomor: int, judul: string, skor: string}>}}
     */
    public static function mergeIndikatorDesa(array $base, array $incoming): array
    {
        $defaults = self::defaultIndikatorDesa();

        $baseIdm = is_array($base['idm'] ?? null) ? $base['idm'] : $defaults['idm'];
        $incIdm = is_array($incoming['idm'] ?? null) ? $incoming['idm'] : [];

        $basePodeskel = is_array($base['podeskel'] ?? null) ? $base['podeskel'] : $defaults['podeskel'];
        $incPodeskel = is_array($incoming['podeskel'] ?? null) ? $incoming['podeskel'] : [];

        $baseSdgs = is_array($base['sdgs'] ?? null) ? $base['sdgs'] : $defaults['sdgs'];
        $incSdgs = is_array($incoming['sdgs'] ?? null) ? $incoming['sdgs'] : [];

        $skorTotal = isset($incSdgs['skor_total']) && trim((string) $incSdgs['skor_total']) !== ''
            ? trim((string) $incSdgs['skor_total'])
            : (isset($baseSdgs['skor_total']) && trim((string) $baseSdgs['skor_total']) !== ''
                ? trim((string) $baseSdgs['skor_total'])
                : $defaults['sdgs']['skor_total']);

        $baseGoalsByNo = [];
        foreach (is_array($baseSdgs['goals'] ?? null) ? $baseSdgs['goals'] : [] as $idx => $g) {
            if (is_array($g)) {
                $no = isset($g['nomor']) ? (int) $g['nomor'] : ($idx + 1);
                $baseGoalsByNo[$no] = $g;
            }
        }

        $incGoalsByNo = [];
        foreach (is_array($incSdgs['goals'] ?? null) ? $incSdgs['goals'] : [] as $idx => $g) {
            if (is_array($g)) {
                $no = isset($g['nomor']) ? (int) $g['nomor'] : ($idx + 1);
                $incGoalsByNo[$no] = $g;
            }
        }

        $resolvedGoals = [];
        foreach (self::defaultSdgsGoals() as $defGoal) {
            $no = $defGoal['nomor'];
            $bGoal = $baseGoalsByNo[$no] ?? [];
            $iGoal = $incGoalsByNo[$no] ?? [];

            $skor = isset($iGoal['skor']) && trim((string) $iGoal['skor']) !== ''
                ? trim((string) $iGoal['skor'])
                : (isset($bGoal['skor']) && trim((string) $bGoal['skor']) !== ''
                    ? trim((string) $bGoal['skor'])
                    : $defGoal['skor']);

            $resolvedGoals[] = [
                'nomor' => $no,
                'judul' => $defGoal['judul'],
                'skor' => $skor,
            ];
        }

        return [
            'idm' => array_merge(
                $defaults['idm'],
                array_filter($baseIdm, fn ($v) => $v !== null && trim((string) $v) !== ''),
                array_filter($incIdm, fn ($v) => $v !== null && trim((string) $v) !== '')
            ),
            'podeskel' => array_merge(
                $defaults['podeskel'],
                array_filter($basePodeskel, fn ($v) => $v !== null && trim((string) $v) !== ''),
                array_filter($incPodeskel, fn ($v) => $v !== null && trim((string) $v) !== '')
            ),
            'sdgs' => [
                'skor_total' => $skorTotal,
                'goals' => $resolvedGoals,
            ],
        ];
    }

    /**
     * @return array{idm: array<string, string>, podeskel: array<string, string>, sdgs: array{skor_total: string, goals: list<array{nomor: int, judul: string, skor: string}>}}
     */
    public function resolvedIndikatorDesa(): array
    {
        $stored = is_array($this->indikator_desa) ? $this->indikator_desa : [];

        return self::mergeIndikatorDesa(self::defaultIndikatorDesa(), $stored);
    }

    public static function singleton(): ?self
    {
        return static::query()->first();
    }
}
