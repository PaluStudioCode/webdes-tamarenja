import { beforeEach, describe, expect, it, vi } from 'vitest';
import axios from 'axios';
import {
    extractFilenameFromDisposition,
    useFileDownload,
} from '@/Composables/useFileDownload';
import { useNotification } from '@/Composables/useNotification';

vi.mock('axios', () => ({
    default: {
        get: vi.fn(),
    },
}));

describe('useFileDownload composable (unduhan/cetak tanpa tab baru & tanpa reload)', () => {
    beforeEach(() => {
        vi.clearAllMocks();
        useNotification().clear();
    });

    it('mengekstrak nama berkas secara akurat dari header Content-Disposition', () => {
        expect(
            extractFilenameFromDisposition(
                'attachment; filename="Surat_SKU_001.pdf"',
                'fallback.pdf',
            ),
        ).toBe('Surat_SKU_001.pdf');

        expect(
            extractFilenameFromDisposition(
                "attachment; filename*=UTF-8''Laporan%20APBDes%202026.pdf",
                'fallback.pdf',
            ),
        ).toBe('Laporan APBDes 2026.pdf');

        expect(extractFilenameFromDisposition('', 'cadangan.xlsx')).toBe(
            'cadangan.xlsx',
        );
    });

    it('mengelola state loading per tombol, mencegah klik ganda, dan mengunduh via blob tanpa window.open', async () => {
        let resolveRequest;
        axios.get.mockImplementation(
            () =>
                new Promise((resolve) => {
                    resolveRequest = resolve;
                }),
        );

        const openSpy = vi.spyOn(window, 'open').mockImplementation(() => null);
        const createObjectUrlSpy = vi
            .spyOn(URL, 'createObjectURL')
            .mockReturnValue('blob:mock-pdf');
        const revokeObjectUrlSpy = vi
            .spyOn(URL, 'revokeObjectURL')
            .mockImplementation(() => {});
        const clickSpy = vi
            .spyOn(HTMLAnchorElement.prototype, 'click')
            .mockImplementation(() => {});

        const { downloadFile, isDownloading, isAnyDownloading } =
            useFileDownload();

        expect(isDownloading('cetak-1')).toBe(false);
        expect(isAnyDownloading.value).toBe(false);

        const firstPromise = downloadFile('/panel/persuratan/surat-keluar/1/pdf', {
            key: 'cetak-1',
            fallbackFilename: 'Surat_1.pdf',
        });

        expect(isDownloading('cetak-1')).toBe(true);
        expect(isDownloading('cetak-2')).toBe(false);
        expect(isAnyDownloading.value).toBe(true);

        // Klik ganda saat masih memproses harus diabaikan
        const duplicateResult = await downloadFile(
            '/panel/persuratan/surat-keluar/1/pdf',
            { key: 'cetak-1' },
        );
        expect(duplicateResult).toBe(false);
        expect(axios.get).toHaveBeenCalledTimes(1);

        resolveRequest({
            data: new Blob(['%PDF-1.4'], { type: 'application/pdf' }),
            headers: {
                'content-type': 'application/pdf',
                'content-disposition': 'attachment; filename="Surat_SKU_001.pdf"',
            },
        });

        const ok = await firstPromise;
        expect(ok).toBe(true);
        expect(isDownloading('cetak-1')).toBe(false);
        expect(isAnyDownloading.value).toBe(false);
        expect(openSpy).not.toHaveBeenCalled();
        expect(createObjectUrlSpy).toHaveBeenCalledTimes(1);
        expect(clickSpy).toHaveBeenCalledTimes(1);

        createObjectUrlSpy.mockRestore();
        revokeObjectUrlSpy.mockRestore();
        clickSpy.mockRestore();
        openSpy.mockRestore();
    });

    it('menampilkan toast error dan membatalkan unduhan jika server mengembalikan error atau halaman HTML', async () => {
        axios.get.mockResolvedValueOnce({
            data: new Blob(['<html><body>Login</body></html>'], {
                type: 'text/html',
            }),
            headers: {
                'content-type': 'text/html; charset=UTF-8',
            },
        });

        const { downloadFile, isDownloading } = useFileDownload();
        const resultHtml = await downloadFile('/panel/apbdes/1/cetak-pdf', {
            key: 'apbdes',
        });

        expect(resultHtml).toBe(false);
        expect(isDownloading('apbdes')).toBe(false);
        expect(useNotification().toasts.value).toHaveLength(1);
        expect(useNotification().toasts.value[0].type).toBe('error');

        axios.get.mockRejectedValueOnce({
            response: { status: 403 },
        });
        const result403 = await downloadFile('/panel/apbdes/1/cetak-pdf', {
            key: 'apbdes',
        });
        expect(result403).toBe(false);
        expect(useNotification().toasts.value[1].message).toContain(
            'hak akses',
        );
    });
});
