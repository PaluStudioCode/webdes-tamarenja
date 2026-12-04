import { mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import Ppid from '@/Pages/Pengaturan/Ppid.vue';
import ProfilDesa from '@/Pages/Pengaturan/ProfilDesa.vue';
import Sotk from '@/Pages/Pengaturan/Sotk.vue';
import TahunAnggaran from '@/Pages/Pengaturan/TahunAnggaran.vue';
import { useConfirm } from '@/Composables/useConfirm';
import {
    resetPageLoading,
    setInPageLoading,
} from '@/Composables/usePageLoading';

function setupAuthRole(role = 'sekdes', currentUrl = '/panel/pengaturan/profil-desa') {
    const page = usePage();
    page.url = currentUrl;
    page.props.auth = {
        user: {
            id: 1,
            name: 'Sekretaris Desa Tamarenja',
            email: 'sekdes@desa.id',
            role,
        },
    };
    page.props.profil_desa = {
        nama_desa: 'Tamarenja',
        tahun_anggaran_aktif: 2026,
        daftar_dusun: ['Dusun I', 'Dusun II'],
    };
    page.props.filter_tahun = 2026;
    page.props.available_tahun = [2026, 2025];
    page.props.antrean_surat_count = 0;
    page.props.flash = {};
}

describe('Halaman Pengaturan Sistem (/panel/pengaturan/*)', () => {
    beforeEach(() => {
        vi.restoreAllMocks();
        resetPageLoading();
        setupAuthRole('sekdes', '/panel/pengaturan/profil-desa');
    });

    afterEach(() => {
        resetPageLoading();
    });

    it('merender navigasi 4 tab sub-prefix Pengaturan dan mengelola array dinamis daftar_dusun & misi pada ProfilDesa.vue', async () => {
        const postSpy = vi
            .spyOn(router, 'post')
            .mockImplementation((_url, _data, options) => {
                options?.onFinish?.();
            });

        const wrapper = mount(ProfilDesa, {
            props: {
                profil: {
                    nama_desa: 'Tamarenja',
                    kode_desa_surat: 'DS-TMR',
                    kecamatan: 'Sindue Tobata',
                    kabupaten: 'Donggala',
                    provinsi: 'Sulawesi Tengah',
                    daftar_dusun: ['Dusun I', 'Dusun II'],
                    alamat_kantor: 'Jl. Trans Sulawesi',
                    nama_kepala_desa: 'H. Moh. Ridwan',
                    nama_sekdes: 'Andi Saputra',
                    logo_url: '/storage/logo/logo-desa-tamarenja.png',
                    logo_kabupaten_url: '/storage/logo/logo-kabupaten.png',
                    misi: ['Misi Awal 1'],
                    tahun_anggaran_aktif: 2026,
                },
            },
        });

        expect(wrapper.text()).toContain('Profil & Kop');
        expect(wrapper.text()).toContain('Tahun Anggaran');
        expect(wrapper.text()).toContain('SOTK');
        expect(wrapper.text()).toContain('Dokumen PPID');
        expect(wrapper.text()).toContain('Pengguna');
        expect(wrapper.text()).not.toContain('Backup Data');
        expect(
            wrapper.get('[data-testid="link-kelola-tahun-anggaran"]').attributes('href'),
        ).toBe('/panel/pengaturan/tahun-anggaran');

        // Layout baru: tanpa BaseCallout atas, tanpa input Foto Kepala Desa, dan tersedia 4 kategori menu kiri
        expect(wrapper.find('[data-testid="base-callout"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="input-foto-kades"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="profil-section-nav"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="profil-section-tab-identitas"]').attributes('aria-current')).toBe('page');
        expect(wrapper.get('[data-testid="profil-panel-identitas"]').element.style.display).toBe('');
        expect(wrapper.get('[data-testid="profil-panel-kop-pejabat"]').element.style.display).toBe('none');

        // Tambah dan hapus baris dusun pada kategori Identitas & Wilayah
        expect(wrapper.findAll('[data-testid^="input-dusun-"]')).toHaveLength(2);
        await wrapper.get('[data-testid="add-dusun-btn"]').trigger('click');
        expect(wrapper.findAll('[data-testid^="input-dusun-"]')).toHaveLength(3);

        await wrapper.get('[data-testid="input-dusun-2"]').setValue('Dusun III Pantai');
        await wrapper.get('[data-testid="remove-dusun-1"]').trigger('click');
        expect(wrapper.findAll('[data-testid^="input-dusun-"]')).toHaveLength(2);
        expect(wrapper.find('[data-testid="profil-dirty-indicator"]').exists()).toBe(true);

        // Beralih ke kategori Kop & Penandatangan dan verifikasi pratinjau Kop Surat live
        await wrapper.get('[data-testid="profil-section-tab-kop-pejabat"]').trigger('click');
        expect(wrapper.get('[data-testid="profil-section-tab-kop-pejabat"]').attributes('aria-current')).toBe('page');
        expect(wrapper.get('[data-testid="profil-panel-identitas"]').element.style.display).toBe('none');
        expect(wrapper.get('[data-testid="profil-panel-kop-pejabat"]').element.style.display).toBe('');
        const kopPreview = wrapper.get('[data-testid="kop-surat-preview"]');
        expect(kopPreview.text()).toContain('PEMERINTAH KABUPATEN DONGGALA');
        expect(kopPreview.text()).toContain('DESA TAMARENJA');
        expect(kopPreview.text()).toContain('DS-TMR');
        expect(
            kopPreview.get('[data-testid="kop-preview-logo-kabupaten"]').attributes('src'),
        ).toBe('/storage/logo/logo-kabupaten.png');
        expect(kopPreview.find('[data-testid="kop-preview-logo-desa"]').exists()).toBe(false);
        await wrapper.get('[data-testid="kop-preview-toggle-garuda"]').trigger('click');
        expect(
            kopPreview.get('[data-testid="kop-preview-logo-desa"]').attributes('src'),
        ).toBe('/storage/logo/logo-desa-tamarenja.png');
        expect(kopPreview.find('[data-testid="kop-preview-logo-kabupaten"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="input-logo-kabupaten"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="input-logo-desa"]').exists()).toBe(true);

        // Beralih ke kategori Konten Beranda, verifikasi pratinjau Hero Background, lalu tambah dan isi baris misi
        await wrapper.get('[data-testid="profil-section-tab-konten-publik"]').trigger('click');
        expect(wrapper.get('[data-testid="profil-panel-konten-publik"]').element.style.display).toBe('');
        expect(wrapper.get('[data-testid="hero-bg-preview-img"]').attributes('src')).toBe('/images/hero-desa.jpg');
        expect(wrapper.get('[data-testid="hero-bg-status-label"]').text()).toBe('Gambar Bawaan Desa');
        expect(wrapper.find('[data-testid="input-hero-background"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="reset-hero-background-btn"]').exists()).toBe(false);
        expect(wrapper.findAll('[data-testid^="input-misi-"]')).toHaveLength(1);
        await wrapper.get('[data-testid="add-misi-btn"]').trigger('click');
        expect(wrapper.findAll('[data-testid^="input-misi-"]')).toHaveLength(2);
        await wrapper.get('[data-testid="input-misi-1"]').setValue('Meningkatkan layanan digital desa');

        // Beralih ke kategori Indikator Desa lalu ubah IDM, PODESKEL & SDGs
        await wrapper.get('[data-testid="profil-section-tab-indikator"]').trigger('click');
        expect(wrapper.find('[data-testid="pengaturan-indikator-desa-section"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="pengaturan-indikator-desa-section"]').element.style.display).toBe('');
        await wrapper.get('[data-testid="input-idm-status"]').setValue('Desa Mandiri');
        await wrapper.get('[data-testid="input-idm-skor"]').setValue('0,8290');
        await wrapper.get('[data-testid="input-podeskel-komoditas"]').setValue('Sentra Salak Modern 400 Ha');
        await wrapper.get('[data-testid="input-sdgs-skor-total"]').setValue('71,25');
        await wrapper.get('[data-testid="input-sdgs-goal-0"]').setValue('85,00');

        // Submit form
        await wrapper.get('[data-testid="save-profil-btn"]').trigger('click');

        expect(postSpy).toHaveBeenCalledTimes(1);
        const [url, payload] = postSpy.mock.calls[0];
        expect(url).toBe('/panel/pengaturan/profil-desa');
        expect(payload._method).toBe('PUT');
        expect(payload.daftar_dusun).toEqual(['Dusun I', 'Dusun III Pantai']);
        expect(payload.misi).toEqual(['Misi Awal 1', 'Meningkatkan layanan digital desa']);
        expect(payload.indikator_desa.idm.status).toBe('Desa Mandiri');
        expect(payload.indikator_desa.idm.skor).toBe('0,8290');
        expect(payload.indikator_desa.podeskel.komoditas_utama).toBe('Sentra Salak Modern 400 Ha');
        expect(payload.indikator_desa.sdgs.skor_total).toBe('71,25');
        expect(payload.indikator_desa.sdgs.goals).toHaveLength(18);
        expect(payload.indikator_desa.sdgs.goals[0].skor).toBe('85,00');
    });

    it('menampilkan badge error per kategori dan berpindah otomatis ke kategori yang memiliki error validasi pada ProfilDesa.vue', async () => {
        vi.spyOn(router, 'post').mockImplementation((_url, _data, options) => {
            options?.onError?.({
                nama_kepala_desa: 'Nama lengkap Kepala Desa aktif wajib diisi.',
            });
            options?.onFinish?.();
        });

        const wrapper = mount(ProfilDesa, {
            props: {
                profil: {
                    nama_desa: 'Tamarenja',
                    kode_desa_surat: 'DS-TMR',
                    kecamatan: 'Sindue Tobata',
                    kabupaten: 'Donggala',
                    provinsi: 'Sulawesi Tengah',
                    daftar_dusun: ['Dusun I'],
                    alamat_kantor: 'Jl. Hi. Paggaru No. 80',
                    nama_kepala_desa: '',
                    nama_sekdes: 'Arif Sandi',
                    tahun_anggaran_aktif: 2026,
                },
            },
        });

        // Default berada di kategori Identitas & Wilayah
        expect(wrapper.get('[data-testid="profil-panel-identitas"]').isVisible()).toBe(true);

        // Submit gagal dengan error di kategori Kop & Penandatangan -> pindah otomatis & muncul badge error
        await wrapper.get('[data-testid="save-profil-btn"]').trigger('click');
        expect(wrapper.get('[data-testid="profil-section-error-kop-pejabat"]').text()).toBe('1');
        expect(wrapper.get('[data-testid="profil-panel-kop-pejabat"]').isVisible()).toBe(true);
        expect(wrapper.text()).toContain('Nama lengkap Kepala Desa aktif wajib diisi.');
    });

    it('mengelola unggah & reset gambar latar Hero Beranda pada kategori Konten Beranda di ProfilDesa.vue', async () => {
        const postSpy = vi
            .spyOn(router, 'post')
            .mockImplementation((_url, _data, options) => {
                options?.onFinish?.();
            });

        const wrapper = mount(ProfilDesa, {
            props: {
                profil: {
                    nama_desa: 'Tamarenja',
                    kode_desa_surat: 'DS-TMR',
                    kecamatan: 'Sindue Tobata',
                    kabupaten: 'Donggala',
                    provinsi: 'Sulawesi Tengah',
                    daftar_dusun: ['Dusun I'],
                    alamat_kantor: 'Jl. Hi. Paggaru No. 80',
                    nama_kepala_desa: 'Baswan Laramang',
                    nama_sekdes: 'Arif Sandi',
                    hero_background_url: '/storage/hero/custom-hero.webp',
                    tahun_anggaran_aktif: 2026,
                },
            },
        });

        await wrapper.get('[data-testid="profil-section-tab-konten-publik"]').trigger('click');
        expect(wrapper.get('[data-testid="hero-bg-preview-img"]').attributes('src')).toBe(
            '/storage/hero/custom-hero.webp',
        );
        expect(wrapper.get('[data-testid="hero-bg-status-label"]').text()).toBe('Gambar Kustom Aktif');

        // Klik Gunakan Gambar Bawaan -> pratinjau kembali ke /images/hero-desa.jpg & isDirty aktif
        await wrapper.get('[data-testid="reset-hero-background-btn"]').trigger('click');
        expect(wrapper.get('[data-testid="hero-bg-preview-img"]').attributes('src')).toBe('/images/hero-desa.jpg');
        expect(wrapper.get('[data-testid="hero-bg-status-label"]').text()).toBe('Akan Dikembalikan ke Bawaan');
        expect(wrapper.find('[data-testid="profil-dirty-indicator"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="undo-reset-hero-background-btn"]').exists()).toBe(true);

        await wrapper.get('[data-testid="save-profil-btn"]').trigger('click');
        expect(postSpy).toHaveBeenCalledTimes(1);
        expect(postSpy.mock.calls[0][1].hapus_hero_background).toBe(1);
    });

    it('mengelola unggah Logo Kabupaten pada kategori Kop & Penandatangan di ProfilDesa.vue', async () => {
        const postSpy = vi
            .spyOn(router, 'post')
            .mockImplementation((_url, _data, options) => {
                options?.onSuccess?.({
                    props: {
                        profil: {
                            logo_url: '/storage/logo/logo-desa-tamarenja.png',
                            logo_kabupaten_url: '/storage/logo/kabupaten-baru.png',
                        },
                    },
                });
                options?.onFinish?.();
            });

        const wrapper = mount(ProfilDesa, {
            props: {
                profil: {
                    nama_desa: 'Tamarenja',
                    kode_desa_surat: 'DS-TMR',
                    kecamatan: 'Sindue Tobata',
                    kabupaten: 'Donggala',
                    provinsi: 'Sulawesi Tengah',
                    daftar_dusun: ['Dusun I'],
                    alamat_kantor: 'Jl. Hi. Paggaru No. 80',
                    nama_kepala_desa: 'Baswan Laramang',
                    nama_sekdes: 'Arif Sandi',
                    logo_url: '/storage/logo/logo-desa-tamarenja.png',
                    logo_kabupaten_url: '/storage/logo/logo-kabupaten.png',
                    tahun_anggaran_aktif: 2026,
                },
            },
        });

        await wrapper.get('[data-testid="profil-section-tab-kop-pejabat"]').trigger('click');

        // Pratinjau kop hanya menampilkan 1 logo di sisi kiri (default: Logo Kabupaten)
        expect(wrapper.find('[data-testid="kop-preview-logo-kabupaten"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="kop-preview-logo-desa"]').exists()).toBe(false);

        // Klik toggle Logo Garuda -> pratinjau sisi kiri beralih menampilkan Logo Garuda saja
        await wrapper.get('[data-testid="kop-preview-toggle-garuda"]').trigger('click');
        expect(wrapper.find('[data-testid="kop-preview-logo-desa"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="kop-preview-logo-kabupaten"]').exists()).toBe(false);

        // Unggah Logo Kabupaten baru -> pratinjau otomatis kembali ke Logo Kabupaten
        const fakeFile = new File(['png-bytes'], 'logo-donggala.png', {
            type: 'image/png',
        });
        const inputKab = wrapper.get('[data-testid="input-logo-kabupaten"]');
        Object.defineProperty(inputKab.element, 'files', {
            value: [fakeFile],
            configurable: true,
        });
        await inputKab.trigger('change');

        expect(wrapper.find('[data-testid="profil-dirty-indicator"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="kop-preview-logo-kabupaten"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="kop-preview-logo-desa"]').exists()).toBe(false);

        await wrapper.get('[data-testid="save-profil-btn"]').trigger('click');
        expect(postSpy).toHaveBeenCalledTimes(1);
        expect(postSpy.mock.calls[0][1].logo_kabupaten).toBe(fakeFile);
        expect(
            wrapper.get('[data-testid="kop-preview-logo-kabupaten"]').attributes('src'),
        ).toBe('/storage/logo/kabupaten-baru.png');
    });

    it('membuka modal CRUD perangkat desa pada Sotk.vue dan mengirim data ke endpoint /panel/pengaturan/sotk', async () => {
        setupAuthRole('sekdes', '/panel/pengaturan/sotk');
        const postSpy = vi
            .spyOn(router, 'post')
            .mockImplementation((_url, _data, options) => {
                options?.onSuccess?.();
                options?.onFinish?.();
            });

        const wrapper = mount(Sotk, {
            props: {
                perangkatList: {
                    data: [
                        {
                            id: 7,
                            nama_lengkap: 'Andi Saputra, S.AP.',
                            jabatan: 'Sekretaris Desa',
                            kelompok_sotk: 'sekretariat',
                            kelompok_label: 'Sekretariat Desa (Sekdes & Kaur)',
                            nip_niap: '198604122010011008',
                            urutan: 1,
                            is_aktif: true,
                        },
                    ],
                    total: 1,
                    from: 1,
                    to: 1,
                },
            },
        });

        expect(wrapper.text()).toContain('Andi Saputra, S.AP.');
        expect(wrapper.text()).toContain('Sekretaris Desa');

        // Buka modal tambah
        await wrapper.get('[data-testid="add-sotk-btn"]').trigger('click');
        await wrapper.get('[data-testid="sotk-input-nama"]').setValue('Budi Raharjo');
        await wrapper.get('[data-testid="sotk-input-jabatan"]').setValue('Kasi Pemerintahan');
        await wrapper.get('[data-testid="sotk-select-kelompok"]').setValue('pelaksana_teknis');

        await wrapper.get('#sotk-form').trigger('submit.prevent');

        expect(postSpy).toHaveBeenCalledTimes(1);
        expect(postSpy.mock.calls[0][0]).toBe('/panel/pengaturan/sotk');
        expect(postSpy.mock.calls[0][1]).toMatchObject({
            nama_lengkap: 'Budi Raharjo',
            jabatan: 'Kasi Pemerintahan',
            kelompok_sotk: 'pelaksana_teknis',
        });
    });

    it('menampilkan langsung pratinjau bagan publik interaktif tanpa daftar tabel, mendukung edit/hapus di modal, slot kosong, dan daftar disembunyikan', async () => {
        setupAuthRole('sekdes', '/panel/pengaturan/sotk');
        const patchSpy = vi.spyOn(router, 'patch').mockImplementation(() => {});

        const aktifRows = [
            {
                id: 1,
                nama_lengkap: 'Baswan Laramang',
                jabatan: 'Kepala Desa',
                kelompok_sotk: 'pimpinan',
                kelompok_label: 'Pimpinan Pemerintah Desa',
                nip_niap: null,
                foto_url: '/storage/sotk/profile.jpeg',
                urutan: 1,
                is_aktif: true,
            },
            {
                id: 2,
                nama_lengkap: 'Arif Sandi',
                jabatan: 'Sekretaris Desa',
                kelompok_sotk: 'sekretariat',
                kelompok_label: 'Sekretariat Desa (Sekdes & Kaur)',
                nip_niap: '198604122010011008',
                foto_url: null,
                urutan: 2,
                is_aktif: true,
            },
            {
                id: 3,
                nama_lengkap: 'Efendi',
                jabatan: 'Kepala Urusan Keuangan',
                kelompok_sotk: 'sekretariat',
                kelompok_label: 'Sekretariat Desa (Sekdes & Kaur)',
                nip_niap: null,
                foto_url: null,
                urutan: 3,
                is_aktif: true,
            },
        ];

        const nonaktifRows = [
            {
                id: 9,
                nama_lengkap: 'Pejabat Arsip',
                jabatan: 'Kepala Dusun IV',
                kelompok_sotk: 'kewilayahan_dusun',
                kelompok_label: 'Pelaksana Kewilayahan (Kepala Dusun)',
                nip_niap: null,
                foto_url: null,
                urutan: 14,
                is_aktif: false,
            },
        ];

        const wrapper = mount(Sotk, {
            props: {
                allAktifSotk: aktifRows,
                nonaktifSotk: nonaktifRows,
                totalCount: 4,
                nonaktifCount: 1,
                nextUrutan: 15,
                daftarDusun: ['Dusun I (Katandona)', 'Dusun II (Sinente)'],
            },
        });

        // Tidak ada tabel maupun tombol pengalih tabel — langsung menampilkan bagan interaktif
        expect(wrapper.find('[data-testid="data-table"]').exists()).toBe(false);
        expect(wrapper.find('[data-testid="sotk-view-toggle"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="view-public-sotk-link"]').attributes('href')).toBe('/#sotk');

        // Pratinjau Bagan Publik tampil langsung saat halaman dibuka
        expect(wrapper.find('[data-testid="sotk-chart-preview-panel"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="sotk-chart-card-1"]').text()).toContain('Baswan Laramang');
        expect(wrapper.find('[data-testid="sotk-chart-card-2"]').text()).toContain('Arif Sandi');
        expect(wrapper.find('[data-testid="sotk-chart-card-3"]').text()).toContain('Efendi');

        // Klik kartu pejabat di bagan membuka modal Edit beserta pratinjau foto, tombol Hapus Foto, dan tombol Hapus Data
        await wrapper.get('[data-testid="sotk-chart-card-1"]').trigger('click');
        expect(wrapper.get('[data-testid="sotk-input-nama"]').element.value).toBe('Baswan Laramang');
        expect(wrapper.find('[data-testid="sotk-foto-preview"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="sotk-remove-foto-btn"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="delete-sotk-modal-btn"]').exists()).toBe(true);
        expect(wrapper.get('[data-testid="sotk-draft-slot-preview"]').text()).toContain('Kepala Desa');

        // Tutup modal lalu klik slot kosong Ketua BPD pada pratinjau bagan
        await wrapper.get('[data-testid="base-modal-close"]').trigger('click');
        await wrapper.get('[data-testid="sotk-add-slot-bpd"]').trigger('click');
        expect(wrapper.get('[data-testid="sotk-select-kelompok"]').element.value).toBe('bpd');
        expect(wrapper.get('[data-testid="sotk-input-jabatan"]').element.value).toBe('Ketua BPD');
        expect(wrapper.find('[data-testid="delete-sotk-modal-btn"]').exists()).toBe(false);
        expect(wrapper.get('[data-testid="sotk-draft-slot-preview"]').text()).toContain('Ketua BPD');

        // Pilih kelompok kewilayahan_dusun -> muncul pilihan cepat dusun nyata dari profil desa
        await wrapper.get('[data-testid="sotk-select-kelompok"]').setValue('kewilayahan_dusun');
        const dusunChip = wrapper.get('[data-testid="sotk-jabatan-preset-0"]');
        expect(dusunChip.text()).toBe('Kepala Dusun I');
        await dusunChip.trigger('click');
        expect(wrapper.get('[data-testid="sotk-input-jabatan"]').element.value).toBe('Kepala Dusun I');

        // Bagian perangkat disembunyikan tampil di bawah bagan & mendukung Tayangkan 1 klik
        expect(wrapper.find('[data-testid="sotk-hidden-section"]').exists()).toBe(true);
        expect(wrapper.find('[data-testid="sotk-hidden-card-9"]').text()).toContain('Pejabat Arsip');
        await wrapper.get('[data-testid="toggle-sotk-btn-9"]').trigger('click');
        expect(patchSpy).toHaveBeenCalledWith(
            '/panel/pengaturan/sotk/9/status',
            {},
            { preserveScroll: true },
        );
    });

    it('membuka modal CRUD dokumen resmi pada Ppid.vue dan memicu toggle publikasi', async () => {
        setupAuthRole('sekdes', '/panel/pengaturan/ppid');
        const patchSpy = vi.spyOn(router, 'patch').mockImplementation(() => {});

        const wrapper = mount(Ppid, {
            props: {
                dokumenList: {
                    data: [
                        {
                            id: 12,
                            judul_dokumen: 'Perdes APBDes Tahun 2026',
                            kategori: 'perdes_apbdes',
                            kategori_label: 'Perdes APBDes',
                            tahun_dokumen: 2026,
                            ukuran_file_kb: 420,
                            jumlah_unduhan: 5,
                            is_publik: true,
                        },
                    ],
                    total: 1,
                    from: 1,
                    to: 1,
                },
            },
        });

        expect(wrapper.text()).toContain('Perdes APBDes Tahun 2026');
        expect(wrapper.text()).toContain('420 KB');

        await wrapper.get('[data-testid="toggle-ppid-btn-12"]').trigger('click');
        expect(patchSpy).toHaveBeenCalledWith(
            '/panel/pengaturan/ppid/12/publikasi',
            {},
            { preserveScroll: true },
        );

        await wrapper.get('[data-testid="edit-ppid-btn-12"]').trigger('click');
        expect(wrapper.get('[data-testid="ppid-input-judul"]').element.value).toBe(
            'Perdes APBDes Tahun 2026',
        );
    });

    it('mengelola daftar master periode pada TahunAnggaran.vue: auto-fill tanggal 1 Jan–31 Des, aktivasi, dan proteksi tombol hapus', async () => {
        setupAuthRole('sekdes', '/panel/pengaturan/tahun-anggaran');
        const postSpy = vi
            .spyOn(router, 'post')
            .mockImplementation((_url, _data, options) => {
                options?.onSuccess?.();
                options?.onFinish?.();
            });
        const patchSpy = vi.spyOn(router, 'patch').mockImplementation(() => {});
        const deleteSpy = vi.spyOn(router, 'delete').mockImplementation(() => {});

        const wrapper = mount(TahunAnggaran, {
            props: {
                suggestedNextYear: 2027,
                tahunAnggaranList: [
                    {
                        id: 2,
                        tahun: 2026,
                        tanggal_mulai: '2026-01-01',
                        tanggal_selesai: '2026-12-31',
                        periode_label: '1 Jan – 31 Des 2026',
                        periode_lengkap: '1 Januari 2026 s/d 31 Desember 2026',
                        is_aktif: true,
                        keterangan: 'Tahun Anggaran Berjalan',
                        usage: { apbdes: 1, proyek: 4, bansos: 12, surat_keluar: 5, surat_masuk: 3, total: 25 },
                        can_delete: false,
                    },
                    {
                        id: 1,
                        tahun: 2025,
                        tanggal_mulai: '2025-01-01',
                        tanggal_selesai: '2025-12-31',
                        periode_label: '1 Jan – 31 Des 2025',
                        periode_lengkap: '1 Januari 2025 s/d 31 Desember 2025',
                        is_aktif: false,
                        keterangan: 'Arsip Tahun Anggaran',
                        usage: { apbdes: 0, proyek: 0, bansos: 0, surat_keluar: 0, surat_masuk: 0, total: 0 },
                        can_delete: true,
                    },
                ],
            },
        });

        expect(wrapper.text()).toContain('1 Januari 2026 s/d 31 Desember 2026');
        expect(wrapper.text()).toContain('4 Proyek');
        expect(wrapper.get('[data-testid="delete-tahun-btn-2026"]').attributes('disabled')).toBeDefined();
        expect(wrapper.get('[data-testid="delete-tahun-btn-2025"]').attributes('disabled')).toBeUndefined();

        // Tambah tahun anggaran baru -> tanggal otomatis 2028-01-01 s/d 2028-12-31 saat tahun diubah
        await wrapper.get('[data-testid="add-tahun-anggaran-btn"]').trigger('click');
        expect(wrapper.get('[data-testid="ta-input-mulai"]').element.value).toBe('2027-01-01');
        expect(wrapper.get('[data-testid="ta-input-selesai"]').element.value).toBe('2027-12-31');

        await wrapper.get('[data-testid="ta-input-tahun"]').setValue('2028');
        expect(wrapper.get('[data-testid="ta-input-mulai"]').element.value).toBe('2028-01-01');
        expect(wrapper.get('[data-testid="ta-input-selesai"]').element.value).toBe('2028-12-31');
        expect(wrapper.get('[data-testid="ta-periode-preview"]').text()).toContain(
            '1 Januari 2028 s/d 31 Desember 2028',
        );

        await wrapper.get('[data-testid="tahun-anggaran-form"]').trigger('submit.prevent');
        expect(postSpy).toHaveBeenCalledWith(
            '/panel/pengaturan/tahun-anggaran',
            expect.objectContaining({
                tahun: 2028,
                tanggal_mulai: '2028-01-01',
                tanggal_selesai: '2028-12-31',
            }),
            expect.any(Object),
        );

        // Klik Jadikan Aktif pada TA 2025 -> konfirmasi -> PATCH
        await wrapper.get('[data-testid="activate-tahun-btn-2025"]').trigger('click');
        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().accept();
        await Promise.resolve();
        expect(patchSpy).toHaveBeenCalledWith(
            '/panel/pengaturan/tahun-anggaran/1/aktifkan',
            {},
            { preserveScroll: true },
        );

        // Klik Hapus pada TA 2025 yang kosong -> konfirmasi -> DELETE
        await wrapper.get('[data-testid="delete-tahun-btn-2025"]').trigger('click');
        expect(useConfirm().state.isOpen).toBe(true);
        useConfirm().accept();
        await Promise.resolve();
        expect(deleteSpy).toHaveBeenCalledWith(
            '/panel/pengaturan/tahun-anggaran/1',
            { preserveScroll: true },
        );
    });

    it('menampilkan in-place skeleton loading pada ProfilDesa, TahunAnggaran, Sotk, dan Ppid saat isInPageLoading aktif', async () => {
        // 1. ProfilDesa
        setupAuthRole('sekdes', '/panel/pengaturan/profil-desa');
        const profilWrapper = mount(ProfilDesa, {
            props: {
                profil: { nama_desa: 'Tamarenja', tahun_anggaran_aktif: 2026 },
            },
        });
        expect(profilWrapper.find('[data-testid="profil-desa-skeleton"]').exists()).toBe(false);
        setInPageLoading(true);
        await nextTick();
        expect(profilWrapper.find('[data-testid="profil-desa-skeleton"]').exists()).toBe(true);
        resetPageLoading();
        await nextTick();
        expect(profilWrapper.find('[data-testid="profil-desa-skeleton"]').exists()).toBe(false);
        profilWrapper.unmount();

        // 2. TahunAnggaran
        setupAuthRole('sekdes', '/panel/pengaturan/tahun-anggaran');
        const taWrapper = mount(TahunAnggaran, {
            props: { tahunAnggaranList: [] },
        });
        expect(taWrapper.find('[data-testid="tahun-anggaran-skeleton"]').exists()).toBe(false);
        setInPageLoading(true);
        await nextTick();
        expect(taWrapper.find('[data-testid="tahun-anggaran-skeleton"]').exists()).toBe(true);
        resetPageLoading();
        await nextTick();
        expect(taWrapper.find('[data-testid="tahun-anggaran-skeleton"]').exists()).toBe(false);
        taWrapper.unmount();

        // 3. Sotk
        setupAuthRole('sekdes', '/panel/pengaturan/sotk');
        const sotkWrapper = mount(Sotk, {
            props: { allAktifSotk: [] },
        });
        expect(sotkWrapper.find('[data-testid="sotk-chart-skeleton"]').exists()).toBe(false);
        setInPageLoading(true);
        await nextTick();
        expect(sotkWrapper.find('[data-testid="sotk-chart-skeleton"]').exists()).toBe(true);
        resetPageLoading();
        await nextTick();
        expect(sotkWrapper.find('[data-testid="sotk-chart-skeleton"]').exists()).toBe(false);
        sotkWrapper.unmount();

        // 4. Ppid
        setupAuthRole('sekdes', '/panel/pengaturan/ppid');
        const ppidWrapper = mount(Ppid, {
            props: { dokumenList: { data: [], total: 0 } },
        });
        expect(ppidWrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);
        setInPageLoading(true);
        await nextTick();
        expect(ppidWrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(true);
        resetPageLoading();
        await nextTick();
        expect(ppidWrapper.find('[data-testid="data-table-skeleton"]').exists()).toBe(false);
        ppidWrapper.unmount();
    });
});
