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
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->foreignId('content_type_id')->constrained()->restrictOnDelete();
            $table->text('keywords')->nullable();
            $table->text('description')->nullable();
            $table->text('link')->nullable();
            $table->unsignedInteger('count')->default(0);
            $table->unsignedInteger('view_count')->default(0);
            $table->enum('lang', ['tr', 'en'])->nullable();
            $table->boolean('show_post')->default(true);
            $table->foreignId('website_id')->constrained('web_sites')->cascadeOnDelete();
            $table->boolean('copied')->default(false);
            $table->date('view_until')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['content_type_id', 'count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
