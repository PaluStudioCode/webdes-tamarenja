<?php

namespace App\Enums;

enum StatusTagihanLangganan: string
{
    case BelumDibayar = 'belum_dibayar';
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Lunas = 'lunas';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::BelumDibayar => 'Belum Dibayar',
            self::MenungguKonfirmasi => 'Menunggu Konfirmasi',
            self::Lunas => 'Lunas',
            self::Ditolak => 'Bukti Ditolak',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::BelumDibayar => 'amber',
            self::MenungguKonfirmasi => 'blue',
            self::Lunas => 'emerald',
            self::Ditolak => 'red',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
