<?php

namespace App\Http\Middleware;

use App\Services\BillingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubscriptionActive
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Akun pengelola layanan selalu diarahkan ke /billing bila mengakses rute operasional desa /panel/*
        if ($user && $user->isBillingOwner() && ($request->is('panel') || $request->is('panel/*'))) {
            return redirect()->route('billing.index');
        }

        if (! config('billing.enforced', true)) {
            return $next($request);
        }

        if ($this->isWhitelistedPath($request)) {
            return $next($request);
        }

        // 1 Akun pengelola tetap dapat mempratinjau portal publik meskipun website terkunci untuk umum
        if ($user && $user->isBillingOwner()) {
            return $next($request);
        }

        if ($this->billingService->isWebsiteAccessible()) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json([
                'message' => 'Layanan website sedang menunggu pembayaran dan konfirmasi langganan tahunan.',
            ], 503);
        }

        // Seluruh halaman publik maupun panel operasional langsung diarahkan ke /tagihan
        return redirect()->route('publik.tagihan.index');
    }

    private function isWhitelistedPath(Request $request): bool
    {
        return $request->is('tagihan')
            || $request->is('tagihan/*')
            || $request->is('billing')
            || $request->is('billing/*')
            || $request->is('login')
            || $request->is('logout')
            || $request->is('password')
            || $request->is('up');
    }
}
