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
        Schema::create('content_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_id')->constrained('web_sites')->cascadeOnDelete();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('fields')->nullable();
            $table->boolean('single')->default(false);
            $table->boolean('active')->default(true);
            $table->boolean('has_keywords')->default(false);
            $table->boolean('has_images')->default(false);
            $table->json('resize_array')->nullable();
            $table->boolean('show_in_menu')->default(false);
            $table->unsignedInteger('count')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('share_sm')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('content_types');
    }
};
