<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('role:sekdes,kaur_keuangan,operator_pelayanan,kepala_desa')
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('role:sekdes,kaur_keuangan,operator_pelayanan,kepala_desa')
        ->name('logout');
});
