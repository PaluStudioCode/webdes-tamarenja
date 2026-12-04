<?php

namespace App\Enums;

enum SumberDanaProyek: string
{
    case Dds = 'dds';
    case Add = 'add';
    case Pades = 'pades';
    case Bhprd = 'bhprd';
    case BantuanKeuangan = 'bantuan_keuangan';
    case PendapatanLain = 'pendapatan_lain';

    public function label(): string
    {
        return match ($this) {
            self::Dds => 'Dana Desa (DDS)',
            self::Add => 'Alokasi Dana Desa (ADD)',
            self::Pades => 'Pendapatan Asli Desa (PADes)',
            self::Bhprd => 'Bagi Hasil Pajak & Retribusi Daerah (BHPRD)',
            self::BantuanKeuangan => 'Bantuan Keuangan Provinsi/Kabupaten',
            self::PendapatanLain => 'Pendapatan Lain-lain yang Sah (DLL / Hibah / CSR)',
        };
    }
}
