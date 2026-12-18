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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained('web_sites')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            // Same shape as keywordables: model is Content or Category, model_id is that row.
            // Website files leave both empty. One column cannot foreign-key two tables.
            $table->string('model', 64)->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->index(['model', 'model_id']);
            $table->unsignedBigInteger('count')->default(0);
            $table->string('path');
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
