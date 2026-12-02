<?php

namespace Database\Factories;

use App\Models\User;
use App\Services\RbacService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->is_billing_owner) {
                $user->syncRoles([]);

                return;
            }

            if ($user->roles()->doesntExist()) {
                app(RbacService::class)->ensureSeeded();
                $user->syncRoles(['sekdes']);
            }
        });
    }

    /**
     * State 1 akun khusus pengelola konfirmasi pembayaran & tagihan website.
     */
    public function billingOwner(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_billing_owner' => true,
            'is_active' => true,
        ])->afterCreating(function (User $user): void {
            $user->syncRoles([]);
        });
    }

    /**
     * State akun Sekretaris Desa (Admin).
     */
    public function sekdes(): static
    {
        return $this->withRole('sekdes');
    }

    /**
     * State akun Kaur Keuangan & Pembangunan.
     */
    public function kaurKeuangan(): static
    {
        return $this->withRole('kaur_keuangan');
    }

    /**
     * State akun Operator Pelayanan & Sosial.
     */
    public function operatorPelayanan(): static
    {
        return $this->withRole('operator_pelayanan');
    }

    /**
     * State akun Kepala Desa.
     */
    public function kepalaDesa(): static
    {
        return $this->withRole('kepala_desa');
    }

    /**
     * State akun tidak aktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Pasangkan peran Spatie (bawaan maupun kustom) setelah akun dibuat.
     */
    public function withRole(string $roleName): static
    {
        return $this->afterCreating(function (User $user) use ($roleName): void {
            app(RbacService::class)->ensureSeeded();
            $user->syncRoles([$roleName]);
        });
    }

    /**
     * Lepas seluruh peran Spatie (untuk pengujian edge-case akun tanpa peran).
     */
    public function withoutRole(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->syncRoles([]);
        });
    }
}
