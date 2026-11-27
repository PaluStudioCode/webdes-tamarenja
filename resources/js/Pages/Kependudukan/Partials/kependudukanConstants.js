export const HUBUNGAN_OPTIONS = [
    { value: 'kepala_keluarga', label: 'Kepala Keluarga' },
    { value: 'istri', label: 'Istri' },
    { value: 'anak', label: 'Anak' },
    { value: 'cucu', label: 'Cucu' },
    { value: 'orang_tua', label: 'Orang Tua' },
    { value: 'kakek', label: 'Kakek' },
    { value: 'nenek', label: 'Nenek' },
    { value: 'famili_lain', label: 'Famili Lain' },
    { value: 'lainnya', label: 'Lainnya' },
];

export const HUBUNGAN_LABELS = {
    kepala_keluarga: 'Kepala Keluarga',
    istri: 'Istri',
    anak: 'Anak',
    cucu: 'Cucu',
    orang_tua: 'Orang Tua',
    kakek: 'Kakek',
    nenek: 'Nenek',
    famili_lain: 'Famili Lain',
    lainnya: 'Lainnya',
};

export const PERKAWINAN_LABELS = {
    belum_kawin: 'Belum Kawin',
    kawin: 'Kawin',
    cerai_hidup: 'Cerai Hidup',
    cerai_mati: 'Cerai Mati',
};

export const DTSEN_OPTIONS = [
    { value: 'dtsen_desil_1', label: 'Desil 1' },
    { value: 'dtsen_desil_2', label: 'Desil 2' },
    { value: 'dtsen_desil_3', label: 'Desil 3' },
    { value: 'dtsen_desil_4', label: 'Desil 4' },
    { value: 'dtsen_desil_5', label: 'Desil 5' },
    { value: 'non_prioritas', label: 'Desil 6-10' },
];

export const DTSEN_TABLE_LABELS = {
    dtsen_desil_1: 'Desil 1',
    dtsen_desil_2: 'Desil 2',
    dtsen_desil_3: 'Desil 3',
    dtsen_desil_3_4: 'Desil 3',
    dtsen_desil_4: 'Desil 4',
    dtsen_desil_5: 'Desil 5',
    non_prioritas: 'Desil 6-10',
    dtsen_desil_6_10: 'Desil 6-10',
};

export const SCHOOL_ELIGIBLE_HUBUNGAN = [
    'anak',
    'cucu',
    'famili_lain',
    'lainnya',
];

export function formatDtsenTableLabel(val) {
    const key = val || 'non_prioritas';
    return DTSEN_TABLE_LABELS[key] || '';
}

export function formatHubungan(val) {
    return HUBUNGAN_LABELS[val] || val || '-';
}

export function formatPerkawinan(val) {
    return PERKAWINAN_LABELS[val] || val || '-';
}

export function calculateAge(tanggalLahir) {
    if (!tanggalLahir) return null;
    const raw = String(tanggalLahir).trim();
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(raw);

    let birthYear;
    let birthMonth;
    let birthDay;
    if (match) {
        birthYear = parseInt(match[1], 10);
        birthMonth = parseInt(match[2], 10);
        birthDay = parseInt(match[3], 10);
    } else {
        const parsed = new Date(raw);
        if (isNaN(parsed.getTime())) return null;
        birthYear = parsed.getFullYear();
        birthMonth = parsed.getMonth() + 1;
        birthDay = parsed.getDate();
    }

    const today = new Date();
    const curYear = today.getFullYear();
    const curMonth = today.getMonth() + 1;
    const curDay = today.getDate();

    let years = curYear - birthYear;
    const mDiff = curMonth - birthMonth;
    if (mDiff < 0 || (mDiff === 0 && curDay < birthDay)) {
        years--;
    }

    if (years < 0) return null;
    if (years === 0) {
        let months = (curYear - birthYear) * 12 + (curMonth - birthMonth);
        if (curDay < birthDay) {
            months--;
        }
        return months > 0 ? `${months} Bulan` : '< 1 Bulan';
    }

    return `${years} Tahun`;
}

export function hasKkHousingOrAssets(row) {
    if (!row) return false;
    return Boolean(
        row.status_kepemilikan_rumah ||
            row.kondisi_rumah ||
            row.jenis_listrik ||
            row.kamar_mandi ||
            row.penghasilan_bulanan ||
            row.kepemilikan_usaha ||
            row.kepemilikan_hewan_ternak ||
            row.kepemilikan_kendaraan_elektronik ||
            row.kepemilikan_shml ||
            row.kepemilikan_tanah_bidang ||
            row.kepemilikan_tanah_sawah ||
            row.tanaman,
    );
}

export function isAnakBelumKawin(target) {
    return (
        SCHOOL_ELIGIBLE_HUBUNGAN.includes(target?.hubungan_keluarga) &&
        target?.status_perkawinan === 'belum_kawin'
    );
}

export function hasActiveKelasSekolah(target) {
    return (
        isAnakBelumKawin(target) &&
        Boolean(
            target?.kelas_sekolah &&
                String(target.kelas_sekolah).trim() !== '',
        )
    );
}

export function derivePendidikanFromKelas(kelasRaw) {
    const val = String(kelasRaw || '').trim().toUpperCase();
    if (!val) return '';
    if (val.includes('PAUD') || val.includes('TK') || val.includes('BELUM')) {
        return 'Tidak/Belum Sekolah';
    }
    if (val.includes('SD') || val.includes('MI')) {
        return 'Belum Tamat SD/Sederajat';
    }
    if (val.includes('SMP') || val.includes('MTS') || val.includes('SLTP')) {
        return 'Tamat SD/Sederajat';
    }
    if (
        val.includes('SMA') ||
        val.includes('SMK') ||
        val.includes('MA') ||
        val.includes('SLTA')
    ) {
        return 'SLTP/Sederajat';
    }
    return '';
}

export function normalizeMemberEducationFields(target) {
    if (!target) return;
    if (!isAnakBelumKawin(target)) {
        target.peserta_kip_pip = '';
        target.kelas_sekolah = '';
        return;
    }

    const derived = derivePendidikanFromKelas(target.kelas_sekolah);
    if (derived) {
        target.pendidikan = derived;
    }
}

export function handleHubunganKeluargaChange(target) {
    if (!target) return;
    if (SCHOOL_ELIGIBLE_HUBUNGAN.includes(target.hubungan_keluarga)) {
        target.status_perkawinan = 'belum_kawin';
    } else if (target.hubungan_keluarga === 'istri') {
        target.jenis_kelamin = 'P';
        target.status_perkawinan = 'kawin';
    } else if (target.hubungan_keluarga === 'nenek') {
        target.jenis_kelamin = 'P';
    } else if (target.hubungan_keluarga === 'kakek') {
        target.jenis_kelamin = 'L';
    }
    normalizeMemberEducationFields(target);
}

export function createEmptyKkMember(hubungan = 'kepala_keluarga') {
    return {
        nik: '',
        nama_lengkap: '',
        hubungan_keluarga: hubungan,
        jenis_kelamin:
            hubungan === 'istri' || hubungan === 'nenek' ? 'P' : 'L',
        tempat_lahir: '',
        tanggal_lahir: '',
        agama: 'Islam',
        suku: '',
        kewarganegaraan: 'WNI',
        status_perkawinan: SCHOOL_ELIGIBLE_HUBUNGAN.includes(hubungan)
            ? 'belum_kawin'
            : 'kawin',
        pendidikan: '',
        peserta_kip_pip: '',
        kelas_sekolah: '',
        pekerjaan: '',
        jenis_bpjs: '',
    };
}
