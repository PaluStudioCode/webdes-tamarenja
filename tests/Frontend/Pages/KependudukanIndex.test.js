import { afterEach, beforeEach, describe, it, expect, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import axios from 'axios';
import { router, usePage } from '@inertiajs/vue3';
import KependudukanIndex from '@/Pages/Kependudukan/Index.vue';
import { useConfirm } from '@/Composables/useConfirm';
import {
    resetPageLoading,
    setInPageLoading,
} from '@/Composables/usePageLoading';

function createSampleProps() {
    return {
        tab: 'kk',
        filters: {
            search: '',
            dusun: '',
            status_kependudukan: '',
            status_kesejahteraan: '',
            jenis_kelamin: '',
            hubungan_keluarga: '',
            tab: 'kk',
        },
        ringkasan: {
            total_penduduk_aktif: 2,
            total_kk_aktif: 1,
            total_kk: 1,
            total_prioritas_dtsen_aktif: 1,
            total_mutasi: 1,
            jumlah_kk_perlu_update_kepala: 1,
        },
        daftar_dusun: ['Dusun I', 'Dusun II', 'Dusun III'],
        penduduk: {
            data: [
                {
                    id: 101,
                    kartu_keluarga_id: 10,
                    nik: '7203081205850001',
                    nama_lengkap: 'Hasanuddin',
                    tempat_lahir: 'Donggala',
                    tanggal_lahir: '1985-05-12',
                    jenis_kelamin: 'L',
                    agama: 'Islam',
                    pendidikan: 'SLTA/Sederajat',
                    pekerjaan: 'Petani',
                    status_perkawinan: 'kawin',
                    hubungan_keluarga: 'kepala_keluarga',
                    status_kesejahteraan: 'dtsen_desil_1',
                    status_kependudukan: 'pindah_keluar',
                    tanggal_mutasi: '2026-03-10',
                    catatan_mutasi: 'Pindah ke Palu',
                    has_terbit_surat_kematian: false,
                    nomor_kk: '7203080101260001',
                    dusun: 'Dusun I',
                    rt: '001',
                    rw: '001',
                    alamat: 'Jl. Trans Sulawesi No. 1',
                    perlu_update_kepala_keluarga: true,
                    peringatan_kepala_keluarga:
                        'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                    kartu_keluarga: {
                        id: 10,
                        nomor_kk: '7203080101260001',
                        dusun: 'Dusun I',
                        rt: '001',
                        rw: '001',
                        alamat: 'Jl. Trans Sulawesi No. 1',
                        perlu_update_kepala_keluarga: true,
                        peringatan_kepala_keluarga:
                            'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                        anggota: [
                            {
                                id: 101,
                                nik: '7203081205850001',
                                nama_lengkap: 'Hasanuddin',
                                hubungan_keluarga: 'kepala_keluarga',
                                tanggal_lahir: '1985-05-12',
                                status_kependudukan: 'pindah_keluar',
                            },
                            {
                                id: 102,
                                nik: '7203085508880002',
                                nama_lengkap: 'Siti Aminah',
                                hubungan_keluarga: 'istri',
                                tanggal_lahir: '1988-08-15',
                                status_kependudukan: 'aktif',
                            },
                        ],
                    },
                },
                {
                    id: 102,
                    kartu_keluarga_id: 10,
                    nik: '7203085508880002',
                    nama_lengkap: 'Siti Aminah',
                    tempat_lahir: 'Palu',
                    tanggal_lahir: '1988-08-15',
                    jenis_kelamin: 'P',
                    agama: 'Islam',
                    pendidikan: 'SLTA/Sederajat',
                    pekerjaan: 'IRT',
                    status_perkawinan: 'kawin',
                    hubungan_keluarga: 'istri',
                    status_kesejahteraan: 'dtsen_desil_1',
                    status_kependudukan: 'aktif',
                    has_terbit_surat_kematian: false,
                    nomor_kk: '7203080101260001',
                    dusun: 'Dusun I',
                    rt: '001',
                    rw: '001',
                    alamat: 'Jl. Trans Sulawesi No. 1',
                    perlu_update_kepala_keluarga: true,
                    peringatan_kepala_keluarga:
                        'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                },
            ],
            total: 2,
            from: 1,
            to: 2,
            current_page: 1,
            last_page: 1,
        },
        kartu_keluarga: {
            data: [
                {
                    id: 10,
                    nomor_kk: '7203080101260001',
                    dusun: 'Dusun I',
                    rt: '001',
                    rw: '001',
                    alamat: 'Jl. Trans Sulawesi No. 1',
                    kepala_keluarga: {
                        id: 101,
                        nik: '7203081205850001',
                        nama_lengkap: 'Hasanuddin',
                        status_kependudukan: 'pindah_keluar',
                    },
                    jumlah_anggota: 2,
                    jumlah_anggota_aktif: 1,
                    perlu_update_kepala_keluarga: true,
                    peringatan_kepala_keluarga:
                        'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                    anggota: [
                        {
                            id: 101,
                            kartu_keluarga_id: 10,
                            nik: '7203081205850001',
                            nama_lengkap: 'Hasanuddin',
                            tempat_lahir: 'Donggala',
                            tanggal_lahir: '1985-05-12',
                            jenis_kelamin: 'L',
                            agama: 'Islam',
                            pendidikan: 'SLTA/Sederajat',
                            pekerjaan: 'Petani',
                            status_perkawinan: 'kawin',
                            hubungan_keluarga: 'kepala_keluarga',
                            status_kesejahteraan: 'dtsen_desil_1',
                            status_kependudukan: 'pindah_keluar',
                            tanggal_mutasi: '2026-03-10',
                            catatan_mutasi: 'Pindah ke Palu',
                            has_terbit_surat_kematian: false,
                            nomor_kk: '7203080101260001',
                            dusun: 'Dusun I',
                            rt: '001',
                            rw: '001',
                            alamat: 'Jl. Trans Sulawesi No. 1',
                            perlu_update_kepala_keluarga: true,
                            peringatan_kepala_keluarga:
                                'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                        },
                        {
                            id: 102,
                            kartu_keluarga_id: 10,
                            nik: '7203085508880002',
                            nama_lengkap: 'Siti Aminah',
                            tempat_lahir: 'Palu',
                            tanggal_lahir: '1988-08-15',
                            jenis_kelamin: 'P',
                            agama: 'Islam',
                            pendidikan: 'SLTA/Sederajat',
                            pekerjaan: 'IRT',
                            status_perkawinan: 'kawin',
                            hubungan_keluarga: 'istri',
                            status_kesejahteraan: 'dtsen_desil_1',
                            status_kependudukan: 'aktif',
                            has_terbit_surat_kematian: false,
                            nomor_kk: '7203080101260001',
                            dusun: 'Dusun I',
                            rt: '001',
                            rw: '001',
                            alamat: 'Jl. Trans Sulawesi No. 1',
                            perlu_update_kepala_keluarga: true,
                            peringatan_kepala_keluarga:
                                'Pengingat: Kepala Keluarga (Hasanuddin) pada KK 7203080101260001 kini berstatus Pindah Keluar, sementara masih ada anggota keluarga aktif.',
                        },
                    ],
                },
            ],
            total: 1,
            from: 1,
            to: 1,
            current_page: 1,
            last_page: 1,
        },
    };
}

describe('Kependudukan/Index.vue Unified Interface', () => {
    beforeEach(() => {
        useConfirm().reset();
        resetPageLoading();
    });

    afterEach(() => {
        resetPageLoading();
        vi.restoreAllMocks();
    });

    it('renders unified KK Master-Detail table with expandable family members, opens SlideOverDrawer with KK members & Kepala Keluarga reminder, and opens KK/Penduduk modals with DusunCombobox', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // 1. Merender 1 Tabel Terpadu berbasis Kartu Keluarga (tanpa duplikasi tab)
        expect(wrapper.find('[data-testid="table-kk-terpadu"]').exists()).toBe(
            true,
        );
        expect(
            wrapper
                .find('[data-testid="callout-kepala-keluarga-reminder"]')
                .exists(),
        ).toBe(true);
        expect(wrapper.find('[data-testid="badge-kk-warning"]').exists()).toBe(
            true,
        );

        // Memverifikasi StatCard Total Kartu Keluarga dengan subtext dinamis
        expect(wrapper.text()).toContain('Total Kartu Keluarga');
        expect(wrapper.text()).toContain('Seluruh KK berdomisili aktif di desa');

        // 2. Klik tombol Detail pada baris KK untuk membuka Modal Detail KK (berisi profil aset & daftar anggota keluarga)
        expect(
            wrapper.find('[data-testid="modal-detail-kk"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="subtable-anggota-kk-10"]').exists(),
        ).toBe(false);

        await wrapper
            .find('[data-testid="row-action-detail-0"]')
            .trigger('click');

        expect(
            wrapper.find('[data-testid="modal-detail-kk"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="kk-assets-summary-10"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="subtable-anggota-kk-10"]').exists(),
        ).toBe(true);
        const subtableText = wrapper
            .find('[data-testid="subtable-anggota-kk-10"]')
            .text();
        expect(subtableText).toContain('Daftar Anggota Keluarga');
        expect(subtableText).not.toContain('KK No.');
        expect(subtableText).toContain('Hasanuddin');
        expect(subtableText).toContain('Siti Aminah');

        // 3. Sub-tabel anggota di dalam Modal Detail KK menampilkan seluruh data individu secara langsung tanpa SlideOverDrawer
        expect(
            wrapper.find('[data-testid="member-action-detail-101"]').exists(),
        ).toBe(false);
        expect(wrapper.find('[data-testid="slide-over-drawer"]').exists()).toBe(
            false,
        );

        // 4. Tidak ada duplikasi tombol Tambah Penduduk di Header atas
        // Desktop (>= md): aksi ditampilkan langsung inline tanpa harus klik titik tiga
        // Mobile (< md): aksi dibungkus rapi dalam tombol titik tiga (MoreHorizontal)
        expect(
            wrapper.find('[data-testid="btn-open-create-penduduk"]').exists(),
        ).toBe(false);

        // Aksi baris KK di Desktop (hanya Detail & Hapus KK, karena + Anggota dan Ubah KK berada di dalam Modal Detail KK)
        expect(
            wrapper.find('[data-testid="row-action-detail-0"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="row-action-tambah_anggota-0"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="row-action-edit-0"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="row-action-hapus-0"]').exists(),
        ).toBe(true);

        // Tombol Ubah KK dan + Anggota tersedia di dalam Modal Detail KK
        expect(
            wrapper.find('[data-testid="modal-detail-kk-btn-edit"]').exists(),
        ).toBe(true);
        expect(
            wrapper
                .find('[data-testid="modal-detail-kk-btn-add-member"]')
                .exists(),
        ).toBe(true);

        // Aksi baris KK di Mobile (tombol titik tiga membuka dropdown menu)
        expect(wrapper.find('[data-testid="row-more-btn-0"]').exists()).toBe(
            true,
        );
        await wrapper.find('[data-testid="row-more-btn-0"]').trigger('click');
        expect(
            wrapper.find('[data-testid="row-action-menu-detail-0"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="row-action-menu-hapus-0"]').exists(),
        ).toBe(true);

        // Sub-tabel anggota: hanya tombol titik tiga (tanpa tombol inline desktop)
        expect(
            wrapper.find('[data-testid="member-action-edit-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-action-mutasi-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-action-hapus-101"]').exists(),
        ).toBe(false);

        expect(
            wrapper.find('[data-testid="member-more-btn-101"]').exists(),
        ).toBe(true);
        await wrapper.find('[data-testid="member-more-btn-101"]').trigger('click');
        expect(
            wrapper.find('[data-testid="member-action-menu-edit-101"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="member-action-menu-mutasi-101"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="member-action-menu-hapus-101"]').exists(),
        ).toBe(true);

        // Klik aksi Ubah anggota lewat menu titik tiga membuka Modal Ubah Biodata Penduduk tanpa input pilihan Kartu Keluarga
        await wrapper
            .find('[data-testid="member-action-menu-edit-101"]')
            .trigger('click');
        expect(
            wrapper.find('[data-testid="form-penduduk"]').exists(),
        ).toBe(true);
        expect(wrapper.find('[data-testid="select-kk"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="target-kk-banner"]').exists()).toBe(
            false,
        );
        expect(
            wrapper.get('[data-testid="input-nama-lengkap"]').element.value,
        ).toBe('Hasanuddin');

        // 5. Buka Modal Tambah KK (memuat DusunCombobox yang menampilkan seluruh dusun & input Daftar Anggota Keluarga dinamis)
        await wrapper
            .find('[data-testid="btn-open-create-kk"]')
            .trigger('click');
        expect(wrapper.find('[data-testid="form-kk"]').exists()).toBe(true);
        expect(
            wrapper.find('[data-testid="dusun-combobox-input"]').exists(),
        ).toBe(true);
        await wrapper
            .find('[data-testid="dusun-combobox-toggle"]')
            .trigger('click');
        const kkDusunOptionsText = wrapper
            .get('[data-testid="dusun-combobox-options"]')
            .text();
        expect(kkDusunOptionsText).toContain('Dusun I');
        expect(kkDusunOptionsText).toContain('Dusun II');
        expect(kkDusunOptionsText).toContain('Dusun III');
        expect(
            wrapper.find('[data-testid="kk-members-repeater"]').exists(),
        ).toBe(true);
        expect(wrapper.find('[data-testid="kk-member-card-0"]').exists()).toBe(
            true,
        );

        // Tambah baris anggota ke-2 di dalam Modal Tambah KK
        await wrapper
            .find('[data-testid="btn-add-kk-member-row"]')
            .trigger('click');
        expect(wrapper.find('[data-testid="kk-member-card-1"]').exists()).toBe(
            true,
        );
    });

    it('renders import Excel row error summary table when flash.import_errors contains failed rows', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };
        page.props.flash = {
            notification: null,
            import_summary: {
                is_preview: true,
                berhasil: 3,
                ditambahkan: 2,
                diperbarui: 1,
                dipulihkan: 0,
                gagal: 2,
                preview_rows: [
                    {
                        baris: 2,
                        nomor_kk: '7203080101260001',
                        dusun: 'Dusun I',
                        nik: '7203081205850001',
                        nama_lengkap: 'Warga Baru Valid',
                        hubungan_keluarga: 'kepala_keluarga',
                        status_kesejahteraan: 'dtsen_desil_1',
                        status_kependudukan: 'aktif',
                        aksi: 'ditambahkan',
                        pesan: null,
                    },
                    {
                        baris: 5,
                        nomor_kk: '7203080101260001',
                        dusun: 'Dusun I',
                        nik: '7203089999',
                        nama_lengkap: 'Warga NIK Pendek',
                        hubungan_keluarga: 'anak',
                        status_kesejahteraan: 'non_prioritas',
                        status_kependudukan: 'aktif',
                        aksi: 'gagal',
                        pesan: 'NIK harus tepat 16 digit angka.',
                    },
                ],
            },
            import_errors: [
                {
                    baris: 5,
                    nik: '7203089999',
                    nama_lengkap: 'Warga NIK Pendek',
                    pesan: 'NIK harus tepat 16 digit angka.',
                },
                {
                    baris: 8,
                    nik: '7203081205900088',
                    nama_lengkap: '-',
                    pesan: 'Nama lengkap wajib diisi.',
                },
            ],
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // 4 Kartu ringkasan hasil pratinjau dan tabel pratinjau dirender
        expect(
            wrapper.find('[data-testid="import-summary-cards"]').exists(),
        ).toBe(true);
        const previewTable = wrapper.find(
            '[data-testid="import-preview-table"]',
        );
        expect(previewTable.exists()).toBe(true);
        expect(previewTable.text()).toContain('Warga Baru Valid');
        expect(previewTable.text()).toContain('Baru Ditambahkan');

        // Modal Import Excel terbuka otomatis dan merender tabel error per baris
        const errorTable = wrapper.find(
            '[data-testid="import-error-summary-table"]',
        );
        expect(errorTable.exists()).toBe(true);
        expect(errorTable.text()).toContain('#5');
        expect(errorTable.text()).toContain('NIK harus tepat 16 digit angka.');
        expect(errorTable.text()).toContain('#8');
        expect(errorTable.text()).toContain('Nama lengkap wajib diisi.');
    });

    it('triggers useConfirm() when mutating status or deleting resident/KK', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // Buka Modal Detail KK terlebih dahulu -> buka menu titik tiga lalu klik Mutasi pada anggota pertama (id: 101)
        await wrapper
            .find('[data-testid="row-action-detail-0"]')
            .trigger('click');
        await wrapper
            .find('[data-testid="member-more-btn-101"]')
            .trigger('click');
        await wrapper
            .find('[data-testid="member-action-menu-mutasi-101"]')
            .trigger('click');

        expect(wrapper.find('[data-testid="form-mutasi"]').exists()).toBe(true);

        // Submit form mutasi -> wajib memicu dialog konfirmasi global useConfirm()
        await wrapper
            .find('[data-testid="form-mutasi"]')
            .trigger('submit.prevent');
        await nextTick();

        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().cancel();
        await nextTick();

        // Uji klik Hapus Penduduk lewat menu titik tiga pada sub-tabel anggota -> wajib memicu dialog konfirmasi global useConfirm()
        await wrapper
            .find('[data-testid="member-more-btn-101"]')
            .trigger('click');
        await wrapper
            .find('[data-testid="member-action-menu-hapus-101"]')
            .trigger('click');
        await nextTick();

        expect(useConfirm().state.isOpen).toBe(true);
        expect(useConfirm().state.title).toContain('Hapus Data Penduduk?');

        useConfirm().accept();
        await nextTick();

        expect(router.delete).toHaveBeenCalledWith(
            '/panel/kependudukan/penduduk/101',
            { preserveScroll: true },
        );
    });

    it('hides all CRUD, Import, Export, and row mutation/delete buttons for kepala_desa (Read-Only)', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 2,
            name: 'Kepala Desa',
            role: 'kepala_desa',
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // Tombol header CRUD & Import/Export disembunyikan
        expect(wrapper.find('[data-testid="btn-export-excel"]').exists()).toBe(
            false,
        );
        expect(
            wrapper.find('[data-testid="btn-open-import-modal"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="btn-open-create-kk"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="btn-open-create-penduduk"]').exists(),
        ).toBe(false);

        // Pada baris tabel KK, tombol Detail tetap tampil untuk kepala_desa, tetapi Tambah Anggota/Edit/Hapus disembunyikan
        expect(
            wrapper.find('[data-testid="row-action-detail-0"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="row-action-tambah_anggota-0"]').exists(),
        ).toBe(false);
        expect(wrapper.find('[data-testid="row-action-edit-0"]').exists()).toBe(
            false,
        );
        expect(wrapper.find('[data-testid="row-action-hapus-0"]').exists()).toBe(
            false,
        );

        // Saat Modal Detail KK dibuka, seluruh tombol aksi anggota disembunyikan untuk kepala_desa (Read-Only)
        await wrapper
            .find('[data-testid="row-action-detail-0"]')
            .trigger('click');
        expect(
            wrapper.find('[data-testid="member-action-detail-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-action-edit-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-action-mutasi-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-action-hapus-101"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="member-more-btn-101"]').exists(),
        ).toBe(false);
    });

    it('keeps main KK table filter focused on KK-level filters (Dusun, DTSEN, Hunian, Usaha, Sort) with conditional colored-text columns and no individual member search badges', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const props = createSampleProps();
        props.kartu_keluarga.data[0].status_kepemilikan_rumah = 'Milik Sendiri';
        props.kartu_keluarga.data[0].kondisi_rumah = 'Baik';
        props.kartu_keluarga.data[0].kamar_mandi = 'Ada';
        props.kartu_keluarga.data[0].kepemilikan_usaha = 'Kios Sembako';

        const wrapper = mount(KependudukanIndex, { props });

        // Seluruh filter Tab KK menyatu di UnifiedFilterBar (tanpa filter Status Warga individu)
        const filterBar = wrapper.get('[data-testid="unified-filter-bar"]');
        expect(
            filterBar.find('[data-testid="filter-select-dusun"]').exists(),
        ).toBe(true);
        const dtsenFilterSelect = filterBar.get(
            '[data-testid="filter-select-status_kesejahteraan"]',
        );
        expect(dtsenFilterSelect.text()).toContain('Desil 1');
        expect(dtsenFilterSelect.text()).toContain('Desil 6-10');
        expect(
            filterBar
                .find('[data-testid="filter-select-status_kepemilikan_rumah"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-kondisi_rumah"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar.find('[data-testid="filter-select-kamar_mandi"]').exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-kepemilikan_usaha"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar.find('[data-testid="filter-select-sort_kk"]').exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-status_kependudukan"]')
                .exists(),
        ).toBe(false);

        // Default Tab KK: 5 kolom dasar (kolom hunian & usaha belum tampil, dan 0 StatusBadge di tabel)
        const kkTable = wrapper.get('[data-testid="table-kk-terpadu"]');
        const defaultHeaders = kkTable
            .findAll('thead th')
            .map((th) => th.text());
        expect(defaultHeaders).not.toContain('Kepemilikan Rumah');
        expect(defaultHeaders).not.toContain('Kondisi Rumah');
        expect(defaultHeaders).not.toContain('Kamar Mandi');
        expect(defaultHeaders).not.toContain('Kepemilikan Usaha');
        expect(kkTable.findAll('[data-testid="status-badge"]')).toHaveLength(0);

        // Aktifkan filter hunian, usaha, & urutkan anggota terbanyak -> kolom kondisional muncul & router.get membawa parameter lengkap
        await filterBar
            .get('[data-testid="filter-select-status_kepemilikan_rumah"]')
            .setValue('milik_sendiri');
        await filterBar
            .get('[data-testid="filter-select-kondisi_rumah"]')
            .setValue('baik');
        await filterBar
            .get('[data-testid="filter-select-kamar_mandi"]')
            .setValue('ada');
        await filterBar
            .get('[data-testid="filter-select-kepemilikan_usaha"]')
            .setValue('punya');
        await filterBar
            .get('[data-testid="filter-select-sort_kk"]')
            .setValue('anggota_terbanyak');
        await nextTick();

        const activeHeaders = kkTable
            .findAll('thead th')
            .map((th) => th.text());
        expect(activeHeaders).toContain('Kepemilikan Rumah');
        expect(activeHeaders).toContain('Kondisi Rumah');
        expect(activeHeaders).toContain('Kamar Mandi');
        expect(activeHeaders).toContain('Kepemilikan Usaha');
        expect(kkTable.text()).toContain('Milik Sendiri');
        expect(kkTable.text()).toContain('Baik');
        expect(kkTable.text()).toContain('Kios Sembako');
        expect(kkTable.findAll('[data-testid="status-badge"]')).toHaveLength(0);

        expect(router.get).toHaveBeenLastCalledWith(
            '/panel/kependudukan',
            {
                status_kepemilikan_rumah: 'milik_sendiri',
                kondisi_rumah: 'baik',
                kamar_mandi: 'ada',
                kepemilikan_usaha: 'punya',
                sort_kk: 'anggota_terbanyak',
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

        const exportBtn = wrapper.get('[data-testid="btn-export-excel"]');
        expect(exportBtn.text()).toContain('Export Laporan KK');
        const exportUrl = exportBtn.attributes('data-download-url');
        expect(exportUrl).toContain('format=kk_hierarki');
        expect(exportUrl).toContain('status_kepemilikan_rumah=milik_sendiri');
        expect(exportUrl).toContain('kondisi_rumah=baik');
        expect(exportUrl).toContain('kamar_mandi=ada');
        expect(exportUrl).toContain('kepemilikan_usaha=punya');
        expect(exportUrl).toContain('sort_kk=anggota_terbanyak');

        // Aksi Export Data Mentah telah dihapus (hanya 1 tombol Export langsung tanpa dropdown menu)
        expect(
            wrapper.find('[data-testid="btn-export-excel-menu"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="btn-export-excel-raw"]').exists(),
        ).toBe(false);

        // Reset Filter -> seluruh kolom kondisional kembali tersembunyi
        await wrapper.get('[data-testid="filter-reset-btn"]').trigger('click');
        await nextTick();
        const resetHeaders = kkTable.findAll('thead th').map((th) => th.text());
        expect(resetHeaders).not.toContain('Kepemilikan Rumah');
        expect(resetHeaders).not.toContain('Kondisi Rumah');
        expect(resetHeaders).not.toContain('Kamar Mandi');
        expect(resetHeaders).not.toContain('Kepemilikan Usaha');

        // Buka Ubah KK -> nilai lama kondisi_rumah 'Baik' tetap terpilih aman lewat fallback option
        await wrapper.get('[data-testid="row-action-detail-0"]').trigger('click');
        await wrapper.get('[data-testid="modal-detail-kk-btn-edit"]').trigger('click');
        await nextTick();
        expect(
            wrapper.get('[data-testid="select-kk-kondisi-rumah"]').element.value,
        ).toBe('Baik');

        // Tidak ada badge pencocokan individu di tabel utama KK
        expect(
            wrapper
                .find('[data-testid="badge-kk-matched-members-10"]')
                .exists(),
        ).toBe(false);
    });

    it('switches between KK and Individu tabs without modal, exposes Individu filters, and highlights the individual row in Modal Detail KK when Lihat KK is clicked', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // 1. Tombol modal Cari Individu sudah digantikan oleh 2 Tab Kontekstual (KK & Individu)
        expect(
            wrapper.find('[data-testid="btn-open-search-individu"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="contextual-tab-kk"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="contextual-tab-individu"]').exists(),
        ).toBe(true);
        expect(wrapper.find('[data-testid="table-kk-terpadu"]').exists()).toBe(
            true,
        );
        expect(
            wrapper.find('[data-testid="table-individu-terpadu"]').exists(),
        ).toBe(false);

        // 2. Klik Tab Individu -> berpindah ke tabel Individu & memanggil router.get dengan tab='individu'
        await wrapper.get('[data-testid="contextual-tab-individu"]').trigger('click');
        await nextTick();

        expect(router.get).toHaveBeenCalledWith(
            '/panel/kependudukan',
            { tab: 'individu' },
            { preserveState: true, preserveScroll: true, replace: true },
        );
        expect(wrapper.find('[data-testid="table-kk-terpadu"]').exists()).toBe(
            false,
        );
        expect(
            wrapper.find('[data-testid="table-individu-terpadu"]').exists(),
        ).toBe(true);

        // Seluruh filter Tab Individu menyatu dalam 1 grup UnifiedFilterBar (tanpa panel terpisah, tanpa Filter Lainnya, tanpa Abjad/preset)
        const filterBar = wrapper.get('[data-testid="unified-filter-bar"]');
        expect(
            filterBar
                .find('[data-testid="filter-select-status_kependudukan"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar.find('[data-testid="filter-select-sort"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="btn-toggle-individu-filters"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="individu-advanced-filters"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="filter-abjad-strip"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="preset-usia-balita"]').exists(),
        ).toBe(false);
        expect(
            filterBar.find('[data-testid="filter-usia-section"]').exists(),
        ).toBe(true);
        expect(
            filterBar.find('[data-testid="filter-select-jenis_kelamin"]').exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-hubungan_keluarga"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-status_perkawinan"]')
                .exists(),
        ).toBe(true);
        expect(
            filterBar.find('[data-testid="filter-select-jenis_bpjs"]').exists(),
        ).toBe(true);
        expect(
            filterBar
                .find('[data-testid="filter-select-peserta_kip_pip"]')
                .exists(),
        ).toBe(true);

        // Kolom tabel Individu: Status Perkawinan & Status BPJS selalu tampil; Status KIP/PIP tersembunyi saat filter KIP/PIP tidak aktif
        const individuTable = wrapper.get('[data-testid="table-individu-terpadu"]');
        const initialHeaders = individuTable
            .findAll('thead th')
            .map((th) => th.text());
        expect(initialHeaders).toContain('Status Perkawinan');
        expect(initialHeaders).toContain('Status BPJS');
        expect(initialHeaders).not.toContain('Status KIP/PIP');
        expect(individuTable.text()).toContain('Kawin');
        expect(individuTable.text()).toContain('Belum Terdata');
        // Seluruh kolom tabel menggunakan teks berwarna tanpa komponen StatusBadge
        expect(individuTable.findAll('[data-testid="status-badge"]')).toHaveLength(0);

        // Isi Range Umur (17..60), Jenis Kelamin = P, Status Perkawinan = cerai_mati, BPJS = pemerintah, KIP/PIP = pip, & Sort = usia_tertua
        await wrapper.get('[data-testid="input-filter-usia-min"]').setValue('17');
        await wrapper.get('[data-testid="input-filter-usia-max"]').setValue('60');
        await wrapper.get('[data-testid="btn-apply-usia"]').trigger('click');
        await wrapper
            .get('[data-testid="filter-select-jenis_kelamin"]')
            .setValue('P');
        await wrapper
            .get('[data-testid="filter-select-status_perkawinan"]')
            .setValue('cerai_mati');
        await wrapper
            .get('[data-testid="filter-select-jenis_bpjs"]')
            .setValue('pemerintah');
        await wrapper
            .get('[data-testid="filter-select-peserta_kip_pip"]')
            .setValue('pip');
        await wrapper
            .get('[data-testid="filter-select-sort"]')
            .setValue('usia_tertua');
        await nextTick();

        expect(router.get).toHaveBeenLastCalledWith(
            '/panel/kependudukan',
            {
                tab: 'individu',
                usia_min: '17',
                usia_max: '60',
                jenis_kelamin: 'P',
                status_perkawinan: 'cerai_mati',
                jenis_bpjs: 'pemerintah',
                peserta_kip_pip: 'pip',
                sort: 'usia_tertua',
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );

        // Saat filter KIP/PIP aktif -> kolom Status KIP/PIP otomatis muncul pada tabel Individu
        const activeKipHeaders = wrapper
            .get('[data-testid="table-individu-terpadu"]')
            .findAll('thead th')
            .map((th) => th.text());
        expect(activeKipHeaders).toContain('Status KIP/PIP');

        // Export Excel pada Tab Individu berubah label jadi Export Daftar Individu (format=individu) & ikut membawa seluruh filter aktif (tanpa opsi Data Mentah)
        const exportBtn = wrapper.get('[data-testid="btn-export-excel"]');
        expect(exportBtn.text()).toContain('Export Daftar Individu');
        const exportUrl = exportBtn.attributes('data-download-url');
        expect(exportUrl).toContain('format=individu');
        expect(exportUrl).toContain('usia_min=17');
        expect(exportUrl).toContain('usia_max=60');
        expect(exportUrl).toContain('status_perkawinan=cerai_mati');
        expect(exportUrl).toContain('jenis_bpjs=pemerintah');
        expect(exportUrl).toContain('peserta_kip_pip=pip');
        expect(exportUrl).toContain('sort=usia_tertua');
        expect(
            wrapper.find('[data-testid="btn-export-excel-menu"]').exists(),
        ).toBe(false);

        // Klik Reset Filter -> membersihkan seluruh filter, tombol Reset hilang, dan kolom Status KIP/PIP kembali tersembunyi
        await wrapper.get('[data-testid="filter-reset-btn"]').trigger('click');
        await nextTick();
        expect(
            wrapper.find('[data-testid="filter-reset-btn"]').exists(),
        ).toBe(false);
        expect(
            wrapper
                .get('[data-testid="table-individu-terpadu"]')
                .findAll('thead th')
                .map((th) => th.text()),
        ).not.toContain('Status KIP/PIP');
        expect(router.get).toHaveBeenLastCalledWith(
            '/panel/kependudukan',
            { tab: 'individu' },
            { preserveState: true, preserveScroll: true, replace: true },
        );

        // 2B. Kolom aksi Tab Individu menggunakan 1 tombol titik tiga (tanpa tombol inline berjejer)
        expect(wrapper.find('[data-testid="row-more-btn-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-lihat-kk-0"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="row-action-ubah-0"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="row-action-mutasi-0"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="row-action-hapus-0"]').exists()).toBe(false);

        await wrapper.get('[data-testid="row-more-btn-0"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="row-more-menu-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-lihat-kk-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-ubah-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-mutasi-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-hapus-0"]').exists()).toBe(true);

        // Klik Ubah dari menu titik tiga -> membuka form ubah biodata penduduk
        await wrapper.get('[data-testid="row-action-ubah-0"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="form-penduduk"]').exists()).toBe(true);
        await wrapper
            .get('[data-testid="form-penduduk"]')
            .element.closest('[role="dialog"]')
            ?.querySelector('button[aria-label="Tutup modal"]')
            ?.click();
        await nextTick();

        // Untuk Kepala Desa (Read-Only): menu titik tiga hanya memuat Lihat KK tanpa Ubah/Mutasi/Hapus
        page.props.auth.user = {
            id: 2,
            name: 'Kepala Desa',
            role: 'kepala_desa',
        };
        await nextTick();
        await wrapper.get('[data-testid="row-more-btn-0"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="row-action-lihat-kk-0"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="row-action-ubah-0"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="row-action-mutasi-0"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="row-action-hapus-0"]').exists()).toBe(false);

        // Kembalikan ke operator untuk uji klik Nomor KK
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };
        await nextTick();

        // 3. Klik Nomor KK / Lihat KK pada baris individu (Siti Aminah id 102) -> membuka Modal Detail KK dengan highlight
        await wrapper
            .get('[data-testid="btn-lihat-kk-individu-102"]')
            .trigger('click');
        await nextTick();

        expect(
            wrapper.find('[data-testid="modal-detail-kk"]').exists(),
        ).toBe(true);

        const matchedRow = wrapper.get('[data-testid="member-row-102"]');
        const unmatchedRow = wrapper.get('[data-testid="member-row-101"]');

        expect(matchedRow.classes()).toContain('bg-amber-50/90');
        expect(matchedRow.find('td').classes()).toContain('border-l-4');
        expect(matchedRow.find('td').classes()).toContain('border-l-amber-500');
        expect(matchedRow.text()).toContain('Cocok');

        expect(unmatchedRow.classes()).not.toContain('bg-amber-50/90');
        expect(unmatchedRow.text()).not.toContain('Cocok');
    });

    it('supports extended hubungan keluarga options (Cucu, Orang Tua, Kakek, Nenek, Famili Lain, Lainnya) and conditionally displays KIP/PIP & Kelas Sekolah for unmarried Anak/Cucu/Famili Lain/Lainnya', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const wrapper = mount(KependudukanIndex, {
            props: createSampleProps(),
        });

        // Buka Modal Detail KK lalu klik + Anggota
        await wrapper
            .find('[data-testid="row-action-detail-0"]')
            .trigger('click');
        await wrapper
            .find('[data-testid="modal-detail-kk-btn-add-member"]')
            .trigger('click');

        // Pastikan opsi hubungan keluarga lengkap tersedia (termasuk Cucu, Orang Tua, Kakek, Nenek, Famili Lain, Lainnya)
        const hubunganSelectText = wrapper
            .get('[data-testid="select-hubungan"]')
            .text();
        expect(hubunganSelectText).toContain('Kepala Keluarga');
        expect(hubunganSelectText).toContain('Istri');
        expect(hubunganSelectText).toContain('Anak');
        expect(hubunganSelectText).toContain('Cucu');
        expect(hubunganSelectText).toContain('Orang Tua');
        expect(hubunganSelectText).toContain('Kakek');
        expect(hubunganSelectText).toContain('Nenek');
        expect(hubunganSelectText).toContain('Famili Lain');
        expect(hubunganSelectText).toContain('Lainnya');

        // Karena KK sudah memiliki Kepala Keluarga, default form adalah hubungan = 'anak' & status_perkawinan = 'belum_kawin'
        expect(
            wrapper.find('[data-testid="select-peserta-kip-pip"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="select-kelas-sekolah"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="select-pendidikan"]').exists(),
        ).toBe(true);

        // Saat Kelas Sekolah dipilih (misal: '2 SMP'), dropdown Pendidikan Terakhir TETAP tampil & otomatis terisi saran
        await wrapper
            .get('[data-testid="select-kelas-sekolah"]')
            .setValue('2 SMP');
        expect(
            wrapper.find('[data-testid="select-pendidikan"]').exists(),
        ).toBe(true);
        expect(
            wrapper.get('[data-testid="select-pendidikan"]').element.value,
        ).toBe('Tamat SD/Sederajat');
        expect(
            wrapper
                .get('[data-testid="note-auto-pendidikan-penduduk"]')
                .text(),
        ).toContain('Tamat SD/Sederajat');

        // Saat Kelas Sekolah dipilih 'Kuliah', pendidikan terakhir otomatis disarankan SLTA/Sederajat dan tetap bisa diubah manual
        await wrapper
            .get('[data-testid="select-kelas-sekolah"]')
            .setValue('Kuliah');
        expect(
            wrapper.get('[data-testid="select-pendidikan"]').element.value,
        ).toBe('SLTA/Sederajat');

        // Ubah manual ke Diploma IV/Strata I (misal mahasiswa S2) -> tidak tertimpa balik saat hubungan berubah ke 'cucu' atau saat submit
        await wrapper
            .get('[data-testid="select-pendidikan"]')
            .setValue('Diploma IV/Strata I');
        expect(
            wrapper.get('[data-testid="select-pendidikan"]').element.value,
        ).toBe('Diploma IV/Strata I');

        // Jika hubungan diubah menjadi 'cucu' (dan masih 'belum_kawin'), field KIP/PIP & Kelas Sekolah tetap tampil dan pilihan manual Pendidikan Terakhir tetap terjaga
        await wrapper.get('[data-testid="select-hubungan"]').setValue('cucu');
        expect(
            wrapper.find('[data-testid="select-peserta-kip-pip"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="select-kelas-sekolah"]').exists(),
        ).toBe(true);
        expect(
            wrapper.get('[data-testid="select-pendidikan"]').element.value,
        ).toBe('Diploma IV/Strata I');

        // Submit form dengan pilihan manual Diploma IV/Strata I (kelas Kuliah) -> tidak ditimpa paksa ke SLTA/Sederajat
        await wrapper.get('[data-testid="form-penduduk"]').trigger('submit');
        expect(
            wrapper.get('[data-testid="select-pendidikan"]').element.value,
        ).toBe('Diploma IV/Strata I');

        // Jika hubungan diubah menjadi 'kakek' (atau 'nenek'/'orang_tua'/'istri'), field KIP/PIP & Kelas Sekolah otomatis disembunyikan dan Pendidikan Terakhir tetap tampil
        await wrapper.get('[data-testid="select-hubungan"]').setValue('kakek');
        expect(
            wrapper.find('[data-testid="select-peserta-kip-pip"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="select-kelas-sekolah"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="select-pendidikan"]').exists(),
        ).toBe(true);

        // Uji juga pada Modal Tambah KK (saat hubungan anggota diubah menjadi Anak/Cucu, status_perkawinan otomatis menjadi belum_kawin sehingga dropdown KIP/PIP & Kelas Sekolah langsung tampil, sementara Pendidikan Terakhir tetap tampil & auto-terisi)
        await wrapper
            .find('[data-testid="btn-open-create-kk"]')
            .trigger('click');
        expect(
            wrapper.find('[data-testid="select-kk-member-kip-0"]').exists(),
        ).toBe(false);
        expect(
            wrapper.find('[data-testid="select-kk-member-kelas-0"]').exists(),
        ).toBe(false);

        await wrapper
            .get('[data-testid="select-kk-member-hubungan-0"]')
            .setValue('anak');
        expect(
            wrapper.find('[data-testid="select-kk-member-kip-0"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="select-kk-member-kelas-0"]').exists(),
        ).toBe(true);
        await wrapper
            .get('[data-testid="select-kk-member-kelas-0"]')
            .setValue('Kuliah');
        expect(
            wrapper
                .find('[data-testid="select-kk-member-pendidikan-0"]')
                .exists(),
        ).toBe(true);
        expect(
            wrapper.get('[data-testid="select-kk-member-pendidikan-0"]')
                .element.value,
        ).toBe('SLTA/Sederajat');
        await wrapper
            .get('[data-testid="select-kk-member-pendidikan-0"]')
            .setValue('Diploma IV/Strata I');
        expect(
            wrapper.get('[data-testid="select-kk-member-pendidikan-0"]')
                .element.value,
        ).toBe('Diploma IV/Strata I');
    });

    it('renders expanded 6xl Detail KK modal with subtitle, domisili, explicit asset labels, 10 structured member columns, and auto-calculated age', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const props = createSampleProps();
        const kk = props.kartu_keluarga.data[0];
        kk.status_kepemilikan_rumah = 'Milik Sendiri';
        kk.kondisi_rumah = 'Semi Permanen';
        kk.jenis_listrik = 'PLN 900W';
        kk.kamar_mandi = 'Ada';
        kk.penghasilan_bulanan = 'Rp 1.500.000';
        kk.kepemilikan_usaha = 'Warung Kelontong';
        kk.kepemilikan_hewan_ternak = '2 Ekor Sapi';
        kk.kepemilikan_kendaraan_elektronik = '1 Motor, 1 TV';
        kk.kepemilikan_shml = '1';
        kk.kepemilikan_tanah_bidang = '2';
        kk.kepemilikan_tanah_sawah = '1';
        kk.tanaman = 'Kelapa & Kakao';

        kk.anggota[0].suku = 'Kaili';
        kk.anggota[0].jenis_bpjs = 'Pemerintah';
        kk.anggota.push({
            id: 103,
            kartu_keluarga_id: 10,
            nik: '7203081506140003',
            nama_lengkap: 'Ahmad Fauzi',
            tempat_lahir: 'Donggala',
            tanggal_lahir: '2014-06-15',
            jenis_kelamin: 'L',
            agama: 'Islam',
            suku: 'Kaili',
            kewarganegaraan: 'WNI',
            pendidikan: 'Belum Tamat SD/Sederajat',
            kelas_sekolah: '5 SD',
            peserta_kip_pip: 'PIP',
            pekerjaan: 'Pelajar',
            status_perkawinan: 'belum_kawin',
            hubungan_keluarga: 'anak',
            jenis_bpjs: 'Pemerintah',
            status_kesejahteraan: 'dtsen_desil_1',
            status_kependudukan: 'aktif',
        });
        kk.jumlah_anggota = 3;
        kk.jumlah_anggota_aktif = 2;

        const wrapper = mount(KependudukanIndex, { props });

        await wrapper
            .find('[data-testid="row-action-detail-0"]')
            .trigger('click');

        // 1. BaseModal menggunakan ukuran 6xl dan menampilkan subtitle domisili
        const dialog = wrapper.get('[role="dialog"]');
        expect(dialog.classes()).toContain('max-w-6xl');
        const subtitleEl = wrapper.get('[data-testid="base-modal-subtitle"]');
        expect(subtitleEl.text()).toContain('Dusun I');
        expect(subtitleEl.text()).toContain('RT 001 / RW 001');
        expect(subtitleEl.text()).toContain('Jl. Trans Sulawesi No. 1');

        // 2. Baris ringkasan KK menampilkan Domisili & Alamat secara eksplisit
        const domisiliSummary = wrapper.get(
            '[data-testid="kk-summary-domisili"]',
        );
        expect(domisiliSummary.text()).toContain('Domisili & Alamat');
        expect(domisiliSummary.text()).toContain('Dusun I');
        expect(domisiliSummary.text()).toContain('Jl. Trans Sulawesi No. 1');

        // 3. Kartu Profil Hunian, Sosial-Ekonomi & Aset menampilkan seluruh label 12 field secara jelas
        const assetsSummaryText = wrapper
            .get('[data-testid="kk-assets-summary-10"]')
            .text();
        expect(assetsSummaryText).toContain('Kepemilikan Rumah:');
        expect(assetsSummaryText).toContain('Milik Sendiri');
        expect(assetsSummaryText).toContain('Kondisi Bangunan:');
        expect(assetsSummaryText).toContain('Semi Permanen');
        expect(assetsSummaryText).toContain('Listrik:');
        expect(assetsSummaryText).toContain('PLN 900W');
        expect(assetsSummaryText).toContain('Kamar Mandi:');
        expect(assetsSummaryText).toContain('Ada');
        expect(assetsSummaryText).toContain('Penghasilan / Bulan:');
        expect(assetsSummaryText).toContain('Rp 1.500.000');
        expect(assetsSummaryText).toContain('Kepemilikan Usaha:');
        expect(assetsSummaryText).toContain('Warung Kelontong');
        expect(assetsSummaryText).toContain('Hewan Ternak:');
        expect(assetsSummaryText).toContain('2 Ekor Sapi');
        expect(assetsSummaryText).toContain('Kendaraan / Elektronik:');
        expect(assetsSummaryText).toContain('1 Motor, 1 TV');
        expect(assetsSummaryText).toContain('Sertifikat (SHML):');
        expect(assetsSummaryText).toContain('Tanah Bidang:');
        expect(assetsSummaryText).toContain('Tanah Sawah:');
        expect(assetsSummaryText).toContain('Tanaman:');
        expect(assetsSummaryText).toContain('Kelapa & Kakao');

        // 4. Tabel anggota memiliki 10 kolom informasi terstruktur (+ 1 kolom Aksi)
        const subtable = wrapper.get('[data-testid="subtable-anggota-kk-10"]');
        const headers = subtable.findAll('thead th').map((th) => th.text());
        expect(headers).toEqual([
            'No',
            'Nama & NIK',
            'L/P',
            'Hubungan',
            'TTL & Usia',
            'Status Kawin & Identitas',
            'Pendidikan',
            'Pekerjaan',
            'BPJS & Bantuan',
            'Status Warga',
            'Aksi',
        ]);

        // 5. Verifikasi konten baris anggota ke-1 (Kepala Keluarga mutasi + Tgl mutasi + Suku + Usia + BPJS)
        const row1Text = wrapper.get('[data-testid="member-row-101"]').text();
        expect(row1Text).toContain('1');
        expect(row1Text).toContain('Hasanuddin');
        expect(row1Text).toContain('Laki-laki');
        expect(row1Text).toContain('Kepala Keluarga');
        expect(row1Text).toContain('Usia:');
        expect(row1Text).toContain('Kaili');
        expect(row1Text).toContain('BPJS: Pemerintah');
        expect(row1Text).toContain('Tgl:');

        // 6. Verifikasi konten baris anak sekolah (Ahmad Fauzi: Kelas Sekolah & Bantuan Pendidikan PIP)
        const row3Text = wrapper.get('[data-testid="member-row-103"]').text();
        expect(row3Text).toContain('3');
        expect(row3Text).toContain('Ahmad Fauzi');
        expect(row3Text).toContain('Anak');
        expect(row3Text).toContain('Kelas 5 SD');
        expect(row3Text).toContain('Pendidikan: PIP');
        expect(row3Text).toContain('Pelajar');
    });

    it('submits main KK search immediately on Enter and fetches remote KK via /panel/kependudukan/kartu-keluarga/{id} when viewing KK from Individu tab', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const remotePerson = {
            id: 999,
            kartu_keluarga_id: 77,
            nik: '7203081205900999',
            nama_lengkap: 'Warga Halaman Lain',
            jenis_kelamin: 'L',
            hubungan_keluarga: 'kepala_keluarga',
            status_kependudukan: 'aktif',
            status_kesejahteraan: 'dtsen_desil_3',
            nomor_kk: '7203080101260077',
            dusun: 'Dusun III',
            rt: '002',
            rw: '001',
        };

        const props = createSampleProps();
        props.penduduk.data.push(remotePerson);

        const wrapper = mount(KependudukanIndex, { props });

        // 1. Ketik kata kunci pada kotak pencarian utama lalu tekan Enter -> langsung memanggil router.get tanpa menunggu debounce
        const mainSearchInput = wrapper.get('[data-testid="filter-search-input"]');
        await mainSearchInput.setValue('  Siti Aminah  ');
        await mainSearchInput.trigger('keydown.enter');

        expect(router.get).toHaveBeenCalledWith(
            '/panel/kependudukan',
            { search: 'Siti Aminah' },
            { preserveState: true, preserveScroll: true, replace: true },
        );

        // 2. Pindah ke Tab Individu & klik Lihat KK pada warga yang KK-nya tidak ada di halaman 1 tabel KK -> wajib memanggil /panel/kependudukan/kartu-keluarga/77
        const axiosSpy = vi.spyOn(axios, 'get').mockImplementation((url) => {
            if (url === '/panel/kependudukan/kartu-keluarga/77') {
                return Promise.resolve({
                    data: {
                        data: {
                            id: 77,
                            nomor_kk: '7203080101260077',
                            dusun: 'Dusun III',
                            rt: '002',
                            rw: '001',
                            alamat: 'Jl. Dusun III',
                            anggota: [remotePerson],
                        },
                    },
                });
            }
            return Promise.reject(new Error(`Unexpected URL: ${url}`));
        });

        await wrapper.get('[data-testid="contextual-tab-individu"]').trigger('click');
        await nextTick();

        await wrapper.get('[data-testid="btn-lihat-kk-individu-999"]').trigger('click');
        await flushPromises();

        expect(axiosSpy).toHaveBeenCalledWith('/panel/kependudukan/kartu-keluarga/77');
        expect(wrapper.find('[data-testid="modal-detail-kk"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('7203080101260077');
    });

    it('menampilkan in-place skeleton di DataTable KK, DataTable Individu, dan modal Detail KK saat memuat data', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const remotePerson = {
            id: 999,
            kartu_keluarga_id: 77,
            nik: '7203081205900999',
            nama_lengkap: 'Warga Remote',
            jenis_kelamin: 'L',
            hubungan_keluarga: 'kepala_keluarga',
            status_kependudukan: 'aktif',
            status_kesejahteraan: 'dtsen_desil_3',
            nomor_kk: '7203080101260077',
            dusun: 'Dusun III',
            rt: '002',
            rw: '001',
        };

        const props = createSampleProps();
        props.penduduk.data.push(remotePerson);

        const wrapper = mount(KependudukanIndex, { props });

        // 1. Skeleton in-place pada DataTable KK saat in-page filter/search sedang memuat
        setInPageLoading(true);
        await nextTick();
        expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="filter-search-input"]').exists()).toBe(true);

        // 2. Pindah ke Tab Individu -> DataTable Individu juga menampilkan skeleton saat loading
        await wrapper.get('[data-testid="contextual-tab-individu"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);

        setInPageLoading(false);
        await nextTick();
        expect(wrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);

        // 3. Klik Lihat KK pada warga remote -> KkDetailModal langsung terbuka dengan skeleton sambil menunggu Axios
        let resolveKkDetail;
        vi.spyOn(axios, 'get').mockImplementation((url) => {
            if (url === '/panel/kependudukan/kartu-keluarga/77') {
                return new Promise((resolve) => {
                    resolveKkDetail = resolve;
                });
            }
            return Promise.reject(new Error(`Unexpected URL: ${url}`));
        });

        await wrapper.get('[data-testid="btn-lihat-kk-individu-999"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="kk-detail-skeleton"]').exists()).toBe(true);

        resolveKkDetail({
            data: {
                data: {
                    id: 77,
                    nomor_kk: '7203080101260077',
                    dusun: 'Dusun III',
                    rt: '002',
                    rw: '001',
                    alamat: 'Jl. Dusun III',
                    anggota: [remotePerson],
                },
            },
        });
        await flushPromises();
        expect(wrapper.find('[data-testid="kk-detail-skeleton"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="modal-detail-kk"]').exists()).toBe(true);
    });

    it('memvalidasi maksimal 1 Kepala Keluarga aktif & 1 Istri aktif pada KkFormModal, PendudukFormModal, dan MutasiPendudukModal serta membedakan badge non-aktif di KkDetailModal', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const props = createSampleProps();
        // Skenario KK #10: Hasanuddin (mantan Kepala Keluarga, pindah_keluar), Siti Aminah (Kepala Keluarga aktif baru), Nurul (Istri aktif), Budi (Anak aktif)
        props.kartu_keluarga.data[0].perlu_update_kepala_keluarga = false;
        props.kartu_keluarga.data[0].kepala_keluarga = {
            id: 102,
            nik: '7203085508880002',
            nama_lengkap: 'Siti Aminah',
            status_kependudukan: 'aktif',
        };
        props.kartu_keluarga.data[0].anggota = [
            {
                id: 102,
                kartu_keluarga_id: 10,
                nik: '7203085508880002',
                nama_lengkap: 'Siti Aminah',
                tempat_lahir: 'Palu',
                tanggal_lahir: '1988-08-15',
                jenis_kelamin: 'P',
                agama: 'Islam',
                status_perkawinan: 'kawin',
                hubungan_keluarga: 'kepala_keluarga',
                status_kependudukan: 'aktif',
                has_terbit_surat_kematian: false,
            },
            {
                id: 103,
                kartu_keluarga_id: 10,
                nik: '7203085508900003',
                nama_lengkap: 'Nurul Huda',
                tempat_lahir: 'Palu',
                tanggal_lahir: '1990-08-15',
                jenis_kelamin: 'P',
                agama: 'Islam',
                status_perkawinan: 'kawin',
                hubungan_keluarga: 'istri',
                status_kependudukan: 'aktif',
                has_terbit_surat_kematian: false,
            },
            {
                id: 104,
                kartu_keluarga_id: 10,
                nik: '7203081001050004',
                nama_lengkap: 'Budi Anak',
                tempat_lahir: 'Palu',
                tanggal_lahir: '2005-01-10',
                jenis_kelamin: 'L',
                agama: 'Islam',
                status_perkawinan: 'belum_kawin',
                hubungan_keluarga: 'anak',
                status_kependudukan: 'aktif',
                has_terbit_surat_kematian: false,
            },
            {
                id: 101,
                kartu_keluarga_id: 10,
                nik: '7203081205850001',
                nama_lengkap: 'Hasanuddin',
                tempat_lahir: 'Donggala',
                tanggal_lahir: '1985-05-12',
                jenis_kelamin: 'L',
                agama: 'Islam',
                status_perkawinan: 'kawin',
                hubungan_keluarga: 'kepala_keluarga',
                status_kependudukan: 'pindah_keluar',
                has_terbit_surat_kematian: false,
            },
        ];

        const wrapper = mount(KependudukanIndex, { props });

        // 1. Uji KkFormModal: pilih 2 Kepala Keluarga atau 2 Istri -> tampil error inline & tombol submit disabled
        await wrapper.get('[data-testid="btn-open-create-kk"]').trigger('click');
        await wrapper.get('[data-testid="btn-add-kk-member-row"]').trigger('click');
        await wrapper
            .get('[data-testid="select-kk-member-hubungan-1"]')
            .setValue('kepala_keluarga');
        await nextTick();

        expect(
            wrapper.find('[data-testid="error-kk-member-hubungan-1"]').text(),
        ).toContain('lebih dari 1 Kepala Keluarga aktif');
        expect(
            wrapper.get('[data-testid="submit-kk-btn"]').attributes('disabled'),
        ).toBeDefined();

        // Ubah baris 1 jadi istri, tambah baris 2 dan set istri juga -> tampil error duplikat Istri
        await wrapper
            .get('[data-testid="select-kk-member-hubungan-1"]')
            .setValue('istri');
        await wrapper.get('[data-testid="btn-add-kk-member-row"]').trigger('click');
        await wrapper
            .get('[data-testid="select-kk-member-hubungan-2"]')
            .setValue('istri');
        await nextTick();

        expect(
            wrapper.find('[data-testid="error-kk-member-hubungan-2"]').text(),
        ).toContain('lebih dari 1 Istri aktif');
        expect(
            wrapper.get('[data-testid="submit-kk-btn"]').attributes('disabled'),
        ).toBeDefined();

        // Tutup modal KK
        await wrapper.get('[data-testid="form-kk"]').element
            .closest('[role="dialog"]')
            ?.querySelector('button[aria-label="Tutup modal"]')
            ?.click();
        await nextTick();

        // 2. Buka Detail KK -> cek pembeda badge Kepala Keluarga Aktif vs Non-Aktif
        await wrapper.get('[data-testid="btn-detail-kk-10"]').trigger('click');
        await nextTick();

        expect(
            wrapper.get('[data-testid="member-hubungan-badge-102"]').text(),
        ).toBe('Kepala Keluarga');
        expect(
            wrapper.get('[data-testid="member-hubungan-badge-101"]').text(),
        ).toBe('Kepala Keluarga (Non-Aktif)');

        // 3. Klik Ubah pada Budi Anak lewat menu titik tiga -> ubah ke kepala_keluarga & istri -> error inline & submit disabled
        await wrapper.get('[data-testid="member-more-btn-104"]').trigger('click');
        await wrapper.get('[data-testid="member-action-menu-edit-104"]').trigger('click');
        await nextTick();

        await wrapper
            .get('[data-testid="select-hubungan"]')
            .setValue('kepala_keluarga');
        await nextTick();
        expect(
            wrapper.find('[data-testid="error-hubungan-keluarga"]').text(),
        ).toContain('Siti Aminah');
        expect(
            wrapper.get('[data-testid="submit-penduduk-btn"]').attributes('disabled'),
        ).toBeDefined();

        await wrapper.get('[data-testid="select-hubungan"]').setValue('istri');
        await nextTick();
        expect(
            wrapper.find('[data-testid="error-hubungan-keluarga"]').text(),
        ).toContain('Nurul Huda');
        expect(
            wrapper.get('[data-testid="submit-penduduk-btn"]').attributes('disabled'),
        ).toBeDefined();

        // Kembalikan ke anak -> error hilang & submit aktif
        await wrapper.get('[data-testid="select-hubungan"]').setValue('anak');
        await nextTick();
        expect(wrapper.find('[data-testid="error-hubungan-keluarga"]').exists()).toBe(false);
        expect(
            wrapper.get('[data-testid="submit-penduduk-btn"]').attributes('disabled'),
        ).toBeUndefined();

        // 4. Klik Mutasi pada Hasanuddin (mantan kepala_keluarga, pindah_keluar) lewat menu titik tiga -> default status baru 'aktif' -> diblokir oleh callout konflik Kepala Keluarga aktif!
        await wrapper.get('[data-testid="member-more-btn-101"]').trigger('click');
        await wrapper.get('[data-testid="member-action-menu-mutasi-101"]').trigger('click');
        await nextTick();

        expect(
            wrapper.find('[data-testid="mutasi-blocked-duplicate-role"]').exists(),
        ).toBe(true);
        expect(
            wrapper.find('[data-testid="mutasi-blocked-duplicate-role"]').text(),
        ).toContain('Siti Aminah');
        expect(
            wrapper.get('[data-testid="submit-mutasi-btn"]').attributes('disabled'),
        ).toBeDefined();
    });

    it('menyediakan dropdown standar untuk Agama, Pendidikan, Kelas Sekolah, BPJS, KIP/PIP serta SelectWithOther (Lainnya) untuk Pekerjaan & Suku pada PendudukFormModal dan KkFormModal', async () => {
        const page = usePage();
        page.props.auth.user = {
            id: 4,
            name: 'Operator Pelayanan & Sosial',
            role: 'operator_pelayanan',
        };

        const props = createSampleProps();
        // Set data kustom di luar daftar standar pada warga #101 untuk uji auto-mode Lainnya saat Edit
        props.kartu_keluarga.data[0].anggota[0].pekerjaan = 'Guru Mengaji';
        props.kartu_keluarga.data[0].anggota[0].suku = 'Masamba';
        // Tambahkan anggota anak masih sekolah untuk memastikan mode Edit tetap menampilkan dropdown Pendidikan Terakhir
        props.kartu_keluarga.data[0].anggota.push({
            id: 109,
            kartu_keluarga_id: 10,
            nik: '7203081506140109',
            nama_lengkap: 'Siswa Aktif',
            tempat_lahir: 'Donggala',
            tanggal_lahir: '2014-06-15',
            jenis_kelamin: 'L',
            agama: 'Islam',
            suku: 'Kaili',
            kewarganegaraan: 'WNI',
            pendidikan: 'Belum Tamat SD/Sederajat',
            kelas_sekolah: '5 SD',
            peserta_kip_pip: 'PIP',
            pekerjaan: 'Pelajar/Mahasiswa',
            status_perkawinan: 'belum_kawin',
            hubungan_keluarga: 'anak',
            jenis_bpjs: 'Pemerintah',
            status_kependudukan: 'aktif',
        });

        const wrapper = mount(KependudukanIndex, { props });

        // 1. Buka Detail KK lalu klik Ubah lewat menu titik tiga pada warga #101 (punya pekerjaan & suku kustom)
        await wrapper.get('[data-testid="row-action-detail-0"]').trigger('click');
        await wrapper.get('[data-testid="member-more-btn-101"]').trigger('click');
        await wrapper.get('[data-testid="member-action-menu-edit-101"]').trigger('click');
        await nextTick();

        // Agama, Pendidikan, BPJS adalah dropdown standar yang lengkap
        expect(wrapper.get('[data-testid="select-agama"]').text()).toContain('Konghucu');
        expect(wrapper.get('[data-testid="select-agama"]').text()).toContain('Kepercayaan Terhadap Tuhan YME');
        expect(wrapper.get('[data-testid="select-pendidikan"]').text()).toContain('Diploma IV/Strata I');
        expect(wrapper.get('[data-testid="select-jenis-bpjs"]').text()).toContain('Ketenagakerjaan');

        // Pekerjaan & Suku kustom otomatis membuka mode Lainnya dengan nilai tersimpan tetap utuh
        expect(wrapper.get('[data-testid="select-pekerjaan"]').element.value).toBe('__lainnya__');
        expect(wrapper.get('[data-testid="input-pekerjaan-lainnya"]').element.value).toBe('Guru Mengaji');
        expect(wrapper.get('[data-testid="select-suku"]').element.value).toBe('__lainnya__');
        expect(wrapper.get('[data-testid="input-suku-lainnya"]').element.value).toBe('Masamba');

        // Pilih opsi baku -> input teks manual otomatis tersembunyi
        await wrapper.get('[data-testid="select-pekerjaan"]').setValue('Petani/Pekebun');
        await nextTick();
        expect(wrapper.find('[data-testid="input-pekerjaan-lainnya"]').exists()).toBe(false);

        // Pilih Lainnya -> input teks manual muncul kembali dan bisa diisi bebas
        await wrapper.get('[data-testid="select-pekerjaan"]').setValue('__lainnya__');
        await nextTick();
        const customJobInput = wrapper.get('[data-testid="input-pekerjaan-lainnya"]');
        expect(customJobInput.element.value).toBe('');
        await customJobInput.setValue('Pengrajin Rotan');
        expect(customJobInput.element.value).toBe('Pengrajin Rotan');

        // 2. Uji Edit pada anak masih sekolah (#109): Pendidikan Terakhir tetap tampil dengan nilai tersimpan bersamaan dengan Kelas Sekolah
        await wrapper
            .get('[data-testid="form-penduduk"]')
            .element.closest('[role="dialog"]')
            ?.querySelector('[data-testid="base-modal-close"]')
            ?.click();
        await nextTick();

        await wrapper.get('[data-testid="member-more-btn-109"]').trigger('click');
        await wrapper.get('[data-testid="member-action-menu-edit-109"]').trigger('click');
        await nextTick();
        expect(wrapper.find('[data-testid="select-pendidikan"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="select-pendidikan"]').element.value).toBe('Belum Tamat SD/Sederajat');
        expect(wrapper.get('[data-testid="select-kelas-sekolah"]').element.value).toBe('5 SD');

        // 3. Uji Tambah Anggota (default Anak belum kawin): cek KIP Kuliah & grup Kelas Sekolah
        await wrapper
            .get('[data-testid="form-penduduk"]')
            .element.closest('[role="dialog"]')
            ?.querySelector('[data-testid="base-modal-close"]')
            ?.click();
        await nextTick();

        await wrapper.get('[data-testid="modal-detail-kk-btn-add-member"]').trigger('click');
        await nextTick();

        expect(wrapper.get('[data-testid="select-peserta-kip-pip"]').text()).toContain('KIP Kuliah');
        expect(wrapper.get('[data-testid="select-kelas-sekolah"]').text()).toContain('1 SMA/SMK');
        expect(wrapper.get('[data-testid="select-kelas-sekolah"]').text()).toContain('Kuliah');

        // 3. Uji keseragaman pada KkFormModal (Tambah KK Baru)
        await wrapper.get('[data-testid="btn-open-create-kk"]').trigger('click');
        await nextTick();

        expect(wrapper.get('[data-testid="select-kk-member-agama-0"]').text()).toContain('Hindu');
        expect(wrapper.get('[data-testid="select-kk-member-pendidikan-0"]').text()).toContain('SLTA/Sederajat');
        expect(wrapper.get('[data-testid="select-kk-member-bpjs-0"]').text()).toContain('Ketenagakerjaan');
        expect(wrapper.find('[data-testid="input-kk-member-pekerjaan-lainnya-0"]').exists()).toBe(false);

        await wrapper.get('[data-testid="select-kk-member-pekerjaan-0"]').setValue('__lainnya__');
        await nextTick();
        expect(wrapper.find('[data-testid="input-kk-member-pekerjaan-lainnya-0"]').exists()).toBe(true);

        await wrapper.get('[data-testid="select-kk-member-suku-0"]').setValue('__lainnya__');
        await nextTick();
        expect(wrapper.find('[data-testid="input-kk-member-suku-lainnya-0"]').exists()).toBe(true);

        await wrapper.get('[data-testid="select-kk-member-hubungan-0"]').setValue('anak');
        await nextTick();
        expect(wrapper.get('[data-testid="select-kk-member-kip-0"]').text()).toContain('KIP Kuliah');
        expect(wrapper.get('[data-testid="select-kk-member-kelas-0"]').text()).toContain('Kuliah');
    });
});
