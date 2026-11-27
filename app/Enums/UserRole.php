<?php

namespace App\Enums;

enum UserRole: string
{
    case Sekdes = 'sekdes';
    case KaurKeuangan = 'kaur_keuangan';
    case OperatorPelayanan = 'operator_pelayanan';
    case KepalaDesa = 'kepala_desa';

    public function label(): string
    {
        return match ($this) {
            self::Sekdes => 'Sekretaris Desa (Admin)',
            self::KaurKeuangan => 'Kaur Keuangan & Pembangunan',
            self::OperatorPelayanan => 'Operator Pelayanan & Sosial',
            self::KepalaDesa => 'Kepala Desa',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Sekdes => 'Akses penuh seluruh modul operasional & Pengaturan Sistem',
            self::KaurKeuangan => 'Kelola Anggaran APBDes & Pembangunan Fisik',
            self::OperatorPelayanan => 'Kelola Kependudukan, Persuratan, Bantuan Sosial & Kegiatan Desa',
            self::KepalaDesa => 'Monitoring baca seluruh modul & cetak laporan resmi PDF F4',
        };
    }

    /**
     * Matriks kapabilitas terpusat (Single Source of Truth) untuk Backend Gate & Frontend auth.permissions.
     *
     * @return array<string, bool>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Sekdes => [
                'view_kependudukan' => true,
                'manage_kependudukan' => true,
                'view_pembangunan' => true,
                'manage_pembangunan' => true,
                'view_apbdes' => true,
                'manage_apbdes' => true,
                'view_persuratan' => true,
                'manage_persuratan' => true,
                'view_bansos' => true,
                'manage_bansos' => true,
                'view_kegiatan' => true,
                'manage_kegiatan' => true,
                'manage_settings' => true,
                'print_reports' => true,
            ],
            self::KaurKeuangan => [
                'view_kependudukan' => false,
                'manage_kependudukan' => false,
                'view_pembangunan' => true,
                'manage_pembangunan' => true,
                'view_apbdes' => true,
                'manage_apbdes' => true,
                'view_persuratan' => false,
                'manage_persuratan' => false,
                'view_bansos' => false,
                'manage_bansos' => false,
                'view_kegiatan' => false,
                'manage_kegiatan' => false,
                'manage_settings' => false,
                'print_reports' => true,
            ],
            self::OperatorPelayanan => [
                'view_kependudukan' => true,
                'manage_kependudukan' => true,
                'view_pembangunan' => false,
                'manage_pembangunan' => false,
                'view_apbdes' => false,
                'manage_apbdes' => false,
                'view_persuratan' => true,
                'manage_persuratan' => true,
                'view_bansos' => true,
                'manage_bansos' => true,
                'view_kegiatan' => true,
                'manage_kegiatan' => true,
                'manage_settings' => false,
                'print_reports' => true,
            ],
            self::KepalaDesa => [
                'view_kependudukan' => true,
                'manage_kependudukan' => false,
                'view_pembangunan' => true,
                'manage_pembangunan' => false,
                'view_apbdes' => true,
                'manage_apbdes' => false,
                'view_persuratan' => true,
                'manage_persuratan' => false,
                'view_bansos' => true,
                'manage_bansos' => false,
                'view_kegiatan' => true,
                'manage_kegiatan' => false,
                'manage_settings' => false,
                'print_reports' => true,
            ],
        };
    }

    public function hasPermission(string $permission): bool
    {
        return (bool) ($this->permissions()[$permission] ?? false);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }

    /**
     * @return list<array{value: string, label: string, description: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'description' => $case->description(),
        ], self::cases());
    }
}
