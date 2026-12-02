<?php

namespace Database\Seeders;

use App\Enums\StatusTagihanLangganan;
use App\Models\TagihanLangganan;
use App\Services\BillingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class BillingPembayaranLunasSeeder extends Seeder
{
    /**
     * Seeder khusus production untuk mencatat pembayaran langganan tahunan LUNAS
     * pada tanggal 26 November 2026 (masa aktif 26 Nov 2026 s.d. 25 Nov 2027)
     * beserta berkas gambar bukti transfer yang digenerate otomatis ke disk private.
     *
     * Jalankan di production:
     *   php artisan db:seed --class=BillingPembayaranLunasSeeder --force
     */
    public function run(): void
    {
        $service = app(BillingService::class);

        $owner = $service->ensureOwnerAccount();
        $subscription = $service->getOrCreateSubscription();

        $tanggalBayar = Carbon::create(2026, 11, 26, 10, 30, 0);
        $periodeMulai = $tanggalBayar->copy()->startOfDay();
        $periodeSelesai = $periodeMulai->copy()->addYear()->subDay(); // 2027-11-25
        $jatuhTempo = $periodeMulai->copy()->addDays(14); // 2026-12-10
        $nomorInvoice = 'INV-TMR-2026-001';
        $nominal = (int) config('billing.default_annual_fee', 2500000);
        $rincianBiaya = config('billing.default_breakdown', []);

        // Generate gambar bukti transfer PNG otomatis dan simpan di storage private
        $proofPath = "billing/bukti/2026/bukti-transfer-{$nomorInvoice}.png";
        $proofBinary = $this->generateProofReceiptPng([
            'nomor_invoice' => $nomorInvoice,
            'tanggal' => '26 November 2026, 10:15 WITA',
            'pengirim' => 'Pemerintah Desa Tamarenja',
            'bank_asal' => 'BNI',
            'bank_tujuan' => (string) $subscription->nama_bank,
            'rekening_tujuan' => (string) $subscription->nomor_rekening,
            'atas_nama' => (string) $subscription->atas_nama_rekening,
            'nominal' => 'Rp '.number_format($nominal, 0, ',', '.'),
            'periode' => '26 Nov 2026 s.d. 25 Nov 2027',
            'pengelola' => (string) ($subscription->nama_pengelola ?: 'PaluStudioCode'),
        ]);

        Storage::disk('private')->put($proofPath, $proofBinary);

        // Pastikan konfigurasi langganan aktif 1 tahun (26 Nov 2026 - 25 Nov 2027)
        $subscription->update([
            'nominal_tahunan' => $nominal,
            'rincian_biaya_default' => $rincianBiaya,
            'nama_pengelola' => $subscription->nama_pengelola ?: (string) config('billing.owner_name', 'PaluStudioCode'),
            'berlaku_mulai' => $periodeMulai->format('Y-m-d'),
            'berlaku_sampai' => $periodeSelesai->format('Y-m-d'),
            'is_ditangguhkan' => false,
        ]);

        // Buat atau perbarui invoice INV-TMR-2026-001 secara idempoten menjadi LUNAS
        $invoice = TagihanLangganan::query()->updateOrCreate(
            ['nomor_invoice' => $nomorInvoice],
            [
                'tahun_periode' => 2026,
                'judul_tagihan' => 'Langganan Website Desa Tamarenja Periode 2026/2027',
                'periode_mulai' => $periodeMulai->format('Y-m-d'),
                'periode_selesai' => $periodeSelesai->format('Y-m-d'),
                'tanggal_jatuh_tempo' => $jatuhTempo->format('Y-m-d'),
                'nominal' => $nominal,
                'rincian_biaya' => $rincianBiaya,
                'status' => StatusTagihanLangganan::Lunas,
                'nama_pengirim' => 'Pemerintah Desa Tamarenja',
                'bank_pengirim' => 'BNI',
                'tanggal_transfer' => $periodeMulai->format('Y-m-d'),
                'nominal_transfer' => $nominal,
                'catatan_desa' => null,
                'bukti_transfer_path' => $proofPath,
                'bukti_transfer_mime' => 'image/png',
                'diunggah_pada' => $tanggalBayar->copy()->subMinutes(15),
                'dikonfirmasi_pada' => $tanggalBayar,
                'dikonfirmasi_oleh' => $owner->id,
                'alasan_penolakan' => null,
                'catatan_pengelola' => 'Pembayaran langganan tahunan periode 2026/2027 diterima lunas.',
                'created_by' => $owner->id,
            ]
        );

        $this->command?->info('✓ Seeder pembayaran LUNAS (26 November 2026) berhasil dijalankan:');
        $this->command?->line("  - Invoice          : {$invoice->nomor_invoice} (LUNAS)");
        $this->command?->line('  - Tanggal Bayar    : 26 November 2026');
        $this->command?->line("  - Masa Aktif       : {$periodeMulai->format('d M Y')} s.d. {$periodeSelesai->format('d M Y')}");
        $this->command?->line('  - Nominal          : Rp '.number_format($nominal, 0, ',', '.'));
        $this->command?->line("  - Bukti Transfer   : storage/app/private/{$proofPath}");
    }

    /**
     * Generate gambar PNG bukti transfer bersih tanpa ketergantungan font eksternal.
     *
     * @param  array<string, string>  $info
     */
    private function generateProofReceiptPng(array $info): string
    {
        if (! extension_loaded('gd')) {
            // Fallback PNG valid minimal 1x1 jika ekstensi GD tidak aktif
            return (string) base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
            );
        }

        $width = 720;
        $height = 860;
        $img = imagecreatetruecolor($width, $height);

        $bgOuter = imagecolorallocate($img, 241, 245, 249);
        $white = imagecolorallocate($img, 255, 255, 255);
        $border = imagecolorallocate($img, 203, 213, 225);
        $greenBg = imagecolorallocate($img, 236, 253, 245);
        $greenText = imagecolorallocate($img, 4, 120, 87);
        $dark = imagecolorallocate($img, 15, 23, 42);
        $muted = imagecolorallocate($img, 100, 116, 139);
        $lineColor = imagecolorallocate($img, 226, 232, 240);

        // Background & kartu struk utama
        imagefilledrectangle($img, 0, 0, $width, $height, $bgOuter);
        imagefilledrectangle($img, 40, 40, $width - 40, $height - 40, $white);
        imagerectangle($img, 40, 40, $width - 40, $height - 40, $border);

        // Header status berhasil
        imagefilledrectangle($img, 41, 41, $width - 41, 165, $greenBg);
        imageline($img, 41, 165, $width - 41, 165, $border);

        $this->drawCenteredString($img, 5, 72, 'BUKTI TRANSFER PEMBAYARAN', $dark, $width);
        $this->drawCenteredString($img, 4, 105, 'TRANSAKSI BERHASIL - LUNAS', $greenText, $width);
        $this->drawCenteredString($img, 3, 134, $info['tanggal'], $muted, $width);

        // Nominal besar terpusat
        $this->drawCenteredString($img, 3, 198, 'TOTAL TRANSFER', $muted, $width);
        $this->drawCenteredString($img, 5, 225, $info['nominal'], $dark, $width);
        imageline($img, 80, 268, $width - 80, 268, $lineColor);

        // Daftar baris rincian transfer
        $rows = [
            ['No. Invoice', $info['nomor_invoice']],
            ['Status', 'LUNAS / TERVERIFIKASI'],
            ['Pengirim', $info['pengirim']],
            ['Bank Pengirim', $info['bank_asal']],
            ['Bank Tujuan', $info['bank_tujuan']],
            ['No. Rekening', $info['rekening_tujuan']],
            ['Atas Nama', $info['atas_nama']],
            ['Periode Aktif', $info['periode']],
            ['Pengelola', $info['pengelola']],
        ];

        $y = 296;
        foreach ($rows as [$label, $value]) {
            imagestring($img, 4, 84, $y, $label, $muted);
            imagestring($img, 4, 260, $y, ': '.$value, $dark);
            imageline($img, 80, $y + 34, $width - 80, $y + 34, $lineColor);
            $y += 48;
        }

        // Catatan kaki
        $this->drawCenteredString($img, 2, 756, 'Dokumen bukti transfer ini dibuat otomatis untuk pencatatan pembayaran resmi.', $muted, $width);
        $this->drawCenteredString($img, 2, 778, 'Website Resmi Desa Tamarenja - '.$info['pengelola'], $muted, $width);

        ob_start();
        imagepng($img);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    private function drawCenteredString(\GdImage $img, int $font, int $y, string $text, int $color, int $canvasWidth): void
    {
        $textWidth = imagefontwidth($font) * strlen($text);
        $x = max(50, (int) floor(($canvasWidth - $textWidth) / 2));
        imagestring($img, $font, $x, $y, $text, $color);
    }
}
