<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the website columns when the table was created from the empty stub.
     */
    public function up(): void
    {
        if (! Schema::hasTable('web_sites') || Schema::hasColumn('web_sites', 'company_id')) {
            return;
        }

        Schema::table('web_sites', function (Blueprint $table) {
            $table->foreignId('company_id')->after('id')->constrained()->cascadeOnDelete();
            $table->string('domain')->after('company_id');
            $table->string('site_logo')->nullable()->after('domain');
            $table->json('social_media_links')->nullable()->after('site_logo');
            $table->json('contact_information')->nullable()->after('social_media_links');
            $table->json('seo_information')->nullable()->after('contact_information');
            $table->json('component_list')->nullable()->after('seo_information');
            $table->json('languages')->nullable()->after('component_list');
            $table->json('suspend_data')->nullable()->after('languages');
            $table->json('media_library')->nullable()->after('suspend_data');
            $table->json('allowed_users')->nullable()->after('media_library');
            $table->softDeletes();
            $table->unique('domain');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('web_sites', 'company_id')) {
            return;
        }

        Schema::table('web_sites', function (Blueprint $table) {
            $table->dropUnique(['domain']);
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn([
                'domain',
                'site_logo',
                'social_media_links',
                'contact_information',
                'seo_information',
                'component_list',
                'languages',
                'suspend_data',
                'media_library',
                'allowed_users',
                'deleted_at',
            ]);
        });
    }
};
