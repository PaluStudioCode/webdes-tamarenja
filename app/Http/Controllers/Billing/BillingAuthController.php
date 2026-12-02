<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BillingAuthController extends Controller
{
    /**
     * Halaman login simpel khusus 1 akun pengelola konfirmasi pembayaran (/billing/login).
     * Tidak pernah redirect ke /tagihan meskipun website sedang terkunci.
     */
    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()?->isBillingOwner() && $request->user()?->is_active) {
            return redirect()->route('billing.index');
        }

        return Inertia::render('Billing/Login');
    }

    /**
     * Autentikasi khusus 1 akun pengelola konfirmasi pembayaran.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $throttleKey = 'billing-login:'.Str::lower(trim($validated['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $email = Str::lower(trim($validated['email']));
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($validated['password'], (string) $user->password)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->isBillingOwner()) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak memiliki akses konfirmasi pembayaran.',
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Akun pengelola sedang tidak aktif.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('web')->login($user, (bool) ($validated['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        return redirect()->route('billing.index');
    }
}
