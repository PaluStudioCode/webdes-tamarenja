<?php

namespace App\Http\Middleware;

use App\Enums\StatusSuratKeluar;
use App\Models\ProfilDesa;
use App\Models\SuratKeluar;
use App\Models\TahunAnggaran;
use App\Services\BillingService;
use App\Services\TahunAnggaranService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $profilDesa = $this->resolveProfilDesa();
        $tahunAktif = (int) ($profilDesa?->tahun_anggaran_aktif ?? now()->year);
        $sessionTahun = $request->hasSession()
            ? (int) $request->session()->get('filter_tahun', $tahunAktif)
            : $tahunAktif;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->roleName(),
                    'role_label' => $user->roleLabel(),
                    'is_active' => (bool) $user->is_active,
                    'is_billing_owner' => $user->isBillingOwner(),
                ] : null,
                'permissions' => $user ? $user->permissionMap() : [],
            ],
            'profil_desa' => $profilDesa ? [
                'nama_desa' => $profilDesa->nama_desa,
                'kode_desa_surat' => $profilDesa->kode_desa_surat,
                'kecamatan' => $profilDesa->kecamatan,
                'kabupaten' => $profilDesa->kabupaten,
                'provinsi' => $profilDesa->provinsi,
                'alamat_kantor' => $profilDesa->alamat_kantor,
                'jam_pelayanan' => $profilDesa->jam_pelayanan,
                'email_desa' => $profilDesa->email_desa,
                'no_wa_pelayanan' => $profilDesa->no_wa_pelayanan,
                'nama_kepala_desa' => $profilDesa->nama_kepala_desa,
                'nama_sekdes' => $profilDesa->nama_sekdes,
                'logo_desa_path' => $profilDesa->logo_desa_path,
                'logo_url' => $profilDesa->logo_desa_path
                    ? Storage::disk('public')->url($profilDesa->logo_desa_path)
                    : null,
                'logo_kabupaten_path' => $profilDesa->logo_kabupaten_path,
                'logo_kabupaten_url' => $profilDesa->logo_kabupaten_path
                    ? Storage::disk('public')->url($profilDesa->logo_kabupaten_path)
                    : null,
                'hero_background_path' => $profilDesa->hero_background_path,
                'hero_background_url' => $profilDesa->hero_background_path
                    ? Storage::disk('public')->url($profilDesa->hero_background_path)
                    : null,
                'tahun_anggaran_aktif' => $tahunAktif,
                'daftar_dusun' => $profilDesa->daftar_dusun ?? [],
            ] : null,
            'antrean_surat_count' => fn (): int => ($user && $user->hasPermission('view_persuratan'))
                ? $this->resolveAntreanSuratCount()
                : 0,
            'flash' => [
                'notification' => fn () => $request->hasSession()
                    ? $request->session()->get('notification')
                    : null,
                'import_summary' => fn () => $request->hasSession()
                    ? $request->session()->get('import_summary')
                    : null,
                'import_errors' => fn () => $request->hasSession()
                    ? $request->session()->get('import_errors')
                    : null,
                'kepala_keluarga_reminder' => fn () => $request->hasSession()
                    ? $request->session()->get('kepala_keluarga_reminder')
                    : null,
            ],
            'filter_tahun' => fn (): int => $sessionTahun,
            'filter_tahun_detail' => fn (): array => $this->resolveFilterTahunDetail($sessionTahun),
            'available_tahun' => fn (): array => $user
                ? $this->resolveAvailableTahun($tahunAktif)
                : [$tahunAktif],
            'tahun_anggaran_list' => fn (): array => $user
                ? $this->resolveTahunAnggaranList($tahunAktif)
                : [],
            'billing_status' => fn (): array => app(BillingService::class)->resolveSummary(),
        ];
    }

    private function resolveProfilDesa(): ?ProfilDesa
    {
        try {
            return ProfilDesa::singleton();
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveAntreanSuratCount(): int
    {
        try {
            return SuratKeluar::query()
                ->where('status', StatusSuratKeluar::MenungguVerifikasi)
                ->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Daftar angka tahun terdaftar pada master `tahun_anggaran` (tanpa menyuntikkan TA+1 kosong).
     *
     * @return list<int>
     */
    private function resolveAvailableTahun(int $tahunAktif): array
    {
        try {
            return app(TahunAnggaranService::class)->availableYears($tahunAktif);
        } catch (\Throwable) {
            return [$tahunAktif];
        }
    }

    /**
     * Daftar lengkap periode Tahun Anggaran untuk Topbar dan Pengaturan.
     *
     * @return list<array<string, mixed>>
     */
    private function resolveTahunAnggaranList(int $tahunAktif): array
    {
        try {
            $service = app(TahunAnggaranService::class);
            $rows = $service->allOrdered();

            if ($rows->isEmpty()) {
                return [$service->resolveDetailForYear($tahunAktif)];
            }

            return $rows
                ->map(fn (TahunAnggaran $row): array => $service->toFrontendArray($row))
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Detail periode tanggal (mulai–selesai) untuk tahun sesi terpilih.
     *
     * @return array<string, mixed>
     */
    private function resolveFilterTahunDetail(int $tahun): array
    {
        try {
            return app(TahunAnggaranService::class)->resolveDetailForYear($tahun);
        } catch (\Throwable) {
            return [
                'id' => null,
                'tahun' => $tahun,
                'tanggal_mulai' => sprintf('%04d-01-01', $tahun),
                'tanggal_selesai' => sprintf('%04d-12-31', $tahun),
                'periode_label' => "1 Jan – 31 Des {$tahun}",
                'periode_lengkap' => "1 Januari {$tahun} s/d 31 Desember {$tahun}",
                'is_aktif' => true,
                'keterangan' => null,
            ];
        }
    }
}
