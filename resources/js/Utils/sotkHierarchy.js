// Pemetaan tunggal hierarki SOTK Permendagri No. 84/2015 yang dipakai bersama
// antara halaman publik Beranda (/#sotk) dan halaman panel admin (/panel/pengaturan/sotk).

export const SOTK_SLOT_META = {
    kades: {
        key: 'kades',
        label: 'Kepala Desa',
        position: 'Puncak Bagan (Poros Tengah)',
        color: 'blue',
        showNipOnPublic: true,
        isWarning: false,
    },
    sekdes: {
        key: 'sekdes',
        label: 'Sekretaris Desa',
        position: 'Poros Tengah (Bawah Kades)',
        color: 'blue',
        showNipOnPublic: true,
        isWarning: false,
    },
    bpd_leader: {
        key: 'bpd_leader',
        label: 'Ketua BPD',
        position: 'Sayap Kanan (Pimpinan BPD)',
        color: 'slate',
        showNipOnPublic: true,
        isWarning: false,
    },
    bpd_anggota: {
        key: 'bpd_anggota',
        label: 'Turunan BPD',
        position: 'Sayap Kanan (Bawah Ketua BPD)',
        color: 'slate',
        showNipOnPublic: false,
        isWarning: false,
    },
    kaur: {
        key: 'kaur',
        label: 'Kepala Urusan (Kaur)',
        position: 'Baris 2 — Sekretariat',
        color: 'emerald',
        showNipOnPublic: false,
        isWarning: false,
    },
    kasi: {
        key: 'kasi',
        label: 'Kepala Seksi (Kasi)',
        position: 'Baris 3 — Pelaksana Teknis',
        color: 'emerald',
        showNipOnPublic: false,
        isWarning: false,
    },
    kadus: {
        key: 'kadus',
        label: 'Kepala Dusun (Kadus)',
        position: 'Baris 4 — Kewilayahan',
        color: 'emerald',
        showNipOnPublic: false,
        isWarning: false,
    },
    staf_lain: {
        key: 'staf_lain',
        label: 'Staf Pendukung',
        position: 'Baris 5 — Kartu Teks (Tanpa Foto)',
        color: 'amber',
        showNipOnPublic: false,
        isWarning: true,
    },
    hidden: {
        key: 'hidden',
        label: 'Disembunyikan',
        position: 'Tidak tayang di halaman publik',
        color: 'slate',
        showNipOnPublic: false,
        isWarning: false,
    },
};

function sortByUrutan(list) {
    return [...(list || [])].sort((a, b) => {
        const urutanDiff = Number(a?.urutan ?? 0) - Number(b?.urutan ?? 0);
        if (urutanDiff !== 0) {
            return urutanDiff;
        }
        return Number(a?.id ?? 0) - Number(b?.id ?? 0);
    });
}

function isKadesCandidate(person) {
    return (
        person?.kelompok_sotk === 'pimpinan' ||
        (Boolean(person?.jabatan) && /kepala desa|kades/i.test(person.jabatan))
    );
}

function isSekdesCandidate(person) {
    return Boolean(person?.jabatan) && /sekretaris desa|sekdes/i.test(person.jabatan);
}

function isPrimaryBpdLeaderCandidate(person) {
    return (
        Boolean(person?.jabatan) &&
        /ketua/i.test(person.jabatan) &&
        !/wakil/i.test(person.jabatan)
    );
}

/**
 * Bangun struktur pohon SOTK publik dari daftar pemerintah & BPD aktif.
 */
export function buildSotkHierarchy(pemerintahList = [], bpdList = []) {
    const pemerintah = sortByUrutan(
        (pemerintahList || []).filter((p) => p && p.is_aktif !== false),
    );
    const bpd = sortByUrutan(
        (bpdList || []).filter((p) => p && p.is_aktif !== false),
    );

    const kades = pemerintah.find((p) => isKadesCandidate(p)) || null;

    const bpdLeader =
        bpd.find((p) => isPrimaryBpdLeaderCandidate(p)) ||
        bpd.find((p) => p.jabatan && /ketua/i.test(p.jabatan)) ||
        bpd[0] ||
        null;

    const bpdAnggotaList = bpd.filter((p) => p.id !== bpdLeader?.id);

    const sekdes =
        pemerintah.find(
            (p) => p.id !== kades?.id && isSekdesCandidate(p),
        ) || null;

    const kaurList = pemerintah.filter(
        (p) =>
            p.id !== kades?.id &&
            p.id !== sekdes?.id &&
            (p.kelompok_sotk === 'sekretariat' ||
                (p.jabatan && /kaur|urusan/i.test(p.jabatan))),
    );

    const kaurIds = new Set(kaurList.map((p) => p.id));

    const kasiList = pemerintah.filter(
        (p) =>
            p.id !== kades?.id &&
            p.id !== sekdes?.id &&
            !kaurIds.has(p.id) &&
            (p.kelompok_sotk === 'pelaksana_teknis' ||
                (p.jabatan && /kasi|seksi/i.test(p.jabatan))),
    );

    const kasiIds = new Set(kasiList.map((p) => p.id));

    const kadusList = pemerintah.filter(
        (p) =>
            p.id !== kades?.id &&
            p.id !== sekdes?.id &&
            !kaurIds.has(p.id) &&
            !kasiIds.has(p.id) &&
            (p.kelompok_sotk === 'kewilayahan_dusun' ||
                (p.jabatan && /kadus|dusun/i.test(p.jabatan))),
    );

    const kadusIds = new Set(kadusList.map((p) => p.id));

    const stafLainList = pemerintah.filter(
        (p) =>
            p.id !== kades?.id &&
            p.id !== sekdes?.id &&
            !kaurIds.has(p.id) &&
            !kasiIds.has(p.id) &&
            !kadusIds.has(p.id),
    );

    const hasAny = Boolean(
        kades ||
            sekdes ||
            bpdLeader ||
            kaurList.length ||
            kasiList.length ||
            kadusList.length ||
            stafLainList.length,
    );

    return {
        kades,
        bpdLeader,
        bpdAnggotaList,
        sekdes,
        kaurList,
        kasiList,
        kadusList,
        stafLainList,
        hasAny,
    };
}

/**
 * Bangun struktur pohon SOTK dari daftar gabungan (pemerintah + BPD).
 */
export function buildSotkHierarchyFromAll(allList = []) {
    const active = (allList || []).filter((p) => p && p.is_aktif !== false);
    const pemerintah = active.filter((p) => p.kelompok_sotk !== 'bpd');
    const bpd = active.filter((p) => p.kelompok_sotk === 'bpd');
    return buildSotkHierarchy(pemerintah, bpd);
}

/**
 * Tentukan slot posisi publik persis untuk satu baris data perangkat.
 */
export function resolveSotkSlot(person, hierarchy) {
    if (!person || person.is_aktif === false) {
        return { ...SOTK_SLOT_META.hidden, warningText: null };
    }

    if (hierarchy.kades?.id === person.id) {
        return { ...SOTK_SLOT_META.kades, warningText: null };
    }
    if (hierarchy.sekdes?.id === person.id) {
        return { ...SOTK_SLOT_META.sekdes, warningText: null };
    }
    if (hierarchy.bpdLeader?.id === person.id) {
        return { ...SOTK_SLOT_META.bpd_leader, warningText: null };
    }
    if (hierarchy.bpdAnggotaList.some((p) => p.id === person.id)) {
        return { ...SOTK_SLOT_META.bpd_anggota, warningText: null };
    }
    if (hierarchy.kaurList.some((p) => p.id === person.id)) {
        return { ...SOTK_SLOT_META.kaur, warningText: null };
    }
    if (hierarchy.kasiList.some((p) => p.id === person.id)) {
        return { ...SOTK_SLOT_META.kasi, warningText: null };
    }
    if (hierarchy.kadusList.some((p) => p.id === person.id)) {
        return { ...SOTK_SLOT_META.kadus, warningText: null };
    }

    let warningText = 'Tampil sebagai kartu teks tanpa foto di baris bawah.';
    if (person.kelompok_sotk === 'pimpinan' && hierarchy.kades) {
        warningText = `Slot Kepala Desa sudah diisi oleh ${hierarchy.kades.nama_lengkap} (#${hierarchy.kades.urutan}).`;
    }

    return { ...SOTK_SLOT_META.staf_lain, warningText };
}

/**
 * Prediksi posisi publik + peringatan bentrok slot untuk input modal sebelum disimpan.
 */
export function predictDraftSlot(draft, allActiveList = [], editingId = null) {
    if (!draft?.is_aktif) {
        return {
            slot: { ...SOTK_SLOT_META.hidden, warningText: null },
            conflictWarning: null,
        };
    }

    const DRAFT_ID = editingId ?? -999999;
    const simulatedRow = {
        id: DRAFT_ID,
        nama_lengkap: draft.nama_lengkap || 'Perangkat Baru',
        jabatan: draft.jabatan || '',
        kelompok_sotk: draft.kelompok_sotk || 'sekretariat',
        urutan: Number(draft.urutan ?? 1),
        is_aktif: true,
    };

    const others = (allActiveList || []).filter(
        (p) => p && p.is_aktif !== false && p.id !== editingId,
    );
    const existingHierarchy = buildSotkHierarchyFromAll(others);
    const simulatedHierarchy = buildSotkHierarchyFromAll([
        ...others,
        simulatedRow,
    ]);
    const slot = resolveSotkSlot(simulatedRow, simulatedHierarchy);

    let conflictWarning = null;

    // 1. Peringatan slot tunggal Kepala Desa
    if (
        simulatedRow.kelompok_sotk !== 'bpd' &&
        isKadesCandidate(simulatedRow) &&
        existingHierarchy.kades
    ) {
        if (slot.key === 'kades') {
            conflictWarning = `Urutan #${simulatedRow.urutan} lebih kecil dari ${existingHierarchy.kades.nama_lengkap} (#${existingHierarchy.kades.urutan}), sehingga akan menggantikan puncak bagan Kepala Desa.`;
        } else {
            conflictWarning = `Slot Kepala Desa sudah diisi oleh ${existingHierarchy.kades.nama_lengkap} (#${existingHierarchy.kades.urutan}). Data ini akan turun ke Staf Pendukung (tanpa foto).`;
        }
    }
    // 2. Peringatan slot tunggal Sekretaris Desa
    else if (
        simulatedRow.kelompok_sotk !== 'bpd' &&
        isSekdesCandidate(simulatedRow) &&
        existingHierarchy.sekdes
    ) {
        if (slot.key === 'sekdes') {
            conflictWarning = `Urutan #${simulatedRow.urutan} lebih kecil dari ${existingHierarchy.sekdes.nama_lengkap} (#${existingHierarchy.sekdes.urutan}), sehingga akan mengambil posisi Poros Tengah Sekretaris Desa.`;
        } else {
            conflictWarning = `Slot Sekretaris Desa sudah diisi oleh ${existingHierarchy.sekdes.nama_lengkap} (#${existingHierarchy.sekdes.urutan}). Data ini akan masuk ke baris Kepala Urusan (Kaur).`;
        }
    }
    // 3. Tip penulisan jabatan "Sekretaris" pada kelompok sekretariat agar tidak salah slot
    else if (
        simulatedRow.kelompok_sotk === 'sekretariat' &&
        /\bsekretaris\b/i.test(simulatedRow.jabatan) &&
        !isSekdesCandidate(simulatedRow)
    ) {
        conflictWarning =
            'Jika yang dimaksud adalah posisi Poros Tengah Sekretaris Desa, tuliskan jabatan "Sekretaris Desa". Teks saat ini akan masuk ke baris Kepala Urusan (Kaur).';
    }
    // 4. Peringatan slot tunggal Ketua BPD
    else if (
        simulatedRow.kelompok_sotk === 'bpd' &&
        isPrimaryBpdLeaderCandidate(simulatedRow) &&
        existingHierarchy.bpdLeader &&
        isPrimaryBpdLeaderCandidate(existingHierarchy.bpdLeader)
    ) {
        if (slot.key === 'bpd_leader') {
            conflictWarning = `Urutan #${simulatedRow.urutan} lebih kecil dari ${existingHierarchy.bpdLeader.nama_lengkap} (#${existingHierarchy.bpdLeader.urutan}), sehingga akan tampil sebagai Ketua BPD di atas.`;
        } else {
            conflictWarning = `Slot Ketua BPD sudah diisi oleh ${existingHierarchy.bpdLeader.nama_lengkap} (#${existingHierarchy.bpdLeader.urutan}). Data ini akan tampil di baris Turunan BPD.`;
        }
    }

    return { slot, conflictWarning };
}

/**
 * Daftar pilihan cepat jabatan resmi sesuai Permendagri 84/2015 dan daftar dusun desa.
 */
export function buildJabatanPresets(kelompokSotk, daftarDusun = []) {
    switch (kelompokSotk) {
        case 'pimpinan':
            return ['Kepala Desa'];
        case 'sekretariat':
            return [
                'Sekretaris Desa',
                'Kepala Urusan Keuangan',
                'Kepala Urusan Tata Usaha dan Umum',
                'Kepala Urusan Perencanaan',
            ];
        case 'pelaksana_teknis':
            return [
                'Kepala Seksi Pemerintahan',
                'Kepala Seksi Kesejahteraan',
                'Kepala Seksi Pelayanan',
            ];
        case 'kewilayahan_dusun': {
            const dusunList = Array.isArray(daftarDusun) ? daftarDusun : [];
            if (dusunList.length > 0) {
                return dusunList.map((dusun) => {
                    const clean = String(dusun || '').trim();
                    const shortDusun = clean.replace(/\s*\([^)]*\)\s*$/, '').trim();
                    return /^kepala\s+/i.test(shortDusun)
                        ? shortDusun
                        : `Kepala ${shortDusun}`;
                });
            }
            return ['Kepala Dusun I', 'Kepala Dusun II', 'Kepala Dusun III'];
        }
        case 'bpd':
            return [
                'Ketua BPD',
                'Wakil Ketua BPD',
                'Sekretaris BPD',
                'Anggota BPD',
            ];
        default:
            return [];
    }
}
