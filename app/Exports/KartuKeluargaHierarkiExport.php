<?php

namespace App\Exports;

use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
use App\Models\KartuKeluarga;
use App\Models\Penduduk;
use App\Models\ProfilDesa;
use App\Services\KependudukanService;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class KartuKeluargaHierarkiExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithEvents, WithTitle
{
    /** @var list<int> */
    protected array $kkHeaderRows = [];

    /** @var array<int, string> */
    protected array $kkMetaRows = [];

    /** @var list<int> */
    protected array $memberRows = [];

    /** @var list<int> */
    protected array $kepalaAktifRows = [];

    /** @var list<int> */
    protected array $emptyMemberRows = [];

    /** @var list<int> */
    protected array $nonAktifRows = [];

    /** @var list<int> */
    protected array $spacerRows = [];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        protected array $filters = []
    ) {}

    public function title(): string
    {
        return 'Laporan KK & Anggota';
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $this->kkHeaderRows = [];
        $this->kkMetaRows = [];
        $this->memberRows = [];
        $this->kepalaAktifRows = [];
        $this->emptyMemberRows = [];
        $this->nonAktifRows = [];
        $this->spacerRows = [];

        $service = app(KependudukanService::class);
        $normalizedKk = $service->normalizeKkFilters($this->filters);

        $kkQuery = KartuKeluarga::query()
            ->with([
                'penduduk' => fn ($q) => $q->orderByRaw("
                    CASE hubungan_keluarga
                        WHEN 'kepala_keluarga' THEN 1
                        WHEN 'istri' THEN 2
                        WHEN 'anak' THEN 3
                        WHEN 'cucu' THEN 4
                        WHEN 'orang_tua' THEN 5
                        WHEN 'kakek' THEN 6
                        WHEN 'nenek' THEN 7
                        WHEN 'famili_lain' THEN 8
                        ELSE 9
                    END ASC,
                    CASE WHEN status_kependudukan = 'aktif' THEN 0 ELSE 1 END ASC
                ")->orderBy('tanggal_lahir')->orderBy('nama_lengkap'),
            ]);

        $service->applyKkFilters($kkQuery, $normalizedKk, true);
        $kkList = $kkQuery->get();

        $totalKk = $kkList->count();
        $totalJiwa = 0;
        $totalAktif = 0;
        foreach ($kkList as $kk) {
            $totalJiwa += $kk->penduduk->count();
            $totalAktif += $kk->penduduk->filter(
                fn (Penduduk $p) => ($p->status_kependudukan instanceof StatusKependudukan
                    ? $p->status_kependudukan->value
                    : (string) $p->status_kependudukan) === StatusKependudukan::Aktif->value
            )->count();
        }

        $namaDesa = strtoupper(trim((string) (ProfilDesa::query()->value('nama_desa') ?? 'DESA TAMARENJA')));
        $printedAt = now()->format('d/m/Y H:i');
        $filterSummary = $this->buildFilterSummary($normalizedKk);

        $rows = [];
        // Baris 1–4: Kop Laporan
        $rows[] = $this->padRow(["DATA KARTU KELUARGA & ANGGOTA KELUARGA — {$namaDesa}"]);
        $rows[] = $this->padRow([sprintf(
            'Dicetak: %s  |  Total: %d KK (%d Jiwa; %d Aktif)',
            $printedAt,
            $totalKk,
            $totalJiwa,
            $totalAktif
        )]);
        $rows[] = $this->padRow([$filterSummary]);
        $rows[] = $this->padRow([]);

        // Baris 5: Header Kolom Tabel Anggota (14 Kolom: A–N)
        $rows[] = [
            'No',
            'NIK',
            'Nama Lengkap',
            'L/P',
            'Hubungan Keluarga',
            'Tempat, Tgl Lahir',
            'Usia',
            'Status Kawin',
            'Agama & Suku',
            'Pendidikan',
            'Pekerjaan',
            'BPJS',
            'KIP/PIP',
            'Status Warga',
        ];

        $today = Carbon::today();
        $kkIndex = 0;

        foreach ($kkList as $kk) {
            $kkIndex++;
            $members = $kk->penduduk;
            $aktifCount = $members->filter(
                fn (Penduduk $p) => ($p->status_kependudukan instanceof StatusKependudukan
                    ? $p->status_kependudukan->value
                    : (string) $p->status_kependudukan) === StatusKependudukan::Aktif->value
            )->count();

            $dtsenLabel = $this->formatDtsen($kk->status_kesejahteraan);
            $domisili = sprintf(
                '%s (RT %s / RW %s)',
                $kk->dusun ?: '-',
                $kk->rt ?: '001',
                $kk->rw ?: '001'
            );
            $alamatPart = $kk->alamat ? "  |  Alamat: {$kk->alamat}" : '';

            // Baris Header Blok KK
            $kkHeaderText = sprintf(
                'KK #%d  |  No. KK: %s  |  %s%s  |  DTSEN: %s  |  Anggota: %d Aktif / %d Total',
                $kkIndex,
                $kk->nomor_kk,
                $domisili,
                $alamatPart,
                $dtsenLabel,
                $aktifCount,
                $members->count()
            );
            $rows[] = $this->padRow([$kkHeaderText]);
            $this->kkHeaderRows[] = count($rows);

            // Baris Ringkasan Hunian & Aset KK (hanya jika ada minimal 1 item terisi)
            $housingSummary = $this->buildHousingAssetSummary($kk);
            if ($housingSummary !== '') {
                $metaText = "Hunian & Aset: {$housingSummary}";
                $rows[] = $this->padRow([$metaText]);
                $this->kkMetaRows[count($rows)] = $metaText;
            }

            // Baris Anggota Keluarga
            if ($members->isEmpty()) {
                $rows[] = $this->padRow(['(Belum ada anggota keluarga tercatat pada KK ini)']);
                $this->emptyMemberRows[] = count($rows);
            } else {
                $memberNo = 0;
                foreach ($members as $p) {
                    $memberNo++;
                    $statusVal = $p->status_kependudukan instanceof StatusKependudukan
                        ? $p->status_kependudukan->value
                        : (string) $p->status_kependudukan;
                    $statusLabel = $this->formatStatusWarga($statusVal);

                    $hubunganLabel = $this->formatHubungan((string) $p->hubungan_keluarga);
                    if (
                        in_array((string) $p->hubungan_keluarga, ['kepala_keluarga', 'istri'], true) &&
                        $statusVal !== StatusKependudukan::Aktif->value
                    ) {
                        $hubunganLabel .= ' (Non-Aktif)';
                    }

                    $ttl = trim((string) $p->tempat_lahir);
                    $tgl = $p->tanggal_lahir?->format('d-m-Y');
                    $ttlText = $ttl !== '' && $tgl ? "{$ttl}, {$tgl}" : ($ttl !== '' ? $ttl : ($tgl ?: '-'));

                    $agamaSuku = implode(' / ', array_filter([
                        trim((string) $p->agama),
                        trim((string) ($p->suku ?? '')),
                    ])) ?: '-';

                    $pendidikanText = trim((string) ($p->pendidikan ?? ''));
                    $kelasText = trim((string) ($p->kelas_sekolah ?? ''));
                    if ($kelasText !== '') {
                        $pendidikanText = $pendidikanText !== ''
                            ? "{$pendidikanText} (Kelas {$kelasText})"
                            : "Kelas {$kelasText}";
                    }
                    if ($pendidikanText === '') {
                        $pendidikanText = '-';
                    }

                    $bpjsRaw = trim((string) ($p->jenis_bpjs ?? ''));
                    $bpjsText = $bpjsRaw === 'Pemerintah'
                        ? 'Pemerintah (PBI)'
                        : ($bpjsRaw !== '' ? $bpjsRaw : '-');

                    $kipRaw = trim((string) ($p->peserta_kip_pip ?? ''));
                    $kipText = ($kipRaw !== '' && strtolower($kipRaw) !== 'tidak') ? $kipRaw : '-';

                    $rows[] = [
                        (string) $memberNo,
                        (string) $p->nik,
                        (string) $p->nama_lengkap,
                        (string) $p->jenis_kelamin,
                        $hubunganLabel,
                        $ttlText,
                        $this->formatUsia($p->tanggal_lahir, $today),
                        $this->formatPerkawinan((string) $p->status_perkawinan),
                        $agamaSuku,
                        $pendidikanText,
                        trim((string) ($p->pekerjaan ?? '')) ?: '-',
                        $bpjsText,
                        $kipText,
                        $statusLabel,
                    ];

                    $rowNum = count($rows);
                    $this->memberRows[] = $rowNum;

                    if ((string) $p->hubungan_keluarga === 'kepala_keluarga' && $statusVal === StatusKependudukan::Aktif->value) {
                        $this->kepalaAktifRows[] = $rowNum;
                    }

                    if ($statusVal !== StatusKependudukan::Aktif->value) {
                        $this->nonAktifRows[] = $rowNum;
                    }
                }
            }

            // Baris pemisah tipis antar blok KK
            $rows[] = $this->padRow([]);
            $this->spacerRows[] = count($rows);
        }

        if ($kkList->isEmpty()) {
            $rows[] = $this->padRow(['Tidak ada data Kartu Keluarga yang sesuai dengan filter yang dipilih.']);
            $this->emptyMemberRows[] = count($rows);
        }

        return $rows;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();

                // Lebar kolom terkalibrasi rapi untuk cetak Landscape A4
                $widths = [
                    'A' => 6,
                    'B' => 20,
                    'C' => 26,
                    'D' => 6,
                    'E' => 19,
                    'F' => 24,
                    'G' => 10,
                    'H' => 14,
                    'I' => 18,
                    'J' => 25,
                    'K' => 22,
                    'L' => 17,
                    'M' => 12,
                    'N' => 15,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                // Kop Laporan (Baris 1–3)
                $sheet->mergeCells('A1:N1');
                $sheet->mergeCells('A2:N2');
                $sheet->mergeCells('A3:N3');
                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->getRowDimension(2)->setRowHeight(18);
                $sheet->getRowDimension(3)->setRowHeight(16);
                $sheet->getRowDimension(4)->setRowHeight(8);

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '111827']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A2')->applyFromArray([
                    'font' => ['size' => 9.5, 'color' => ['rgb' => '374151']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle('A3')->applyFromArray([
                    'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '4B5563']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Header Kolom Tabel (Baris 5) — Gaya Formal Charcoal
                $sheet->getRowDimension(5)->setRowHeight(24);
                $sheet->getStyle('A5:N5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F2937']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1F2937']],
                    ],
                ]);

                // Baris Header Blok KK — Abu Formal Tegas
                foreach ($this->kkHeaderRows as $rowNum) {
                    $sheet->mergeCells("A{$rowNum}:N{$rowNum}");
                    $sheet->getRowDimension($rowNum)->setRowHeight(22);
                    $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => '111827']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E5E7EB']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
                        'borders' => [
                            'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '111827']],
                            'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                            'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                            'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '9CA3AF']],
                        ],
                    ]);
                }

                // Baris Ringkasan Hunian & Aset KK
                foreach ($this->kkMetaRows as $rowNum => $text) {
                    $sheet->mergeCells("A{$rowNum}:N{$rowNum}");
                    $estimatedLines = max(1, (int) ceil(mb_strlen($text) / 145));
                    $sheet->getRowDimension($rowNum)->setRowHeight($estimatedLines * 14 + 6);
                    $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray([
                        'font' => ['size' => 8.5, 'color' => ['rgb' => '374151']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F9FAFB']],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_LEFT,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                            'indent' => 1,
                        ],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                        ],
                    ]);
                }

                // Baris Anggota Keluarga
                foreach ($this->memberRows as $rowNum) {
                    $sheet->getRowDimension($rowNum)->setRowHeight(19);
                    $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray([
                        'font' => ['size' => 9, 'color' => ['rgb' => '111827']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                        ],
                    ]);

                    foreach (['A', 'D', 'G', 'H', 'L', 'M', 'N'] as $centerCol) {
                        $sheet->getStyle("{$centerCol}{$rowNum}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    foreach (['C', 'F', 'J', 'K'] as $wrapCol) {
                        $sheet->getStyle("{$wrapCol}{$rowNum}")
                            ->getAlignment()
                            ->setWrapText(true);
                    }
                }

                // Sorotan teks bold formal untuk Kepala Keluarga aktif
                foreach ($this->kepalaAktifRows as $rowNum) {
                    $sheet->getStyle("C{$rowNum}")->getFont()->setBold(true);
                    $sheet->getStyle("E{$rowNum}")->getFont()->setBold(true);
                }

                // Teks abu formal untuk warga non-aktif (pindah/meninggal)
                foreach ($this->nonAktifRows as $rowNum) {
                    $sheet->getStyle("N{$rowNum}")->applyFromArray([
                        'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '6B7280']],
                    ]);
                }

                // Baris KK kosong / tanpa hasil
                foreach ($this->emptyMemberRows as $rowNum) {
                    $sheet->mergeCells("A{$rowNum}:N{$rowNum}");
                    $sheet->getRowDimension($rowNum)->setRowHeight(20);
                    $sheet->getStyle("A{$rowNum}:N{$rowNum}")->applyFromArray([
                        'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '64748B']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
                        ],
                    ]);
                }

                // Baris pemisah tipis antar blok KK
                foreach ($this->spacerRows as $rowNum) {
                    $sheet->getRowDimension($rowNum)->setRowHeight(7);
                }

                // Freeze pane & pengaturan halaman cetak Landscape A4
                $sheet->freezePane('A6');
                $pageSetup = $sheet->getPageSetup();
                $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
                $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
                $pageSetup->setFitToPage(true);
                $pageSetup->setFitToWidth(1);
                $pageSetup->setFitToHeight(0);
                $pageSetup->setRowsToRepeatAtTopByStartAndEnd(5, 5);

                $margins = $sheet->getPageMargins();
                $margins->setTop(0.5);
                $margins->setBottom(0.5);
                $margins->setLeft(0.35);
                $margins->setRight(0.35);
            },
        ];
    }

    /**
     * @param  list<string>  $cells
     * @return list<string>
     */
    private function padRow(array $cells): array
    {
        return array_pad($cells, 14, '');
    }

    /**
     * @param  array<string, string>  $f
     */
    private function buildFilterSummary(array $f): string
    {
        $parts = [];
        if ($f['search'] !== '') {
            $parts[] = "Pencarian: \"{$f['search']}\"";
        }
        if ($f['dusun'] !== '') {
            $parts[] = "Dusun: {$f['dusun']}";
        }
        if ($f['status_kesejahteraan'] !== '') {
            $parts[] = 'DTSEN: '.$this->formatDtsen($f['status_kesejahteraan']);
        }
        if ($f['status_kepemilikan_rumah'] !== '') {
            $parts[] = 'Kepemilikan Rumah: '.match ($f['status_kepemilikan_rumah']) {
                'milik_sendiri' => 'Milik Sendiri',
                'menumpang' => 'Menumpang',
                'sewa_kontrak' => 'Sewa/Kontrak',
                'belum_terdata' => 'Belum Terdata',
                default => $f['status_kepemilikan_rumah'],
            };
        }
        if ($f['kondisi_rumah'] !== '') {
            $parts[] = 'Kondisi Rumah: '.match ($f['kondisi_rumah']) {
                'permanen' => 'Permanen',
                'semi_permanen' => 'Semi Permanen',
                'rumah_panggung' => 'Rumah Panggung',
                'rumah_kayu' => 'Rumah Kayu',
                'baik' => 'Baik (Data Lama)',
                'belum_terdata' => 'Belum Terdata',
                default => $f['kondisi_rumah'],
            };
        }
        if ($f['kamar_mandi'] !== '') {
            $parts[] = 'Kamar Mandi: '.match ($f['kamar_mandi']) {
                'ada' => 'Ada',
                'tidak_ada' => 'Tidak Ada',
                'belum_terdata' => 'Belum Terdata',
                default => $f['kamar_mandi'],
            };
        }
        if ($f['kepemilikan_usaha'] !== '') {
            $parts[] = 'Usaha UMKM: '.($f['kepemilikan_usaha'] === 'punya' ? 'Punya Usaha' : 'Tidak Punya Usaha');
        }
        if ($f['sort_kk'] !== '' && $f['sort_kk'] !== 'nomor_kk') {
            $parts[] = 'Urutkan: '.match ($f['sort_kk']) {
                'anggota_terbanyak' => 'Anggota Terbanyak',
                'anggota_tersedikit' => 'Anggota Tersedikit',
                'nama_kepala_asc' => 'Nama Kepala A–Z',
                'nama_kepala_desc' => 'Nama Kepala Z–A',
                default => $f['sort_kk'],
            };
        }

        return $parts === []
            ? 'Filter Aktif: Semua Kartu Keluarga (Urutkan: Nomor KK)'
            : 'Filter Aktif: '.implode(' • ', $parts);
    }

    private function buildHousingAssetSummary(KartuKeluarga $kk): string
    {
        $items = [];

        $rumahParts = array_filter([
            $this->cleanValue($kk->status_kepemilikan_rumah),
            $this->cleanValue($kk->kondisi_rumah),
        ]);
        if ($rumahParts !== []) {
            $items[] = 'Rumah: '.implode(' / ', $rumahParts);
        }

        $map = [
            'Listrik' => $kk->jenis_listrik,
            'Kamar Mandi' => $kk->kamar_mandi,
            'Penghasilan/Bln' => $kk->penghasilan_bulanan,
            'Usaha' => $kk->kepemilikan_usaha,
            'Ternak' => $kk->kepemilikan_hewan_ternak,
            'Kendaraan/Elektronik' => $kk->kepemilikan_kendaraan_elektronik,
            'SHML' => $kk->kepemilikan_shml,
            'Tanah Bidang' => $kk->kepemilikan_tanah_bidang,
            'Sawah' => $kk->kepemilikan_tanah_sawah,
            'Tanaman' => $kk->tanaman,
        ];

        foreach ($map as $label => $rawVal) {
            $val = $this->cleanValue($rawVal);
            if ($val !== null) {
                $items[] = "{$label}: {$val}";
            }
        }

        return implode(' • ', $items);
    }

    private function cleanValue(?string $value): ?string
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

    private function formatDtsen(mixed $raw): string
    {
        $val = $raw instanceof StatusKesejahteraan ? $raw->value : (string) $raw;

        return match ($val) {
            StatusKesejahteraan::DtsenDesil1->value => 'Desil 1',
            StatusKesejahteraan::DtsenDesil2->value => 'Desil 2',
            StatusKesejahteraan::DtsenDesil3->value, 'dtsen_desil_3_4' => 'Desil 3',
            StatusKesejahteraan::DtsenDesil4->value => 'Desil 4',
            StatusKesejahteraan::DtsenDesil5->value => 'Desil 5',
            default => 'Desil 6-10',
        };
    }

    private function formatStatusWarga(string $val): string
    {
        return match ($val) {
            StatusKependudukan::Aktif->value => 'Aktif',
            StatusKependudukan::PindahKeluar->value => 'Pindah Keluar',
            StatusKependudukan::MeninggalDunia->value => 'Meninggal Dunia',
            default => $val !== '' ? $val : 'Aktif',
        };
    }

    private function formatHubungan(string $val): string
    {
        return match ($val) {
            'kepala_keluarga' => 'Kepala Keluarga',
            'istri' => 'Istri',
            'anak' => 'Anak',
            'cucu' => 'Cucu',
            'orang_tua' => 'Orang Tua',
            'kakek' => 'Kakek',
            'nenek' => 'Nenek',
            'famili_lain' => 'Famili Lain',
            'lainnya' => 'Lainnya',
            default => $val !== '' ? $val : '-',
        };
    }

    private function formatPerkawinan(string $val): string
    {
        return match ($val) {
            'belum_kawin' => 'Belum Kawin',
            'kawin' => 'Kawin',
            'cerai_hidup' => 'Cerai Hidup',
            'cerai_mati' => 'Cerai Mati',
            default => $val !== '' ? $val : '-',
        };
    }

    private function formatUsia(?Carbon $dob, Carbon $today): string
    {
        if ($dob === null || $dob->greaterThan($today)) {
            return '-';
        }

        $years = (int) $dob->diffInYears($today);
        if ($years >= 1) {
            return "{$years} Thn";
        }

        $months = (int) $dob->diffInMonths($today);

        return $months > 0 ? "{$months} Bln" : '< 1 Bln';
    }
}
