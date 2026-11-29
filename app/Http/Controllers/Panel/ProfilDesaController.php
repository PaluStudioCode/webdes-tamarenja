<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pengaturan\UpdateProfilDesaRequest;
use App\Models\ProfilDesa;
use App\Models\TahunAnggaran;
use App\Services\ImageUploadService;
use App\Services\PhoneNormalizerService;
use App\Services\TahunAnggaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfilDesaController extends Controller
{
    public function __construct(
        private readonly ImageUploadService $imageUploadService,
        private readonly TahunAnggaranService $tahunAnggaranService,
    ) {}

    /**
     * Tampilkan formulir pengaturan profil desa, kop surat, pejabat penandatangan & tahun aktif.
     */
    public function edit(): Response
    {
        Gate::authorize('manage-village-settings');

        $profil = $this->resolveOrCreateProfil();

        return Inertia::render('Pengaturan/ProfilDesa', [
            'profil' => [
                'id' => $profil->id,
                'nama_desa' => $profil->nama_desa,
                'kode_desa_surat' => $profil->kode_desa_surat,
                'kecamatan' => $profil->kecamatan,
                'kabupaten' => $profil->kabupaten,
                'provinsi' => $profil->provinsi,
                'kode_wilayah' => $profil->kode_wilayah,
                'daftar_dusun' => array_values($profil->daftar_dusun ?? ['Dusun I']),
                'alamat_kantor' => $profil->alamat_kantor,
                'jam_pelayanan' => $profil->jam_pelayanan,
                'email_desa' => $profil->email_desa,
                'no_wa_pelayanan' => $profil->no_wa_pelayanan,
                'logo_desa_path' => $profil->logo_desa_path,
                'logo_url' => $profil->logo_desa_path
                    ? Storage::disk('public')->url($profil->logo_desa_path)
                    : null,
                'logo_kabupaten_path' => $profil->logo_kabupaten_path,
                'logo_kabupaten_url' => $profil->logo_kabupaten_path
                    ? Storage::disk('public')->url($profil->logo_kabupaten_path)
                    : null,
                'hero_background_path' => $profil->hero_background_path,
                'hero_background_url' => $profil->hero_background_path
                    ? Storage::disk('public')->url($profil->hero_background_path)
                    : null,
                'nama_kepala_desa' => $profil->nama_kepala_desa,
                'nip_kepala_desa' => $profil->nip_kepala_desa,
                'sambutan_kepala_desa' => $profil->sambutan_kepala_desa,
                'nama_sekdes' => $profil->nama_sekdes,
                'nip_sekdes' => $profil->nip_sekdes,
                'visi' => $profil->visi,
                'misi' => array_values($profil->misi ?? []),
                'sejarah_singkat' => $profil->sejarah_singkat,
                'potensi_unggulan' => $profil->potensi_unggulan,
                'indikator_desa' => $profil->resolvedIndikatorDesa(),
                'tahun_anggaran_aktif' => (int) $profil->tahun_anggaran_aktif,
            ],
            'tahun_anggaran_options' => $this->tahunAnggaranService
                ->allOrdered()
                ->map(fn (TahunAnggaran $row): array => $this->tahunAnggaranService->toFrontendArray($row))
                ->values()
                ->all(),
        ]);
    }

    /**
     * Perbarui identitas desa, daftar dusun, misi, pejabat, tahun aktif, serta logo (.png).
     */
    public function update(UpdateProfilDesaRequest $request): RedirectResponse
    {
        Gate::authorize('manage-village-settings');

        $profil = $this->resolveOrCreateProfil();
        $validated = $request->validated();

        $oldLogoPath = $profil->logo_desa_path;
        $newLogoPath = null;
        $oldLogoKabupatenPath = $profil->logo_kabupaten_path;
        $newLogoKabupatenPath = null;
        $oldHeroPath = $profil->hero_background_path;
        $newHeroPath = null;
        $shouldRemoveHero = (bool) ($validated['hapus_hero_background'] ?? false);

        DB::transaction(function () use ($request, $profil, $validated, &$newLogoPath, &$newLogoKabupatenPath, &$newHeroPath, $shouldRemoveHero): void {
            if ($request->hasFile('logo_desa')) {
                $newLogoPath = $this->imageUploadService->uploadLogo(
                    $request->file('logo_desa'),
                    'public'
                );
            }

            if ($request->hasFile('logo_kabupaten')) {
                $newLogoKabupatenPath = $this->imageUploadService->uploadLogo(
                    $request->file('logo_kabupaten'),
                    'public'
                );
            }

            if ($request->hasFile('hero_background')) {
                $newHeroPath = $this->imageUploadService->uploadFieldPhoto(
                    $request->file('hero_background'),
                    'hero',
                    'webp',
                    1920,
                    85,
                    'public'
                );
            }

            $noWa = ! empty($validated['no_wa_pelayanan'])
                ? PhoneNormalizerService::normalize((string) $validated['no_wa_pelayanan'])
                : null;

            $currentIndikator = $profil->resolvedIndikatorDesa();
            $incomingIndikator = is_array($validated['indikator_desa'] ?? null) ? $validated['indikator_desa'] : [];
            $mergedIndikator = ProfilDesa::mergeIndikatorDesa($currentIndikator, $incomingIndikator);

            $profil->fill([
                'nama_desa' => $validated['nama_desa'],
                'kode_desa_surat' => $validated['kode_desa_surat'],
                'kecamatan' => $validated['kecamatan'],
                'kabupaten' => $validated['kabupaten'],
                'provinsi' => $validated['provinsi'],
                'kode_wilayah' => $validated['kode_wilayah'] ?? null,
                'daftar_dusun' => array_values($validated['daftar_dusun']),
                'alamat_kantor' => $validated['alamat_kantor'],
                'jam_pelayanan' => $validated['jam_pelayanan'] ?? null,
                'email_desa' => $validated['email_desa'] ?? null,
                'no_wa_pelayanan' => $noWa,
                'nama_kepala_desa' => $validated['nama_kepala_desa'],
                'nip_kepala_desa' => $validated['nip_kepala_desa'] ?? null,
                'sambutan_kepala_desa' => $validated['sambutan_kepala_desa'] ?? null,
                'nama_sekdes' => $validated['nama_sekdes'],
                'nip_sekdes' => $validated['nip_sekdes'] ?? null,
                'visi' => $validated['visi'] ?? null,
                'misi' => array_values($validated['misi'] ?? []),
                'sejarah_singkat' => $validated['sejarah_singkat'] ?? null,
                'potensi_unggulan' => $validated['potensi_unggulan'] ?? null,
                'indikator_desa' => $mergedIndikator,
                'tahun_anggaran_aktif' => (int) $validated['tahun_anggaran_aktif'],
            ]);

            if ($newLogoPath !== null) {
                $profil->logo_desa_path = $newLogoPath;
            }

            if ($newLogoKabupatenPath !== null) {
                $profil->logo_kabupaten_path = $newLogoKabupatenPath;
            }

            if ($newHeroPath !== null) {
                $profil->hero_background_path = $newHeroPath;
            } elseif ($shouldRemoveHero) {
                $profil->hero_background_path = null;
            }

            $profil->save();

            $this->tahunAnggaranService->setActiveYear((int) $validated['tahun_anggaran_aktif']);
        });

        // Hapus berkas lama setelah transaksi database berhasil
        if (
            $newLogoPath !== null
            && $oldLogoPath
            && $oldLogoPath !== $newLogoPath
            && $oldLogoPath !== $profil->logo_kabupaten_path
        ) {
            $this->imageUploadService->deleteIfExists($oldLogoPath, 'public');
        }

        if (
            $newLogoKabupatenPath !== null
            && $oldLogoKabupatenPath
            && $oldLogoKabupatenPath !== $newLogoKabupatenPath
            && $oldLogoKabupatenPath !== $profil->logo_desa_path
        ) {
            $this->imageUploadService->deleteIfExists($oldLogoKabupatenPath, 'public');
        }

        if ($oldHeroPath && ($newHeroPath !== null || $shouldRemoveHero) && $oldHeroPath !== $newHeroPath) {
            $this->imageUploadService->deleteIfExists($oldHeroPath, 'public');
        }

        return back()->with('notification', [
            'type' => 'success',
            'message' => 'Pengaturan profil desa, kop surat, dan pejabat penandatangan berhasil disimpan.',
        ]);
    }

    private function resolveOrCreateProfil(): ProfilDesa
    {
        $profil = ProfilDesa::singleton();

        if ($profil) {
            return $profil;
        }

        return ProfilDesa::query()->create([
            'nama_desa' => 'Tamarenja',
            'kode_desa_surat' => 'DS-TMR',
            'kecamatan' => 'Sindue Tobata',
            'kabupaten' => 'Donggala',
            'provinsi' => 'Sulawesi Tengah',
            'kode_wilayah' => '72.03.19.2003',
            'daftar_dusun' => ['Dusun I', 'Dusun II', 'Dusun III', 'Dusun IV'],
            'alamat_kantor' => 'Jl. Trans Sulawesi Pantai Barat, Desa Tamarenja',
            'jam_pelayanan' => 'Senin - Jumat, 08.00 - 15.30 WITA',
            'nama_kepala_desa' => 'Kepala Desa Tamarenja',
            'nama_sekdes' => 'Sekretaris Desa Tamarenja',
            'misi' => [],
            'tahun_anggaran_aktif' => (int) date('Y'),
        ]);
    }
}
