import { computed, reactive } from 'vue';
import axios from 'axios';
import { useNotification } from '@/Composables/useNotification';

/**
 * Ekstrak nama berkas dari header HTTP `Content-Disposition`.
 * Mendukung format RFC 5987 (`filename*=UTF-8''...`) maupun standar (`filename="..."`).
 */
export function extractFilenameFromDisposition(
    contentDisposition,
    fallbackFilename = 'dokumen.pdf',
) {
    const raw = String(contentDisposition || '');
    if (!raw) {
        return fallbackFilename;
    }

    const utf8Match = raw.match(/filename\*\s*=\s*UTF-8''([^;\n]+)/i);
    if (utf8Match?.[1]) {
        try {
            return decodeURIComponent(utf8Match[1].trim().replace(/^["']|["']$/g, ''));
        } catch {
            return utf8Match[1].trim().replace(/^["']|["']$/g, '');
        }
    }

    const asciiMatch = raw.match(/filename\s*=\s*("?)([^";\n]+)\1/i);
    if (asciiMatch?.[2]) {
        return asciiMatch[2].trim();
    }

    return fallbackFilename;
}

/**
 * Coba membaca pesan kesalahan JSON dari respons Blob apabila server mengembalikan error.
 */
async function extractErrorMessageFromBlob(data) {
    if (!(data instanceof Blob)) {
        return '';
    }

    try {
        const text = await data.text();
        if (!text) {
            return '';
        }
        const parsed = JSON.parse(text);
        if (parsed && typeof parsed.message === 'string' && parsed.message.trim()) {
            return parsed.message.trim();
        }
    } catch {
        // Abaikan jika bukan JSON valid
    }

    return '';
}

/**
 * Composable terpusat untuk mengunduh/mencetak berkas (PDF F4, Excel, Template, Dokumen PPID)
 * langsung dari tab saat ini tanpa membuka tab baru dan tanpa memicu reload browser.
 */
export function useFileDownload() {
    const notify = useNotification();
    const activeDownloads = reactive({});

    function isDownloading(key = 'default') {
        return Boolean(activeDownloads[key]);
    }

    const isAnyDownloading = computed(() =>
        Object.values(activeDownloads).some(Boolean),
    );

    async function downloadFile(url, options = {}) {
        if (!url) {
            return false;
        }

        const key = String(options.key || url);
        const fallbackFilename = String(
            options.fallbackFilename || 'dokumen.pdf',
        );

        if (activeDownloads[key]) {
            return false;
        }

        activeDownloads[key] = true;

        try {
            const response = await axios.get(url, {
                responseType: 'blob',
                headers: {
                    Accept: 'application/pdf, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/octet-stream, */*',
                },
            });

            const contentType = String(
                response?.headers?.['content-type'] || '',
            ).toLowerCase();

            // Cegah pengunduhan halaman HTML login / respons JSON error sebagai berkas korup
            if (
                contentType.includes('text/html') ||
                contentType.includes('application/json')
            ) {
                const serverMessage = await extractErrorMessageFromBlob(
                    response?.data,
                );
                notify.error(
                    serverMessage ||
                        'Gagal menyiapkan dokumen. Pastikan sesi login masih aktif lalu coba lagi.',
                );
                return false;
            }

            const filename = extractFilenameFromDisposition(
                response?.headers?.['content-disposition'],
                fallbackFilename,
            );

            const blob =
                response?.data instanceof Blob
                    ? response.data
                    : new Blob([response?.data ?? ''], {
                          type: contentType || 'application/octet-stream',
                      });

            if (
                typeof window !== 'undefined' &&
                typeof document !== 'undefined' &&
                typeof URL !== 'undefined' &&
                typeof URL.createObjectURL === 'function'
            ) {
                const blobUrl = URL.createObjectURL(blob);
                const anchor = document.createElement('a');
                anchor.href = blobUrl;
                anchor.download = filename;
                anchor.style.display = 'none';
                document.body.appendChild(anchor);
                anchor.click();
                document.body.removeChild(anchor);

                setTimeout(() => {
                    if (typeof URL.revokeObjectURL === 'function') {
                        URL.revokeObjectURL(blobUrl);
                    }
                }, 1000);
            }

            return true;
        } catch (err) {
            const status = err?.response?.status;
            const blobMessage = await extractErrorMessageFromBlob(
                err?.response?.data,
            );

            if (blobMessage) {
                notify.error(blobMessage);
            } else if (status === 401 || status === 419) {
                notify.error(
                    'Sesi login Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.',
                );
            } else if (status === 403) {
                notify.error(
                    'Anda tidak memiliki hak akses untuk mencetak atau mengunduh berkas ini.',
                );
            } else if (status === 404) {
                notify.error('Berkas atau dokumen yang diminta tidak ditemukan.');
            } else {
                notify.error(
                    'Gagal memproses unduhan berkas. Silakan coba beberapa saat lagi.',
                );
            }

            return false;
        } finally {
            activeDownloads[key] = false;
        }
    }

    return {
        downloadFile,
        isDownloading,
        isAnyDownloading,
    };
}
