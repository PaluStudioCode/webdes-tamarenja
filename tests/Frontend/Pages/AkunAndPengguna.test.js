import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useConfirm } from '@/Composables/useConfirm';
import {
    resetPageLoading,
    setInPageLoading,
} from '@/Composables/usePageLoading';
import { DEFAULT_PERMISSION_GROUPS } from '@/Composables/usePermissions';
import DataTable from '@/Components/DataTable.vue';
import AkunEdit from '@/Pages/Akun/Edit.vue';
import Dashboard from '@/Pages/Panel/Dashboard.vue';
import PenggunaIndex from '@/Pages/Pengaturan/Pengguna.vue';

describe('Sub-Fase 4.2: Halaman Akun/Edit.vue & Pengaturan/Pengguna.vue', () => {
    beforeEach(() => {
        useConfirm().reset();
        resetPageLoading();
    });

    afterEach(() => {
        resetPageLoading();
    });

    describe('Pages/Akun/Edit.vue', () => {
        it('merender form ubah nama dan kata sandi di dalam AppLayout tanpa form hapus akun mandiri Breeze', () => {
            const page = usePage();
            page.url = '/panel/akun';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Tamarenja',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const wrapper = mount(AkunEdit, {
                props: {
                    user: page.props.auth.user,
                },
            });

            expect(wrapper.find('[data-testid="akun-profile-form"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="akun-password-form"]').exists()).toBe(true);
            expect(wrapper.get('[data-testid="akun-name-input"]').element.value).toBe('Sekretaris Desa Tamarenja');
            expect(wrapper.text()).toContain('Sekretaris Desa (Admin)');

            // Pastikan fitur hapus akun mandiri bawaan Breeze sudah dihapus
            expect(wrapper.text()).not.toMatch(/delete account|hapus akun/i);
        });

        it('menampilkan akun-edit-skeleton saat isInPageLoading aktif', async () => {
            const page = usePage();
            page.url = '/panel/akun';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Tamarenja',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const wrapper = mount(AkunEdit, {
                props: { user: page.props.auth.user },
            });

            expect(wrapper.find('[data-testid="akun-edit-skeleton"]').exists()).toBe(false);
            expect(wrapper.find('[data-testid="akun-profile-form"]').exists()).toBe(true);

            setInPageLoading(true);
            await nextTick();

            expect(wrapper.find('[data-testid="akun-edit-skeleton"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="akun-profile-form"]').exists()).toBe(false);

            resetPageLoading();
            await nextTick();

            expect(wrapper.find('[data-testid="akun-edit-skeleton"]').exists()).toBe(false);
            expect(wrapper.find('[data-testid="akun-profile-form"]').exists()).toBe(true);
        });
    });

    describe('Pages/Pengaturan/Pengguna.vue', () => {
        it('mengunci tombol nonaktif dan hapus pada baris akun sendiri, membuka BaseModal form dengan 4 peran, dan memanggil useConfirm() untuk akun lain', async () => {
            const page = usePage();
            page.url = '/panel/pengaturan/pengguna';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Utama',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const usersPayload = {
                data: [
                    {
                        id: 1,
                        name: 'Sekretaris Desa Utama',
                        email: 'sekdes@desa.id',
                        role: 'sekdes',
                        is_active: true,
                        last_login_at: '2026-11-05T08:00:00Z',
                    },
                    {
                        id: 2,
                        name: 'Kepala Desa Tamarenja',
                        email: 'kades@desa.id',
                        role: 'kepala_desa',
                        is_active: true,
                        last_login_at: null,
                    },
                    {
                        id: 3,
                        name: 'Kaur Keuangan & Pembangunan',
                        email: 'keuangan@desa.id',
                        role: 'kaur_keuangan',
                        is_active: true,
                        last_login_at: null,
                    },
                ],
                current_page: 1,
                last_page: 1,
                from: 1,
                to: 3,
                total: 3,
            };

            const wrapper = mount(PenggunaIndex, {
                props: {
                    users: usersPayload,
                    filters: { search: '', role: '' },
                    activeAdminCount: 1,
                    activeOperatorCount: 1,
                },
            });

            // Pastikan label peran 4-role tampil rapi di tabel
            expect(wrapper.text()).toContain('Sekretaris Desa (Admin)');
            expect(wrapper.text()).toContain('Kaur Keuangan & Pembangunan');
            expect(wrapper.text()).toContain('Kepala Desa');

            // Pastikan komponen informasi BaseCallout tidak ditampilkan
            expect(wrapper.find('[data-testid="base-callout"]').exists()).toBe(false);
            expect(wrapper.text()).not.toContain('Proteksi Keamanan Akun & Anti Self-Lockout');

            // Pastikan badge "Akun Anda" tidak lagi ditampilkan
            expect(wrapper.find('[data-testid="self-account-badge"]').exists()).toBe(false);
            expect(wrapper.text()).not.toContain('Akun Anda');

            // Baris 1 (Akun sendiri id=1): tombol Nonaktifkan & Hapus wajib terkunci (disabled)
            expect(wrapper.get('[data-testid="toggle-status-btn-1"]').attributes('disabled')).toBeDefined();
            expect(wrapper.get('[data-testid="delete-user-btn-1"]').attributes('disabled')).toBeDefined();

            // Baris 2 (Akun lain id=2): tombol Nonaktifkan & Hapus aktif
            expect(wrapper.get('[data-testid="toggle-status-btn-2"]').attributes('disabled')).toBeUndefined();
            expect(wrapper.get('[data-testid="delete-user-btn-2"]').attributes('disabled')).toBeUndefined();

            // Klik Tambah Pengguna -> membuka BaseModal form pengguna dengan 4 opsi peran
            expect(wrapper.find('[data-testid="base-modal"]').exists()).toBe(false);
            await wrapper.get('[data-testid="add-user-btn"]').trigger('click');
            expect(wrapper.find('[data-testid="base-modal"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="pengguna-modal-form"]').exists()).toBe(true);
            const roleOptions = wrapper.findAll('[data-testid="modal-user-role"] option').map((o) => o.element.value);
            expect(roleOptions).toEqual(['sekdes', 'kaur_keuangan', 'operator_pelayanan', 'kepala_desa']);

            // Tutup modal
            await wrapper.get('[data-testid="base-modal-close"]').trigger('click');
            expect(wrapper.find('[data-testid="base-modal"]').exists()).toBe(false);

            // Klik Hapus pada akun lain (id=2) -> wajib membuka dialog konfirmasi global useConfirm()
            await wrapper.get('[data-testid="delete-user-btn-2"]').trigger('click');
            await nextTick();

            expect(useConfirm().state.isOpen).toBe(true);
            expect(useConfirm().state.title).toContain('Hapus Akun Pengguna?');

            // Konfirmasi eksekusi -> memanggil router.delete
            useConfirm().accept();
            await nextTick();

            expect(router.delete).toHaveBeenCalledWith(
                '/panel/pengaturan/pengguna/2',
                { preserveScroll: true },
            );
        });

        it('berpindah ke sub-tab Peran & Hak Akses, melindungi peran sistem/terpakai, dan menghapus peran kustom kosong melalui useConfirm()', async () => {
            const page = usePage();
            page.url = '/panel/pengaturan/pengguna';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Utama',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const rolesPayload = [
                {
                    id: 1,
                    name: 'sekdes',
                    display_name: 'Sekretaris Desa (Admin)',
                    description: 'Akses penuh seluruh modul & Pengaturan Sistem',
                    is_system: true,
                    is_super_admin: true,
                    users_count: 1,
                    permission_count: 14,
                    permissions: [
                        'view_kependudukan',
                        'manage_kependudukan',
                        'manage_settings',
                        'print_reports',
                    ],
                    group_labels: ['Kependudukan', 'Pengaturan Sistem'],
                },
                {
                    id: 2,
                    name: 'kaur_keuangan',
                    display_name: 'Kaur Keuangan & Pembangunan',
                    description: 'Kelola APBDes & Pembangunan',
                    is_system: false,
                    is_super_admin: false,
                    users_count: 1,
                    permission_count: 5,
                    permissions: ['view_apbdes', 'manage_apbdes', 'print_reports'],
                    group_labels: ['APBDes & Keuangan', 'Pembangunan Fisik'],
                },
                {
                    id: 5,
                    name: 'kasi_pemerintahan',
                    display_name: 'Kasi Pemerintahan',
                    description: 'Peran kustom belum dipakai akun',
                    is_system: false,
                    is_super_admin: false,
                    users_count: 0,
                    permission_count: 3,
                    permissions: [
                        'view_kependudukan',
                        'manage_kependudukan',
                        'print_reports',
                    ],
                    group_labels: ['Kependudukan', 'Laporan Resmi PDF F4'],
                },
            ];

            const wrapper = mount(PenggunaIndex, {
                props: {
                    activeTab: 'pengguna',
                    users: { data: [], total: 0 },
                    roles: rolesPayload,
                    permissionGroups: DEFAULT_PERMISSION_GROUPS,
                    activeAdminCount: 1,
                },
            });

            // Awalnya pada sub-tab Daftar Pengguna
            expect(wrapper.find('[data-testid="add-user-btn"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="add-role-btn"]').exists()).toBe(false);

            // Klik sub-tab Peran & Hak Akses
            await wrapper.get('[data-testid="subtab-peran"]').trigger('click');
            await nextTick();

            expect(router.get).toHaveBeenCalledWith(
                '/panel/pengaturan/pengguna',
                { tab: 'peran' },
                { preserveState: true, preserveScroll: true, replace: true },
            );
            expect(wrapper.find('[data-testid="add-role-btn"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="peran-hak-akses-section"]').exists()).toBe(true);
            expect(wrapper.text()).toContain('Kasi Pemerintahan');
            expect(wrapper.text()).toContain('Sistem');
            expect(wrapper.text()).toContain('14 hak akses aktif');

            // Peran sistem (id=1) & peran terpakai (id=2) tombol hapusnya wajib disabled
            expect(wrapper.get('[data-testid="delete-role-btn-1"]').attributes('disabled')).toBeDefined();
            expect(wrapper.get('[data-testid="delete-role-btn-2"]').attributes('disabled')).toBeDefined();

            // Peran kustom tanpa pengguna (id=5) tombol hapusnya aktif
            expect(wrapper.get('[data-testid="delete-role-btn-5"]').attributes('disabled')).toBeUndefined();

            // Klik hapus peran kustom -> memicu useConfirm() -> router.delete
            await wrapper.get('[data-testid="delete-role-btn-5"]').trigger('click');
            await nextTick();

            expect(useConfirm().state.isOpen).toBe(true);
            expect(useConfirm().state.title).toContain('Hapus Peran Akses?');

            useConfirm().accept();
            await nextTick();

            expect(router.delete).toHaveBeenCalledWith(
                '/panel/pengaturan/peran/5',
                { preserveScroll: true },
            );
        });

        it('menjalankan auto-dependensi matriks permission, preset cepat, dan mengunci manage_settings pada peran Super Admin', async () => {
            const page = usePage();
            page.url = '/panel/pengaturan/pengguna?tab=peran';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Utama',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const wrapper = mount(PenggunaIndex, {
                props: {
                    activeTab: 'peran',
                    users: { data: [], total: 0 },
                    roles: [
                        {
                            id: 1,
                            name: 'sekdes',
                            display_name: 'Sekretaris Desa (Admin)',
                            description: 'Super Admin',
                            is_system: true,
                            is_super_admin: true,
                            users_count: 1,
                            permission_count: 14,
                            permissions: DEFAULT_PERMISSION_GROUPS.flatMap((g) =>
                                g.permissions.map((p) => p.name),
                            ),
                            group_labels: ['Pengaturan Sistem'],
                        },
                    ],
                    permissionGroups: DEFAULT_PERMISSION_GROUPS,
                    activeAdminCount: 1,
                },
            });

            // 1. Buka modal Tambah Peran
            await wrapper.get('[data-testid="add-role-btn"]').trigger('click');
            await nextTick();
            expect(wrapper.find('[data-testid="peran-modal-form"]').exists()).toBe(true);

            // Awalnya view_apbdes & manage_apbdes tidak tercentang
            const viewApbdes = wrapper.get('[data-testid="perm-checkbox-view_apbdes"]');
            const manageApbdes = wrapper.get('[data-testid="perm-checkbox-manage_apbdes"]');
            expect(viewApbdes.element.checked).toBe(false);
            expect(manageApbdes.element.checked).toBe(false);

            // Centang manage_apbdes -> view_apbdes otomatis ikut tercentang (auto-dependency)
            await manageApbdes.trigger('change');
            await nextTick();
            expect(manageApbdes.element.checked).toBe(true);
            expect(viewApbdes.element.checked).toBe(true);

            // Lepas view_apbdes -> manage_apbdes otomatis ikut terlepas (reverse dependency)
            await viewApbdes.trigger('change');
            await nextTick();
            expect(viewApbdes.element.checked).toBe(false);
            expect(manageApbdes.element.checked).toBe(false);

            // Uji preset Mode Baca Saja -> 6 view_* + print_reports tercentang, manage_* tidak tercentang
            await wrapper.get('[data-testid="preset-role-readonly"]').trigger('click');
            await nextTick();
            expect(wrapper.get('[data-testid="perm-checkbox-view_kependudukan"]').element.checked).toBe(true);
            expect(wrapper.get('[data-testid="perm-checkbox-print_reports"]').element.checked).toBe(true);
            expect(wrapper.get('[data-testid="perm-checkbox-manage_kependudukan"]').element.checked).toBe(false);
            expect(wrapper.get('[data-testid="perm-checkbox-manage_settings"]').element.checked).toBe(false);

            // Uji preset Pilih Semua -> seluruh 14 izin tercentang
            await wrapper.get('[data-testid="preset-role-all"]').trigger('click');
            await nextTick();
            expect(wrapper.get('[data-testid="perm-checkbox-manage_settings"]').element.checked).toBe(true);
            expect(wrapper.get('[data-testid="perm-checkbox-manage_bansos"]').element.checked).toBe(true);

            // Tutup modal tambah lalu buka edit peran Super Admin (sekdes)
            await wrapper.get('[data-testid="base-modal-close"]').trigger('click');
            await nextTick();

            await wrapper.get('[data-testid="edit-role-btn-1"]').trigger('click');
            await nextTick();

            const manageSettingsCb = wrapper.get('[data-testid="perm-checkbox-manage_settings"]');
            expect(manageSettingsCb.element.checked).toBe(true);
            expect(manageSettingsCb.attributes('disabled')).toBeDefined();

            // Klik Kosongkan pada Super Admin -> manage_settings tetap terkunci aktif
            await wrapper.get('[data-testid="preset-role-clear"]').trigger('click');
            await nextTick();
            expect(manageSettingsCb.element.checked).toBe(true);
        });

        it('menegakkan izin print_reports di Dashboard dan isolasi canManage per modul di DataTable', () => {
            const page = usePage();
            page.url = '/panel/dashboard';
            page.props.auth.user = {
                id: 9,
                name: 'Peran Kustom Tanpa Cetak',
                email: 'kustom@desa.id',
                role: 'peran_kustom',
                role_label: 'Peran Kustom',
            };
            page.props.auth.permissions = {
                view_kependudukan: true,
                manage_kependudukan: false,
                view_apbdes: true,
                manage_apbdes: true,
                view_persuratan: true,
                manage_persuratan: false,
                print_reports: false,
            };

            // 1. Dashboard menyembunyikan seluruh tombol cetak PDF F4 saat print_reports = false
            const dashWrapper = mount(Dashboard, {
                props: {
                    tahun_anggaran: 2026,
                },
            });
            expect(dashWrapper.find('[data-testid="pdf-shortcut-apbdes"]').exists()).toBe(false);
            expect(dashWrapper.find('[data-testid="pdf-shortcut-surat-keluar"]').exists()).toBe(false);

            // 2. DataTable menyembunyikan aksi mutasi (operatorOnly) bila canManage=false,
            //    meskipun user memiliki izin tulis (manage_apbdes) di modul lain
            const tableWrapper = mount(DataTable, {
                props: {
                    columns: [{ key: 'nama', label: 'Nama' }],
                    rows: [{ id: 10, nama: 'Keluarga A' }],
                    canManage: false,
                    rowActions: [
                        { key: 'detail', label: 'Detail', operatorOnly: false },
                        { key: 'hapus', label: 'Hapus', variant: 'danger', operatorOnly: true },
                    ],
                },
            });
            expect(tableWrapper.text()).toContain('Detail');
            expect(tableWrapper.text()).not.toContain('Hapus');
        });

        it('menampilkan data-table-skeleton pada sub-tab Daftar Pengguna maupun Peran & Hak Akses saat isInPageLoading aktif', async () => {
            const page = usePage();
            page.url = '/panel/pengaturan/pengguna';
            page.props.auth.user = {
                id: 1,
                name: 'Sekretaris Desa Utama',
                email: 'sekdes@desa.id',
                role: 'sekdes',
            };

            const wrapper = mount(PenggunaIndex, {
                props: {
                    activeTab: 'pengguna',
                    users: { data: [], total: 0 },
                    roles: [],
                    permissionGroups: DEFAULT_PERMISSION_GROUPS,
                },
            });

            // 1. Sub-tab Daftar Pengguna
            expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);
            setInPageLoading(true);
            await nextTick();
            expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);

            // 2. Beralih ke sub-tab Peran & Hak Akses saat loading aktif
            await wrapper.get('[data-testid="subtab-peran"]').trigger('click');
            await nextTick();
            expect(wrapper.find('[data-testid="peran-hak-akses-section"]').exists()).toBe(true);
            expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);

            resetPageLoading();
            await nextTick();
            expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);
        });
    });
});
