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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_type_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->json('slug')->nullable();
            $table->foreignId('icon')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('active')->default(true);
            $table->text('description')->nullable();
            $table->unsignedInteger('count')->default(1);
            $table->unsignedBigInteger('parent_id')->default(0);
            $table->unsignedInteger('product_count')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_type_id', 'parent_id', 'count']);
            $table->index('parent_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
