<?php

namespace App\Exports;

use App\Enums\StatusKependudukan;
use App\Enums\StatusKesejahteraan;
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

class IndividuDaftarExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithEvents, WithTitle
{
    protected int $lastDataRow = 5;

    /** @var list<int> */
    protected array $nonAktifRows = [];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        protected array $filters = []
    ) {}

    public function title(): string
    {
        return 'Daftar Individu';
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $this->lastDataRow = 5;
        $this->nonAktifRows = [];

        $service = app(KependudukanService::class);
        $normalized = $service->normalizeIndividuFilters($this->filters);

        $query = Penduduk::query()->with('kartuKeluarga');
        $service->applyIndividuFilters($query, $normalized, true);
        $people = $query->get();

        $total = $people->count();
        $totalL = $people->where('jenis_kelamin', 'L')->count();
        $totalP = $people->where('jenis_kelamin', 'P')->count();

        $namaDesa = strtoupper(trim((string) (ProfilDesa::query()->value('nama_desa') ?? 'DESA TAMARENJA')));
        $printedAt = now()->format('d/m/Y H:i');

        $rows = [];
        // Baris 1–4: Kop Laporan
        $rows[] = $this->padRow(["DAFTAR DATA PENDUDUK INDIVIDU — {$namaDesa}"]);
        $rows[] = $this->padRow([sprintf(
            'Dicetak: %s  |  Total: %d Jiwa (%d Laki-laki, %d Perempuan)',
            $printedAt,
            $total,
            $totalL,
            $totalP
        )]);
        $rows[] = $this->padRow([$this->buildFilterSummary($normalized)]);
        $rows[] = $this->padRow([]);

        // Baris 5: Header 17 Kolom Ramping (A–Q)
        $rows[] = [
            'No',
            'NIK',
            'Nama Lengkap',
            'L/P',
            'Tempat, Tgl Lahir',
            'Usia',
            'Nomor KK',
            'Dusun (RT/RW)',
            'Hubungan Keluarga',
            'Status Perkawinan',
            'Agama & Suku',
            'Pendidikan',
            'Pekerjaan',
            'BPJS',
            'KIP/PIP',
            'Kategori DTSEN',
            'Status Warga',
        ];

        $today = Carbon::today();
        $no = 0;

        foreach ($people as $p) {
            $no++;
            $kk = $p->kartuKeluarga;
            $statusVal = $p->status_kependudukan instanceof StatusKependudukan
                ? $p->status_kependudukan->value
                : (string) $p->status_kependudukan;

            $dtsenRaw = $kk?->status_kesejahteraan ?? $p->status_kesejahteraan;
            $dtsenVal = $dtsenRaw instanceof StatusKesejahteraan ? $dtsenRaw->value : (string) $dtsenRaw;
            $dtsenLabel = $this->formatDtsen($dtsenVal);

            $ttl = trim((string) $p->tempat_lahir);
            $tgl = $p->tanggal_lahir?->format('d-m-Y');
            $ttlText = $ttl !== '' && $tgl ? "{$ttl}, {$tgl}" : ($ttl !== '' ? $ttl : ($tgl ?: '-'));

            $dusunText = $kk
                ? sprintf('%s (RT %s / RW %s)', $kk->dusun ?: '-', $kk->rt ?: '001', $kk->rw ?: '001')
                : '-';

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
            $hasActiveKip = $kipRaw !== '' && strtolower($kipRaw) !== 'tidak';
            $kipText = $hasActiveKip ? $kipRaw : '-';

            $rows[] = [
                (string) $no,
                (string) $p->nik,
                (string) $p->nama_lengkap,
                (string) $p->jenis_kelamin,
                $ttlText,
                $this->formatUsia($p->tanggal_lahir, $today),
                (string) ($kk?->nomor_kk ?? '-'),
                $dusunText,
                $this->formatHubungan((string) $p->hubungan_keluarga),
                $this->formatPerkawinan((string) $p->status_perkawinan),
                $agamaSuku,
                $pendidikanText,
                trim((string) ($p->pekerjaan ?? '')) ?: '-',
                $bpjsText,
                $kipText,
                $dtsenLabel,
                $this->formatStatusWarga($statusVal),
            ];

            $rowNum = count($rows);
            $this->lastDataRow = $rowNum;

            if ($statusVal !== StatusKependudukan::Aktif->value) {
                $this->nonAktifRows[] = $rowNum;
            }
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

                $widths = [
                    'A' => 6,
                    'B' => 20,
                    'C' => 25,
                    'D' => 6,
                    'E' => 23,
                    'F' => 10,
                    'G' => 20,
                    'H' => 24,
                    'I' => 17,
                    'J' => 15,
                    'K' => 17,
                    'L' => 24,
                    'M' => 21,
                    'N' => 17,
                    'O' => 12,
                    'P' => 13,
                    'Q' => 15,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                // Kop Laporan (Baris 1–3)
                $sheet->mergeCells('A1:Q1');
                $sheet->mergeCells('A2:Q2');
                $sheet->mergeCells('A3:Q3');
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

                // Header Kolom (Baris 5) — Gaya Formal Charcoal
                $sheet->getRowDimension(5)->setRowHeight(24);
                $sheet->getStyle('A5:Q5')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 9.5, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F2937']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '1F2937']],
                    ],
                ]);

                if ($this->lastDataRow > 5) {
                    $sheet->getStyle("A6:Q{$this->lastDataRow}")->applyFromArray([
                        'font' => ['size' => 9, 'color' => ['rgb' => '111827']],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                        'borders' => [
                            'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D1D5DB']],
                        ],
                    ]);

                    for ($rowNum = 6; $rowNum <= $this->lastDataRow; $rowNum++) {
                        $sheet->getRowDimension($rowNum)->setRowHeight(19);
                        if ($rowNum % 2 === 1) {
                            $sheet->getStyle("A{$rowNum}:Q{$rowNum}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F9FAFB');
                        }
                    }

                    foreach ($this->nonAktifRows as $rowNum) {
                        $sheet->getStyle("Q{$rowNum}")->applyFromArray([
                            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '6B7280']],
                        ]);
                    }

                    foreach (['A', 'D', 'F', 'J', 'N', 'O', 'P', 'Q'] as $centerCol) {
                        $sheet->getStyle("{$centerCol}6:{$centerCol}{$this->lastDataRow}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }
                    foreach (['C', 'E', 'H', 'L', 'M'] as $wrapCol) {
                        $sheet->getStyle("{$wrapCol}6:{$wrapCol}{$this->lastDataRow}")
                            ->getAlignment()
                            ->setWrapText(true);
                    }
                }

                // AutoFilter, Freeze Pane, & Page Setup Landscape A4
                $sheet->setAutoFilter("A5:Q{$this->lastDataRow}");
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
        return array_pad($cells, 17, '');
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
        if ($f['status_kependudukan'] !== '') {
            $parts[] = 'Status Warga: '.$this->formatStatusWarga($f['status_kependudukan']);
        }
        if ($f['jenis_kelamin'] !== '') {
            $parts[] = 'JK: '.($f['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki');
        }
        if ($f['status_kesejahteraan'] !== '') {
            $parts[] = 'DTSEN: '.$this->formatDtsen($f['status_kesejahteraan']);
        }
        if ($f['hubungan_keluarga'] !== '') {
            $parts[] = 'Hubungan: '.$this->formatHubungan($f['hubungan_keluarga']);
        }
        if ($f['usia_min'] !== '' || $f['usia_max'] !== '') {
            $min = $f['usia_min'] !== '' ? $f['usia_min'] : '0';
            $max = $f['usia_max'] !== '' ? $f['usia_max'] : '∞';
            $parts[] = "Usia: {$min}–{$max} Thn";
        }
        if ($f['status_perkawinan'] !== '') {
            $parts[] = 'Perkawinan: '.$this->formatPerkawinan($f['status_perkawinan']);
        }
        if ($f['jenis_bpjs'] !== '') {
            $parts[] = 'BPJS: '.match ($f['jenis_bpjs']) {
                'pemerintah' => 'Pemerintah (PBI)',
                'mandiri' => 'Mandiri',
                'ketenagakerjaan' => 'Ketenagakerjaan',
                'tidak_ada' => 'Tidak Ada / Belum Terdata',
                default => $f['jenis_bpjs'],
            };
        }
        if ($f['peserta_kip_pip'] !== '') {
            $parts[] = 'KIP/PIP: '.match ($f['peserta_kip_pip']) {
                'pip' => 'PIP',
                'kip' => 'KIP / KIP Kuliah',
                'tidak' => 'Tidak / Belum Menerima',
                default => $f['peserta_kip_pip'],
            };
        }
        if ($f['sort'] !== '' && $f['sort'] !== 'nama_asc') {
            $parts[] = 'Urutkan: '.match ($f['sort']) {
                'nama_desc' => 'Nama Z–A',
                'usia_termuda' => 'Usia Termuda',
                'usia_tertua' => 'Usia Tertua',
                default => $f['sort'],
            };
        }

        return $parts === []
            ? 'Filter Aktif: Semua Data Individu (Urutkan: Nama A–Z)'
            : 'Filter Aktif: '.implode(' • ', $parts);
    }

    private function formatDtsen(string $val): string
    {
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
