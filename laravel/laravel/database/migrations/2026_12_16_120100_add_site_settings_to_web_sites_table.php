<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Per-website image sizes and the site banner live in this JSON column.
     */
    public function up(): void
    {
        if (! Schema::hasTable('web_sites') || Schema::hasColumn('web_sites', 'site_settings')) {
            return;
        }

        Schema::table('web_sites', function (Blueprint $table) {
            $table->json('site_settings')->nullable()->after('site_logo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('web_sites') || ! Schema::hasColumn('web_sites', 'site_settings')) {
            return;
        }

        Schema::table('web_sites', function (Blueprint $table) {
            $table->dropColumn('site_settings');
        });
    }
};
