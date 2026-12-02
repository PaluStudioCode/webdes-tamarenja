<?php

use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureUserActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\ProfilDesa;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('billing') || $request->is('billing/*')) {
                return '/billing/login';
            }

            return '/login';
        });
        $middleware->redirectUsersTo(function (Request $request): string {
            if ($request->user()?->isBillingOwner()) {
                return '/billing';
            }

            return '/panel/dashboard';
        });

        $middleware->web(append: [
            HandleInertiaRequests::class,
            EnsureSubscriptionActive::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserActive::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            if (! in_array($status, [403, 404, 419, 500], true)) {
                return $response;
            }

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return $response;
            }

            // Pastikan profil_desa ringkas tetap tersedia pada rute 404 yang tidak melewati middleware web
            if (Inertia::getShared('profil_desa') === null) {
                try {
                    $profil = ProfilDesa::singleton();
                    if ($profil) {
                        Inertia::share('profil_desa', [
                            'nama_desa' => $profil->nama_desa,
                            'kecamatan' => $profil->kecamatan,
                            'kabupaten' => $profil->kabupaten,
                            'provinsi' => $profil->provinsi,
                            'tahun_anggaran_aktif' => (int) $profil->tahun_anggaran_aktif,
                            'daftar_dusun' => $profil->daftar_dusun ?? [],
                        ]);
                    }
                } catch (Throwable) {
                    // Abaikan jika koneksi/tabel belum tersedia
                }
            }

            return Inertia::render('ErrorPage', [
                'status' => $status,
            ])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })->create();
