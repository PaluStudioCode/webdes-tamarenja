import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export const ROLE_META = {
    sekdes: {
        value: 'sekdes',
        label: 'Sekretaris Desa (Admin)',
        shortLabel: 'Sekdes (Admin)',
        description: 'Akses penuh seluruh modul operasional & Pengaturan Sistem',
        badgeClass: 'border-blue-200 bg-blue-50 text-blue-700',
    },
    kaur_keuangan: {
        value: 'kaur_keuangan',
        label: 'Kaur Keuangan & Pembangunan',
        shortLabel: 'Kaur Keuangan',
        description: 'Kelola Anggaran APBDes & Pembangunan Fisik',
        badgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
    },
    operator_pelayanan: {
        value: 'operator_pelayanan',
        label: 'Operator Pelayanan & Sosial',
        shortLabel: 'Operator Pelayanan',
        description:
            'Kelola Kependudukan, Persuratan, Bantuan Sosial & Kegiatan Desa',
        badgeClass: 'border-indigo-200 bg-indigo-50 text-indigo-700',
    },
    kepala_desa: {
        value: 'kepala_desa',
        label: 'Kepala Desa',
        shortLabel: 'Kepala Desa',
        description:
            'Monitoring baca seluruh modul & cetak laporan resmi PDF F4',
        badgeClass: 'border-amber-200 bg-amber-50 text-amber-800',
    },
};

export const DEFAULT_ROLE_OPTIONS = Object.values(ROLE_META).map((item) => ({
    value: item.value,
    label: item.label,
    description: item.description,
}));

const FALLBACK_PERMISSIONS_BY_ROLE = {
    sekdes: {
        view_kependudukan: true,
        manage_kependudukan: true,
        view_pembangunan: true,
        manage_pembangunan: true,
        view_apbdes: true,
        manage_apbdes: true,
        view_persuratan: true,
        manage_persuratan: true,
        view_bansos: true,
        manage_bansos: true,
        view_kegiatan: true,
        manage_kegiatan: true,
        manage_settings: true,
        print_reports: true,
    },
    kaur_keuangan: {
        view_kependudukan: false,
        manage_kependudukan: false,
        view_pembangunan: true,
        manage_pembangunan: true,
        view_apbdes: true,
        manage_apbdes: true,
        view_persuratan: false,
        manage_persuratan: false,
        view_bansos: false,
        manage_bansos: false,
        view_kegiatan: false,
        manage_kegiatan: false,
        manage_settings: false,
        print_reports: true,
    },
    operator_pelayanan: {
        view_kependudukan: true,
        manage_kependudukan: true,
        view_pembangunan: false,
        manage_pembangunan: false,
        view_apbdes: false,
        manage_apbdes: false,
        view_persuratan: true,
        manage_persuratan: true,
        view_bansos: true,
        manage_bansos: true,
        view_kegiatan: true,
        manage_kegiatan: true,
        manage_settings: false,
        print_reports: true,
    },
    kepala_desa: {
        view_kependudukan: true,
        manage_kependudukan: false,
        view_pembangunan: true,
        manage_pembangunan: false,
        view_apbdes: true,
        manage_apbdes: false,
        view_persuratan: true,
        manage_persuratan: false,
        view_bansos: true,
        manage_bansos: false,
        view_kegiatan: true,
        manage_kegiatan: false,
        manage_settings: false,
        print_reports: true,
    },
};

export function resolveRoleLabel(role, fallbackLabel = null) {
    if (fallbackLabel) {
        return fallbackLabel;
    }
    return ROLE_META[role]?.label || role || 'Perangkat Desa';
}

export function resolveRoleBadgeClass(role) {
    return (
        ROLE_META[role]?.badgeClass ||
        'border-slate-200 bg-slate-50 text-slate-700'
    );
}

export function usePermissions() {
    const page = usePage();

    const userRole = computed(() => page.props?.auth?.user?.role || null);

    const permissions = computed(() => {
        const fromServer = page.props?.auth?.permissions;
        if (
            fromServer &&
            typeof fromServer === 'object' &&
            Object.keys(fromServer).length > 0
        ) {
            return fromServer;
        }
        return FALLBACK_PERMISSIONS_BY_ROLE[userRole.value] || {};
    });

    function can(permission) {
        return Boolean(permissions.value?.[permission]);
    }

    const roleLabel = computed(() =>
        resolveRoleLabel(userRole.value, page.props?.auth?.user?.role_label),
    );

    const hasAnyWritePermission = computed(() =>
        [
            'manage_kependudukan',
            'manage_pembangunan',
            'manage_apbdes',
            'manage_persuratan',
            'manage_bansos',
            'manage_kegiatan',
            'manage_settings',
        ].some((perm) => Boolean(permissions.value?.[perm])),
    );

    return {
        userRole,
        roleLabel,
        permissions,
        can,
        hasAnyWritePermission,
    };
}
