<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

class BillingSetupCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'billing:setup
                            {--email= : Alamat email 1 akun khusus pengelola konfirmasi pembayaran}
                            {--password= : Kata sandi akun pengelola (minimal 8 karakter)}
                            {--name= : Nama tampilan akun pengelola}
                            {--nominal= : Tarif tahunan default (Rupiah)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Siapkan atau perbarui 1 akun khusus pengelola konfirmasi pembayaran serta konfigurasi tagihan tahunan website';

    /**
     * Execute the console command.
     */
    public function handle(BillingService $billingService): int
    {
        $email = $this->option('email') ?: null;
        $password = $this->option('password') ?: null;
        $name = $this->option('name') ?: null;
        $nominalOption = $this->option('nominal');

        if ($password !== null && mb_strlen((string) $password) < 8) {
            $this->error('Kata sandi akun pengelola minimal terdiri dari 8 karakter.');

            return self::FAILURE;
        }

        $owner = $billingService->ensureOwnerAccount(
            email: is_string($email) ? $email : null,
            password: is_string($password) ? $password : null,
            name: is_string($name) ? $name : null,
            forcePasswordUpdate: $password !== null,
        );

        $subscription = $billingService->getOrCreateSubscription();

        if ($nominalOption !== null && is_numeric($nominalOption) && (int) $nominalOption > 0) {
            $subscription = $billingService->updateSettings([
                'nominal_tahunan' => (int) $nominalOption,
            ]);
        }

        $invoice = $billingService->ensureInitialAnnualInvoice($owner);

        $this->info('Konfigurasi akun pengelola & tagihan tahunan berhasil disiapkan.');
        $this->line("Akun Pengelola  : {$owner->name} <{$owner->email}>");
        $this->line("Rekening Tujuan : {$subscription->nama_bank} {$subscription->nomor_rekening} a.n. {$subscription->atas_nama_rekening}");
        $this->line('Tarif Tahunan   : Rp '.number_format((int) $subscription->nominal_tahunan, 0, ',', '.'));
        $this->line("Tagihan Terbaru : {$invoice->nomor_invoice} ({$invoice->status->label()})");

        return self::SUCCESS;
    }
}
