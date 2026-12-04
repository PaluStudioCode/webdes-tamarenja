import { afterEach, describe, expect, it, vi, beforeEach } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import LeafletMapPicker from '@/Components/LeafletMapPicker.vue';
import ApbdesIndex from '@/Pages/Apbdes/Index.vue';
import PembangunanIndex from '@/Pages/Pembangunan/Index.vue';
import ProyekModal from '@/Components/ProyekModal.vue';
import ProyekDetailModal from '@/Components/ProyekDetailModal.vue';
import { useConfirm } from '@/Composables/useConfirm';
import {
    resetPageLoading,
    setYearReloading,
} from '@/Composables/usePageLoading';

// Stub komponen Bar vue-chartjs agar ringan di JSDOM
vi.mock('vue-chartjs', () => ({
    Bar: {
        name: 'Bar',
        props: ['data', 'options'],
        template: '<div data-testid="chart-bar-stub"></div>',
    },
}));

const sampleRincian = [
    {
        id: 1,
        kode_pos: 'pendapatan_dds',
        nama_pos: 'Dana Desa (DDS)',
        kelompok: 'pendapatan',
        pagu_anggaran: 800000000,
        realisasi_tahap_1: 400000000,
        realisasi_tahap_2: 200000000,
        realisasi_tahap_3: 200000000,
        total_realisasi: 800000000,
        sisa_anggaran: 0,
        persentase: 100,
        urutan: 2,
    },
    {
        id: 2,
        kode_pos: 'bidang_1_pemerintahan',
        nama_pos: 'Bidang 1: Penyelenggaraan Pemerintahan Desa',
        kelompok: 'belanja',
        pagu_anggaran: 350000000,
        realisasi_tahap_1: 150000000,
        realisasi_tahap_2: 100000000,
        realisasi_tahap_3: 50000000,
        total_realisasi: 300000000,
        sisa_anggaran: 50000000,
        persentase: 85.7,
        urutan: 8,
    },
    {
        id: 3,
        kode_pos: 'bidang_2_fisik',
        nama_pos: 'Bidang 2: Pelaksanaan Pembangunan Desa (Komponen Proyek Fisik)',
        kelompok: 'belanja',
        pagu_anggaran: 450000000,
        realisasi_tahap_1: 300000000,
        realisasi_tahap_2: 0,
        realisasi_tahap_3: 0,
        total_realisasi: 300000000,
        sisa_anggaran: 150000000,
        persentase: 66.7,
        urutan: 9,
    },
];

const sampleSummary = {
    total_pagu_pendapatan: 800000000,
    total_realisasi_pendapatan: 800000000,
    total_pagu_belanja: 800000000,
    total_realisasi_belanja: 600000000,
    sisa_anggaran_belanja: 200000000,
    persentase_serapan_belanja: 75,
    pembiayaan_netto_pagu: 0,
    pembiayaan_netto_realisasi: 0,
    selisih_keseimbangan_pagu: 0,
    is_pagu_seimbang: true,
};

describe('Sub-Fase 6.3: Komponen Peta, Baliho APBDes, Pembangunan & APBDes Pages', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        const page = usePage();
        page.props.auth = {
            user: {
                id: 3,
                name: 'Kaur Keuangan & Pembangunan',
                role: 'kaur_keuangan',
            },
        };
        page.props.filter_tahun = 2026;
        page.props.available_tahun = [2026, 2025];
        page.props.tahun_anggaran_list = [
            {
                id: 1,
                tahun: 2026,
                periode_label: '1 Jan – 31 Des 2026',
                is_aktif: true,
            },
            {
                id: 2,
                tahun: 2025,
                periode_label: '1 Jan – 31 Des 2025',
                is_aktif: false,
            },
        ];
    });

    it('LeafletMapPicker menyinkronkan props dan emits latitude & longitude dua arah', async () => {
        const wrapper = mount(LeafletMapPicker, {
            props: {
                latitude: -0.5835,
                longitude: 119.7932,
                defaultCenter: { latitude: -0.5835, longitude: 119.7932 },
            },
        });

        const latInput = wrapper.find('[data-testid="input-latitude"]');
        const lngInput = wrapper.find('[data-testid="input-longitude"]');

        expect(latInput.element.value).toBe('-0.5835');
        expect(lngInput.element.value).toBe('119.7932');

        // Ubah via input teks koordinat
        await latInput.setValue('-0.591234');
        expect(wrapper.emitted('update:latitude')?.[0]).toEqual([-0.591234]);

        await lngInput.setValue('119.801234');
        expect(wrapper.emitted('update:longitude')?.[0]).toEqual([119.801234]);

        // Ubah via metode klik peta (setCoordinates)
        wrapper.vm.setCoordinates(-0.5844449, 119.7955551);
        const latEvents = wrapper.emitted('update:latitude');
        const lngEvents = wrapper.emitted('update:longitude');

        expect(latEvents[latEvents.length - 1]).toEqual([-0.584445]);
        expect(lngEvents[lngEvents.length - 1]).toEqual([119.795555]);
    });

    it('Apbdes/Index menampilkan baris bidang_2_fisik secara read-only dan mengunci dokumen Murni saat Perubahan ada', async () => {
        const murniDoc = {
            id: 10,
            tahun_anggaran: 2026,
            jenis_dokumen: 'murni',
            jenis_label: 'APBDes Awal (Murni)',
            is_terkunci: true,
            nomor_perdes: 'Perdes No 1/2026',
            tanggal_penetapan: '2026-01-10',
            rincian: sampleRincian,
        };

        const perubahanDoc = {
            id: 11,
            tahun_anggaran: 2026,
            jenis_dokumen: 'perubahan',
            jenis_label: 'APBDes Perubahan (P-APBDes)',
            is_terkunci: false,
            nomor_perdes: 'Perdes No 5/2026',
            tanggal_penetapan: '2026-08-15',
            rincian: sampleRincian,
        };

        const wrapper = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                dokumen_aktif: perubahanDoc,
                dokumen_murni: murniDoc,
                dokumen_perubahan: perubahanDoc,
                has_perubahan: true,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });

        // Pada dokumen Perubahan (belum terkunci), baris bidang_1_pemerintahan dan bidang_2_fisik dapat diedit secara mandiri
        expect(wrapper.text()).not.toContain('Generator Baliho APBDes');
        const rowBidang1 = wrapper.find('[data-testid="row-pos-bidang_1_pemerintahan"]');
        const rowBidang2 = wrapper.find('[data-testid="row-pos-bidang_2_fisik"]');

        expect(rowBidang1.find('input').attributes('disabled')).toBeUndefined();
        expect(rowBidang2.find('[data-testid="badge-otomatis-modul-1"]').exists()).toBe(false);
        expect(rowBidang2.find('input').attributes('disabled')).toBeUndefined();
        expect(wrapper.find('[data-testid="btn-save-apbdes"]').exists()).toBe(true);

        // Beralih ke dokumen Murni yang sudah terkunci (is_terkunci = true)
        await wrapper.find('[data-testid="switch-dokumen-murni"]').trigger('click');

        expect(wrapper.text()).toContain('APBDes Murni - Arsip Terkunci');
        expect(wrapper.find('[data-testid="row-pos-bidang_1_pemerintahan"] input').attributes('disabled')).toBeDefined();
        expect(wrapper.find('[data-testid="btn-save-apbdes"]').exists()).toBe(false);
    });

    it('Apbdes/Index menampilkan tombol Buat APBDes Perubahan untuk operator saat belum ada P-APBDes dan memicu konfirmasi Clone & Freeze', async () => {
        const murniDoc = {
            id: 10,
            tahun_anggaran: 2026,
            jenis_dokumen: 'murni',
            jenis_label: 'APBDes Awal (Murni)',
            is_terkunci: false,
            nomor_perdes: 'Perdes No 1/2026',
            tanggal_penetapan: '2026-01-10',
            rincian: sampleRincian,
        };

        const postSpy = vi.spyOn(router, 'post').mockImplementation(() => {});

        const wrapper = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                dokumen_aktif: murniDoc,
                dokumen_murni: murniDoc,
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });

        const btnBuatPerubahan = wrapper.find('[data-testid="btn-buat-perubahan"]');
        const switchBuatPerubahan = wrapper.find('[data-testid="switch-buat-perubahan"]');
        expect(btnBuatPerubahan.exists()).toBe(true);
        expect(switchBuatPerubahan.exists()).toBe(true);

        // Klik dari tombol header atas
        await btnBuatPerubahan.trigger('click');

        expect(useConfirm().state.isOpen).toBe(true);
        expect(useConfirm().state.title).toContain('Buat APBDes Perubahan TA 2026?');

        useConfirm().accept();
        await Promise.resolve();

        expect(postSpy).toHaveBeenCalledWith(
            '/panel/apbdes/buat-perubahan',
            { tahun_anggaran: 2026 },
            expect.objectContaining({ preserveScroll: true }),
        );

        // Klik dari tombol langsung di sebelah APBDes Awal (Murni)
        postSpy.mockClear();
        const postOptionsArg = postSpy.mock.calls.length;
        expect(postOptionsArg).toBe(0);

        const wrapperFresh = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                dokumen_aktif: murniDoc,
                dokumen_murni: murniDoc,
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });
        await wrapperFresh.find('[data-testid="switch-buat-perubahan"]').trigger('click');
        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().accept();
        await Promise.resolve();
        expect(postSpy).toHaveBeenCalledWith(
            '/panel/apbdes/buat-perubahan',
            { tahun_anggaran: 2026 },
            expect.objectContaining({ preserveScroll: true }),
        );

        // Untuk Kepala Desa: tombol aksi disembunyikan dan tampil indikator belum dibuat
        usePage().props.auth = {
            user: {
                id: 2,
                name: 'Kepala Desa',
                role: 'kepala_desa',
            },
        };
        const wrapperKades = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                dokumen_aktif: murniDoc,
                dokumen_murni: murniDoc,
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });
        expect(wrapperKades.find('[data-testid="btn-buat-perubahan"]').exists()).toBe(false);
        expect(wrapperKades.find('[data-testid="switch-buat-perubahan"]').exists()).toBe(false);
        expect(wrapperKades.find('[data-testid="switch-perubahan-belum-dibuat"]').exists()).toBe(true);
        expect(wrapperKades.text()).toContain('APBDes Perubahan (Belum Dibuat)');
    });

    it('Apbdes/Index menyinkronkan StatCard real-time saat beralih dokumen, memvalidasi pagu belanja di client, dan mendukung batalkan perubahan', async () => {
        const murniRincian = sampleRincian.map((r) => ({ ...r }));
        const perubahanRincian = sampleRincian.map((r) =>
            r.kode_pos === 'pendapatan_dds'
                ? { ...r, pagu_anggaran: 950000000 }
                : { ...r },
        );

        const murniDoc = {
            id: 10,
            tahun_anggaran: 2026,
            jenis_dokumen: 'murni',
            jenis_label: 'APBDes Awal (Murni)',
            is_terkunci: true,
            nomor_perdes: 'Perdes No 1/2026',
            tanggal_penetapan: '2026-01-10',
            rincian: murniRincian,
        };

        const perubahanDoc = {
            id: 11,
            tahun_anggaran: 2026,
            jenis_dokumen: 'perubahan',
            jenis_label: 'APBDes Perubahan (P-APBDes)',
            is_terkunci: false,
            nomor_perdes: 'Perdes No 5/2026',
            tanggal_penetapan: '2026-08-15',
            rincian: perubahanRincian,
        };

        const putSpy = vi.spyOn(router, 'put').mockImplementation(() => {});

        const wrapper = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                dokumen_aktif: perubahanDoc,
                dokumen_murni: murniDoc,
                dokumen_perubahan: perubahanDoc,
                has_perubahan: true,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });

        // 1. Pada dokumen Perubahan: Total Pendapatan = Rp 950.000.000 & subtotal tampil
        expect(wrapper.text()).toContain('Rp 950.000.000');
        expect(wrapper.find('[data-testid="subtotal-pendapatan"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="subtotal-belanja"]').exists()).toBe(true);

        // 2. Beralih ke dokumen Murni: StatCard Pendapatan ikut berubah real-time menjadi Rp 800.000.000
        await wrapper.find('[data-testid="switch-dokumen-murni"]').trigger('click');
        expect(wrapper.text()).toContain('Rp 800.000.000');
        expect(wrapper.text()).not.toContain('Rp 950.000.000');

        // 3. Kembali ke dokumen Perubahan & ubah realisasi Tahap I melebihi Pagu (400jt + 100jt + 50jt > 350jt)
        await wrapper.find('[data-testid="switch-dokumen-perubahan"]').trigger('click');
        const bidang1Inputs = wrapper
            .find('[data-testid="row-pos-bidang_1_pemerintahan"]')
            .findAll('input');

        // Input index 1 adalah Realisasi Tahap I
        await bidang1Inputs[1].setValue('300000000');

        // Badge perubahan belum disimpan & pesan error inline langsung tampil
        expect(wrapper.find('[data-testid="badge-unsaved-changes"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="error-pos-bidang_1_pemerintahan"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="error-pos-bidang_1_pemerintahan"]').text()).toContain(
            'melebihi Pagu Anggaran',
        );

        // Submit form saat ada error client-side tidak mengirim router.put
        await wrapper.find('[data-testid="form-rincian-apbdes"]').trigger('submit');
        expect(putSpy).not.toHaveBeenCalled();

        // 4. Klik Batalkan Perubahan mereset form kembali bersih
        await wrapper.find('[data-testid="btn-reset-apbdes"]').trigger('click');
        expect(wrapper.find('[data-testid="badge-unsaved-changes"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="error-pos-bidang_1_pemerintahan"]').exists()).toBe(false);

        // 5. Klik Cetak Realisasi F4 pada APBDes -> membuka modal pilih logo kop sebelum mengunduh PDF
        const axiosApbdesSpy = vi.spyOn(axios, 'get').mockResolvedValueOnce({
            data: new Blob(['%PDF-1.4'], { type: 'application/pdf' }),
            headers: {
                'content-type': 'application/pdf',
                'content-disposition': 'attachment; filename="Laporan_Realisasi_APBDes_2026_Murni.pdf"',
            },
        });
        await wrapper.get('[data-testid="btn-cetak-pdf-apbdes"]').trigger('click');
        const apbdesLogoModal = wrapper.get('[data-testid="modal-pilih-logo-kop"]');
        await apbdesLogoModal.get('[data-testid="opsi-logo-kop-kabupaten"]').trigger('click');
        await apbdesLogoModal.get('[data-testid="btn-confirm-cetak-logo-kop"]').trigger('click');
        await flushPromises();
        expect(axiosApbdesSpy).toHaveBeenCalledWith(
            '/panel/apbdes/11/cetak-pdf?logo_kop=kabupaten',
            expect.objectContaining({ responseType: 'blob' }),
        );
        axiosApbdesSpy.mockRestore();
    });

    it('Apbdes/Index menampilkan empty-state periode jelas saat tahun terpilih belum punya dokumen APBDes (cegah auto-create Rp 0)', async () => {
        const postSpy = vi.spyOn(router, 'post').mockImplementation(() => {});

        const wrapperOperator = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2027,
                periode_tahun: {
                    tahun: 2027,
                    periode_label: '1 Jan – 31 Des 2027',
                    periode_lengkap: '1 Januari 2027 s/d 31 Desember 2027',
                },
                has_dokumen: false,
                dokumen_aktif: null,
                dokumen_murni: null,
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });

        expect(wrapperOperator.find('[data-testid="apbdes-empty-state"]').exists()).toBe(true);
        expect(wrapperOperator.text()).toContain('Dokumen APBDes TA 2027 Belum Disiapkan');
        expect(wrapperOperator.text()).toContain('1 Januari 2027 s/d 31 Desember 2027');
        expect(wrapperOperator.find('[data-testid="btn-cetak-pdf-apbdes"]').exists()).toBe(false);
        expect(wrapperOperator.find('[data-testid="btn-buat-perubahan"]').exists()).toBe(false);

        await wrapperOperator.get('[data-testid="btn-init-apbdes-murni"]').trigger('click');
        expect(postSpy).toHaveBeenCalledWith(
            '/panel/apbdes',
            { tahun_anggaran: 2027, jenis_dokumen: 'murni' },
            expect.objectContaining({ preserveScroll: true }),
        );

        // Kepala Desa melihat empty-state read-only tanpa tombol inisialisasi
        usePage().props.auth = {
            user: { id: 2, name: 'Kepala Desa', role: 'kepala_desa' },
        };
        const wrapperKades = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2027,
                has_dokumen: false,
                dokumen_aktif: null,
                dokumen_murni: null,
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });
        expect(wrapperKades.find('[data-testid="apbdes-empty-state"]').exists()).toBe(true);
        expect(wrapperKades.find('[data-testid="btn-init-apbdes-murni"]').exists()).toBe(false);
    });

    it('Pembangunan/Index dan Apbdes/Index menyembunyikan aksi edit/hapus bagi kepala_desa serta membuka drawer foto & konfirmasi hapus bagi operator', async () => {
        const sampleProjects = [
            {
                id: 501,
                tahun_anggaran: 2026,
                nama_kegiatan: 'Pembangunan Rabat Beton Dusun I',
                lokasi_dusun: 'Dusun I',
                pagu_anggaran: 180000000,
                realisasi_anggaran: 90000000,
                persentase_dana: 50,
                sumber_dana: 'dds',
                sumber_dana_label: 'Dana Desa (DDS)',
                volume_fisik: '250 Meter',
                pelaksana_kegiatan: 'TPK Desa Tamarenja',
                progres_fisik: 50,
                status_proyek: 'sedang_dikerjakan',
                status_proyek_label: 'Sedang Dikerjakan',
                foto_0_path: 'proyek/2026/0.jpg',
                foto_50_path: 'proyek/2026/50.jpg',
                foto_100_path: null,
                foto_0_url: '/storage/proyek/2026/0.jpg',
                foto_50_url: '/storage/proyek/2026/50.jpg',
                foto_100_url: null,
            },
        ];

        // 1. Uji sebagai Operator: tombol Tambah, Edit, Hapus tampil & berfungsi
        const wrapperOperator = mount(PembangunanIndex, {
            props: {
                tahun_anggaran: 2026,
                proyek: sampleProjects,
                ringkasan: { total_proyek: 1, total_pagu: 180000000, total_realisasi: 90000000 },
                daftar_dusun: ['Dusun I', 'Dusun II'],
                opsi_sumber_dana: [{ value: 'dds', label: 'Dana Desa (DDS)' }],
                opsi_status: [{ value: 'sedang_dikerjakan', label: 'Sedang Dikerjakan' }],
            },
        });

        expect(wrapperOperator.find('[data-testid="btn-tambah-proyek"]').exists()).toBe(true);
        expect(wrapperOperator.find('[data-testid="btn-edit-proyek-501"]').exists()).toBe(true);
        expect(wrapperOperator.find('[data-testid="btn-delete-proyek-501"]').exists()).toBe(true);

        // Klik Tambah Proyek membuka modal form pembangunan fisik
        await wrapperOperator.find('[data-testid="btn-tambah-proyek"]').trigger('click');
        expect(wrapperOperator.find('[data-testid="modal-proyek-pembangunan"]').exists()).toBe(true);

        // Klik Edit membuka modal form pembangunan fisik dengan data proyek
        await wrapperOperator.find('[data-testid="btn-edit-proyek-501"]').trigger('click');
        expect(wrapperOperator.find('[data-testid="modal-proyek-pembangunan"]').exists()).toBe(true);

        // Klik Detail membuka ProyekDetailModal
        await wrapperOperator.find('[data-testid="btn-detail-proyek-501"]').trigger('click');
        expect(wrapperOperator.find('[data-testid="modal-detail-proyek"]').exists()).toBe(true);
        expect(wrapperOperator.text()).toContain('Dokumentasi Tahapan Fisik');

        // Klik Hapus memicu useConfirm()
        const deleteSpy = vi.spyOn(router, 'delete').mockImplementation(() => {});
        await wrapperOperator.find('[data-testid="btn-delete-proyek-501"]').trigger('click');
        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().accept();
        await Promise.resolve();
        expect(deleteSpy).toHaveBeenCalledWith('/panel/pembangunan/501', expect.any(Object));

        // 2. Uji sebagai Kepala Desa: seluruh tombol tulis disembunyikan, tombol Cetak Rekap F4 tetap tampil
        usePage().props.auth = {
            user: {
                id: 2,
                name: 'Kepala Desa',
                role: 'kepala_desa',
            },
        };

        const wrapperKades = mount(PembangunanIndex, {
            props: {
                tahun_anggaran: 2026,
                proyek: sampleProjects,
                ringkasan: { total_proyek: 1, total_pagu: 180000000, total_realisasi: 90000000 },
            },
        });

        expect(wrapperKades.find('[data-testid="btn-cetak-rekap-proyek"]').exists()).toBe(true);
        expect(wrapperKades.find('[data-testid="btn-tambah-proyek"]').exists()).toBe(false);
        expect(wrapperKades.find('[data-testid="btn-edit-proyek-501"]').exists()).toBe(false);
        expect(wrapperKades.find('[data-testid="btn-delete-proyek-501"]').exists()).toBe(false);

        // Klik Cetak Rekap F4 pada Pembangunan -> membuka modal pilih logo kop sebelum unduh PDF
        const axiosGetSpy = vi.spyOn(axios, 'get').mockResolvedValueOnce({
            data: new Blob(['%PDF-1.4'], { type: 'application/pdf' }),
            headers: {
                'content-type': 'application/pdf',
                'content-disposition': 'attachment; filename="Rekapitulasi_Proyek_Pembangunan_TA_2026.pdf"',
            },
        });
        await wrapperKades.get('[data-testid="btn-cetak-rekap-proyek"]').trigger('click');
        const proyekLogoModal = wrapperKades.get('[data-testid="modal-pilih-logo-kop"]');
        await proyekLogoModal.get('[data-testid="opsi-logo-kop-garuda"]').trigger('click');
        await proyekLogoModal.get('[data-testid="btn-confirm-cetak-logo-kop"]').trigger('click');
        await flushPromises();
        expect(axiosGetSpy).toHaveBeenCalledWith(
            '/panel/pembangunan/cetak-pdf?tahun=2026&logo_kop=garuda',
            expect.objectContaining({ responseType: 'blob' }),
        );
        axiosGetSpy.mockRestore();
    });

    it('ProyekModal merender form modal tambah proyek, mendukung input identitas, dan memicu penutupan saat dibatalkan', async () => {
        usePage().props.auth = {
            user: {
                id: 3,
                name: 'Kaur Keuangan & Pembangunan',
                role: 'kaur_keuangan',
            },
        };

        const opsiSumberDanaLengkap = [
            { value: 'dds', label: 'Dana Desa (DDS)' },
            { value: 'add', label: 'Alokasi Dana Desa (ADD)' },
            { value: 'pades', label: 'Pendapatan Asli Desa (PADes)' },
            { value: 'bhprd', label: 'Bagi Hasil Pajak & Retribusi Daerah (BHPRD)' },
            { value: 'bantuan_keuangan', label: 'Bantuan Keuangan Provinsi/Kabupaten' },
            { value: 'pendapatan_lain', label: 'Pendapatan Lain-lain yang Sah (DLL / Hibah / CSR)' },
        ];

        const wrapper = mount(ProyekModal, {
            props: {
                show: true,
                isEdit: false,
                proyek: null,
                tahunAnggaran: 2026,
                daftarDusun: ['Dusun I', 'Dusun II'],
                opsiSumberDana: opsiSumberDanaLengkap,
                koordinatDefault: { latitude: -0.5835, longitude: 119.7932 },
            },
        });

        // 1. Memastikan judul dan field modal tampil (termasuk dropdown Tahun Anggaran & 6 opsi Sumber Dana termasuk BHPRD)
        expect(wrapper.text()).toContain('Tambah Proyek Pembangunan Fisik');
        expect(wrapper.find('[data-testid="input-nama-kegiatan-modal"]').exists()).toBe(true);
        const selectTahunProyek = wrapper.find('[data-testid="input-tahun-anggaran-modal"]');
        expect(selectTahunProyek.exists()).toBe(true);
        expect(selectTahunProyek.element.tagName).toBe('SELECT');
        expect(selectTahunProyek.text()).toContain('TA 2026 (1 Jan – 31 Des 2026) • Aktif');
        expect(selectTahunProyek.text()).toContain('TA 2025 (1 Jan – 31 Des 2025)');
        expect(wrapper.find('[data-testid="link-kelola-tahun-proyek"]').exists()).toBe(false);
        const selectSumberDana = wrapper.find('[data-testid="select-sumber-dana-modal"]');
        expect(selectSumberDana.exists()).toBe(true);
        expect(selectSumberDana.findAll('option')).toHaveLength(6);
        expect(selectSumberDana.text()).toContain('Bagi Hasil Pajak & Retribusi Daerah (BHPRD)');
        expect(selectSumberDana.text()).toContain('Bantuan Keuangan Provinsi/Kabupaten');
        expect(selectSumberDana.text()).toContain('Pendapatan Lain-lain yang Sah (DLL / Hibah / CSR)');
        await selectSumberDana.setValue('bhprd');
        expect(selectSumberDana.element.value).toBe('bhprd');
        expect(wrapper.find('[data-testid="btn-submit-proyek-modal"]').exists()).toBe(true);

        // 2. Mode Edit otomatis memilih sumber_dana proyek (misal pendapatan_lain)
        const editWrapper = mount(ProyekModal, {
            props: {
                show: true,
                isEdit: true,
                proyek: {
                    id: 77,
                    tahun_anggaran: 2026,
                    nama_kegiatan: 'Drainase Lingkungan',
                    lokasi_dusun: 'Dusun I',
                    sumber_dana: 'pendapatan_lain',
                    pagu_anggaran: 50000000,
                    realisasi_anggaran: 10000000,
                    progres_fisik: 0,
                },
                tahunAnggaran: 2026,
                daftarDusun: ['Dusun I', 'Dusun II'],
                opsiSumberDana: opsiSumberDanaLengkap,
                koordinatDefault: { latitude: -0.5835, longitude: 119.7932 },
            },
        });
        expect(editWrapper.find('[data-testid="select-sumber-dana-modal"]').element.value).toBe('pendapatan_lain');

        // 3. Tombol batal memancarkan emit 'close'
        await wrapper.find('[data-testid="btn-cancel-proyek-modal"]').trigger('click');
        expect(wrapper.emitted('close')).toBeTruthy();
    });

    it('ProyekDetailModal merender galeri 3 titik foto, rincian pagu/realisasi, dan memicu emit edit bagi operator', async () => {
        const sampleProyek = {
            id: 501,
            tahun_anggaran: 2026,
            nama_kegiatan: 'Pembangunan Rabat Beton Dusun I',
            lokasi_dusun: 'Dusun I',
            pagu_anggaran: 180000000,
            realisasi_anggaran: 90000000,
            persentase_dana: 50,
            sumber_dana: 'dds',
            sumber_dana_label: 'Dana Desa (DDS)',
            volume_fisik: '250 Meter',
            pelaksana_kegiatan: 'TPK Desa Tamarenja',
            waktu_pelaksanaan: '90 Hari',
            progres_fisik: 50,
            status_proyek: 'sedang_dikerjakan',
            status_proyek_label: 'Sedang Dikerjakan',
            foto_0_url: '/storage/proyek/2026/0.jpg',
            foto_50_url: '/storage/proyek/2026/50.jpg',
            foto_100_url: null,
            latitude: -0.5835,
            longitude: 119.7932,
        };

        const wrapper = mount(ProyekDetailModal, {
            props: {
                show: true,
                proyek: sampleProyek,
                isOperator: true,
            },
        });

        // Memastikan rincian data tampil
        expect(wrapper.text()).toContain('Pembangunan Rabat Beton Dusun I');
        expect(wrapper.text()).toContain('Dana Desa (DDS)');
        expect(wrapper.text()).toContain('Titik Awal (0%)');
        expect(wrapper.text()).toContain('Titik Akhir (100%)');
        expect(wrapper.find('[data-testid="btn-edit-from-detail"]').exists()).toBe(true);

        // Klik Edit dari detail memicu emit 'edit' dengan objek proyek
        await wrapper.find('[data-testid="btn-edit-from-detail"]').trigger('click');
        expect(wrapper.emitted('edit')?.[0]?.[0]).toEqual(sampleProyek);

        // Klik Tutup memicu emit 'close'
        await wrapper.find('[data-testid="btn-close-detail-modal"]').trigger('click');
        expect(wrapper.emitted('close')).toBeTruthy();
    });

    it('menampilkan in-place skeleton di Pembangunan/Index dan Apbdes/Index (Rincian & Grafik) saat ganti Tahun Anggaran', async () => {
        resetPageLoading();

        const pembangunanWrap = mount(PembangunanIndex, {
            props: {
                tahun_anggaran: 2026,
                proyek: [],
                ringkasan: { total_proyek: 2, total_pagu: 300000000 },
                daftar_dusun: ['Dusun I'],
                opsi_sumber_dana: [],
                opsi_status: [],
            },
        });

        setYearReloading(true);
        await nextTick();
        expect(pembangunanWrap.findAll('[data-testid="stat-card-skeleton"]')).toHaveLength(4);
        expect(pembangunanWrap.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);

        const apbdesWrap = mount(ApbdesIndex, {
            props: {
                tahun_anggaran: 2026,
                has_dokumen: true,
                dokumen_aktif: {
                    id: 1,
                    tahun_anggaran: 2026,
                    jenis_dokumen: 'murni',
                    jenis_label: 'APBDes Awal (Murni)',
                    is_terkunci: false,
                    rincian: sampleRincian,
                },
                dokumen_murni: {
                    id: 1,
                    tahun_anggaran: 2026,
                    jenis_dokumen: 'murni',
                    jenis_label: 'APBDes Awal (Murni)',
                    is_terkunci: false,
                    rincian: sampleRincian,
                },
                dokumen_perubahan: null,
                has_perubahan: false,
                ringkasan: sampleSummary,
                perbandingan_lintas_tahun: [],
            },
        });

        expect(apbdesWrap.findAll('[data-testid="stat-card-skeleton"]')).toHaveLength(4);
        expect(apbdesWrap.find('[data-testid="apbdes-rincian-skeleton"]').exists()).toBe(true);

        // Pindah ke tab Grafik saat loading -> merender apbdes-trend-skeleton
        await apbdesWrap.get('[data-testid="contextual-tab-grafik"]').trigger('click');
        await nextTick();
        expect(apbdesWrap.find('[data-testid="apbdes-trend-skeleton"]').exists()).toBe(true);

        resetPageLoading();
        await nextTick();
        expect(apbdesWrap.find('[data-testid="apbdes-trend-skeleton"]').exists()).toBe(false);
        expect(pembangunanWrap.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);
    });
});
