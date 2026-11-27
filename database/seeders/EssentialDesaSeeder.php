<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class EssentialDesaSeeder extends Seeder
{
    /**
     * Alias kompatibilitas yang mendelegasikan seeding data master inti ke MasterDesaSeeder.
     */
    public function run(): void
    {
        $this->call(MasterDesaSeeder::class);
    }
}
