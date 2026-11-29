<?php

namespace App\Support;

final class PermissionCatalog
{
    public const GUARD = 'web';

    /**
     * Katalog baku 14 permission per-modul (Pilihan 2A) sebagai Single Source of Truth.
     *
     * @return list<array{
     *     name: string,
     *     label: string,
     *     group_key: string,
     *     group_label: string,
     *     action_type: 'view'|'manage'|'print'|'system',
     *     depends_on: ?string,
     *     urutan: int
     * }>
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'view_kependudukan',
                'label' => 'Lihat Data Kependudukan',
                'group_key' => 'kependudukan',
                'group_label' => 'Kependudukan',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 1,
            ],
            [
                'name' => 'manage_kependudukan',
                'label' => 'Kelola Data Kependudukan',
                'group_key' => 'kependudukan',
                'group_label' => 'Kependudukan',
                'action_type' => 'manage',
                'depends_on' => 'view_kependudukan',
                'urutan' => 2,
            ],
            [
                'name' => 'view_pembangunan',
                'label' => 'Lihat Pembangunan Fisik',
                'group_key' => 'pembangunan',
                'group_label' => 'Pembangunan Fisik',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 3,
            ],
            [
                'name' => 'manage_pembangunan',
                'label' => 'Kelola Pembangunan Fisik',
                'group_key' => 'pembangunan',
                'group_label' => 'Pembangunan Fisik',
                'action_type' => 'manage',
                'depends_on' => 'view_pembangunan',
                'urutan' => 4,
            ],
            [
                'name' => 'view_apbdes',
                'label' => 'Lihat APBDes & Keuangan',
                'group_key' => 'apbdes',
                'group_label' => 'APBDes & Keuangan',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 5,
            ],
            [
                'name' => 'manage_apbdes',
                'label' => 'Kelola APBDes & Keuangan',
                'group_key' => 'apbdes',
                'group_label' => 'APBDes & Keuangan',
                'action_type' => 'manage',
                'depends_on' => 'view_apbdes',
                'urutan' => 6,
            ],
            [
                'name' => 'view_persuratan',
                'label' => 'Lihat Persuratan & Agenda',
                'group_key' => 'persuratan',
                'group_label' => 'Persuratan & Agenda',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 7,
            ],
            [
                'name' => 'manage_persuratan',
                'label' => 'Kelola Persuratan & Agenda',
                'group_key' => 'persuratan',
                'group_label' => 'Persuratan & Agenda',
                'action_type' => 'manage',
                'depends_on' => 'view_persuratan',
                'urutan' => 8,
            ],
            [
                'name' => 'view_bansos',
                'label' => 'Lihat Bantuan Sosial',
                'group_key' => 'bansos',
                'group_label' => 'Bantuan Sosial',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 9,
            ],
            [
                'name' => 'manage_bansos',
                'label' => 'Kelola Bantuan Sosial',
                'group_key' => 'bansos',
                'group_label' => 'Bantuan Sosial',
                'action_type' => 'manage',
                'depends_on' => 'view_bansos',
                'urutan' => 10,
            ],
            [
                'name' => 'view_kegiatan',
                'label' => 'Lihat Kegiatan Desa',
                'group_key' => 'kegiatan',
                'group_label' => 'Kegiatan Desa',
                'action_type' => 'view',
                'depends_on' => null,
                'urutan' => 11,
            ],
            [
                'name' => 'manage_kegiatan',
                'label' => 'Kelola Kegiatan Desa',
                'group_key' => 'kegiatan',
                'group_label' => 'Kegiatan Desa',
                'action_type' => 'manage',
                'depends_on' => 'view_kegiatan',
                'urutan' => 12,
            ],
            [
                'name' => 'print_reports',
                'label' => 'Cetak Laporan Resmi PDF F4',
                'group_key' => 'laporan',
                'group_label' => 'Laporan Resmi PDF F4',
                'action_type' => 'print',
                'depends_on' => null,
                'urutan' => 13,
            ],
            [
                'name' => 'manage_settings',
                'label' => 'Kelola Pengaturan, Pengguna & Peran',
                'group_key' => 'pengaturan',
                'group_label' => 'Pengaturan Sistem',
                'action_type' => 'system',
                'depends_on' => null,
                'urutan' => 14,
            ],
        ];
    }

    /**
     * Daftar seluruh key permission dalam urutan katalog.
     *
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return array_column(self::definitions(), 'name');
    }

    /**
     * Daftar 4 peran bawaan pemerintahan desa beserta matriks izin default.
     *
     * @return list<array{
     *     name: string,
     *     display_name: string,
     *     description: string,
     *     is_system: bool,
     *     is_super_admin: bool,
     *     urutan: int,
     *     permissions: list<string>
     * }>
     */
    public static function defaultRoles(): array
    {
        return [
            [
                'name' => 'sekdes',
                'display_name' => 'Sekretaris Desa (Admin)',
                'description' => 'Akses penuh seluruh modul operasional & Pengaturan Sistem',
                'is_system' => true,
                'is_super_admin' => true,
                'urutan' => 1,
                'permissions' => self::allKeys(),
            ],
            [
                'name' => 'kaur_keuangan',
                'display_name' => 'Kaur Keuangan & Pembangunan',
                'description' => 'Kelola Anggaran APBDes & Pembangunan Fisik',
                'is_system' => false,
                'is_super_admin' => false,
                'urutan' => 2,
                'permissions' => [
                    'view_pembangunan',
                    'manage_pembangunan',
                    'view_apbdes',
                    'manage_apbdes',
                    'print_reports',
                ],
            ],
            [
                'name' => 'operator_pelayanan',
                'display_name' => 'Operator Pelayanan & Sosial',
                'description' => 'Kelola Kependudukan, Persuratan, Bantuan Sosial & Kegiatan Desa',
                'is_system' => false,
                'is_super_admin' => false,
                'urutan' => 3,
                'permissions' => [
                    'view_kependudukan',
                    'manage_kependudukan',
                    'view_persuratan',
                    'manage_persuratan',
                    'view_bansos',
                    'manage_bansos',
                    'view_kegiatan',
                    'manage_kegiatan',
                    'print_reports',
                ],
            ],
            [
                'name' => 'kepala_desa',
                'display_name' => 'Kepala Desa',
                'description' => 'Monitoring baca seluruh modul & cetak laporan resmi PDF F4',
                'is_system' => false,
                'is_super_admin' => false,
                'urutan' => 4,
                'permissions' => [
                    'view_kependudukan',
                    'view_pembangunan',
                    'view_apbdes',
                    'view_persuratan',
                    'view_bansos',
                    'view_kegiatan',
                    'print_reports',
                ],
            ],
        ];
    }

    /**
     * Saring hanya key permission valid pada katalog dan tambahkan prasyarat `depends_on` secara otomatis
     * (misal: `manage_apbdes` otomatis menyertakan `view_apbdes`).
     *
     * @param  array<int, string>  $permissionNames
     * @return list<string>
     */
    public static function normalizeWithDependencies(array $permissionNames): array
    {
        $byName = [];
        foreach (self::definitions() as $def) {
            $byName[$def['name']] = $def;
        }

        $selected = [];
        foreach ($permissionNames as $raw) {
            $key = trim((string) $raw);
            if (! isset($byName[$key])) {
                continue;
            }

            $selected[$key] = true;
            $dependency = $byName[$key]['depends_on'];
            if ($dependency !== null && isset($byName[$dependency])) {
                $selected[$dependency] = true;
            }
        }

        return array_values(array_filter(
            self::allKeys(),
            fn (string $key): bool => isset($selected[$key])
        ));
    }

    /**
     * Bentuk peta boolean lengkap seluruh 14 permission dari daftar key yang dimiliki user/role.
     *
     * @param  array<int, string>  $grantedNames
     * @return array<string, bool>
     */
    public static function toBooleanMap(array $grantedNames): array
    {
        $lookup = array_flip($grantedNames);
        $map = [];

        foreach (self::allKeys() as $key) {
            $map[$key] = isset($lookup[$key]);
        }

        return $map;
    }

    /**
     * Pengelompokan 14 permission per modul untuk merender matriks centang di UI.
     *
     * @return list<array{
     *     group_key: string,
     *     group_label: string,
     *     view_permission: ?array<string, mixed>,
     *     manage_permission: ?array<string, mixed>,
     *     permissions: list<array<string, mixed>>
     * }>
     */
    public static function groups(): array
    {
        $grouped = [];

        foreach (self::definitions() as $def) {
            $gKey = $def['group_key'];
            if (! isset($grouped[$gKey])) {
                $grouped[$gKey] = [
                    'group_key' => $gKey,
                    'group_label' => $def['group_label'],
                    'view_permission' => null,
                    'manage_permission' => null,
                    'permissions' => [],
                ];
            }

            $grouped[$gKey]['permissions'][] = $def;

            if ($def['action_type'] === 'view') {
                $grouped[$gKey]['view_permission'] = $def;
            } else {
                $grouped[$gKey]['manage_permission'] = $def;
            }
        }

        return array_values($grouped);
    }
}
