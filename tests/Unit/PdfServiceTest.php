<?php

namespace Tests\Unit;

use App\Services\PdfService;
use Tests\TestCase;

class PdfServiceTest extends TestCase
{
    public function test_f4_paper_dimensions(): void
    {
        $dimensions = PdfService::f4Paper();

        $this->assertCount(4, $dimensions);
        $this->assertEquals(0, $dimensions[0]);
        $this->assertEquals(0, $dimensions[1]);
        $this->assertEquals(609.45, $dimensions[2]);
        $this->assertEquals(935.43, $dimensions[3]);
    }

    public function test_creates_f4_pdf_in_portrait(): void
    {
        $pdf = PdfService::createF4FromHtml('<h1>Surat Keterangan Desa</h1>', 'portrait');
        $output = $pdf->output();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_creates_f4_pdf_in_landscape(): void
    {
        $pdf = PdfService::createF4FromHtml('<h1>Laporan Rekapitulasi Pembangunan</h1>', 'landscape');
        $output = $pdf->output();

        $this->assertNotEmpty($output);
        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_create_f4_pdf_respects_explicit_null_logo_keys(): void
    {
        $pdf = PdfService::createF4Pdf('pdf.agenda-surat-masuk', [
            'tahun' => 2026,
            'periodeTahun' => '1 Januari 2026 s/d 31 Desember 2026',
            'suratMasukList' => collect(),
            'profilDesa' => null,
            'logoBase64' => null,
            'logoKabupatenBase64' => null,
        ], 'landscape');

        $output = $pdf->output();
        $this->assertNotEmpty($output);
        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_resolve_single_kop_logo_data_returns_only_selected_logo(): void
    {
        $kabData = PdfService::resolveSingleKopLogoData(null, 'kabupaten');
        $this->assertSame('kabupaten', $kabData['opsiLogoKop']);
        $this->assertNotNull($kabData['logoKabupatenBase64']);
        $this->assertNull($kabData['logoBase64']);

        $garudaData = PdfService::resolveSingleKopLogoData(null, 'garuda');
        $this->assertSame('garuda', $garudaData['opsiLogoKop']);
        $this->assertNull($garudaData['logoKabupatenBase64']);
        $this->assertNotNull($garudaData['logoBase64']);

        $fallbackData = PdfService::resolveSingleKopLogoData(null, 'tidak_valid');
        $this->assertSame('kabupaten', $fallbackData['opsiLogoKop']);
        $this->assertNotNull($fallbackData['logoKabupatenBase64']);
        $this->assertNull($fallbackData['logoBase64']);
    }
}
