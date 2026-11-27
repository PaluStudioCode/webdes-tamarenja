import { beforeEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { useConfirm } from '@/Composables/useConfirm';
import AkunEdit from '@/Pages/Akun/Edit.vue';
import PenggunaIndex from '@/Pages/Pengaturan/Pengguna.vue';

describe('Sub-Fase 4.2: Halaman Akun/Edit.vue & Pengaturan/Pengguna.vue', () => {
    beforeEach(() => {
        useConfirm().reset();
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
    });
});
