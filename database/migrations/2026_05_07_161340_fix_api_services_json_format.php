<?php

use App\Models\ApiService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Fix malformed JSON data in api_services table
        $services = ApiService::all();

        foreach ($services as $service) {
            $updated = false;

            // Fix allowed_endpoints
            if (is_string($service->allowed_endpoints)) {
                $cleaned = trim($service->allowed_endpoints, '"');
                if ($cleaned === '') {
                    $service->allowed_endpoints = [];
                } else {
                    $endpoints = array_filter(array_map('trim', explode(',', $cleaned)));
                    $service->allowed_endpoints = ! empty($endpoints) ? $endpoints : null;
                }
                $updated = true;
            }

            // Fix auth_methods
            if (is_string($service->auth_methods)) {
                $cleaned = trim($service->auth_methods, '"');
                if ($cleaned === '') {
                    $service->auth_methods = [];
                } else {
                    $methods = array_filter(array_map('trim', explode(',', $cleaned)));
                    $service->auth_methods = ! empty($methods) ? $methods : null;
                }
                $updated = true;
            }

            if ($updated) {
                $service->save();
            }
        }
    }

    public function down(): void
    {
        // No rollback needed
    }
};
