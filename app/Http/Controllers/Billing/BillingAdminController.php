<?php

namespace App\Http\Controllers\Billing;

use App\Enums\StatusTagihanLangganan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\RejectPembayaranRequest;
use App\Http\Requests\Billing\SaveTagihanLanggananRequest;
use App\Http\Requests\Billing\UpdateBillingSettingsRequest;
use App\Models\TagihanLangganan;
use App\Services\BillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BillingAdminController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    /**
     * Panel khusus 1 akun pengelola (/billing) untuk mengelola tagihan tahunan,
     * memverifikasi bukti transfer manual, dan mengatur rekening pembayaran.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('manage-billing');

        $subscription = $this->billingService->getOrCreateSubscription();
        $summary = $this->billingService->resolveSummary();

        $activeTab = in_array($request->query('tab'), ['tagihan', 'pengaturan', 'sandi'], true)
            ? (string) $request->query('tab')
            : 'tagihan';

        $invoices = TagihanLangganan::query()
            ->with('konfirmator:id,name')
            ->orderByRaw("CASE status WHEN 'menunggu_konfirmasi' THEN 1 WHEN 'belum_dibayar' THEN 2 WHEN 'ditolak' THEN 3 ELSE 4 END")
            ->orderByDesc('tahun_periode')
            ->orderByDesc('id')
            ->get();

        $totalLunasNominal = (int) $invoices
            ->where('status', StatusTagihanLangganan::Lunas)
            ->sum('nominal');

        return Inertia::render('Billing/AdminIndex', [
            'active_tab' => $activeTab,
            'summary' => $summary,
            'subscription' => $this->billingService->toSubscriptionArray($subscription),
            'invoices' => $invoices
                ->map(fn (TagihanLangganan $inv): array => $this->billingService->toAdminInvoiceArray($inv))
                ->values()
                ->all(),
            'stats' => [
                'total_tagihan' => $invoices->count(),
                'menunggu_konfirmasi' => $invoices->where('status', StatusTagihanLangganan::MenungguKonfirmasi)->count(),
                'belum_dibayar' => $invoices->whereIn('status', [StatusTagihanLangganan::BelumDibayar, StatusTagihanLangganan::Ditolak])->count(),
                'total_lunas_nominal' => $totalLunasNominal,
            ],
        ]);
    }

    /**
     * Buat tagihan langganan tahunan baru.
     */
    public function storeInvoice(SaveTagihanLanggananRequest $request): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $invoice = $this->billingService->createAnnualInvoice($request->validated(), $request->user());

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Tagihan tahunan {$invoice->nomor_invoice} berhasil diterbitkan.",
        ]);
    }

    /**
     * Perbarui tagihan yang belum lunas.
     */
    public function updateInvoice(SaveTagihanLanggananRequest $request, TagihanLangganan $tagihan): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $updated = $this->billingService->updateInvoice($tagihan, $request->validated());

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Detail tagihan {$updated->nomor_invoice} berhasil diperbarui.",
        ]);
    }

    /**
     * Hapus tagihan yang belum lunas.
     */
    public function destroyInvoice(TagihanLangganan $tagihan): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $nomor = $tagihan->nomor_invoice;
        $this->billingService->deleteInvoice($tagihan);

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Tagihan {$nomor} berhasil dihapus.",
        ]);
    }

    /**
     * Konfirmasi pembayaran Lunas -> aktifkan / perpanjang masa aktif website 1 tahun.
     */
    public function approve(Request $request, TagihanLangganan $tagihan): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $validated = $request->validate([
            'catatan_pengelola' => ['nullable', 'string', 'max:1000'],
        ]);

        $approved = $this->billingService->approvePayment(
            tagihan: $tagihan,
            approver: $request->user(),
            catatan: $validated['catatan_pengelola'] ?? null,
        );

        return back()->with('notification', [
            'type' => 'success',
            'message' => "Pembayaran {$approved->nomor_invoice} dikonfirmasi LUNAS. Layanan website kini aktif hingga ".$approved->periode_selesai?->translatedFormat('d F Y').'.',
        ]);
    }

    /**
     * Tolak bukti transfer dengan alasan agar desa dapat mengunggah ulang.
     */
    public function reject(RejectPembayaranRequest $request, TagihanLangganan $tagihan): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $rejected = $this->billingService->rejectPayment(
            tagihan: $tagihan,
            approver: $request->user(),
            alasan: (string) $request->validated()['alasan_penolakan'],
        );

        return back()->with('notification', [
            'type' => 'warning',
            'message' => "Bukti transfer {$rejected->nomor_invoice} ditolak. Pihak desa dapat mengunggah ulang bukti transfer di halaman /tagihan.",
        ]);
    }

    /**
     * Sajikan berkas bukti transfer privat khusus untuk 1 akun pengelola.
     */
    public function streamProof(TagihanLangganan $tagihan): BinaryFileResponse
    {
        Gate::authorize('manage-billing');

        if (! $tagihan->hasBuktiTransfer() || ! Storage::disk('private')->exists((string) $tagihan->bukti_transfer_path)) {
            abort(404, 'Berkas bukti transfer tidak ditemukan.');
        }

        $absolutePath = Storage::disk('private')->path((string) $tagihan->bukti_transfer_path);
        $mime = $tagihan->bukti_transfer_mime ?: (mime_content_type($absolutePath) ?: 'application/octet-stream');

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="bukti-'.$tagihan->nomor_invoice.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Simpan pengaturan rekening tujuan transfer, tarif tahunan, dan status layanan.
     */
    public function updateSettings(UpdateBillingSettingsRequest $request): RedirectResponse
    {
        Gate::authorize('manage-billing');

        $this->billingService->updateSettings($request->validated());

        return back()->with('notification', [
            'type' => 'success',
            'message' => 'Pengaturan rekening tujuan transfer dan layanan tahunan berhasil disimpan.',
        ]);
    }
}
