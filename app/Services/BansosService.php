<?php

namespace App\Services;

use App\Enums\JenisBansos;
use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\PenerimaBansos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BansosService
{
    /**
     * Daftar nilai status kesejahteraan yang termasuk sasaran prioritas DTSEN Desil 1-5.
     *
     * @return list<string>
     */
    public static function prioritasDesilValues(): array
    {
        return [
            StatusKesejahteraan::DtsenDesil1->value,
            StatusKesejahteraan::DtsenDesil2->value,
            StatusKesejahteraan::DtsenDesil3->value,
            StatusKesejahteraan::DtsenDesil4->value,
            StatusKesejahteraan::DtsenDesil5->value,
        ];
    }

    /**
     * Tambah atau pulihkan (upsert with trashed) penerima Bansos dengan validasi penduduk aktif.
     *
     * @param  array<string, mixed>  $data
     * @return array{model: PenerimaBansos, restored: bool}
     */
    public function storeOrRestore(array $data, ?int $userId = null): array
    {
        /** @var Penduduk|null $penduduk */
        $penduduk = Penduduk::query()->find($data['penduduk_id'] ?? null);

        if (! $penduduk) {
            throw ValidationException::withMessages([
                'penduduk_id' => 'Data penduduk tidak ditemukan.',
            ]);
        }

        $statusKependudukan = $penduduk->status_kependudukan instanceof StatusKependudukan
            ? $penduduk->status_kependudukan->value
            : (string) $penduduk->status_kependudukan;

        if ($statusKependudukan !== StatusKependudukan::Aktif->value) {
            throw ValidationException::withMessages([
                'penduduk_id' => 'Warga yang berstatus Meninggal Dunia atau Pindah Keluar tidak dapat didaftarkan sebagai penerima bantuan sosial baru.',
            ]);
        }

        $jenisBantuan = $data['jenis_bantuan'] instanceof JenisBansos
            ? $data['jenis_bantuan']->value
            : (string) $data['jenis_bantuan'];
        $enumJenis = JenisBansos::tryFrom($jenisBantuan);
        $kategoriBantuan = $enumJenis ? $enumJenis->kategori() : 'per_kk';
        $isPerKk = $enumJenis ? $enumJenis->isPerKk() : true;
        $namaKelompok = ($enumJenis && $enumJenis->isKelompok() && isset($data['nama_kelompok']) && trim((string) $data['nama_kelompok']) !== '')
            ? trim((string) $data['nama_kelompok'])
            : null;

        $tahunAnggaran = (int) $data['tahun_anggaran'];
        $tahapPenyaluran = trim((string) $data['tahap_penyaluran']);

        if ($isPerKk && $penduduk->kartu_keluarga_id) {
            $duplicate = PenerimaBansos::query()
                ->whereHas('penduduk', function (Builder $q) use ($penduduk) {
                    $q->where('kartu_keluarga_id', $penduduk->kartu_keluarga_id)
                        ->where('id', '!=', $penduduk->id)
                        ->where('status_kependudukan', StatusKependudukan::Aktif->value);
                })
                ->where('jenis_bantuan', $jenisBantuan)
                ->where('tahun_anggaran', $tahunAnggaran)
                ->with('penduduk')
                ->first();

            if ($duplicate) {
                $namaAnggota = $duplicate->penduduk?->nama_lengkap ?? 'Anggota keluarga lain';
                $labelProgram = $duplicate->jenis_bantuan instanceof JenisBansos
                    ? $duplicate->jenis_bantuan->label()
                    : (string) $duplicate->jenis_bantuan;

                throw ValidationException::withMessages([
                    'penduduk_id' => "Bantuan ganda dalam 1 KK dilarang: Anggota keluarga lain atas nama {$namaAnggota} sudah terdaftar aktif menerima {$labelProgram} pada tahun anggaran {$tahunAnggaran}.",
                ]);
            }
        }

        return DB::transaction(function () use (
            $penduduk,
            $jenisBantuan,
            $kategoriBantuan,
            $namaKelompok,
            $tahunAnggaran,
            $tahapPenyaluran,
            $data,
            $userId
        ) {
            $existing = PenerimaBansos::withTrashed()
                ->where('penduduk_id', $penduduk->id)
                ->where('jenis_bantuan', $jenisBantuan)
                ->where('tahun_anggaran', $tahunAnggaran)
                ->where('tahap_penyaluran', $tahapPenyaluran)
                ->lockForUpdate()
                ->first();

            $payload = [
                'penduduk_id' => $penduduk->id,
                'jenis_bantuan' => $jenisBantuan,
                'kategori_bantuan' => $kategoriBantuan,
                'nama_kelompok' => $namaKelompok,
                'bentuk_nominal' => trim((string) $data['bentuk_nominal']),
                'tahun_anggaran' => $tahunAnggaran,
                'tahap_penyaluran' => $tahapPenyaluran,
                'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
            ];

            if ($existing !== null) {
                $wasTrashed = $existing->trashed();
                if ($wasTrashed) {
                    $existing->restore();
                }

                $existing->update($payload);

                return [
                    'model' => $existing->fresh(['penduduk.kartuKeluarga']),
                    'restored' => $wasTrashed,
                ];
            }

            $created = PenerimaBansos::create([
                ...$payload,
                'created_by' => $userId ?? auth()->id(),
            ]);

            return [
                'model' => $created->load(['penduduk.kartuKeluarga']),
                'restored' => false,
            ];
        });
    }

    /**
     * Perbarui data penerima Bansos.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(PenerimaBansos $penerimaBansos, array $data): PenerimaBansos
    {
        $targetPendudukId = isset($data['penduduk_id']) ? (int) $data['penduduk_id'] : (int) $penerimaBansos->penduduk_id;
        /** @var Penduduk|null $penduduk */
        $penduduk = Penduduk::query()->find($targetPendudukId);

        if (! $penduduk) {
            throw ValidationException::withMessages([
                'penduduk_id' => 'Data penduduk tidak ditemukan.',
            ]);
        }

        $statusKependudukan = $penduduk->status_kependudukan instanceof StatusKependudukan
            ? $penduduk->status_kependudukan->value
            : (string) $penduduk->status_kependudukan;

        if ($statusKependudukan !== StatusKependudukan::Aktif->value) {
            throw ValidationException::withMessages([
                'penduduk_id' => 'Warga non-aktif (Meninggal Dunia / Pindah Keluar) tidak dapat ditetapkan sebagai penerima bantuan sosial aktif.',
            ]);
        }

        $jenisBantuan = isset($data['jenis_bantuan'])
            ? ($data['jenis_bantuan'] instanceof JenisBansos ? $data['jenis_bantuan']->value : (string) $data['jenis_bantuan'])
            : ($penerimaBansos->jenis_bantuan instanceof JenisBansos ? $penerimaBansos->jenis_bantuan->value : (string) $penerimaBansos->jenis_bantuan);
        $enumJenis = JenisBansos::tryFrom($jenisBantuan);
        $kategoriBantuan = $enumJenis ? $enumJenis->kategori() : 'per_kk';
        $isPerKk = $enumJenis ? $enumJenis->isPerKk() : true;
        $namaKelompok = ($enumJenis && $enumJenis->isKelompok())
            ? (array_key_exists('nama_kelompok', $data)
                ? (trim((string) $data['nama_kelompok']) !== '' ? trim((string) $data['nama_kelompok']) : null)
                : $penerimaBansos->nama_kelompok)
            : null;

        $tahunAnggaran = isset($data['tahun_anggaran']) ? (int) $data['tahun_anggaran'] : (int) $penerimaBansos->tahun_anggaran;

        if ($isPerKk && $penduduk->kartu_keluarga_id) {
            $duplicate = PenerimaBansos::query()
                ->where('id', '!=', $penerimaBansos->id)
                ->whereHas('penduduk', function (Builder $q) use ($penduduk) {
                    $q->where('kartu_keluarga_id', $penduduk->kartu_keluarga_id)
                        ->where('id', '!=', $penduduk->id)
                        ->where('status_kependudukan', StatusKependudukan::Aktif->value);
                })
                ->where('jenis_bantuan', $jenisBantuan)
                ->where('tahun_anggaran', $tahunAnggaran)
                ->with('penduduk')
                ->first();

            if ($duplicate) {
                $namaAnggota = $duplicate->penduduk?->nama_lengkap ?? 'Anggota keluarga lain';
                $labelProgram = $duplicate->jenis_bantuan instanceof JenisBansos
                    ? $duplicate->jenis_bantuan->label()
                    : (string) $duplicate->jenis_bantuan;

                throw ValidationException::withMessages([
                    'penduduk_id' => "Bantuan ganda dalam 1 KK dilarang: Anggota keluarga lain atas nama {$namaAnggota} sudah terdaftar aktif menerima {$labelProgram} pada tahun anggaran {$tahunAnggaran}.",
                ]);
            }
        }

        $penerimaBansos->update([
            'penduduk_id' => $penduduk->id,
            'jenis_bantuan' => $jenisBantuan,
            'kategori_bantuan' => $kategoriBantuan,
            'nama_kelompok' => $namaKelompok,
            'bentuk_nominal' => isset($data['bentuk_nominal']) ? trim((string) $data['bentuk_nominal']) : $penerimaBansos->bentuk_nominal,
            'tahun_anggaran' => isset($data['tahun_anggaran']) ? (int) $data['tahun_anggaran'] : $penerimaBansos->tahun_anggaran,
            'tahap_penyaluran' => isset($data['tahap_penyaluran']) ? trim((string) $data['tahap_penyaluran']) : $penerimaBansos->tahap_penyaluran,
            'keterangan' => array_key_exists('keterangan', $data)
                ? (trim((string) $data['keterangan']) !== '' ? trim((string) $data['keterangan']) : null)
                : $penerimaBansos->keterangan,
        ]);

        return $penerimaBansos->fresh(['penduduk.kartuKeluarga']);
    }

    /**
     * Filter Pemerataan Bantuan — Mode Default Berbasis Kartu Keluarga (KK).
     *
     * Menyaring `kartu_keluarga` aktif kategori DTSEN Desil 1-5 yang memiliki minimal
     * 1 anggota aktif dan belum memiliki catatan `penerima_bansos` non-terhapus
     * pada `tahun_anggaran` terpilih.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getPemerataanBerbasisKk(int $tahunAnggaran, array $filters = []): Collection
    {
        $dusun = trim((string) ($filters['dusun'] ?? ''));
        $desilFilter = trim((string) ($filters['status_kesejahteraan'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $prioritasValues = self::prioritasDesilValues();

        $query = KartuKeluarga::query()
            ->whereIn('status_kesejahteraan', $prioritasValues)
            ->with(['penduduk' => function ($q) {
                $q->where('status_kependudukan', StatusKependudukan::Aktif->value)
                    ->orderByRaw("CASE WHEN hubungan_keluarga = 'kepala_keluarga' THEN 0 WHEN hubungan_keluarga = 'istri' THEN 1 ELSE 2 END")
                    ->orderBy('id');
            }])
            ->whereHas('penduduk', function (Builder $pq) {
                $pq->where('status_kependudukan', StatusKependudukan::Aktif->value);
            })
            ->whereDoesntHave('penduduk.penerimaBansos', function (Builder $bq) use ($tahunAnggaran) {
                $bq->where('tahun_anggaran', $tahunAnggaran);
            });

        if ($desilFilter !== '' && in_array($desilFilter, $prioritasValues, true)) {
            $query->where('status_kesejahteraan', $desilFilter);
        }

        if ($dusun !== '') {
            $query->where('dusun', $dusun);
        }

        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search) {
                $sub->where('nomor_kk', 'like', "%{$search}%")
                    ->orWhereHas('penduduk', function (Builder $pq) use ($search) {
                        $pq->where('status_kependudukan', StatusKependudukan::Aktif->value)
                            ->where(function (Builder $inner) use ($search) {
                                $inner->where('nik', 'like', "%{$search}%")
                                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
                            });
                    });
            });
        }

        return $query
            ->orderBy('dusun')
            ->orderBy('nomor_kk')
            ->get()
            ->map(function (KartuKeluarga $kk) {
                $anggotaAktif = $kk->penduduk;

                /** @var Penduduk|null $representasi */
                $representasi = $anggotaAktif->firstWhere('hubungan_keluarga', 'kepala_keluarga')
                    ?? $anggotaAktif->first();

                $desilEnum = $kk->status_kesejahteraan instanceof StatusKesejahteraan
                    ? $kk->status_kesejahteraan
                    : StatusKesejahteraan::tryFrom((string) $kk->status_kesejahteraan);
                $desilVal = $desilEnum?->value ?? StatusKesejahteraan::DtsenDesil3->value;

                return [
                    'kartu_keluarga_id' => $kk->id,
                    'nomor_kk' => $kk->nomor_kk,
                    'dusun' => $kk->dusun,
                    'rt' => $kk->rt,
                    'rw' => $kk->rw,
                    'alamat' => $kk->alamat,
                    'penduduk_id' => $representasi?->id,
                    'nik_kepala_keluarga' => $representasi?->nik,
                    'nama_kepala_keluarga' => $representasi?->nama_lengkap,
                    'hubungan_representasi' => $representasi?->hubungan_keluarga,
                    'status_kesejahteraan' => $desilVal,
                    'status_kesejahteraan_label' => $desilEnum?->label() ?? 'Desil 3',
                    'jumlah_anggota_aktif' => $anggotaAktif->count(),
                    'jumlah_anggota_prioritas' => $anggotaAktif->count(),
                    'anggota_prioritas' => $anggotaAktif->map(fn (Penduduk $m) => [
                        'id' => $m->id,
                        'nik' => $m->nik,
                        'nama_lengkap' => $m->nama_lengkap,
                        'hubungan_keluarga' => $m->hubungan_keluarga,
                        'status_kesejahteraan' => $desilVal,
                    ])->all(),
                ];
            })
            ->values();
    }

    /**
     * Filter Pemerataan Bantuan — Mode Toggle Per Individu.
     *
     * Menyaring baris `penduduk` berstatus `aktif` dari KK kategori DTSEN Desil 1–5
     * yang belum memiliki catatan `penerima_bansos` non-terhapus pada `tahun_anggaran` terpilih.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function getPemerataanPerIndividu(int $tahunAnggaran, array $filters = []): Collection
    {
        $dusun = trim((string) ($filters['dusun'] ?? ''));
        $desilFilter = trim((string) ($filters['status_kesejahteraan'] ?? ''));
        $search = trim((string) ($filters['search'] ?? ''));
        $prioritasValues = self::prioritasDesilValues();

        $query = Penduduk::query()
            ->select('penduduk.*')
            ->join('kartu_keluarga', 'kartu_keluarga.id', '=', 'penduduk.kartu_keluarga_id')
            ->whereNull('kartu_keluarga.deleted_at')
            ->with('kartuKeluarga')
            ->where('penduduk.status_kependudukan', StatusKependudukan::Aktif->value)
            ->whereIn('kartu_keluarga.status_kesejahteraan', $prioritasValues)
            ->whereDoesntHave('penerimaBansos', function (Builder $bq) use ($tahunAnggaran) {
                $bq->where('tahun_anggaran', $tahunAnggaran);
            });

        if ($desilFilter !== '' && in_array($desilFilter, $prioritasValues, true)) {
            $query->where('kartu_keluarga.status_kesejahteraan', $desilFilter);
        }

        if ($dusun !== '') {
            $query->where('kartu_keluarga.dusun', $dusun);
        }

        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search) {
                $sub->where('penduduk.nik', 'like', "%{$search}%")
                    ->orWhere('penduduk.nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('kartu_keluarga.nomor_kk', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderByRaw("CASE
                WHEN kartu_keluarga.status_kesejahteraan = 'dtsen_desil_1' THEN 1
                WHEN kartu_keluarga.status_kesejahteraan = 'dtsen_desil_2' THEN 2
                WHEN kartu_keluarga.status_kesejahteraan = 'dtsen_desil_3' THEN 3
                WHEN kartu_keluarga.status_kesejahteraan = 'dtsen_desil_4' THEN 4
                WHEN kartu_keluarga.status_kesejahteraan = 'dtsen_desil_5' THEN 5
                ELSE 6 END")
            ->orderBy('penduduk.nama_lengkap')
            ->get()
            ->map(function (Penduduk $p) {
                $kk = $p->kartuKeluarga;
                $desilEnum = $p->status_kesejahteraan;

                return [
                    'penduduk_id' => $p->id,
                    'kartu_keluarga_id' => $p->kartu_keluarga_id,
                    'nik' => $p->nik,
                    'nama_lengkap' => $p->nama_lengkap,
                    'hubungan_keluarga' => $p->hubungan_keluarga,
                    'pekerjaan' => $p->pekerjaan,
                    'nomor_kk' => $kk?->nomor_kk,
                    'dusun' => $kk?->dusun,
                    'rt' => $kk?->rt,
                    'rw' => $kk?->rw,
                    'status_kesejahteraan' => $desilEnum->value,
                    'status_kesejahteraan_label' => $desilEnum->label(),
                ];
            })
            ->values();
    }
}
