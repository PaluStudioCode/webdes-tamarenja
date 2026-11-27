<?php

namespace App\Services;

use App\Enums\StatusProyek;
use App\Enums\SumberDanaProyek;
use App\Models\ProyekPembangunan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ProyekSyncService
{
    public function __construct(
        protected ImageUploadService $imageUploadService
    ) {}

    /**
     * Tentukan status_proyek secara otomatis dari persentase progres_fisik:
     * - 0%       -> belum_dimulai
     * - 1% - 99% -> sedang_dikerjakan
     * - 100%     -> selesai
     */
    public function resolveStatusProyek(int $progresFisik): StatusProyek
    {
        if ($progresFisik <= 0) {
            return StatusProyek::BelumDimulai;
        }

        if ($progresFisik >= 100) {
            return StatusProyek::Selesai;
        }

        return StatusProyek::SedangDikerjakan;
    }

    /**
     * Buat proyek pembangunan fisik baru dalam DB::transaction().
     *
     * @param  array<string, mixed>  $data
     * @param  array{foto_0?: ?UploadedFile, foto_50?: ?UploadedFile, foto_100?: ?UploadedFile}  $photoFiles
     */
    public function createProject(array $data, array $photoFiles = [], ?int $actorId = null): ProyekPembangunan
    {
        $userId = $actorId ?? auth()->id() ?? User::query()->value('id');
        $tahun = (int) $data['tahun_anggaran'];
        $progres = (int) ($data['progres_fisik'] ?? 0);
        $status = $this->resolveStatusProyek($progres);
        $directory = "proyek/{$tahun}";

        $foto0Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_0', $directory);
        $foto50Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_50', $directory);
        $foto100Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_100', $directory);

        return DB::transaction(function () use ($data, $tahun, $progres, $status, $foto0Path, $foto50Path, $foto100Path, $userId) {
            $sumberDana = $data['sumber_dana'] instanceof SumberDanaProyek
                ? $data['sumber_dana']->value
                : (string) $data['sumber_dana'];

            $proyek = ProyekPembangunan::create([
                'tahun_anggaran' => $tahun,
                'nama_kegiatan' => $data['nama_kegiatan'],
                'lokasi_dusun' => $data['lokasi_dusun'],
                'pagu_anggaran' => (int) $data['pagu_anggaran'],
                'realisasi_anggaran' => (int) ($data['realisasi_anggaran'] ?? 0),
                'sumber_dana' => $sumberDana,
                'volume_fisik' => $data['volume_fisik'] ?? null,
                'waktu_pelaksanaan' => $data['waktu_pelaksanaan'] ?? null,
                'pelaksana_kegiatan' => $data['pelaksana_kegiatan'] ?? null,
                'latitude' => isset($data['latitude']) && $data['latitude'] !== '' ? (float) $data['latitude'] : null,
                'longitude' => isset($data['longitude']) && $data['longitude'] !== '' ? (float) $data['longitude'] : null,
                'progres_fisik' => $progres,
                'status_proyek' => $status->value,
                'foto_0_path' => $foto0Path,
                'foto_50_path' => $foto50Path,
                'foto_100_path' => $foto100Path,
                'catatan_kendala' => $data['catatan_kendala'] ?? null,
                'created_by' => $userId,
            ]);

            return $proyek->fresh();
        });
    }

    /**
     * Perbarui proyek pembangunan fisik dalam DB::transaction() dan bersihkan foto lama yang diganti.
     *
     * @param  array<string, mixed>  $data
     * @param  array{foto_0?: ?UploadedFile, foto_50?: ?UploadedFile, foto_100?: ?UploadedFile}  $photoFiles
     */
    public function updateProject(
        ProyekPembangunan $proyek,
        array $data,
        array $photoFiles = []
    ): ProyekPembangunan {
        $newTahun = isset($data['tahun_anggaran']) ? (int) $data['tahun_anggaran'] : (int) $proyek->tahun_anggaran;
        $progres = isset($data['progres_fisik']) ? (int) $data['progres_fisik'] : (int) $proyek->progres_fisik;
        $status = $this->resolveStatusProyek($progres);

        $directory = "proyek/{$newTahun}";
        $oldPhotosToDelete = [];

        $foto0Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_0', $directory, $proyek->foto_0_path, $oldPhotosToDelete);
        $foto50Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_50', $directory, $proyek->foto_50_path, $oldPhotosToDelete);
        $foto100Path = $this->resolveCheckpointPhoto($data, $photoFiles, 'foto_100', $directory, $proyek->foto_100_path, $oldPhotosToDelete);

        $updated = DB::transaction(function () use (
            $proyek,
            $data,
            $newTahun,
            $progres,
            $status,
            $foto0Path,
            $foto50Path,
            $foto100Path
        ) {
            $sumberDana = isset($data['sumber_dana'])
                ? ($data['sumber_dana'] instanceof SumberDanaProyek ? $data['sumber_dana']->value : (string) $data['sumber_dana'])
                : ($proyek->sumber_dana instanceof SumberDanaProyek ? $proyek->sumber_dana->value : (string) $proyek->sumber_dana);

            $proyek->update([
                'tahun_anggaran' => $newTahun,
                'nama_kegiatan' => $data['nama_kegiatan'] ?? $proyek->nama_kegiatan,
                'lokasi_dusun' => $data['lokasi_dusun'] ?? $proyek->lokasi_dusun,
                'pagu_anggaran' => isset($data['pagu_anggaran']) ? (int) $data['pagu_anggaran'] : (int) $proyek->pagu_anggaran,
                'realisasi_anggaran' => isset($data['realisasi_anggaran']) ? (int) $data['realisasi_anggaran'] : (int) $proyek->realisasi_anggaran,
                'sumber_dana' => $sumberDana,
                'volume_fisik' => array_key_exists('volume_fisik', $data) ? $data['volume_fisik'] : $proyek->volume_fisik,
                'waktu_pelaksanaan' => array_key_exists('waktu_pelaksanaan', $data) ? $data['waktu_pelaksanaan'] : $proyek->waktu_pelaksanaan,
                'pelaksana_kegiatan' => array_key_exists('pelaksana_kegiatan', $data) ? $data['pelaksana_kegiatan'] : $proyek->pelaksana_kegiatan,
                'latitude' => array_key_exists('latitude', $data)
                    ? ($data['latitude'] !== null && $data['latitude'] !== '' ? (float) $data['latitude'] : null)
                    : $proyek->latitude,
                'longitude' => array_key_exists('longitude', $data)
                    ? ($data['longitude'] !== null && $data['longitude'] !== '' ? (float) $data['longitude'] : null)
                    : $proyek->longitude,
                'progres_fisik' => $progres,
                'status_proyek' => $status->value,
                'foto_0_path' => $foto0Path,
                'foto_50_path' => $foto50Path,
                'foto_100_path' => $foto100Path,
                'catatan_kendala' => array_key_exists('catatan_kendala', $data) ? $data['catatan_kendala'] : $proyek->catatan_kendala,
            ]);

            return $proyek->fresh();
        });

        // Hapus berkas foto lama dari public disk setelah transaksi database sukses
        foreach ($oldPhotosToDelete as $oldPath) {
            $this->imageUploadService->deleteIfExists($oldPath, 'public');
        }

        return $updated;
    }

    /**
     * Soft-delete proyek pembangunan fisik dalam DB::transaction().
     */
    public function deleteProject(ProyekPembangunan $proyek): void
    {
        DB::transaction(function () use ($proyek) {
            $proyek->delete();
        });
    }

    /**
     * Unggah foto checkpoint (0%, 50%, 100%) bila ada berkas baru, atau pertahankan/pakai path yang dikirim.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $photoFiles
     * @param  list<string>  $oldPhotosToDelete
     */
    protected function resolveCheckpointPhoto(
        array $data,
        array $photoFiles,
        string $key,
        string $directory,
        ?string $existingPath = null,
        array &$oldPhotosToDelete = []
    ): ?string {
        if (isset($photoFiles[$key]) && $photoFiles[$key] instanceof UploadedFile) {
            if ($existingPath !== null && $existingPath !== '') {
                $oldPhotosToDelete[] = $existingPath;
            }

            return $this->imageUploadService->uploadFieldPhoto($photoFiles[$key], $directory);
        }

        $pathKey = "{$key}_path";
        if (array_key_exists($pathKey, $data) && $data[$pathKey] !== null) {
            return $data[$pathKey];
        }

        return $existingPath;
    }
}
