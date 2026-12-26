<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Demo data seeders must never run in production.');
        }

        if (! config('demo.enabled')) {
            $this->command?->warn('Demo data are disabled. Set DEMO_DATA_ENABLED=true to enable them.');

            return;
        }

        $this->call([
            UserSeeder::class,
            ClientSeeder::class,
            ApiClientSeeder::class,
            ApiKeySeeder::class,
            ApiRequestLogSeeder::class,
        ]);
    }
}
