<?php

namespace App\Exports;

use App\Models\ProfilDesa;
use App\Support\PendudukOptions;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PendudukTemplateExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithEvents, WithHeadings, WithStyles, WithTitle
{
    private const VALIDATION_MAX_ROW = 500;

    public function title(): string
    {
        return 'Template Penduduk SIAK';
    }

    /**
     * 17 kolom data utama standar Kartu Keluarga / KTP-el.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nomor KK',
            'Dusun',
            'RT',
            'RW',
            'Alamat',
            'NIK',
            'Nama Lengkap',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Jenis Kelamin',
            'Agama',
            'Pendidikan',
            'Pekerjaan',
            'Status Perkawinan',
            'Hubungan Keluarga',
            'Kategori DTSEN',
            'Status Warga',
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $dusunList = $this->resolveDusunList();
        $sampleDusun = $dusunList[0] ?? 'Dusun I';

        return [
            [
                '7203080101260001',
                $sampleDusun,
                '001',
                '001',
                'Jl. Trans Sulawesi No. 12',
                '7203081205850001',
                'Budi Santoso',
                'Donggala',
                '1985-05-12',
                'L',
                'Islam',
                'SLTA/Sederajat',
                'Petani/Pekebun',
                'Kawin',
                'Kepala Keluarga',
                'Desil 2',
                'Aktif',
            ],
            [
                '7203080101260001',
                $sampleDusun,
                '001',
                '001',
                'Jl. Trans Sulawesi No. 12',
                '7203085508880002',
                'Siti Rahmawati',
                'Palu',
                '1988-08-15',
                'P',
                'Islam',
                'SLTA/Sederajat',
                'Mengurus Rumah Tangga',
                'Kawin',
                'Istri',
                'Desil 2',
                'Aktif',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 10,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F2937'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = max(1, $sheet->getHighestRow());
                $highestCol = $sheet->getHighestColumn();

                // Lebar kolom proporsional untuk 17 kolom data utama (A–Q)
                $widths = [
                    'A' => 20, // Nomor KK
                    'B' => 22, // Dusun
                    'C' => 7,  // RT
                    'D' => 7,  // RW
                    'E' => 26, // Alamat
                    'F' => 20, // NIK
                    'G' => 24, // Nama Lengkap
                    'H' => 16, // Tempat Lahir
                    'I' => 14, // Tanggal Lahir
                    'J' => 14, // Jenis Kelamin
                    'K' => 16, // Agama
                    'L' => 26, // Pendidikan
                    'M' => 22, // Pekerjaan
                    'N' => 18, // Status Perkawinan
                    'O' => 18, // Hubungan Keluarga
                    'P' => 16, // Kategori DTSEN
                    'Q' => 16, // Status Warga
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getRowDimension(1)->setRowHeight(24);
                for ($r = 2; $r <= $highestRow; $r++) {
                    $sheet->getRowDimension($r)->setRowHeight(19);
                }
                $sheet->freezePane('A2');

                $sheet->getStyle("A1:{$highestCol}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D1D5DB'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle("A2:{$highestCol}{$highestRow}")->applyFromArray([
                    'font' => [
                        'size' => 9.5,
                        'color' => ['rgb' => '111827'],
                    ],
                ]);

                foreach (['C', 'D', 'I', 'J', 'P', 'Q'] as $col) {
                    $sheet->getStyle("{$col}1:{$col}{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                // Format Teks (@) untuk Nomor KK, RT, RW, dan NIK (baris 2..500) agar angka 16 digit & nol depan tidak berubah di Excel
                $maxRow = self::VALIDATION_MAX_ROW;
                foreach (['A', 'C', 'D', 'F'] as $textCol) {
                    $sheet->getStyle("{$textCol}2:{$textCol}{$maxRow}")
                        ->getNumberFormat()
                        ->setFormatCode(NumberFormat::FORMAT_TEXT);
                }

                // Dropdown Data Validation untuk 7 kolom baku + Dusun (bila tersedia & <= 255 karakter)
                $dusunList = $this->resolveDusunList();
                if ($dusunList !== []) {
                    $this->applyListValidation($sheet, 'B', $dusunList, DataValidation::STYLE_INFORMATION, 'Pilih Dusun');
                }

                $this->applyListValidation($sheet, 'J', ['L', 'P'], DataValidation::STYLE_WARNING, 'Pilih Jenis Kelamin');
                $this->applyListValidation($sheet, 'K', PendudukOptions::AGAMA, DataValidation::STYLE_WARNING, 'Pilih Agama');
                $this->applyListValidation($sheet, 'L', PendudukOptions::PENDIDIKAN, DataValidation::STYLE_WARNING, 'Pilih Pendidikan');
                $this->applyListValidation(
                    $sheet,
                    'N',
                    ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'],
                    DataValidation::STYLE_WARNING,
                    'Pilih Status Perkawinan'
                );
                $this->applyListValidation(
                    $sheet,
                    'O',
                    [
                        'Kepala Keluarga',
                        'Istri',
                        'Anak',
                        'Cucu',
                        'Orang Tua',
                        'Kakek',
                        'Nenek',
                        'Famili Lain',
                        'Lainnya',
                    ],
                    DataValidation::STYLE_WARNING,
                    'Pilih Hubungan Keluarga'
                );
                $this->applyListValidation(
                    $sheet,
                    'P',
                    ['Desil 1', 'Desil 2', 'Desil 3', 'Desil 4', 'Desil 5', 'Desil 6-10'],
                    DataValidation::STYLE_WARNING,
                    'Pilih Kategori DTSEN'
                );
                $this->applyListValidation(
                    $sheet,
                    'Q',
                    ['Aktif', 'Pindah Keluar', 'Meninggal Dunia'],
                    DataValidation::STYLE_WARNING,
                    'Pilih Status Warga'
                );
            },
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveDusunList(): array
    {
        try {
            $raw = ProfilDesa::query()->value('daftar_dusun');
            if (! is_array($raw)) {
                return [];
            }

            return array_values(array_unique(array_filter(
                array_map(fn ($d): string => trim((string) $d), $raw),
                fn (string $d): bool => $d !== ''
            )));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Terapkan dropdown inline Excel pada rentang baris 2..500 dengan penjagaan batas 255 karakter OOXML.
     *
     * @param  list<string>  $options
     */
    private function applyListValidation(
        Worksheet $sheet,
        string $column,
        array $options,
        string $errorStyle,
        string $promptTitle
    ): void {
        $sanitized = array_values(array_filter(
            array_map(fn (string $opt): string => str_replace(['"', ','], ['', ' '], trim($opt)), $options),
            fn (string $opt): bool => $opt !== ''
        ));

        if ($sanitized === []) {
            return;
        }

        $formula = '"'.implode(',', $sanitized).'"';
        if (mb_strlen($formula) > 255) {
            return;
        }

        $validation = $sheet->getCell("{$column}2")->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle($errorStyle);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(false);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setErrorTitle($promptTitle);
        $validation->setError('Pilih nilai yang tersedia pada daftar dropdown.');
        $validation->setFormula1($formula);
        $validation->setSqref("{$column}2:{$column}".self::VALIDATION_MAX_ROW);
    }
}
