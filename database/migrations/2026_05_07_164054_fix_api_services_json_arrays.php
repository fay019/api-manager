<?php

use App\Models\ApiService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Fix auth_methods and allowed_endpoints stored as comma-separated strings
        $services = ApiService::all();

        foreach ($services as $service) {
            $updated = false;

            // Fix auth_methods
            if (is_string($service->auth_methods)) {
                $methods = array_filter(array_map('trim', explode(',', trim($service->auth_methods, '"'))));
                if (! empty($methods)) {
                    $service->auth_methods = $methods;
                    $updated = true;
                }
            }

            // Fix allowed_endpoints
            if (is_string($service->allowed_endpoints)) {
                $endpoints = array_filter(array_map('trim', explode(',', trim($service->allowed_endpoints, '"'))));
                if (! empty($endpoints)) {
                    $service->allowed_endpoints = $endpoints;
                    $updated = true;
                }
            }

            if ($updated) {
                $service->save();
            }
        }
    }

    public function down(): void
    {
        //
    }
};
