<?php

namespace App\Services;

use App\Enums\OpsiLogoKop;
use App\Models\ProfilDesa;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Facades\Storage;

class PdfService
{
    /**
     * Path default logo Garuda Pancasila di storage public (kanan kop surat).
     */
    public const DEFAULT_GARUDA_LOGO_PATH = 'logo/logo-desa-tamarenja.png';

    /**
     * Path default logo Kabupaten Donggala di storage public (kiri kop surat).
     */
    public const DEFAULT_KABUPATEN_LOGO_PATH = 'logo/logo-kabupaten.png';

    /**
     * Dimensi baku kertas F4 / Folio (215 × 330 mm) dalam satuan points DomPDF:
     * [0, 0, 609.45, 935.43]
     */
    public const F4_PAPER = [0, 0, 609.45, 935.43];

    /**
     * Dapatkan bounds kertas F4 untuk DomPDF.
     *
     * @return array<int, float>
     */
    public static function f4Paper(): array
    {
        return config('pdf.f4.dimensions', self::F4_PAPER);
    }

    /**
     * Resolusi logo Garuda / Desa untuk Kop Surat PDF (sisi kanan) dalam bentuk Base64 Data URI.
     * Mengutamakan path pada profil desa, lalu fallback ke storage public `logo/logo-desa-tamarenja.png`
     * atau aset permanen seeder agar logo Garuda selalu tampil di PDF.
     */
    public static function resolveLogoBase64(?ProfilDesa $profilDesa = null): ?string
    {
        $candidatePaths = array_values(array_unique(array_filter([
            $profilDesa?->logo_desa_path,
            self::DEFAULT_GARUDA_LOGO_PATH,
        ])));

        $fallbackFiles = [
            storage_path('app/public/'.self::DEFAULT_GARUDA_LOGO_PATH),
            base_path('database/seeders/assets/'.self::DEFAULT_GARUDA_LOGO_PATH),
        ];

        return self::resolvePngBase64($candidatePaths, $fallbackFiles);
    }

    /**
     * Resolusi logo Kabupaten untuk Kop Surat PDF (sisi kiri) dalam bentuk Base64 Data URI.
     * Mengutamakan path pada profil desa, lalu fallback ke storage public `logo/logo-kabupaten.png`
     * atau aset permanen seeder agar logo Kabupaten selalu tampil di PDF.
     */
    public static function resolveLogoKabupatenBase64(?ProfilDesa $profilDesa = null): ?string
    {
        $candidatePaths = array_values(array_unique(array_filter([
            $profilDesa?->logo_kabupaten_path,
            self::DEFAULT_KABUPATEN_LOGO_PATH,
        ])));

        $fallbackFiles = [
            storage_path('app/public/'.self::DEFAULT_KABUPATEN_LOGO_PATH),
            base_path('database/seeders/assets/'.self::DEFAULT_KABUPATEN_LOGO_PATH),
        ];

        return self::resolvePngBase64($candidatePaths, $fallbackFiles);
    }

    /**
     * Resolusi paket data kop surat 1 logo (kiri) sesuai pilihan pengguna (`kabupaten` atau `garuda`).
     *
     * @return array{opsiLogoKop: string, logoKabupatenBase64: ?string, logoBase64: ?string}
     */
    public static function resolveSingleKopLogoData(
        ?ProfilDesa $profilDesa = null,
        string|OpsiLogoKop|null $opsiLogoKop = null
    ): array {
        $resolved = $opsiLogoKop instanceof OpsiLogoKop
            ? $opsiLogoKop
            : (OpsiLogoKop::tryFrom((string) $opsiLogoKop) ?? OpsiLogoKop::default());

        return [
            'opsiLogoKop' => $resolved->value,
            'logoKabupatenBase64' => $resolved === OpsiLogoKop::Kabupaten
                ? self::resolveLogoKabupatenBase64($profilDesa)
                : null,
            'logoBase64' => $resolved === OpsiLogoKop::Garuda
                ? self::resolveLogoBase64($profilDesa)
                : null,
        ];
    }

    /**
     * @param  list<string>  $candidatePaths
     * @param  list<string>  $fallbackFiles
     */
    protected static function resolvePngBase64(array $candidatePaths, array $fallbackFiles): ?string
    {
        foreach ($candidatePaths as $relativePath) {
            if (Storage::disk('public')->exists($relativePath)) {
                $bytes = Storage::disk('public')->get($relativePath);
                if (! empty($bytes)) {
                    return 'data:image/png;base64,'.base64_encode($bytes);
                }
            }
        }

        foreach ($fallbackFiles as $filePath) {
            if (is_file($filePath) && is_readable($filePath)) {
                $bytes = @file_get_contents($filePath);
                if ($bytes !== false && $bytes !== '') {
                    return 'data:image/png;base64,'.base64_encode($bytes);
                }
            }
        }

        return null;
    }

    /**
     * Buat wrapper PDF DomPDF dari HTML/View dengan kertas F4.
     *
     * @param  string  $orientation  'portrait'|'landscape'
     */
    public static function createF4Pdf(string $view, array $data = [], string $orientation = 'portrait'): DomPdfWrapper
    {
        $profilDesa = $data['profilDesa'] ?? null;
        $profilModel = $profilDesa instanceof ProfilDesa ? $profilDesa : null;

        if (! array_key_exists('logoBase64', $data)) {
            $data['logoBase64'] = self::resolveLogoBase64($profilModel);
        }

        if (! array_key_exists('logoKabupatenBase64', $data)) {
            $data['logoKabupatenBase64'] = self::resolveLogoKabupatenBase64($profilModel);
        }

        return Pdf::loadView($view, $data)
            ->setPaper(self::f4Paper(), $orientation);
    }

    /**
     * Buat wrapper PDF DomPDF langsung dari string HTML dengan kertas F4.
     *
     * @param  string  $orientation  'portrait'|'landscape'
     */
    public static function createF4FromHtml(string $html, string $orientation = 'portrait'): DomPdfWrapper
    {
        return Pdf::loadHTML($html)
            ->setPaper(self::f4Paper(), $orientation);
    }
}
