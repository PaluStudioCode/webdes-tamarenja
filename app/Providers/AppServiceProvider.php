<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        if (class_exists(ServeCommand::class)) {
            ServeCommand::$passthroughVariables = array_merge(
                ServeCommand::$passthroughVariables,
                ['Path', 'PATH', 'SystemRoot', 'SYSTEMROOT', 'windir', 'TEMP', 'TMP', 'LOCALAPPDATA', 'APPDATA', 'USERPROFILE']
            );
        }

        $this->registerAuthorizationGates();
    }

    /**
     * Daftarkan seluruh Gate hak akses berbasis kapabilitas 4 role RBAC.
     */
    private function registerAuthorizationGates(): void
    {
        // Gate granular per modul (baca & kelola)
        $capabilityGates = [
            'view-kependudukan' => 'view_kependudukan',
            'manage-kependudukan' => 'manage_kependudukan',
            'view-pembangunan' => 'view_pembangunan',
            'manage-pembangunan' => 'manage_pembangunan',
            'view-apbdes' => 'view_apbdes',
            'manage-apbdes' => 'manage_apbdes',
            'view-persuratan' => 'view_persuratan',
            'manage-persuratan' => 'manage_persuratan',
            'view-bansos' => 'view_bansos',
            'manage-bansos' => 'manage_bansos',
            'view-kegiatan' => 'view_kegiatan',
            'manage-kegiatan' => 'manage_kegiatan',
            'manage-village-settings' => 'manage_settings',
            'print-official-reports' => 'print_reports',
        ];

        foreach ($capabilityGates as $gateName => $permissionKey) {
            Gate::define($gateName, fn (User $user): bool => $user->hasPermission($permissionKey));
        }

        // Alias Gate domain untuk keterbacaan & kompatibilitas pengujian
        Gate::define('manage-master-penduduk', fn (User $user): bool => $user->hasPermission('manage_kependudukan'));
        Gate::define('issue-official-letter', fn (User $user): bool => $user->hasPermission('manage_persuratan'));
        Gate::define(
            'manage-budget-and-projects',
            fn (User $user): bool => $user->hasPermission('manage_apbdes') && $user->hasPermission('manage_pembangunan'),
        );

        // Gate khusus 1 akun pengelola konfirmasi pembayaran & langganan tahunan
        Gate::define(
            'manage-billing',
            fn (User $user): bool => (bool) $user->is_active && $user->isBillingOwner(),
        );
    }
}
