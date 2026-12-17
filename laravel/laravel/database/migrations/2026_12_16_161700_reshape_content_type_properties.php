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
        Schema::table('content_types', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->boolean('has_seo')->default(true);
            $table->boolean('has_prologue')->default(true);
            $table->boolean('has_lang')->default(true);
            $table->boolean('has_view_until')->default(true);
            $table->boolean('has_priority')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_types', function (Blueprint $table) {
            $table->json('description')->nullable();
            $table->dropColumn([
                'has_seo',
                'has_prologue',
                'has_lang',
                'has_view_until',
                'has_priority',
            ]);
        });
    }
};
