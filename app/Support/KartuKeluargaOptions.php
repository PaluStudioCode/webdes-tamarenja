<?php

namespace App\Support;

class KartuKeluargaOptions
{
    /**
     * @var list<string>
     */
    public const STATUS_KEPEMILIKAN_RUMAH = [
        'Milik Sendiri',
        'Menumpang',
        'Sewa/Kontrak',
    ];

    /**
     * @var list<string>
     */
    public const KONDISI_RUMAH = [
        'Permanen',
        'Semi Permanen',
        'Rumah Panggung',
        'Rumah Kayu',
    ];

    /**
     * @var list<string>
     */
    public const KAMAR_MANDI = [
        'Ada',
        'Tidak Ada',
    ];

    public static function normalizeStatusKepemilikanRumah(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        return match (true) {
            in_array($lower, ['milik sendiri', 'milik sendir', 'milik endiri', 'sendiri', 'pribadi'], true) => 'Milik Sendiri',
            in_array($lower, ['menumpang', 'mnumpang', 'numpang', 'numpang tinggal', 'menumpang tinggal'], true) => 'Menumpang',
            in_array($lower, ['sewa/kontrak', 'sewa / kontrak', 'sewa', 'kontrak', 'kontrakan', 'mengontrak'], true) => 'Sewa/Kontrak',
            default => $trimmed,
        };
    }

    public static function normalizeKondisiRumah(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        return match (true) {
            in_array($lower, ['semi permanen', 'sem9 permsnen', 'semi prmanen', 'semi-permanen'], true) => 'Semi Permanen',
            in_array($lower, ['permanen', 'prmanen', 'permanenn'], true) => 'Permanen',
            in_array($lower, ['rumah panggung', 'panggung/kayu', 'panggung / kayu', 'panggung'], true) => 'Rumah Panggung',
            in_array($lower, ['rumah kayu', 'rumah kaytu', 'kayu'], true) => 'Rumah Kayu',
            $lower === 'baik' => 'Baik',
            default => $trimmed,
        };
    }

    public static function normalizeKamarMandi(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        return match (true) {
            in_array($lower, ['ada', 'ya', 'iya'], true) => 'Ada',
            in_array($lower, ['tidak ada', 'tdak ada', 'tidak', 'tdk ada', 'belum ada'], true) => 'Tidak Ada',
            default => $trimmed,
        };
    }

    private static function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        return $trimmed;
    }
}
