<?php

namespace Database\Seeders;

use App\Models\ApiService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ApiServiceSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $services = [
            [
                'key' => 'ia',
                'name' => 'IA Service',
                'label' => '🤖 IA Service',
                'icon' => '🤖',
                'description' => 'Artificial Intelligence and Machine Learning service for LLM calls, model inference, and AI operations',
                'is_active' => true,
                'allowed_endpoints' => ['api/v1/ai/*'],
                'auth_methods' => ['api_key', 'oauth_token'],
                'sort_order' => 1,
            ],
            [
                'key' => 'payment',
                'name' => 'Payment Service',
                'label' => '💳 Payment Service',
                'icon' => '💳',
                'description' => 'Payment processing and billing service for transactions, refunds, and financial operations',
                'is_active' => true,
                'allowed_endpoints' => ['api/v1/payments/*'],
                'auth_methods' => ['api_key', 'basic_auth'],
                'sort_order' => 2,
            ],
            [
                'key' => 'custom',
                'name' => 'Custom Service',
                'label' => '⚙️ Custom Service',
                'icon' => '⚙️',
                'description' => 'Custom multi-endpoint service for flexible API access with configurable restrictions',
                'is_active' => true,
                'allowed_endpoints' => [],
                'auth_methods' => ['api_key', 'oauth_token', 'basic_auth', 'custom'],
                'sort_order' => 3,
            ],
        ];

        foreach ($services as $service) {
            ApiService::updateOrCreate(
                ['key' => $service['key']],
                $service
            );
        }
    }
}
