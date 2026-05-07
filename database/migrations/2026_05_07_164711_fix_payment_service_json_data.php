<?php

use App\Models\ApiService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $payment = ApiService::where('key', 'payment')->first();
        if ($payment) {
            $payment->auth_methods = ['api_key', 'basic_auth'];
            $payment->allowed_endpoints = ['api/v1/payments/*'];
            $payment->save();
        }

        $custom = ApiService::where('key', 'custom')->first();
        if ($custom) {
            $custom->allowed_endpoints = [];
            $custom->save();
        }
    }

    public function down(): void
    {
        //
    }
};
