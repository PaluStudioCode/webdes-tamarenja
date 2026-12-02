import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import WebsiteTerkunci from '@/Pages/Billing/WebsiteTerkunci.vue';
import BillingLogin from '@/Pages/Billing/Login.vue';
import Tagihan from '@/Pages/Billing/Tagihan.vue';
import AdminIndex from '@/Pages/Billing/AdminIndex.vue';
import { useConfirm } from '@/Composables/useConfirm';

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
    },
}));

const SAMPLE_SUBSCRIPTION = {
    id: 1,
    nama_paket: 'Langganan Website Resmi Desa Tahunan',
    nominal_tahunan: 2500000,
    rincian_biaya_default: [
        { label: 'Domain .com (1 Tahun)', nominal: 235000, keterangan: 'Perpanjangan nama domain resmi desa' },
        { label: 'Biaya Server & Hosting (1 Tahun)', nominal: 665901, keterangan: 'Server aplikasi, basis data & penyimpanan' },
        { label: 'Pajak PPN 11%', nominal: 99099, keterangan: '11% dari biaya domain & server' },
        { label: 'Biaya Maintenance & Dukungan Teknis (1 Tahun)', nominal: 1500000, keterangan: 'Pemeliharaan sistem, backup & perbaikan teknis' },
    ],
    berlaku_mulai: null,
    berlaku_sampai: null,
    is_ditangguhkan: false,
    nama_bank: 'BNI',
    nomor_rekening: '1340480774',
    atas_nama_rekening: 'DAMSIK',
    nama_pengelola: 'PaluStudioCode',
    no_wa_pengelola: '6281234567890',
    catatan_pembayaran: 'Cantumkan kode invoice pada berita transfer.',
};

const SAMPLE_INVOICE = {
    id: 10,
    nomor_invoice: 'INV-TMR-2026-001',
    tahun_periode: 2026,
    judul_tagihan: 'Langganan Website Desa Tamarenja Periode 2026/2027',
    periode_mulai: '2026-12-02',
    periode_selesai: '2027-12-01',
    tanggal_jatuh_tempo: '2026-12-16',
    nominal: 2500000,
    rincian_biaya: SAMPLE_SUBSCRIPTION.rincian_biaya_default,
    status: 'belum_dibayar',
    status_label: 'Belum Dibayar',
    status_variant: 'amber',
    bisa_unggah_bukti: true,
    has_bukti_transfer: false,
    nama_pengirim: null,
    bank_pengirim: null,
    tanggal_transfer: null,
    nominal_transfer: null,
    catatan_desa: null,
    diunggah_pada: null,
    dikonfirmasi_pada: null,
    alasan_penolakan: null,
    catatan_pengelola: null,
    invoice_download_url: null,
};

describe('Halaman Tagihan Tahunan & Panel Konfirmasi Billing', () => {
    beforeEach(() => {
        vi.restoreAllMocks();
        const page = usePage();
        page.url = '/tagihan';
        page.props.auth = { user: null, permissions: {} };
        page.props.profil_desa = { nama_desa: 'Tamarenja' };
        page.props.flash = {};
    });

    it('merender WebsiteTerkunci.vue dengan info rekening BNI 1340480774 a.n. DAMSIK dan tautan ke /tagihan', () => {
        const wrapper = mount(WebsiteTerkunci, {
            props: {
                summary: {
                    is_active: false,
                    status_code: 'belum_aktif',
                    status_label: 'Menunggu Pembayaran Aktivasi',
                },
                subscription: SAMPLE_SUBSCRIPTION,
                active_invoice: SAMPLE_INVOICE,
            },
        });

        expect(wrapper.find('[data-testid="website-locked-page"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('INV-TMR-2026-001');
        expect(wrapper.text()).toContain('Rp 2.500.000');
        expect(wrapper.text()).toContain('BNI');
        expect(wrapper.text()).toContain('1340480774');
        expect(wrapper.text()).toContain('DAMSIK');
        expect(wrapper.get('[data-testid="locked-open-tagihan-btn"]').attributes('href')).toBe('/tagihan');
        expect(wrapper.get('[data-testid="locked-login-link"]').attributes('href')).toBe('/login');
    });

    it('merender Tagihan.vue dengan rincian Rp 2.500.000/tahun, form upload bukti, dan status ditolak/menunggu', async () => {
        const wrapper = mount(Tagihan, {
            props: {
                summary: {
                    is_active: false,
                    status_code: 'ditolak',
                    status_label: 'Bukti Transfer Ditolak',
                },
                subscription: SAMPLE_SUBSCRIPTION,
                active_invoice: {
                    ...SAMPLE_INVOICE,
                    status: 'ditolak',
                    status_label: 'Bukti Ditolak',
                    alasan_penolakan: 'Foto struk buram',
                },
                invoices: [
                    {
                        ...SAMPLE_INVOICE,
                        status: 'ditolak',
                        status_label: 'Bukti Ditolak',
                        alasan_penolakan: 'Foto struk buram',
                    },
                ],
            },
        });

        expect(wrapper.find('header').exists()).toBe(false);
        expect(wrapper.find('[data-testid="tagihan-service-banner"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="tagihan-invoice-card"]').text()).not.toContain('Lihat Riwayat Pembayaran');
        expect(wrapper.get('[data-testid="tagihan-nominal-total"]').text()).toContain('Rp 2.500.000');
        expect(wrapper.text()).toContain('Domain .com (1 Tahun)');
        expect(wrapper.text()).toContain('Rp 235.000');
        expect(wrapper.text()).toContain('Rp 665.901');
        expect(wrapper.text()).toContain('Rp 99.099');
        expect(wrapper.text()).toContain('Rp 1.500.000');
        expect(wrapper.get('[data-testid="tagihan-rekening-number"]').text()).toContain('1340480774');
        expect(wrapper.text()).toContain('DAMSIK');
        expect(wrapper.get('[data-testid="tagihan-rejection-alert"]').text()).toContain('Foto struk buram');

        // Aksi Download Invoice (PDF) TIDAK muncul sebelum status lunas
        expect(wrapper.find('[data-testid="btn-download-invoice"]').exists()).toBe(false);

        // Form konfirmasi pembayaran ada di dalam modal dengan tepat 4 input (Nama, Bank, Tgl, Bukti)
        expect(wrapper.find('[data-testid="tagihan-upload-form"]').exists()).toBe(false);
        await wrapper.get('[data-testid="btn-open-upload-modal"]').trigger('click');
        const uploadForm = wrapper.get('[data-testid="tagihan-upload-form"]');
        expect(uploadForm.find('[data-testid="input-nama-pengirim"]').exists()).toBe(true);
        expect(uploadForm.find('[data-testid="input-bank-pengirim"]').exists()).toBe(true);
        expect(uploadForm.find('[data-testid="input-tanggal-transfer"]').exists()).toBe(true);
        expect(uploadForm.find('[data-testid="file-dropzone-input"]').exists()).toBe(true);
        expect(uploadForm.find('[data-testid="currency-input"]').exists()).toBe(false);
        expect(uploadForm.find('[data-testid="input-catatan-desa"]').exists()).toBe(false);

        // Riwayat pembayaran tidak tampil inline, melainkan dibuka melalui modal dari header
        expect(wrapper.find('[data-testid="tagihan-history-modal"]').exists()).toBe(false);
        await wrapper.get('[data-testid="btn-open-history-modal"]').trigger('click');
        expect(wrapper.find('[data-testid="tagihan-history-modal"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="tagihan-history-modal"]').text()).toContain('INV-TMR-2026-001');
        await wrapper.get('[data-testid="history-invoice-item-10"]').trigger('click');
        expect(wrapper.find('[data-testid="tagihan-history-modal"]').exists()).toBe(false);

        // Jika status berubah menjadi menunggu_konfirmasi -> tombol modal upload hilang dan diganti status verifikasi
        await wrapper.setProps({
            active_invoice: {
                ...SAMPLE_INVOICE,
                status: 'menunggu_konfirmasi',
                status_label: 'Menunggu Konfirmasi',
                bisa_unggah_bukti: false,
                nama_pengirim: 'Efendi',
                nominal_transfer: 2500000,
            },
            invoices: [
                {
                    ...SAMPLE_INVOICE,
                    status: 'menunggu_konfirmasi',
                    status_label: 'Menunggu Konfirmasi',
                    bisa_unggah_bukti: false,
                    nama_pengirim: 'Efendi',
                    nominal_transfer: 2500000,
                },
            ],
        });

        expect(wrapper.find('[data-testid="btn-open-upload-modal"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="btn-download-invoice"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="tagihan-pending-state"]').exists()).toBe(true);
        expect(wrapper.text()).toContain('Efendi');

        // Jika status berubah menjadi lunas -> tombol Download Invoice (PDF) tampil dan mengunduh PDF lunas
        await wrapper.setProps({
            summary: {
                is_active: true,
                status_code: 'aktif',
                status_label: 'Layanan Aktif',
            },
            active_invoice: {
                ...SAMPLE_INVOICE,
                status: 'lunas',
                status_label: 'Lunas',
                bisa_unggah_bukti: false,
                nama_pengirim: 'Efendi',
                dikonfirmasi_pada: '2026-12-02T03:00:00Z',
                invoice_download_url: '/tagihan/10/invoice',
            },
            invoices: [
                {
                    ...SAMPLE_INVOICE,
                    status: 'lunas',
                    status_label: 'Lunas',
                    bisa_unggah_bukti: false,
                    nama_pengirim: 'Efendi',
                    dikonfirmasi_pada: '2026-12-02T03:00:00Z',
                    invoice_download_url: '/tagihan/10/invoice',
                },
            ],
        });

        expect(wrapper.find('[data-testid="tagihan-paid-state"]').exists()).toBe(true);
        axios.get.mockResolvedValueOnce({
            data: new Blob(['%PDF-1.4'], { type: 'application/pdf' }),
            headers: {
                'content-type': 'application/pdf',
                'content-disposition': 'attachment; filename="Invoice-INV-TMR-2026-001.pdf"',
            },
        });
        await wrapper.get('[data-testid="btn-download-invoice"]').trigger('click');
        await flushPromises();
        expect(axios.get).toHaveBeenCalledWith(
            '/tagihan/10/invoice',
            expect.objectContaining({ responseType: 'blob' }),
        );
    });

    it('merender AdminIndex.vue untuk 1 akun pengelola dengan aksi konfirmasi lunas, tolak, dan tab pengaturan rekening', async () => {
        const page = usePage();
        page.url = '/billing';
        page.props.auth = {
            user: {
                id: 99,
                name: 'PaluStudioCode',
                email: 'billing@tamarenja.desa.id',
                role: 'billing_owner',
                is_billing_owner: true,
            },
            permissions: {},
        };

        const postSpy = vi.spyOn(router, 'post').mockImplementation(() => {});

        const pendingInvoice = {
            ...SAMPLE_INVOICE,
            status: 'menunggu_konfirmasi',
            status_label: 'Menunggu Konfirmasi',
            bisa_unggah_bukti: false,
            has_bukti_transfer: true,
            nama_pengirim: 'Efendi',
            bank_pengirim: 'BNI',
            tanggal_transfer: '2026-12-02',
            nominal_transfer: 2500000,
            bukti_transfer_url: '/billing/tagihan/10/bukti',
            bukti_transfer_mime: 'image/webp',
        };

        const wrapper = mount(AdminIndex, {
            props: {
                summary: {
                    is_active: false,
                    status_code: 'menunggu_konfirmasi',
                    status_label: 'Menunggu Konfirmasi Pembayaran',
                    berlaku_sampai: null,
                },
                subscription: SAMPLE_SUBSCRIPTION,
                invoices: [pendingInvoice],
                stats: {
                    total_tagihan: 1,
                    menunggu_konfirmasi: 1,
                    belum_dibayar: 0,
                    total_lunas_nominal: 0,
                },
            },
        });

        expect(wrapper.find('header').exists()).toBe(false);
        expect(wrapper.text()).not.toContain('Total Pembayaran Lunas');
        expect(wrapper.get('[data-testid="billing-admin-service-status"]').text()).toContain('Terkunci');
        expect(wrapper.get('[data-testid="billing-stat-pending"]').text()).toBe('1');

        // Tabel ringkas: detail pengirim/bukti transfer tidak memadati tabel, melainkan dibuka via tombol Detail
        expect(wrapper.find('[data-testid="billing-detail-modal"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="billing-invoice-row-10"]').text()).not.toContain('Efendi');
        await wrapper.get('[data-testid="btn-detail-invoice-10"]').trigger('click');

        // Modal detail menampilkan rincian tagihan, teks aksi Lihat Bukti Transfer (tanpa thumbnail), dan tombol konfirmasi
        const detailModal = wrapper.get('[data-testid="billing-detail-modal"]');
        expect(detailModal.text()).toContain('Efendi');
        expect(detailModal.text()).toContain('BNI');
        expect(detailModal.text()).toContain('Domain .com (1 Tahun)');
        expect(detailModal.find('img').exists()).toBe(false);
        expect(detailModal.get('[data-testid="btn-open-proof-preview"]').text().trim()).toBe('Lihat Bukti Transfer');

        // Klik teks Lihat Bukti Transfer -> membuka modal murni gambar tanpa header/komponen tambahan
        expect(wrapper.find('[data-testid="proof-preview-modal"]').exists()).toBe(false);
        await detailModal.get('[data-testid="btn-open-proof-preview"]').trigger('click');
        const proofModal = wrapper.get('[data-testid="proof-preview-modal"]');
        expect(proofModal.get('[data-testid="proof-preview-modal-image"]').attributes('src')).toBe('/billing/tagihan/10/bukti');
        expect(proofModal.find('h3').exists()).toBe(false);
        expect(proofModal.find('button').exists()).toBe(false);

        // Klik backdrop overlay menutup modal gambar tanpa menutup modal detail
        await proofModal.trigger('click');
        expect(wrapper.find('[data-testid="proof-preview-modal"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="billing-detail-modal"]').exists()).toBe(true);

        // Klik Konfirmasi Lunas di dalam modal detail -> dialog konfirmasi -> kirim POST /billing/tagihan/10/konfirmasi
        await detailModal.get('[data-testid="btn-approve-invoice-10"]').trigger('click');
        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().accept();
        await Promise.resolve();

        expect(postSpy).toHaveBeenCalledWith(
            '/billing/tagihan/10/konfirmasi',
            {},
            { preserveScroll: true },
        );

        // Pindah ke tab Rekening & Layanan -> form BNI 1340480774 a.n. DAMSIK tampil
        await wrapper.get('[data-testid="tab-billing-pengaturan"]').trigger('click');
        expect(wrapper.find('[data-testid="billing-settings-panel"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="input-settings-bank"]').element.value).toBe('BNI');
        expect(wrapper.get('[data-testid="input-settings-rekening"]').element.value).toBe('1340480774');
        expect(wrapper.get('[data-testid="input-settings-holder"]').element.value).toBe('DAMSIK');
        expect(wrapper.find('[data-testid="input-settings-berlaku-sampai"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="input-settings-suspend"]').exists()).toBe(false);

        // Pindah ke tab Ubah Sandi -> form ubah kata sandi tampil langsung di panel tab
        await wrapper.get('[data-testid="tab-billing-sandi"]').trigger('click');
        expect(wrapper.find('[data-testid="billing-password-panel"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="input-current-password"]').exists()).toBe(true);

        // Klik tab Keluar -> memicu POST /logout
        await wrapper.get('[data-testid="tab-billing-logout"]').trigger('click');
        expect(postSpy).toHaveBeenCalledWith('/logout');
    });

    it('merender halaman login simpel khusus konfirmasi pembayaran (Billing/Login.vue) tanpa navbar', () => {
        const wrapper = mount(BillingLogin);

        expect(wrapper.find('[data-testid="billing-login-page"]').exists()).toBe(true);
        expect(wrapper.find('header').exists()).toBe(false);
        expect(wrapper.find('[data-testid="input-billing-email"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="input-billing-password"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="btn-billing-login-submit"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="billing-login-back-tagihan"]').attributes('href')).toBe('/tagihan');
    });
});
