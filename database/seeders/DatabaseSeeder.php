<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            DocumentationSettingSeeder::class,
            AiSettingSeeder::class,
            ApiServiceSeeder::class,
            ExternalIconSeeder::class,
            GoogleAdSenseSeeder::class,
        ]);

        if (config('demo.enabled')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
