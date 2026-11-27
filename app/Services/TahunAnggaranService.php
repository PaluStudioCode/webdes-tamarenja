<?php

namespace App\Services;

use App\Models\Apbdes;
use App\Models\PenerimaBansos;
use App\Models\ProfilDesa;
use App\Models\ProyekPembangunan;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Models\TahunAnggaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class TahunAnggaranService
{
    /**
     * Pastikan minimal tahun aktif dari profil_desa terdaftar di tabel master `tahun_anggaran`.
     */
    public function ensureInitialized(): void
    {
        if (! Schema::hasTable('tahun_anggaran')) {
            return;
        }

        if (TahunAnggaran::query()->exists()) {
            return;
        }

        $profil = ProfilDesa::singleton();
        $activeYear = (int) ($profil?->tahun_anggaran_aktif ?? now()->year);

        $years = collect([$activeYear])
            ->merge(Apbdes::query()->select('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
            ->merge(ProyekPembangunan::query()->select('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
            ->merge(PenerimaBansos::query()->select('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
            ->merge(SuratKeluar::query()->whereNotNull('tahun_surat')->select('tahun_surat')->distinct()->pluck('tahun_surat'))
            ->merge(SuratMasuk::query()->select('tahun_agenda')->distinct()->pluck('tahun_agenda'))
            ->filter(fn ($yr) => is_numeric($yr) && (int) $yr >= 2000 && (int) $yr <= 2100)
            ->map(fn ($yr) => (int) $yr)
            ->unique()
            ->sort()
            ->values();

        foreach ($years as $yr) {
            $isAktif = $yr === $activeYear;
            TahunAnggaran::query()->firstOrCreate(
                ['tahun' => $yr],
                [
                    'tanggal_mulai' => sprintf('%04d-01-01', $yr),
                    'tanggal_selesai' => sprintf('%04d-12-31', $yr),
                    'is_aktif' => $isAktif,
                    'keterangan' => $isAktif ? 'Tahun Anggaran Berjalan' : 'Arsip Tahun Anggaran',
                ]
            );
        }
    }

    /**
     * Daftar seluruh master Tahun Anggaran terurut dari terbaru.
     *
     * @return Collection<int, TahunAnggaran>
     */
    public function allOrdered(): Collection
    {
        if (! Schema::hasTable('tahun_anggaran')) {
            return collect();
        }

        $this->ensureInitialized();

        return TahunAnggaran::query()->terurut()->get();
    }

    /**
     * Daftar angka tahun terdaftar untuk dropdown Topbar (tanpa menyuntikkan TA+1 kosong).
     *
     * @return list<int>
     */
    public function availableYears(?int $fallbackAktif = null): array
    {
        $rows = $this->allOrdered();

        if ($rows->isEmpty()) {
            return [$fallbackAktif ?? (int) now()->year];
        }

        return $rows->pluck('tahun')->map(fn ($yr) => (int) $yr)->values()->all();
    }

    /**
     * Ambil detail periode untuk tahun tertentu; fallback ke periode baku 1 Jan – 31 Des YYYY bila belum tercatat.
     *
     * @return array{
     *     id: ?int,
     *     tahun: int,
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     periode_label: string,
     *     periode_lengkap: string,
     *     is_aktif: bool,
     *     keterangan: ?string
     * }
     */
    public function resolveDetailForYear(int $tahun): array
    {
        if (Schema::hasTable('tahun_anggaran')) {
            $found = TahunAnggaran::query()->where('tahun', $tahun)->first();
            if ($found !== null) {
                return $this->toFrontendArray($found);
            }
        }

        $mulai = Carbon::create($tahun, 1, 1);
        $selesai = Carbon::create($tahun, 12, 31);
        $profilAktif = (int) (ProfilDesa::singleton()?->tahun_anggaran_aktif ?? now()->year);

        return [
            'id' => null,
            'tahun' => $tahun,
            'tanggal_mulai' => $mulai->format('Y-m-d'),
            'tanggal_selesai' => $selesai->format('Y-m-d'),
            'periode_label' => TahunAnggaran::formatPeriodeRingkas($mulai, $selesai),
            'periode_lengkap' => TahunAnggaran::formatPeriodeLengkap($mulai, $selesai),
            'is_aktif' => $tahun === $profilAktif,
            'keterangan' => null,
        ];
    }

    /**
     * Ambil string periode formal Indonesia untuk kop/header cetak PDF F4.
     * Contoh: "1 Januari 2026 s/d 31 Desember 2026".
     */
    public function resolvePeriodeLengkap(int $tahun): string
    {
        return $this->resolveDetailForYear($tahun)['periode_lengkap'];
    }

    /**
     * Serialisasi 1 baris TahunAnggaran untuk props Inertia.
     *
     * @return array{
     *     id: int,
     *     tahun: int,
     *     tanggal_mulai: string,
     *     tanggal_selesai: string,
     *     periode_label: string,
     *     periode_lengkap: string,
     *     is_aktif: bool,
     *     keterangan: ?string
     * }
     */
    public function toFrontendArray(TahunAnggaran $row): array
    {
        $mulai = $row->tanggal_mulai ?? Carbon::create($row->tahun, 1, 1);
        $selesai = $row->tanggal_selesai ?? Carbon::create($row->tahun, 12, 31);

        return [
            'id' => (int) $row->id,
            'tahun' => (int) $row->tahun,
            'tanggal_mulai' => $mulai->format('Y-m-d'),
            'tanggal_selesai' => $selesai->format('Y-m-d'),
            'periode_label' => $row->periodeLabel(),
            'periode_lengkap' => $row->periodeLengkap(),
            'is_aktif' => (bool) $row->is_aktif,
            'keterangan' => $row->keterangan,
        ];
    }

    /**
     * Hitung ringkasan jumlah data lintas modul yang melekat pada Tahun Anggaran tertentu.
     *
     * @return array{apbdes: int, proyek: int, bansos: int, surat_keluar: int, surat_masuk: int, total: int}
     */
    public function usageSummary(int $tahun): array
    {
        $apbdes = Apbdes::query()->where('tahun_anggaran', $tahun)->count();
        $proyek = ProyekPembangunan::query()->where('tahun_anggaran', $tahun)->count();
        $bansos = PenerimaBansos::query()->where('tahun_anggaran', $tahun)->count();
        $suratKeluar = SuratKeluar::query()->where('tahun_surat', $tahun)->count();
        $suratMasuk = SuratMasuk::query()->where('tahun_agenda', $tahun)->count();

        return [
            'apbdes' => $apbdes,
            'proyek' => $proyek,
            'bansos' => $bansos,
            'surat_keluar' => $suratKeluar,
            'surat_masuk' => $suratMasuk,
            'total' => $apbdes + $proyek + $bansos + $suratKeluar + $suratMasuk,
        ];
    }

    /**
     * Tambah master periode Tahun Anggaran baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): TahunAnggaran
    {
        return DB::transaction(function () use ($data): TahunAnggaran {
            $shouldActivate = (bool) ($data['is_aktif'] ?? false) || ! TahunAnggaran::query()->aktif()->exists();

            if ($shouldActivate) {
                TahunAnggaran::query()->where('is_aktif', true)->update(['is_aktif' => false]);
            }

            $record = TahunAnggaran::query()->create([
                'tahun' => (int) $data['tahun'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'is_aktif' => $shouldActivate,
                'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
            ]);

            if ($shouldActivate) {
                $this->syncProfilDesaActiveYear((int) $record->tahun);
            }

            return $record->fresh();
        });
    }

    /**
     * Perbarui tanggal mulai, tanggal selesai, dan keterangan periode Tahun Anggaran.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(TahunAnggaran $row, array $data): TahunAnggaran
    {
        return DB::transaction(function () use ($row, $data): TahunAnggaran {
            $row->update([
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'keterangan' => array_key_exists('keterangan', $data) && trim((string) ($data['keterangan'] ?? '')) !== ''
                    ? trim((string) $data['keterangan'])
                    : null,
            ]);

            return $row->fresh();
        });
    }

    /**
     * Jadikan baris TahunAnggaran sebagai Tahun Anggaran Aktif dan sinkronkan ke `profil_desa`.
     */
    public function setActive(TahunAnggaran $row): TahunAnggaran
    {
        return DB::transaction(function () use ($row): TahunAnggaran {
            TahunAnggaran::query()
                ->where('id', '!=', $row->id)
                ->where('is_aktif', true)
                ->update(['is_aktif' => false]);

            $row->update(['is_aktif' => true]);

            $this->syncProfilDesaActiveYear((int) $row->tahun);

            return $row->fresh();
        });
    }

    /**
     * Sinkronisasi dua arah saat `profil_desa.tahun_anggaran_aktif` diubah (mis. dari Profil & Kop).
     * Otomatis membuat baris periode baku (1 Jan – 31 Des YYYY) bila tahun tersebut belum ada di master.
     */
    public function setActiveYear(int $tahun): TahunAnggaran
    {
        return DB::transaction(function () use ($tahun): TahunAnggaran {
            $record = TahunAnggaran::query()->firstOrCreate(
                ['tahun' => $tahun],
                [
                    'tanggal_mulai' => sprintf('%04d-01-01', $tahun),
                    'tanggal_selesai' => sprintf('%04d-12-31', $tahun),
                    'is_aktif' => false,
                    'keterangan' => 'Tahun Anggaran Berjalan',
                ]
            );

            return $this->setActive($record);
        });
    }

    /**
     * Hapus baris Tahun Anggaran dengan proteksi:
     * menolak tahun yang sedang aktif atau yang masih memiliki data terkait.
     */
    public function delete(TahunAnggaran $row): void
    {
        if ($row->is_aktif) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => "Tahun Anggaran {$row->tahun} sedang berstatus aktif dan tidak dapat dihapus. Aktifkan tahun lain terlebih dahulu.",
            ]);
        }

        $usage = $this->usageSummary((int) $row->tahun);
        if ($usage['total'] > 0) {
            throw ValidationException::withMessages([
                'tahun_anggaran' => "Tahun Anggaran {$row->tahun} tidak dapat dihapus karena masih memiliki {$usage['total']} catatan data terkait (APBDes, Pembangunan, Bansos, atau Persuratan).",
            ]);
        }

        $row->delete();
    }

    /**
     * Pastikan baris tahun ada di master (digunakan oleh seeder agar idempoten).
     */
    public function ensureYearExists(
        int $tahun,
        bool $isAktif = false,
        ?string $keterangan = null
    ): TahunAnggaran {
        $existing = TahunAnggaran::query()->where('tahun', $tahun)->first();

        if ($existing === null) {
            $existing = TahunAnggaran::query()->create([
                'tahun' => $tahun,
                'tanggal_mulai' => sprintf('%04d-01-01', $tahun),
                'tanggal_selesai' => sprintf('%04d-12-31', $tahun),
                'is_aktif' => $isAktif,
                'keterangan' => $keterangan ?? ($isAktif ? 'Tahun Anggaran Berjalan' : 'Arsip Tahun Anggaran'),
            ]);
        }

        if ($isAktif) {
            $existing = $this->setActive($existing);
        }

        return $existing;
    }

    private function syncProfilDesaActiveYear(int $tahun): void
    {
        $profil = ProfilDesa::singleton();
        if ($profil !== null && (int) $profil->tahun_anggaran_aktif !== $tahun) {
            $profil->update(['tahun_anggaran_aktif' => $tahun]);
        }
    }
}
