<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('api_request_logs_archive', function (Blueprint $table) {
            $table->string('service', 50)->default('ia')->after('method');
            $table->bigInteger('client_id')->unsigned()->nullable()->after('api_key_id');
            $table->string('endpoint', 255)->nullable()->after('path');

            $table->foreign('client_id')->references('id')->on('clients')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('api_request_logs_archive', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropColumn(['service', 'client_id', 'endpoint']);
        });
    }
};
