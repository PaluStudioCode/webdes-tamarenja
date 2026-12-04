/**
 * Sisipkan query parameter `logo_kop=kabupaten|garuda` secara aman
 * pada URL cetak PDF yang sudah maupun belum memiliki query string.
 *
 * @param {string} url
 * @param {string} logoKop
 * @returns {string}
 */
export function appendLogoKopQuery(url, logoKop = 'kabupaten') {
    const chosen = logoKop === 'garuda' ? 'garuda' : 'kabupaten';
    const base = String(url || '');
    if (!base) {
        return '';
    }

    const [path, query = ''] = base.split('?');
    const params = new URLSearchParams(query);
    params.set('logo_kop', chosen);

    return `${path}?${params.toString()}`;
}
