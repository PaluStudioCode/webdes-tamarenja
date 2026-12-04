<?php

namespace App\Support;

use Carbon\Carbon;

class PendudukOptions
{
    /**
     * Daftar agama resmi sesuai standar Dukcapil / KTP-el RI.
     *
     * @var list<string>
     */
    public const AGAMA = [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
        'Kepercayaan Terhadap Tuhan YME',
    ];

    /**
     * Daftar 10 jenjang pendidikan terakhir standar Kartu Keluarga (Dukcapil).
     *
     * @var list<string>
     */
    public const PENDIDIKAN = [
        'Tidak/Belum Sekolah',
        'Belum Tamat SD/Sederajat',
        'Tamat SD/Sederajat',
        'SLTP/Sederajat',
        'SLTA/Sederajat',
        'Diploma I/II',
        'Akademi/Diploma III/Sarjana Muda',
        'Diploma IV/Strata I',
        'Strata II',
        'Strata III',
    ];

    /**
     * Daftar pekerjaan standar KTP/KK & pekerjaan umum masyarakat desa.
     *
     * @var list<string>
     */
    public const PEKERJAAN = [
        'Belum/Tidak Bekerja',
        'Mengurus Rumah Tangga',
        'Pelajar/Mahasiswa',
        'Pensiunan',
        'Petani/Pekebun',
        'Nelayan/Perikanan',
        'Peternak',
        'Buruh Tani/Perkebunan',
        'Buruh Harian Lepas',
        'Wiraswasta',
        'Pedagang',
        'Karyawan Swasta',
        'Karyawan BUMN',
        'Karyawan BUMD',
        'Karyawan Honorer',
        'PNS',
        'TNI',
        'POLRI',
        'Perangkat Desa',
        'Kepala Desa',
        'Guru',
        'Dosen',
        'Bidan',
        'Perawat',
        'Dokter',
        'Sopir',
        'Montir',
        'Tukang Kayu',
        'Tukang Batu',
        'Tukang Jahit',
        'Tukang Las/Pandai Besi',
        'Ustadz/Mubaligh',
    ];

    /**
     * Daftar suku bangsa prioritas Desa Tamarenja / Sulawesi Tengah & umum di Indonesia.
     *
     * @var list<string>
     */
    public const SUKU = [
        'Kaili',
        'Bugis',
        'Tajio',
        'Makassar',
        'Mandar',
        'Toraja',
        'Selayar',
        'Gorontalo',
        'Minahasa',
        'Mongondow',
        'Tolaki',
        'Mori',
        'Pamona',
        'Saluan',
        'Banggai',
        'Jawa',
        'Sunda',
        'Bali',
        'Batak',
        'Minangkabau',
        'Melayu',
        'Tionghoa',
    ];

    /**
     * Opsi kepesertaan BPJS standar (sinkron dengan filter Tab Individu).
     *
     * @var list<string>
     */
    public const JENIS_BPJS = [
        'Pemerintah',
        'Mandiri',
        'Ketenagakerjaan',
        'Tidak Ada',
    ];

    /**
     * Opsi bantuan pendidikan anak sekolah standar (sinkron dengan filter Tab Individu).
     *
     * @var list<string>
     */
    public const PESERTA_KIP_PIP = [
        'Tidak',
        'PIP',
        'KIP',
        'KIP Kuliah',
    ];

    /**
     * Opsi jenjang kelas sekolah saat ini (terstruktur & sinkron dengan auto-derive pendidikan).
     *
     * @var list<string>
     */
    public const KELAS_SEKOLAH = [
        'PAUD',
        'TK',
        '1 SD',
        '2 SD',
        '3 SD',
        '4 SD',
        '5 SD',
        '6 SD',
        '1 SMP',
        '2 SMP',
        '3 SMP',
        '1 SMA/SMK',
        '2 SMA/SMK',
        '3 SMA/SMK',
        'Kuliah',
    ];

    public static function normalizeAgama(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower($trimmed);

        return match (true) {
            $lower === 'islam' => 'Islam',
            in_array($lower, ['kristen', 'kristen protestan', 'protestan'], true) => 'Kristen',
            in_array($lower, ['katolik', 'katholik', 'kristen katolik'], true) => 'Katolik',
            $lower === 'hindu' => 'Hindu',
            in_array($lower, ['buddha', 'budha'], true) => 'Buddha',
            in_array($lower, ['konghucu', 'khonghucu', 'kong hu cu'], true) => 'Konghucu',
            str_contains($lower, 'kepercayaan') => 'Kepercayaan Terhadap Tuhan YME',
            default => $trimmed,
        };
    }

    public static function normalizeKelasSekolah(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        if (in_array($trimmed, self::KELAS_SEKOLAH, true)) {
            return $trimmed;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        if (str_contains($lower, 'paud') || str_contains($lower, 'kb')) {
            return 'PAUD';
        }

        if (preg_match('/\btk\b/', $lower) === 1 || in_array($lower, ['a tk', 'b tk', 'tk a', 'tk b'], true)) {
            return 'TK';
        }

        if (preg_match('/(?:kelas\s*)?([1-6])\s*(?:sd|mi)\b/', $lower, $m) === 1) {
            return $m[1].' SD';
        }
        if (preg_match('/\b(?:sd|mi)\s*(?:kelas\s*)?([1-6])\b/', $lower, $m) === 1) {
            return $m[1].' SD';
        }

        if (preg_match('/(?:kelas\s*)?([1-3])\s*(?:smp|mts|sltp)\b/', $lower, $m) === 1) {
            return $m[1].' SMP';
        }
        if (preg_match('/\b(?:smp|mts|sltp)\s*(?:kelas\s*)?([1-3])\b/', $lower, $m) === 1) {
            return $m[1].' SMP';
        }

        if (preg_match('/(?:kelas\s*)?([1-3])\s*(?:sma|smk|ma|slta)(?:\s*\/\s*smk)?\b/', $lower, $m) === 1) {
            return $m[1].' SMA/SMK';
        }
        if (preg_match('/\b(?:sma|smk|ma|slta)\s*(?:kelas\s*)?([1-3])\b/', $lower, $m) === 1) {
            return $m[1].' SMA/SMK';
        }

        if (
            str_contains($lower, 'kuliah') ||
            str_contains($lower, 'semester') ||
            str_contains($lower, 'smster') ||
            str_contains($lower, 'semeseter') ||
            str_contains($lower, 'mahasiswa') ||
            preg_match('/\bs1\b|\bs2\b|\bd3\b/', $lower) === 1
        ) {
            return 'Kuliah';
        }

        return $trimmed;
    }

    public static function derivePendidikanFromKelas(?string $kelasSekolah): ?string
    {
        $normalizedKelas = self::normalizeKelasSekolah($kelasSekolah);
        if ($normalizedKelas === null) {
            return null;
        }

        $upper = strtoupper($normalizedKelas);

        if (str_contains($upper, 'PAUD') || str_contains($upper, 'TK') || str_contains($upper, 'BELUM')) {
            return 'Tidak/Belum Sekolah';
        }

        if (str_contains($upper, 'SD') || str_contains($upper, 'MI')) {
            return 'Belum Tamat SD/Sederajat';
        }

        if (str_contains($upper, 'SMP') || str_contains($upper, 'MTS') || str_contains($upper, 'SLTP')) {
            return 'Tamat SD/Sederajat';
        }

        if (
            str_contains($upper, 'SMA') ||
            str_contains($upper, 'SMK') ||
            str_contains($upper, 'MA') ||
            str_contains($upper, 'SLTA')
        ) {
            return 'SLTP/Sederajat';
        }

        if (str_contains($upper, 'KULIAH') || str_contains($upper, 'MAHASISWA') || str_contains($upper, 'SEMESTER')) {
            return 'SLTA/Sederajat';
        }

        return null;
    }

    public static function normalizePendidikan(
        ?string $value,
        ?string $kelasSekolah = null,
        ?string $tanggalLahir = null
    ): ?string {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        if (in_array($trimmed, self::PENDIDIKAN, true)) {
            return $trimmed;
        }

        $cleaned = str_replace('\\', '', $trimmed);
        $lower = strtolower(preg_replace('/\s+/', ' ', $cleaned) ?? $cleaned);
        $compact = str_replace([' ', '/', '-', '.'], '', $lower);

        // 1. Kasus ambigu dari data lama: "Sedang Bersekolah" / "Belum bekerja"
        if (in_array($lower, ['sedang bersekolah', 'belum bekerja'], true)) {
            $derived = self::derivePendidikanFromKelas($kelasSekolah);
            if ($derived !== null) {
                return $derived;
            }

            if ($tanggalLahir !== null && trim($tanggalLahir) !== '') {
                try {
                    if (Carbon::parse($tanggalLahir)->age < 6) {
                        return 'Tidak/Belum Sekolah';
                    }
                } catch (\Throwable) {
                    // Abaikan jika format tanggal tidak valid
                }
            }

            return null;
        }

        // 2. Tidak / Belum Sekolah (termasuk Sedang TK / Sedang PAUD)
        if (
            str_contains($lower, 'belum sekolah') ||
            str_contains($lower, 'blm sekolah') ||
            str_contains($lower, 'blum skolah') ||
            str_contains($lower, 'b. sekolah') ||
            str_contains($lower, 'tidak sekolah') ||
            str_contains($lower, 'tida sekolah') ||
            str_contains($lower, 'tidak bersekolah') ||
            str_contains($lower, 'belum bersekolah') ||
            str_contains($lower, 'tidak/belum') ||
            str_contains($lower, 'tidak /belum') ||
            str_contains($lower, 'belum/tidak') ||
            str_contains($lower, 'tdk/belum') ||
            str_contains($lower, 'sedang tk') ||
            str_contains($lower, 'sedang paud')
        ) {
            return 'Tidak/Belum Sekolah';
        }

        // 3. Status "Sedang ..." diturunkan ke jenjang terakhir yang sudah tamat (standar KK)
        if (str_contains($lower, 'sedang') || str_starts_with($lower, 'sdg ')) {
            if (
                str_contains($lower, 's1') ||
                str_contains($lower, 'kuliah') ||
                str_contains($lower, 'strata') ||
                str_contains($lower, 'diploma')
            ) {
                return 'SLTA/Sederajat';
            }

            if (str_contains($lower, 'slta') || str_contains($lower, 'sma') || str_contains($lower, 'smk')) {
                return 'SLTP/Sederajat';
            }

            if (str_contains($lower, 'sdltp') || str_contains($lower, 'sltp') || str_contains($lower, 'smp')) {
                return 'Tamat SD/Sederajat';
            }

            if (str_contains($lower, 'sd') || str_contains($lower, 'mi')) {
                return 'Belum Tamat SD/Sederajat';
            }
        }

        // 4. Tidak / Belum Tamat SD
        if (str_contains($lower, 'tidak tamat sd') || str_contains($lower, 'belum tamat sd')) {
            return 'Belum Tamat SD/Sederajat';
        }

        // 5. Strata III & II
        if (str_contains($lower, 'strata iii') || str_contains($lower, 'strata 3') || $compact === 's3' || $compact === 'tamats3') {
            return 'Strata III';
        }

        if (str_contains($lower, 'strata ii') || str_contains($lower, 'strata 2') || $compact === 's2' || $compact === 'tamats2') {
            return 'Strata II';
        }

        // 6. Diploma IV / Strata I
        if (
            str_contains($lower, 'diploma iv') ||
            str_contains($lower, 'strata i') ||
            str_contains($lower, 'strata 1') ||
            str_contains($lower, 'strata1') ||
            in_array($compact, ['s1', 'tamats1', 'd4', 'tamatd4'], true)
        ) {
            return 'Diploma IV/Strata I';
        }

        // 7. Diploma I/II (cek "diploma i/iii" & "diploma ii" sebelum "diploma iii")
        if (
            in_array($lower, ['diploma i/ii', 'diploma i/iii', 'diploma ii', 'diploma i', 'd1', 'd2', 'd1/d2'], true)
        ) {
            return 'Diploma I/II';
        }

        // 8. Akademi / Diploma III / Sarjana Muda
        if (
            str_contains($lower, 'diploma iii') ||
            str_contains($lower, 'sarjana muda') ||
            in_array($compact, ['d3', 'tamatd3'], true)
        ) {
            return 'Akademi/Diploma III/Sarjana Muda';
        }

        // 9. SLTA / SMA / SMK / MA
        if (str_contains($lower, 'slta') || str_contains($lower, 'sma') || str_contains($lower, 'smk')) {
            return 'SLTA/Sederajat';
        }

        // 10. SLTP / SMP / MTs
        if (str_contains($lower, 'sltp') || str_contains($lower, 'smp') || str_contains($lower, 'mts')) {
            return 'SLTP/Sederajat';
        }

        // 11. Tamat SD / SD
        if (
            str_contains($lower, 'tamat sd') ||
            str_contains($lower, 'tamat/sd') ||
            str_contains($lower, 'stamat sd') ||
            str_contains($lower, 'taat sd') ||
            str_contains($lower, 'tmat sd') ||
            $compact === 'sd'
        ) {
            return 'Tamat SD/Sederajat';
        }

        return $trimmed;
    }

    /**
     * Normalisasi typo dan singkatan yang jelas pada pekerjaan tanpa menghapus pekerjaan kustom yang sah.
     */
    public static function normalizePekerjaan(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        // Cocokkan case-insensitive terhadap daftar baku terlebih dahulu
        foreach (self::PEKERJAAN as $standard) {
            if (strcasecmp($trimmed, $standard) === 0) {
                return $standard;
            }
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        return match ($lower) {
            'tidak bekerja',
            'tidak/belum bekerja',
            'belum/tidak/ bekerja',
            'belum tidak bekerja',
            'b.bkrja',
            'blum bkerja',
            'blm bekerja' => 'Belum/Tidak Bekerja',

            'u r t',
            'urt',
            'irt',
            'ibu rumah tangga' => 'Mengurus Rumah Tangga',

            'pelajar',
            'pelajar mahasiswa',
            'pelajar / mahasiswa' => 'Pelajar/Mahasiswa',

            'petani',
            'petani/peekebun',
            'petani / pekebun' => 'Petani/Pekebun',

            'pegawai negeri sipil (pns)',
            'pegawai negeri sipil' => 'PNS',

            'honorer' => 'Karyawan Honorer',

            'gr.honor',
            'guru honor' => 'Guru',

            'supir' => 'Sopir',

            'perikanan' => 'Nelayan/Perikanan',

            'buruh tani perkebunan',
            'buruh tani' => 'Buruh Tani/Perkebunan',

            'buruh harian lepas' => 'Buruh Harian Lepas',

            'tni ad',
            'tni al',
            'tni au' => 'TNI',

            default => $trimmed,
        };
    }

    /**
     * Normalisasi kapitalisasi suku yang ada pada daftar standar, sambil menjaga suku kustom utuh.
     */
    public static function normalizeSuku(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        foreach (self::SUKU as $standard) {
            if (strcasecmp($trimmed, $standard) === 0) {
                return $standard;
            }
        }

        return $trimmed;
    }

    public static function normalizeJenisBpjs(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        // Bersihkan teks salah kolom dari data komoditas tanaman (contoh: "kelapa 70, salat 200, ...")
        if (
            str_contains($lower, 'kelapa') ||
            str_contains($lower, 'pisang') ||
            str_contains($lower, 'pohon')
        ) {
            return null;
        }

        if (
            in_array($lower, ['pemerintah', 'pemerintahan', 'pemrintah', 'pemerrintah', 'pmerintah', 'penerima', 'pbi'], true) ||
            str_contains($lower, 'pemerintah') ||
            str_contains($lower, 'pbi')
        ) {
            return 'Pemerintah';
        }

        if (str_contains($lower, 'ketenagakerjaan')) {
            return 'Ketenagakerjaan';
        }

        if ($lower === 'mandiri') {
            return 'Mandiri';
        }

        if (in_array($lower, ['tidak ada', 'tidak', 'belum ada', '-'], true)) {
            return 'Tidak Ada';
        }

        return $trimmed;
    }

    public static function normalizePesertaKipPip(?string $value): ?string
    {
        $trimmed = self::cleanString($value);
        if ($trimmed === null) {
            return null;
        }

        $lower = strtolower(preg_replace('/\s+/', ' ', $trimmed) ?? $trimmed);

        return match ($lower) {
            'pip' => 'PIP',
            'kip' => 'KIP',
            'kip kuliah' => 'KIP Kuliah',
            'tidak' => 'Tidak',
            default => $trimmed,
        };
    }

    private static function cleanString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        return $trimmed;
    }
}
