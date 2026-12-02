<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\UploadBuktiTransferRequest;
use App\Models\ProfilDesa;
use App\Models\TagihanLangganan;
use App\Services\BillingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BillingPublicController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    /**
     * Halaman publik /tagihan bagi Kantor Desa Tamarenja untuk melihat tagihan tahunan
     * serta mengunggah bukti transfer manual tanpa perlu login.
     */
    public function index(): Response
    {
        $subscription = $this->billingService->getOrCreateSubscription();
        $summary = $this->billingService->resolveSummary();

        $invoices = TagihanLangganan::query()
            ->orderByDesc('tahun_periode')
            ->orderByDesc('id')
            ->get();

        $activeInvoice = $summary['active_invoice_id']
            ? $invoices->firstWhere('id', $summary['active_invoice_id'])
            : $invoices->first();

        return Inertia::render('Billing/Tagihan', [
            'summary' => $summary,
            'subscription' => $this->billingService->toSubscriptionArray($subscription),
            'active_invoice' => $activeInvoice
                ? $this->billingService->toPublicInvoiceArray($activeInvoice)
                : null,
            'invoices' => $invoices
                ->map(fn (TagihanLangganan $inv): array => $this->billingService->toPublicInvoiceArray($inv))
                ->values()
                ->all(),
        ]);
    }

    /**
     * Terima unggahan bukti transfer manual untuk tagihan tahunan tertentu.
     */
    public function uploadProof(UploadBuktiTransferRequest $request, TagihanLangganan $tagihan): RedirectResponse
    {
        $this->billingService->submitTransferProof(
            tagihan: $tagihan,
            data: $request->validated(),
            file: $request->file('bukti_transfer'),
        );

        return redirect()
            ->route('publik.tagihan.index')
            ->with('notification', [
                'type' => 'success',
                'message' => "Bukti transfer untuk {$tagihan->nomor_invoice} berhasil dikirim dan sedang menunggu konfirmasi pengelola.",
            ]);
    }

    /**
     * Unduh dokumen PDF invoice lunas (khusus tagihan yang sudah dikonfirmasi lunas).
     */
    public function downloadInvoice(TagihanLangganan $tagihan): HttpResponse
    {
        abort_unless(
            $tagihan->isLunas(),
            403,
            'Invoice PDF hanya tersedia untuk tagihan yang sudah lunas.'
        );

        $subscription = $this->billingService->getOrCreateSubscription();
        $profilDesa = ProfilDesa::singleton();

        $pdf = Pdf::loadView('pdf.tagihan-invoice', [
            'tagihan' => $tagihan,
            'subscription' => $subscription,
            'profilDesa' => $profilDesa,
            'terbilang' => $this->billingService->terbilangRupiah((int) $tagihan->nominal),
        ])->setPaper('a4', 'portrait');

        $safeInvoice = preg_replace('/[^A-Za-z0-9\-_]/', '-', (string) $tagihan->nomor_invoice);

        return $pdf->download("Invoice-{$safeInvoice}.pdf");
    }
}
