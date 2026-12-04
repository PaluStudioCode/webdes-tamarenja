<?php

namespace App\Services;

use App\Enums\JenisSurat;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Enums\StatusSuratKeluar;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KependudukanService
{
    /**
     * Hubungan keluarga yang maksimal hanya boleh dimiliki oleh 1 anggota berstatus Aktif dalam 1 KK.
     *
     * @var array<string, string>
     */
    public const UNIQUE_ACTIVE_HUBUNGAN = [
        'kepala_keluarga' => 'Kepala Keluarga',
        'istri' => 'Istri',
    ];

    /**
     * Opsi urutan yang didukung pada Tab Individu & Export Excel.
     *
     * @var list<string>
     */
    public const VALID_INDIVIDU_SORTS = [
        'nama_asc',
        'nama_desc',
        'usia_termuda',
        'usia_tertua',
    ];

    /**
     * Opsi urutan yang didukung pada Tab Kartu Keluarga (KK).
     *
     * @var list<string>
     */
    public const VALID_KK_SORTS = [
        'nomor_kk',
        'anggota_terbanyak',
        'anggota_tersedikit',
        'nama_kepala_asc',
        'nama_kepala_desc',
    ];
    /**
     * Simpan atau pulihkan (restore) Kartu Keluarga yang pernah di-soft-delete berdasarkan nomor_kk.
     *
     * @param  array<string, mixed>  $data
     * @return array{model: KartuKeluarga, restored: bool}
     */
    public function storeOrRestoreKartuKeluarga(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $statusKesejahteraan = isset($data['status_kesejahteraan'])
                ? ($data['status_kesejahteraan'] instanceof StatusKesejahteraan
                    ? $data['status_kesejahteraan']->value
                    : (string) $data['status_kesejahteraan'])
                : StatusKesejahteraan::NonPrioritas->value;

            if ($statusKesejahteraan === '') {
                $statusKesejahteraan = StatusKesejahteraan::NonPrioritas->value;
            }

            $existing = KartuKeluarga::withTrashed()
                ->where('nomor_kk', $data['nomor_kk'])
                ->first();

            if ($existing !== null) {
                if (! $existing->trashed()) {
                    throw ValidationException::withMessages([
                        'nomor_kk' => 'Nomor Kartu Keluarga (KK) sudah terdaftar.',
                    ]);
                }

                $existing->restore();
                $existing->update([
                    'dusun' => $data['dusun'],
                    'rt' => $data['rt'],
                    'rw' => $data['rw'],
                    'alamat' => $data['alamat'] ?? null,
                    'status_kesejahteraan' => $statusKesejahteraan,
                    'status_kepemilikan_rumah' => $data['status_kepemilikan_rumah'] ?? $existing->status_kepemilikan_rumah,
                    'kondisi_rumah' => $data['kondisi_rumah'] ?? $existing->kondisi_rumah,
                    'jenis_listrik' => $data['jenis_listrik'] ?? $existing->jenis_listrik,
                    'kamar_mandi' => $data['kamar_mandi'] ?? $existing->kamar_mandi,
                    'penghasilan_bulanan' => $data['penghasilan_bulanan'] ?? $existing->penghasilan_bulanan,
                    'kepemilikan_usaha' => $data['kepemilikan_usaha'] ?? $existing->kepemilikan_usaha,
                    'kepemilikan_hewan_ternak' => $data['kepemilikan_hewan_ternak'] ?? $existing->kepemilikan_hewan_ternak,
                    'kepemilikan_kendaraan_elektronik' => $data['kepemilikan_kendaraan_elektronik'] ?? $existing->kepemilikan_kendaraan_elektronik,
                    'kepemilikan_shml' => $data['kepemilikan_shml'] ?? $existing->kepemilikan_shml,
                    'kepemilikan_tanah_bidang' => $data['kepemilikan_tanah_bidang'] ?? $existing->kepemilikan_tanah_bidang,
                    'kepemilikan_tanah_sawah' => $data['kepemilikan_tanah_sawah'] ?? $existing->kepemilikan_tanah_sawah,
                    'tanaman' => $data['tanaman'] ?? $existing->tanaman,
                ]);

                if (! empty($data['anggota']) && is_array($data['anggota'])) {
                    foreach ($data['anggota'] as $memberData) {
                        $this->storeOrRestorePenduduk(array_merge($memberData, [
                            'kartu_keluarga_id' => $existing->id,
                            'status_kependudukan' => $memberData['status_kependudukan'] ?? StatusKependudukan::Aktif->value,
                        ]));
                    }
                }

                return [
                    'model' => $existing->fresh(['penduduk']),
                    'restored' => true,
                ];
            }

            $kk = KartuKeluarga::create([
                'nomor_kk' => $data['nomor_kk'],
                'dusun' => $data['dusun'],
                'rt' => $data['rt'],
                'rw' => $data['rw'],
                'alamat' => $data['alamat'] ?? null,
                'status_kesejahteraan' => $statusKesejahteraan,
                'status_kepemilikan_rumah' => $data['status_kepemilikan_rumah'] ?? null,
                'kondisi_rumah' => $data['kondisi_rumah'] ?? null,
                'jenis_listrik' => $data['jenis_listrik'] ?? null,
                'kamar_mandi' => $data['kamar_mandi'] ?? null,
                'penghasilan_bulanan' => $data['penghasilan_bulanan'] ?? null,
                'kepemilikan_usaha' => $data['kepemilikan_usaha'] ?? null,
                'kepemilikan_hewan_ternak' => $data['kepemilikan_hewan_ternak'] ?? null,
                'kepemilikan_kendaraan_elektronik' => $data['kepemilikan_kendaraan_elektronik'] ?? null,
                'kepemilikan_shml' => $data['kepemilikan_shml'] ?? null,
                'kepemilikan_tanah_bidang' => $data['kepemilikan_tanah_bidang'] ?? null,
                'kepemilikan_tanah_sawah' => $data['kepemilikan_tanah_sawah'] ?? null,
                'tanaman' => $data['tanaman'] ?? null,
            ]);

            if (! empty($data['anggota']) && is_array($data['anggota'])) {
                foreach ($data['anggota'] as $memberData) {
                    $this->storeOrRestorePenduduk(array_merge($memberData, [
                        'kartu_keluarga_id' => $kk->id,
                        'status_kependudukan' => $memberData['status_kependudukan'] ?? StatusKependudukan::Aktif->value,
                    ]));
                }
            }

            return [
                'model' => $kk->fresh(['penduduk']),
                'restored' => false,
            ];
        });
    }

    /**
     * Perbarui Kartu Keluarga dan sinkronkan status_kesejahteraan ke seluruh anggota keluarga di KK tersebut.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateKartuKeluarga(KartuKeluarga $kk, array $data): KartuKeluarga
    {
        return DB::transaction(function () use ($kk, $data) {
            $statusKesejahteraan = isset($data['status_kesejahteraan'])
                ? ($data['status_kesejahteraan'] instanceof StatusKesejahteraan
                    ? $data['status_kesejahteraan']->value
                    : (string) $data['status_kesejahteraan'])
                : ($kk->status_kesejahteraan instanceof StatusKesejahteraan
                    ? $kk->status_kesejahteraan->value
                    : (string) $kk->status_kesejahteraan);

            if ($statusKesejahteraan === '') {
                $statusKesejahteraan = StatusKesejahteraan::NonPrioritas->value;
            }

            $kk->update([
                'nomor_kk' => $data['nomor_kk'] ?? $kk->nomor_kk,
                'dusun' => $data['dusun'] ?? $kk->dusun,
                'rt' => $data['rt'] ?? $kk->rt,
                'rw' => $data['rw'] ?? $kk->rw,
                'alamat' => array_key_exists('alamat', $data) ? $data['alamat'] : $kk->alamat,
                'status_kesejahteraan' => $statusKesejahteraan,
                'status_kepemilikan_rumah' => array_key_exists('status_kepemilikan_rumah', $data) ? $data['status_kepemilikan_rumah'] : $kk->status_kepemilikan_rumah,
                'kondisi_rumah' => array_key_exists('kondisi_rumah', $data) ? $data['kondisi_rumah'] : $kk->kondisi_rumah,
                'jenis_listrik' => array_key_exists('jenis_listrik', $data) ? $data['jenis_listrik'] : $kk->jenis_listrik,
                'kamar_mandi' => array_key_exists('kamar_mandi', $data) ? $data['kamar_mandi'] : $kk->kamar_mandi,
                'penghasilan_bulanan' => array_key_exists('penghasilan_bulanan', $data) ? $data['penghasilan_bulanan'] : $kk->penghasilan_bulanan,
                'kepemilikan_usaha' => array_key_exists('kepemilikan_usaha', $data) ? $data['kepemilikan_usaha'] : $kk->kepemilikan_usaha,
                'kepemilikan_hewan_ternak' => array_key_exists('kepemilikan_hewan_ternak', $data) ? $data['kepemilikan_hewan_ternak'] : $kk->kepemilikan_hewan_ternak,
                'kepemilikan_kendaraan_elektronik' => array_key_exists('kepemilikan_kendaraan_elektronik', $data) ? $data['kepemilikan_kendaraan_elektronik'] : $kk->kepemilikan_kendaraan_elektronik,
                'kepemilikan_shml' => array_key_exists('kepemilikan_shml', $data) ? $data['kepemilikan_shml'] : $kk->kepemilikan_shml,
                'kepemilikan_tanah_bidang' => array_key_exists('kepemilikan_tanah_bidang', $data) ? $data['kepemilikan_tanah_bidang'] : $kk->kepemilikan_tanah_bidang,
                'kepemilikan_tanah_sawah' => array_key_exists('kepemilikan_tanah_sawah', $data) ? $data['kepemilikan_tanah_sawah'] : $kk->kepemilikan_tanah_sawah,
                'tanaman' => array_key_exists('tanaman', $data) ? $data['tanaman'] : $kk->tanaman,
            ]);

            return $kk->fresh();
        });
    }

    /**
     * Simpan atau pulihkan (restore) Penduduk yang pernah di-soft-delete berdasarkan NIK.
     *
     * @param  array<string, mixed>  $data
     * @return array{model: Penduduk, restored: bool, reminder: ?string}
     */
    public function storeOrRestorePenduduk(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $existing = Penduduk::withTrashed()
                ->where('nik', $data['nik'])
                ->first();

            $statusKependudukan = isset($data['status_kependudukan'])
                ? ($data['status_kependudukan'] instanceof StatusKependudukan
                    ? $data['status_kependudukan']->value
                    : (string) $data['status_kependudukan'])
                : StatusKependudukan::Aktif->value;

            $this->assertUniqueActiveFamilyRole(
                (int) $data['kartu_keluarga_id'],
                (string) $data['hubungan_keluarga'],
                $statusKependudukan,
                $existing?->id,
                'hubungan_keluarga'
            );

            if (isset($data['status_kesejahteraan']) && $data['status_kesejahteraan'] !== '') {
                $statusKesejahteraan = $data['status_kesejahteraan'] instanceof StatusKesejahteraan
                    ? $data['status_kesejahteraan']->value
                    : (string) $data['status_kesejahteraan'];

                KartuKeluarga::query()
                    ->whereKey($data['kartu_keluarga_id'])
                    ->update(['status_kesejahteraan' => $statusKesejahteraan]);
            }

            $payload = [
                'kartu_keluarga_id' => $data['kartu_keluarga_id'],
                'nik' => $data['nik'],
                'nama_lengkap' => $data['nama_lengkap'],
                'tempat_lahir' => $data['tempat_lahir'],
                'tanggal_lahir' => $data['tanggal_lahir'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'agama' => $data['agama'],
                'suku' => $data['suku'] ?? null,
                'kewarganegaraan' => ! empty($data['kewarganegaraan']) ? $data['kewarganegaraan'] : 'WNI',
                'pendidikan' => $data['pendidikan'] ?? null,
                'peserta_kip_pip' => $data['peserta_kip_pip'] ?? null,
                'kelas_sekolah' => $data['kelas_sekolah'] ?? null,
                'pekerjaan' => $data['pekerjaan'] ?? null,
                'status_perkawinan' => $data['status_perkawinan'],
                'hubungan_keluarga' => $data['hubungan_keluarga'],
                'jenis_bpjs' => $data['jenis_bpjs'] ?? null,
                'status_kependudukan' => $statusKependudukan,
                'tanggal_mutasi' => $statusKependudukan === StatusKependudukan::Aktif->value
                    ? null
                    : ($data['tanggal_mutasi'] ?? now()->toDateString()),
                'catatan_mutasi' => $data['catatan_mutasi'] ?? null,
            ];

            if ($existing !== null) {
                if (! $existing->trashed()) {
                    throw ValidationException::withMessages([
                        'nik' => 'NIK sudah terdaftar pada data penduduk aktif.',
                    ]);
                }

                $existing->restore();
                $existing->update($payload);
                $penduduk = $existing->fresh(['kartuKeluarga']);
                $restored = true;
            } else {
                $penduduk = Penduduk::create($payload)->load('kartuKeluarga');
                $restored = false;
            }

            $reminder = $penduduk->kartuKeluarga
                ? $this->getKepalaKeluargaWarning($penduduk->kartuKeluarga)
                : null;

            return [
                'model' => $penduduk,
                'restored' => $restored,
                'reminder' => $reminder,
            ];
        });
    }

    /**
     * Perbarui biodata penduduk (dan jalankan aturan transisi status bila status_kependudukan ikut berubah).
     *
     * @param  array<string, mixed>  $data
     * @return array{model: Penduduk, reminder: ?string}
     */
    public function updatePenduduk(Penduduk $penduduk, array $data): array
    {
        return DB::transaction(function () use ($penduduk, $data) {
            $oldKkId = $penduduk->kartu_keluarga_id;
            $oldStatus = $penduduk->status_kependudukan instanceof StatusKependudukan
                ? $penduduk->status_kependudukan
                : StatusKependudukan::from((string) $penduduk->status_kependudukan);

            $newStatusValue = isset($data['status_kependudukan'])
                ? ($data['status_kependudukan'] instanceof StatusKependudukan
                    ? $data['status_kependudukan']->value
                    : (string) $data['status_kependudukan'])
                : $oldStatus->value;

            $newStatus = StatusKependudukan::from($newStatusValue);
            $targetKkId = (int) ($data['kartu_keluarga_id'] ?? $penduduk->kartu_keluarga_id);
            $targetHubungan = (string) ($data['hubungan_keluarga'] ?? $penduduk->hubungan_keluarga);

            $this->assertUniqueActiveFamilyRole(
                $targetKkId,
                $targetHubungan,
                $newStatus->value,
                $penduduk->id,
                'hubungan_keluarga'
            );

            if ($oldStatus !== $newStatus) {
                $this->validateAndApplyStatusTransition(
                    $penduduk,
                    $oldStatus,
                    $newStatus,
                    $data['tanggal_mutasi'] ?? null,
                    $data['catatan_mutasi'] ?? null
                );
            }

            $updatePayload = [
                'kartu_keluarga_id' => $targetKkId,
                'nik' => $data['nik'] ?? $penduduk->nik,
                'nama_lengkap' => $data['nama_lengkap'] ?? $penduduk->nama_lengkap,
                'tempat_lahir' => $data['tempat_lahir'] ?? $penduduk->tempat_lahir,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? $penduduk->tanggal_lahir,
                'jenis_kelamin' => $data['jenis_kelamin'] ?? $penduduk->jenis_kelamin,
                'agama' => $data['agama'] ?? $penduduk->agama,
                'suku' => array_key_exists('suku', $data) ? $data['suku'] : $penduduk->suku,
                'kewarganegaraan' => array_key_exists('kewarganegaraan', $data) && ! empty($data['kewarganegaraan'])
                    ? $data['kewarganegaraan']
                    : ($penduduk->kewarganegaraan ?: 'WNI'),
                'pendidikan' => array_key_exists('pendidikan', $data) ? $data['pendidikan'] : $penduduk->pendidikan,
                'peserta_kip_pip' => array_key_exists('peserta_kip_pip', $data) ? $data['peserta_kip_pip'] : $penduduk->peserta_kip_pip,
                'kelas_sekolah' => array_key_exists('kelas_sekolah', $data) ? $data['kelas_sekolah'] : $penduduk->kelas_sekolah,
                'pekerjaan' => array_key_exists('pekerjaan', $data) ? $data['pekerjaan'] : $penduduk->pekerjaan,
                'status_perkawinan' => $data['status_perkawinan'] ?? $penduduk->status_perkawinan,
                'hubungan_keluarga' => $data['hubungan_keluarga'] ?? $penduduk->hubungan_keluarga,
                'jenis_bpjs' => array_key_exists('jenis_bpjs', $data) ? $data['jenis_bpjs'] : $penduduk->jenis_bpjs,
            ];

            if ($oldStatus === $newStatus) {
                if (array_key_exists('tanggal_mutasi', $data)) {
                    $updatePayload['tanggal_mutasi'] = $data['tanggal_mutasi'];
                }
                if (array_key_exists('catatan_mutasi', $data)) {
                    $updatePayload['catatan_mutasi'] = $data['catatan_mutasi'];
                }
            }

            $penduduk->update($updatePayload);
            $penduduk = $penduduk->fresh(['kartuKeluarga']);

            $reminder = $penduduk->kartuKeluarga
                ? $this->getKepalaKeluargaWarning($penduduk->kartuKeluarga)
                : null;

            if ($reminder === null && $oldKkId !== $penduduk->kartu_keluarga_id) {
                $oldKk = KartuKeluarga::find($oldKkId);
                if ($oldKk !== null) {
                    $reminder = $this->getKepalaKeluargaWarning($oldKk);
                }
            }

            return [
                'model' => $penduduk,
                'reminder' => $reminder,
            ];
        });
    }

    /**
     * Mutasi / Reaktivasi / Koreksi status kependudukan warga dalam transaksi atomik.
     *
     * @return array{model: Penduduk, reminder: ?string}
     */
    public function mutasiPenduduk(
        Penduduk $penduduk,
        StatusKependudukan|string $targetStatus,
        ?string $tanggalMutasi = null,
        ?string $catatanMutasi = null
    ): array {
        return DB::transaction(function () use ($penduduk, $targetStatus, $tanggalMutasi, $catatanMutasi) {
            $oldStatus = $penduduk->status_kependudukan instanceof StatusKependudukan
                ? $penduduk->status_kependudukan
                : StatusKependudukan::from((string) $penduduk->status_kependudukan);

            $newStatus = $targetStatus instanceof StatusKependudukan
                ? $targetStatus
                : StatusKependudukan::from((string) $targetStatus);

            if ($oldStatus === $newStatus) {
                throw ValidationException::withMessages([
                    'status_kependudukan' => 'Status kependudukan baru harus berbeda dari status saat ini.',
                ]);
            }

            $this->assertUniqueActiveFamilyRole(
                (int) $penduduk->kartu_keluarga_id,
                (string) $penduduk->hubungan_keluarga,
                $newStatus->value,
                $penduduk->id,
                'status_kependudukan'
            );

            $this->validateAndApplyStatusTransition(
                $penduduk,
                $oldStatus,
                $newStatus,
                $tanggalMutasi,
                $catatanMutasi
            );

            $penduduk = $penduduk->fresh(['kartuKeluarga']);
            $reminder = $penduduk->kartuKeluarga
                ? $this->getKepalaKeluargaWarning($penduduk->kartuKeluarga)
                : null;

            return [
                'model' => $penduduk,
                'reminder' => $reminder,
            ];
        });
    }

    /**
     * Validasi prasyarat state machine dan terapkan efek samping mutasi terhadap PenerimaBansos.
     */
    protected function validateAndApplyStatusTransition(
        Penduduk $penduduk,
        StatusKependudukan $oldStatus,
        StatusKependudukan $newStatus,
        ?string $tanggalMutasi,
        ?string $catatanMutasi
    ): void {
        $trimmedCatatan = $catatanMutasi !== null ? trim($catatanMutasi) : '';

        // 1. Koreksi dari Meninggal Dunia -> Aktif (atau Pindah Keluar): tolak bila ada Surat Kematian berstatus Terbit
        if ($oldStatus === StatusKependudukan::MeninggalDunia) {
            $hasTerbitSuratKematian = $penduduk->suratKeluar()
                ->where('jenis_surat', JenisSurat::Kematian)
                ->where('status', StatusSuratKeluar::Terbit)
                ->exists();

            if ($hasTerbitSuratKematian) {
                throw ValidationException::withMessages([
                    'status_kependudukan' => 'Status kependudukan tidak dapat dikembalikan ke Aktif karena warga ini telah memiliki Surat Keterangan Kematian berstatus Terbit.',
                ]);
            }
        }

        // 2. Reaktivasi Pindah Keluar -> Aktif: wajib mengisi catatan_mutasi
        if ($oldStatus === StatusKependudukan::PindahKeluar && $newStatus === StatusKependudukan::Aktif) {
            if ($trimmedCatatan === '') {
                throw ValidationException::withMessages([
                    'catatan_mutasi' => 'Catatan mutasi wajib diisi saat melakukan reaktivasi warga dari status Pindah Keluar ke Aktif.',
                ]);
            }
        }

        // 3. Perbarui status_kependudukan, tanggal_mutasi, dan catatan_mutasi pada penduduk
        $penduduk->update([
            'status_kependudukan' => $newStatus->value,
            'tanggal_mutasi' => $tanggalMutasi ?: now()->toDateString(),
            'catatan_mutasi' => $trimmedCatatan !== '' ? $trimmedCatatan : $penduduk->catatan_mutasi,
        ]);
    }

    /**
     * Cari anggota aktif lain dalam 1 KK yang sudah memegang peran tunggal (Kepala Keluarga / Istri).
     */
    public function findConflictingActiveRoleHolder(
        int $kartuKeluargaId,
        string $hubunganKeluarga,
        ?int $ignorePendudukId = null
    ): ?Penduduk {
        if (! array_key_exists($hubunganKeluarga, self::UNIQUE_ACTIVE_HUBUNGAN)) {
            return null;
        }

        return Penduduk::query()
            ->where('kartu_keluarga_id', $kartuKeluargaId)
            ->where('hubungan_keluarga', $hubunganKeluarga)
            ->where('status_kependudukan', StatusKependudukan::Aktif->value)
            ->when($ignorePendudukId !== null, fn ($q) => $q->where('id', '!=', $ignorePendudukId))
            ->first();
    }

    /**
     * Pastikan dalam 1 KK tidak terdapat lebih dari 1 Kepala Keluarga aktif atau 1 Istri aktif.
     */
    public function assertUniqueActiveFamilyRole(
        int $kartuKeluargaId,
        string $hubunganKeluarga,
        string $statusKependudukan,
        ?int $ignorePendudukId = null,
        string $errorField = 'hubungan_keluarga'
    ): void {
        if (
            $statusKependudukan !== StatusKependudukan::Aktif->value ||
            ! array_key_exists($hubunganKeluarga, self::UNIQUE_ACTIVE_HUBUNGAN)
        ) {
            return;
        }

        $conflict = $this->findConflictingActiveRoleHolder(
            $kartuKeluargaId,
            $hubunganKeluarga,
            $ignorePendudukId
        );

        if ($conflict !== null) {
            $label = self::UNIQUE_ACTIVE_HUBUNGAN[$hubunganKeluarga];

            throw ValidationException::withMessages([
                $errorField => "Dalam 1 Kartu Keluarga tidak boleh terdapat lebih dari 1 {$label} aktif. Saat ini {$label} aktif pada KK ini adalah {$conflict->nama_lengkap} (NIK: {$conflict->nik}).",
            ]);
        }
    }

    /**
     * Tentukan Kepala Keluarga utama untuk tampilan KK: prioritaskan yang berstatus Aktif,
     * baru fallback ke Kepala Keluarga non-aktif jika belum ada pengganti aktif.
     *
     * @param  Collection<int, Penduduk>  $members
     */
    public function resolvePrimaryKepalaKeluarga(Collection $members): ?Penduduk
    {
        $activeKepala = $members->first(function (Penduduk $p) {
            $status = $p->status_kependudukan instanceof StatusKependudukan
                ? $p->status_kependudukan->value
                : (string) $p->status_kependudukan;

            return $p->hubungan_keluarga === 'kepala_keluarga'
                && $status === StatusKependudukan::Aktif->value;
        });

        return $activeKepala ?? $members->firstWhere('hubungan_keluarga', 'kepala_keluarga');
    }

    /**
     * Deteksi apakah KK memiliki Kepala Keluarga non-aktif (Meninggal Dunia / Pindah Keluar)
     * sementara masih terdapat anggota keluarga berstatus Aktif di KK yang sama.
     */
    public function needsKepalaKeluargaUpdate(KartuKeluarga $kk): bool
    {
        return $this->getKepalaKeluargaWarning($kk) !== null;
    }

    /**
     * Kembalikan pesan peringatan jika Kepala Keluarga non-aktif sementara masih ada anggota aktif di KK yang sama.
     */
    public function getKepalaKeluargaWarning(KartuKeluarga $kk): ?string
    {
        $members = $kk->relationLoaded('penduduk')
            ? $kk->penduduk
            : $kk->penduduk()->get();

        if ($members->isEmpty()) {
            return null;
        }

        $hasActiveKepalaKeluarga = $members->contains(function (Penduduk $p) {
            $status = $p->status_kependudukan instanceof StatusKependudukan
                ? $p->status_kependudukan
                : StatusKependudukan::tryFrom((string) $p->status_kependudukan);

            return $p->hubungan_keluarga === 'kepala_keluarga'
                && $status === StatusKependudukan::Aktif;
        });

        if ($hasActiveKepalaKeluarga) {
            return null;
        }

        $nonActiveKepala = $members->first(function (Penduduk $p) {
            $status = $p->status_kependudukan instanceof StatusKependudukan
                ? $p->status_kependudukan
                : StatusKependudukan::tryFrom((string) $p->status_kependudukan);

            return $p->hubungan_keluarga === 'kepala_keluarga'
                && in_array($status, [StatusKependudukan::MeninggalDunia, StatusKependudukan::PindahKeluar], true);
        });

        if ($nonActiveKepala === null) {
            return null;
        }

        $hasOtherActiveMembers = $members->contains(function (Penduduk $p) use ($nonActiveKepala) {
            $status = $p->status_kependudukan instanceof StatusKependudukan
                ? $p->status_kependudukan
                : StatusKependudukan::tryFrom((string) $p->status_kependudukan);

            return $p->id !== $nonActiveKepala->id
                && $status === StatusKependudukan::Aktif;
        });

        if (! $hasOtherActiveMembers) {
            return null;
        }

        $statusEnum = $nonActiveKepala->status_kependudukan instanceof StatusKependudukan
            ? $nonActiveKepala->status_kependudukan
            : StatusKependudukan::from((string) $nonActiveKepala->status_kependudukan);

        return sprintf(
            'Pengingat: Kepala Keluarga (%s) pada KK %s kini berstatus %s, sementara masih ada anggota keluarga aktif. Silakan perbarui Kepala Keluarga pada KK tersebut.',
            $nonActiveKepala->nama_lengkap,
            $kk->nomor_kk,
            $statusEnum->label()
        );
    }

    /**
     * Normalisasi parameter filter & pengurutan Tab Individu agar aman dan konsisten.
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     search: string,
     *     dusun: string,
     *     status_kependudukan: string,
     *     status_kesejahteraan: string,
     *     jenis_kelamin: string,
     *     hubungan_keluarga: string,
     *     usia_min: string,
     *     usia_max: string,
     *     status_perkawinan: string,
     *     jenis_bpjs: string,
     *     peserta_kip_pip: string,
     *     sort: string
     * }
     */
    public function normalizeIndividuFilters(array $raw): array
    {
        $usiaMinRaw = trim((string) ($raw['usia_min'] ?? ''));
        $usiaMaxRaw = trim((string) ($raw['usia_max'] ?? ''));

        $usiaMin = ($usiaMinRaw !== '' && is_numeric($usiaMinRaw))
            ? max(0, min(150, (int) $usiaMinRaw))
            : null;
        $usiaMax = ($usiaMaxRaw !== '' && is_numeric($usiaMaxRaw))
            ? max(0, min(150, (int) $usiaMaxRaw))
            : null;

        if ($usiaMin !== null && $usiaMax !== null && $usiaMin > $usiaMax) {
            [$usiaMin, $usiaMax] = [$usiaMax, $usiaMin];
        }

        $statusPerkawinanRaw = trim((string) ($raw['status_perkawinan'] ?? ''));
        $statusPerkawinan = in_array($statusPerkawinanRaw, ['belum_kawin', 'kawin', 'cerai_hidup', 'cerai_mati'], true)
            ? $statusPerkawinanRaw
            : '';

        $jenisBpjsRaw = strtolower(trim((string) ($raw['jenis_bpjs'] ?? '')));
        $jenisBpjs = in_array($jenisBpjsRaw, ['pemerintah', 'mandiri', 'ketenagakerjaan', 'tidak_ada'], true)
            ? $jenisBpjsRaw
            : '';

        $pesertaKipPipRaw = strtolower(trim((string) ($raw['peserta_kip_pip'] ?? '')));
        $pesertaKipPip = in_array($pesertaKipPipRaw, ['pip', 'kip', 'tidak'], true)
            ? $pesertaKipPipRaw
            : '';

        $sortRaw = trim((string) ($raw['sort'] ?? ''));
        $sort = in_array($sortRaw, self::VALID_INDIVIDU_SORTS, true)
            ? $sortRaw
            : '';

        return [
            'search' => trim((string) ($raw['search'] ?? '')),
            'dusun' => trim((string) ($raw['dusun'] ?? '')),
            'status_kependudukan' => trim((string) ($raw['status_kependudukan'] ?? '')),
            'status_kesejahteraan' => trim((string) ($raw['status_kesejahteraan'] ?? '')),
            'jenis_kelamin' => trim((string) ($raw['jenis_kelamin'] ?? '')),
            'hubungan_keluarga' => trim((string) ($raw['hubungan_keluarga'] ?? '')),
            'usia_min' => $usiaMin !== null ? (string) $usiaMin : '',
            'usia_max' => $usiaMax !== null ? (string) $usiaMax : '',
            'status_perkawinan' => $statusPerkawinan,
            'jenis_bpjs' => $jenisBpjs,
            'peserta_kip_pip' => $pesertaKipPip,
            'sort' => $sort,
        ];
    }

    /**
     * Terapkan seluruh filter & pengurutan Tab Individu ke query Penduduk.
     *
     * @param  Builder<Penduduk>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Penduduk>
     */
    public function applyIndividuFilters(Builder $query, array $filters, bool $applyDefaultSort = true): Builder
    {
        $f = $this->normalizeIndividuFilters($filters);
        $today = Carbon::today();

        $query
            ->when($f['search'] !== '', function (Builder $q) use ($f) {
                $search = $f['search'];
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('nik', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%")
                        ->orWhereHas('kartuKeluarga', fn (Builder $kkQ) => $kkQ
                            ->where('nomor_kk', 'like', "%{$search}%")
                            ->orWhere('dusun', 'like', "%{$search}%")
                            ->orWhere('alamat', 'like', "%{$search}%"));
                });
            })
            ->when($f['dusun'] !== '', function (Builder $q) use ($f) {
                $q->whereHas('kartuKeluarga', fn (Builder $kkQ) => $kkQ->where('dusun', $f['dusun']));
            })
            ->when($f['status_kependudukan'] !== '', function (Builder $q) use ($f) {
                $q->where('status_kependudukan', $f['status_kependudukan']);
            })
            ->when($f['status_kesejahteraan'] !== '', function (Builder $q) use ($f) {
                $q->whereHas('kartuKeluarga', fn (Builder $kkQ) => $kkQ->where('status_kesejahteraan', $f['status_kesejahteraan']));
            })
            ->when($f['jenis_kelamin'] !== '', function (Builder $q) use ($f) {
                $q->where('jenis_kelamin', $f['jenis_kelamin']);
            })
            ->when($f['hubungan_keluarga'] !== '', function (Builder $q) use ($f) {
                $q->where('hubungan_keluarga', $f['hubungan_keluarga']);
            })
            ->when($f['usia_min'] !== '', function (Builder $q) use ($f, $today) {
                $maxDob = $today->copy()->subYears((int) $f['usia_min'])->toDateString();
                $q->whereDate('tanggal_lahir', '<=', $maxDob);
            })
            ->when($f['usia_max'] !== '', function (Builder $q) use ($f, $today) {
                $minDobExclusive = $today->copy()->subYears((int) $f['usia_max'] + 1)->toDateString();
                $q->whereDate('tanggal_lahir', '>', $minDobExclusive);
            })
            ->when($f['status_perkawinan'] !== '', function (Builder $q) use ($f) {
                $q->where('status_perkawinan', $f['status_perkawinan']);
            })
            ->when($f['jenis_bpjs'] !== '', function (Builder $q) use ($f) {
                match ($f['jenis_bpjs']) {
                    'pemerintah' => $q->where(function (Builder $sub) {
                        $sub->whereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%pemerint%'])
                            ->orWhereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%pemrint%'])
                            ->orWhereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%pbi%'])
                            ->orWhereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%kis%']);
                    }),
                    'mandiri' => $q->whereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%mandiri%']),
                    'ketenagakerjaan' => $q->whereRaw("LOWER(TRIM(COALESCE(jenis_bpjs, ''))) LIKE ?", ['%ketenagakerjaan%']),
                    'tidak_ada' => $q->where(function (Builder $sub) {
                        $sub->whereNull('jenis_bpjs')
                            ->orWhereRaw("TRIM(jenis_bpjs) = ''")
                            ->orWhereRaw("LOWER(TRIM(jenis_bpjs)) LIKE ?", ['%tidak%'])
                            ->orWhereRaw("LOWER(TRIM(jenis_bpjs)) IN ('-', 'belum')");
                    }),
                    default => null,
                };
            })
            ->when($f['peserta_kip_pip'] !== '', function (Builder $q) use ($f) {
                match ($f['peserta_kip_pip']) {
                    'pip' => $q->whereRaw("LOWER(TRIM(COALESCE(peserta_kip_pip, ''))) = 'pip'"),
                    'kip' => $q->whereRaw("LOWER(TRIM(COALESCE(peserta_kip_pip, ''))) LIKE 'kip%'"),
                    'tidak' => $q->where(function (Builder $sub) {
                        $sub->whereNull('peserta_kip_pip')
                            ->orWhereRaw("TRIM(peserta_kip_pip) = ''")
                            ->orWhereRaw("LOWER(TRIM(peserta_kip_pip)) IN ('tidak', '-', 'belum')");
                    }),
                    default => null,
                };
            });

        if ($f['sort'] !== '') {
            match ($f['sort']) {
                'nama_desc' => $query->orderBy('nama_lengkap', 'desc'),
                'usia_termuda' => $query->orderBy('tanggal_lahir', 'desc')->orderBy('nama_lengkap', 'asc'),
                'usia_tertua' => $query->orderBy('tanggal_lahir', 'asc')->orderBy('nama_lengkap', 'asc'),
                default => $query->orderBy('nama_lengkap', 'asc'),
            };
        } elseif ($applyDefaultSort) {
            $query->orderBy('nama_lengkap', 'asc');
        }

        return $query;
    }

    /**
     * Normalisasi parameter filter & pengurutan Tab Kartu Keluarga (KK).
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     search: string,
     *     dusun: string,
     *     status_kesejahteraan: string,
     *     status_kepemilikan_rumah: string,
     *     kondisi_rumah: string,
     *     kamar_mandi: string,
     *     kepemilikan_usaha: string,
     *     sort_kk: string
     * }
     */
    public function normalizeKkFilters(array $raw): array
    {
        $statusRumahRaw = strtolower(trim((string) ($raw['status_kepemilikan_rumah'] ?? '')));
        $statusRumah = in_array($statusRumahRaw, ['milik_sendiri', 'menumpang', 'sewa_kontrak', 'belum_terdata'], true)
            ? $statusRumahRaw
            : '';

        $kondisiRumahRaw = strtolower(trim((string) ($raw['kondisi_rumah'] ?? '')));
        $kondisiRumah = in_array($kondisiRumahRaw, ['permanen', 'semi_permanen', 'rumah_panggung', 'rumah_kayu', 'baik', 'belum_terdata'], true)
            ? $kondisiRumahRaw
            : '';

        $kamarMandiRaw = strtolower(trim((string) ($raw['kamar_mandi'] ?? '')));
        $kamarMandi = in_array($kamarMandiRaw, ['ada', 'tidak_ada', 'belum_terdata'], true)
            ? $kamarMandiRaw
            : '';

        $usahaRaw = strtolower(trim((string) ($raw['kepemilikan_usaha'] ?? '')));
        $usaha = in_array($usahaRaw, ['punya', 'tidak_punya'], true)
            ? $usahaRaw
            : '';

        $sortKkRaw = trim((string) ($raw['sort_kk'] ?? ''));
        $sortKk = in_array($sortKkRaw, self::VALID_KK_SORTS, true)
            ? $sortKkRaw
            : '';

        return [
            'search' => trim((string) ($raw['search'] ?? '')),
            'dusun' => trim((string) ($raw['dusun'] ?? '')),
            'status_kesejahteraan' => trim((string) ($raw['status_kesejahteraan'] ?? '')),
            'status_kepemilikan_rumah' => $statusRumah,
            'kondisi_rumah' => $kondisiRumah,
            'kamar_mandi' => $kamarMandi,
            'kepemilikan_usaha' => $usaha,
            'sort_kk' => $sortKk,
        ];
    }

    /**
     * Terapkan seluruh filter hunian, usaha UMKM, pencarian, & pengurutan Tab Kartu Keluarga (KK).
     *
     * @param  Builder<KartuKeluarga>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<KartuKeluarga>
     */
    public function applyKkFilters(Builder $query, array $filters, bool $applySort = true): Builder
    {
        $f = $this->normalizeKkFilters($filters);

        $query
            ->when($f['search'] !== '', function (Builder $q) use ($f) {
                $search = $f['search'];
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('nomor_kk', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%")
                        ->orWhere('dusun', 'like', "%{$search}%")
                        ->orWhereHas('penduduk', fn (Builder $memberQ) => $memberQ
                            ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nik', 'like', "%{$search}%"));
                });
            })
            ->when($f['dusun'] !== '', fn (Builder $q) => $q->where('dusun', $f['dusun']))
            ->when($f['status_kesejahteraan'] !== '', fn (Builder $q) => $q->where('status_kesejahteraan', $f['status_kesejahteraan']))
            ->when($f['status_kepemilikan_rumah'] !== '', function (Builder $q) use ($f) {
                match ($f['status_kepemilikan_rumah']) {
                    'milik_sendiri' => $q->whereRaw("LOWER(TRIM(COALESCE(status_kepemilikan_rumah, ''))) = 'milik sendiri'"),
                    'menumpang' => $q->whereRaw("LOWER(TRIM(COALESCE(status_kepemilikan_rumah, ''))) = 'menumpang'"),
                    'sewa_kontrak' => $q->whereRaw("LOWER(TRIM(COALESCE(status_kepemilikan_rumah, ''))) = 'sewa/kontrak'"),
                    'belum_terdata' => $q->where(function (Builder $sub) {
                        $sub->whereNull('status_kepemilikan_rumah')
                            ->orWhereRaw("TRIM(status_kepemilikan_rumah) = ''");
                    }),
                    default => null,
                };
            })
            ->when($f['kondisi_rumah'] !== '', function (Builder $q) use ($f) {
                match ($f['kondisi_rumah']) {
                    'permanen' => $q->whereRaw("LOWER(TRIM(COALESCE(kondisi_rumah, ''))) = 'permanen'"),
                    'semi_permanen' => $q->whereRaw("LOWER(TRIM(COALESCE(kondisi_rumah, ''))) = 'semi permanen'"),
                    'rumah_panggung' => $q->whereRaw("LOWER(TRIM(COALESCE(kondisi_rumah, ''))) = 'rumah panggung'"),
                    'rumah_kayu' => $q->whereRaw("LOWER(TRIM(COALESCE(kondisi_rumah, ''))) = 'rumah kayu'"),
                    'baik' => $q->whereRaw("LOWER(TRIM(COALESCE(kondisi_rumah, ''))) = 'baik'"),
                    'belum_terdata' => $q->where(function (Builder $sub) {
                        $sub->whereNull('kondisi_rumah')
                            ->orWhereRaw("TRIM(kondisi_rumah) = ''");
                    }),
                    default => null,
                };
            })
            ->when($f['kamar_mandi'] !== '', function (Builder $q) use ($f) {
                match ($f['kamar_mandi']) {
                    'ada' => $q->whereRaw("LOWER(TRIM(COALESCE(kamar_mandi, ''))) = 'ada'"),
                    'tidak_ada' => $q->whereRaw("LOWER(TRIM(COALESCE(kamar_mandi, ''))) = 'tidak ada'"),
                    'belum_terdata' => $q->where(function (Builder $sub) {
                        $sub->whereNull('kamar_mandi')
                            ->orWhereRaw("TRIM(kamar_mandi) = ''");
                    }),
                    default => null,
                };
            })
            ->when($f['kepemilikan_usaha'] !== '', function (Builder $q) use ($f) {
                match ($f['kepemilikan_usaha']) {
                    'punya' => $q->whereNotNull('kepemilikan_usaha')
                        ->whereRaw("TRIM(kepemilikan_usaha) != ''")
                        ->whereRaw("LOWER(TRIM(kepemilikan_usaha)) NOT IN ('-', 'tidak', 'tidak ada')"),
                    'tidak_punya' => $q->where(function (Builder $sub) {
                        $sub->whereNull('kepemilikan_usaha')
                            ->orWhereRaw("TRIM(kepemilikan_usaha) = ''")
                            ->orWhereRaw("LOWER(TRIM(kepemilikan_usaha)) IN ('-', 'tidak', 'tidak ada')");
                    }),
                    default => null,
                };
            });

        if ($applySort) {
            match ($f['sort_kk']) {
                'anggota_terbanyak' => $query
                    ->withCount([
                        'penduduk as jumlah_anggota_aktif_count' => fn (Builder $q) => $q->aktif(),
                        'penduduk as jumlah_anggota_total_count',
                    ])
                    ->orderByDesc('jumlah_anggota_aktif_count')
                    ->orderByDesc('jumlah_anggota_total_count')
                    ->orderBy('nomor_kk'),
                'anggota_tersedikit' => $query
                    ->withCount([
                        'penduduk as jumlah_anggota_aktif_count' => fn (Builder $q) => $q->aktif(),
                        'penduduk as jumlah_anggota_total_count',
                    ])
                    ->orderBy('jumlah_anggota_aktif_count')
                    ->orderBy('jumlah_anggota_total_count')
                    ->orderBy('nomor_kk'),
                'nama_kepala_asc', 'nama_kepala_desc' => $query
                    ->orderBy(
                        Penduduk::query()
                            ->select('nama_lengkap')
                            ->whereColumn('penduduk.kartu_keluarga_id', 'kartu_keluarga.id')
                            ->where('hubungan_keluarga', 'kepala_keluarga')
                            ->orderByRaw("CASE WHEN status_kependudukan = 'aktif' THEN 0 ELSE 1 END ASC")
                            ->orderBy('id')
                            ->limit(1),
                        $f['sort_kk'] === 'nama_kepala_desc' ? 'desc' : 'asc'
                    )
                    ->orderBy('nomor_kk'),
                default => $query->orderBy('nomor_kk'),
            };
        }

        return $query;
    }
}
