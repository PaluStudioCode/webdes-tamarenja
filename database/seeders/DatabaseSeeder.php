<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data master inti aplikasi (Akun 4 Peran, Profil & Kop, Tahun Anggaran, SOTK).
     * Untuk mengisi data riil penduduk atau simulasi operasional, jalankan eksplisit:
     * - `php artisan db:seed --class=PendudukTamarenjaSeeder`
     * - `php artisan db:seed --class=DummyDesaSeeder`
     */
    public function run(): void
    {
        $this->call(MasterDesaSeeder::class);
    }
}
