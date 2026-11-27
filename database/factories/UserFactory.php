<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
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
            'role' => UserRole::Sekdes,
            'is_active' => true,
            'last_login_at' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State akun Sekretaris Desa (Admin).
     */
    public function sekdes(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Sekdes,
        ]);
    }

    /**
     * State akun Kaur Keuangan & Pembangunan.
     */
    public function kaurKeuangan(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::KaurKeuangan,
        ]);
    }

    /**
     * State akun Operator Pelayanan & Sosial.
     */
    public function operatorPelayanan(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::OperatorPelayanan,
        ]);
    }

    /**
     * State akun Kepala Desa.
     */
    public function kepalaDesa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::KepalaDesa,
        ]);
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
}
