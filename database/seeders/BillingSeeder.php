<?php

namespace Database\Seeders;

use App\Services\BillingService;
use Illuminate\Database\Seeder;

class BillingSeeder extends Seeder
{
    /**
     * Siapkan 1 akun khusus pengelola konfirmasi pembayaran,
     * konfigurasi rekening tujuan BNI 1340480774 a.n. DAMSIK (Rp 2.500.000/tahun),
     * serta 1 tagihan tahunan awal secara idempoten.
     */
    public function run(): void
    {
        $service = app(BillingService::class);

        $owner = $service->ensureOwnerAccount();
        $subscription = $service->getOrCreateSubscription();
        $invoice = $service->ensureInitialAnnualInvoice($owner);

        $this->command?->info('✓ Inisialisasi sistem tagihan tahunan selesai:');
        $this->command?->line("  - Akun Pengelola : {$owner->email}");
        $this->command?->line("  - Rekening Tujuan: {$subscription->nama_bank} {$subscription->nomor_rekening} a.n. {$subscription->atas_nama_rekening}");
        $this->command?->line('  - Tarif Tahunan  : Rp '.number_format((int) $subscription->nominal_tahunan, 0, ',', '.'));
        $this->command?->line("  - Tagihan Awal   : {$invoice->nomor_invoice} ({$invoice->status->label()})");
    }
}
