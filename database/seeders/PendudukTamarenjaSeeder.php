<?php

namespace Database\Seeders;

use App\Enums\StatusKependudukan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\ProfilDesa;
use App\Models\User;
use App\Support\KartuKeluargaOptions;
use App\Support\PendudukOptions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PendudukTamarenjaSeeder extends Seeder
{
    /**
     * Path berkas Markdown hasil penyaringan data penduduk Tab ke-2.
     */
    protected string $markdownPath;

    public function __construct(?string $markdownPath = null)
    {
        $this->markdownPath = $markdownPath ?? base_path('agents/hasil-saring-penduduk-tab2.md');
    }

    /**
     * Seed data riil Kartu Keluarga (380 KK) & Penduduk (1.230 Jiwa) Desa Tamarenja
     * dari berkas hasil saring `agents/hasil-saring-penduduk-tab2.md` secara idempoten.
     */
    public function run(): void
    {
        if (! is_file($this->markdownPath)) {
            throw new RuntimeException(
                "Berkas sumber hasil saring penduduk tidak ditemukan di: {$this->markdownPath}"
            );
        }

        if (ProfilDesa::query()->count() === 0 || User::query()->where('email', 'sekdes@desa.id')->doesntExist()) {
            $this->call(MasterDesaSeeder::class);
        }

        [$kkRows, $pendudukRows] = $this->parseMarkdownDataset($this->markdownPath);

        if (empty($kkRows) || empty($pendudukRows)) {
            throw new RuntimeException(
                "Berkas {$this->markdownPath} tidak memuat tabel kartu_keluarga atau penduduk yang valid."
            );
        }

        $now = now();
        $today = $now->toDateString();

        DB::transaction(function () use ($kkRows, $pendudukRows, $now, $today): void {
            // Pastikan seluruh nama dusun pada dataset terdaftar di profil_desa.daftar_dusun
            $profil = ProfilDesa::singleton();
            if ($profil !== null) {
                $existingDusun = is_array($profil->daftar_dusun) ? $profil->daftar_dusun : [];
                $datasetDusun = array_values(array_unique(array_column($kkRows, 'dusun')));
                $mergedDusun = array_values(array_unique(array_merge($existingDusun, $datasetDusun)));
                if ($mergedDusun !== $existingDusun) {
                    $profil->update(['daftar_dusun' => $mergedDusun]);
                }
            }

            // 1. Batch upsert Kartu Keluarga (idempoten & memulihkan soft-delete bila ada)
            $kkPayloads = array_map(fn (array $kk): array => [
                'nomor_kk' => $kk['nomor_kk'],
                'dusun' => $kk['dusun'],
                'rt' => $kk['rt'] ?? '001',
                'rw' => $kk['rw'] ?? '001',
                'alamat' => $kk['alamat'] ?? null,
                'status_kesejahteraan' => $kk['status_kesejahteraan'],
                'status_kepemilikan_rumah' => KartuKeluargaOptions::normalizeStatusKepemilikanRumah($kk['status_kepemilikan_rumah']),
                'kondisi_rumah' => KartuKeluargaOptions::normalizeKondisiRumah($kk['kondisi_rumah']),
                'jenis_listrik' => $kk['jenis_listrik'],
                'kamar_mandi' => KartuKeluargaOptions::normalizeKamarMandi($kk['kamar_mandi']),
                'penghasilan_bulanan' => $kk['penghasilan_bulanan'],
                'kepemilikan_usaha' => $kk['kepemilikan_usaha'],
                'kepemilikan_hewan_ternak' => $kk['kepemilikan_hewan_ternak'],
                'kepemilikan_kendaraan_elektronik' => $kk['kepemilikan_kendaraan_elektronik'],
                'kepemilikan_shml' => $kk['kepemilikan_shml'],
                'kepemilikan_tanah_bidang' => $kk['kepemilikan_tanah_bidang'],
                'kepemilikan_tanah_sawah' => $kk['kepemilikan_tanah_sawah'],
                'tanaman' => $kk['tanaman'],
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ], $kkRows);

            foreach (array_chunk($kkPayloads, 200) as $chunk) {
                KartuKeluarga::query()->upsert(
                    $chunk,
                    ['nomor_kk'],
                    [
                        'dusun',
                        'rt',
                        'rw',
                        'alamat',
                        'status_kesejahteraan',
                        'status_kepemilikan_rumah',
                        'kondisi_rumah',
                        'jenis_listrik',
                        'kamar_mandi',
                        'penghasilan_bulanan',
                        'kepemilikan_usaha',
                        'kepemilikan_hewan_ternak',
                        'kepemilikan_kendaraan_elektronik',
                        'kepemilikan_shml',
                        'kepemilikan_tanah_bidang',
                        'kepemilikan_tanah_sawah',
                        'tanaman',
                        'deleted_at',
                        'updated_at',
                    ]
                );
            }

            /** @var array<string, int> $kkIdMap */
            $kkIdMap = KartuKeluarga::withTrashed()
                ->whereIn('nomor_kk', array_column($kkRows, 'nomor_kk'))
                ->pluck('id', 'nomor_kk')
                ->map(fn ($id): int => (int) $id)
                ->all();

            // 2. Batch upsert Penduduk (idempoten & menjaga sinkronisasi FK kartu_keluarga_id)
            $pendudukPayloads = [];
            foreach ($pendudukRows as $p) {
                $kkId = $kkIdMap[$p['nomor_kk']] ?? null;
                if ($kkId === null) {
                    continue;
                }

                $isAktif = $p['status_kependudukan'] === StatusKependudukan::Aktif->value;
                $rawKelas = $p['kelas_sekolah'] !== null ? trim((string) $p['kelas_sekolah']) : '';
                $rawKip = $p['peserta_kip_pip'] !== null ? trim((string) $p['peserta_kip_pip']) : '';
                if ($rawKelas === '' && in_array(strtolower($rawKip), ['tk', '1 sd'], true)) {
                    $rawKelas = $rawKip;
                    $rawKip = '';
                }
                $normalizedKelas = PendudukOptions::normalizeKelasSekolah($rawKelas);

                $pendudukPayloads[] = [
                    'kartu_keluarga_id' => $kkId,
                    'nik' => $p['nik'],
                    'nama_lengkap' => $p['nama_lengkap'],
                    'tempat_lahir' => $p['tempat_lahir'],
                    'tanggal_lahir' => $p['tanggal_lahir'],
                    'jenis_kelamin' => $p['jenis_kelamin'],
                    'agama' => PendudukOptions::normalizeAgama($p['agama']) ?? 'Islam',
                    'suku' => PendudukOptions::normalizeSuku($p['suku']),
                    'kewarganegaraan' => $p['kewarganegaraan'] ?? 'WNI',
                    'pendidikan' => PendudukOptions::normalizePendidikan(
                        $p['pendidikan'],
                        $normalizedKelas,
                        $p['tanggal_lahir'] ?? null
                    ),
                    'peserta_kip_pip' => PendudukOptions::normalizePesertaKipPip($rawKip),
                    'kelas_sekolah' => $normalizedKelas,
                    'pekerjaan' => PendudukOptions::normalizePekerjaan($p['pekerjaan']),
                    'status_perkawinan' => $p['status_perkawinan'],
                    'hubungan_keluarga' => $p['hubungan_keluarga'],
                    'jenis_bpjs' => PendudukOptions::normalizeJenisBpjs($p['jenis_bpjs']),
                    'status_kependudukan' => $p['status_kependudukan'],
                    'tanggal_mutasi' => $isAktif ? null : $today,
                    'catatan_mutasi' => $isAktif
                        ? null
                        : 'Tercatat meninggal pada data induk kependudukan Desa Tamarenja',
                    'deleted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($pendudukPayloads, 250) as $chunk) {
                Penduduk::query()->upsert(
                    $chunk,
                    ['nik'],
                    [
                        'kartu_keluarga_id',
                        'nama_lengkap',
                        'tempat_lahir',
                        'tanggal_lahir',
                        'jenis_kelamin',
                        'agama',
                        'suku',
                        'kewarganegaraan',
                        'pendidikan',
                        'peserta_kip_pip',
                        'kelas_sekolah',
                        'pekerjaan',
                        'status_perkawinan',
                        'hubungan_keluarga',
                        'jenis_bpjs',
                        'status_kependudukan',
                        'tanggal_mutasi',
                        'catatan_mutasi',
                        'deleted_at',
                        'updated_at',
                    ]
                );
            }
        });

        $this->command?->info(sprintf(
            '✓ PendudukTamarenjaSeeder selesai: %d Kartu Keluarga & %d Penduduk berhasil disinkronkan.',
            count($kkRows),
            count($pendudukRows)
        ));
    }

    /**
     * Parse Bagian 2 (`kartu_keluarga`) dan Bagian 3 (`penduduk`) dari berkas Markdown hasil saring.
     *
     * @return array{0: list<array<string, string|null>>, 1: list<array<string, string|null>>}
     */
    protected function parseMarkdownDataset(string $filePath): array
    {
        $lines = file($filePath, FILE_IGNORE_NEW_LINES) ?: [];
        $section = '';
        $headers = [];
        $kkRows = [];
        $pendudukRows = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if (str_starts_with($trimmed, '## Bagian 2')) {
                $section = 'kk';
                $headers = [];

                continue;
            }

            if (str_starts_with($trimmed, '## Bagian 3')) {
                $section = 'penduduk';
                $headers = [];

                continue;
            }

            if (str_starts_with($trimmed, '## Bagian 4')) {
                break;
            }

            if ($section === '' || ! str_starts_with($trimmed, '|')) {
                if (str_starts_with($trimmed, '### ')) {
                    $headers = [];
                }

                continue;
            }

            $cells = array_map(
                static fn (string $cell): string => trim($cell),
                explode('|', trim($trimmed, '|'))
            );

            // Baris separator tabel Markdown (| :--- | ---: |)
            if (isset($cells[0]) && str_contains($cells[0], '---')) {
                continue;
            }

            // Baris header tabel Markdown
            if (empty($headers)) {
                $headers = array_map(
                    static fn (string $h): string => trim($h, " \t`"),
                    $cells
                );

                continue;
            }

            if (count($cells) < count($headers)) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $colName) {
                $rawVal = trim($cells[$idx] ?? '', " \t`");
                $assoc[$colName] = ($rawVal === '' || $rawVal === '-') ? null : $rawVal;
            }

            if ($section === 'kk' && ! empty($assoc['nomor_kk'])) {
                $kkRows[] = $assoc;
            } elseif ($section === 'penduduk' && ! empty($assoc['nik']) && ! empty($assoc['nomor_kk'])) {
                $pendudukRows[] = $assoc;
            }
        }

        return [$kkRows, $pendudukRows];
    }
}
