<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') || ! config('demo.enabled')) {
            $this->command?->warn('UserSeeder ignored: demo data are disabled.');

            return;
        }

        $password = (string) config('demo.admin.password');

        if (strlen($password) < 12) {
            throw new RuntimeException('Set DEMO_ADMIN_PASSWORD to a strong password before running demo seeders.');
        }

        User::updateOrCreate(
            ['email' => config('demo.admin.email')],
            [
                'name' => 'Demo Administrator',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'is_admin' => true,
            ],
        );
    }
}
