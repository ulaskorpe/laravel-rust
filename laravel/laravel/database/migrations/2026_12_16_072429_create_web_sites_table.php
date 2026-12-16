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
        Schema::create('web_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('domain');
            $table->string('site_logo')->nullable();
            $table->json('social_media_links')->nullable();
            $table->json('contact_information')->nullable();
            $table->json('seo_information')->nullable();
            $table->json('component_list')->nullable();
            $table->json('languages')->nullable();
            $table->json('suspend_data')->nullable();
            $table->json('media_library')->nullable();
            $table->json('allowed_users')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('domain');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('web_sites');
    }
};
