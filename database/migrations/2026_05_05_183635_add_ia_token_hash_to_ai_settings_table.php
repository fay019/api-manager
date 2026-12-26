<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('ai_settings', 'ai_settings_ia_token_unique')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->dropUnique('ai_settings_ia_token_unique');
            });
        }

        if (Schema::hasColumn('ai_settings', 'ia_token')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->dropColumn('ia_token');
            });
        }

        if (! Schema::hasColumn('ai_settings', 'ia_token_hash')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->string('ia_token_hash')->unique()->nullable()->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('ai_settings', 'ai_settings_ia_token_hash_unique')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->dropUnique('ai_settings_ia_token_hash_unique');
            });
        }

        if (Schema::hasColumn('ai_settings', 'ia_token_hash')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->dropColumn('ia_token_hash');
            });
        }

        if (! Schema::hasColumn('ai_settings', 'ia_token')) {
            Schema::table('ai_settings', function (Blueprint $table) {
                $table->string('ia_token')->unique()->nullable()->after('is_active');
            });
        }
    }
};
