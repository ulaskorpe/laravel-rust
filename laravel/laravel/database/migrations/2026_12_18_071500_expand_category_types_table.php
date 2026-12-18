<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fill in a category_types table that was created from the empty stub.
     */
    public function up(): void
    {
        if (! Schema::hasTable('category_types') || Schema::hasColumn('category_types', 'customer_id')) {
            return;
        }

        Schema::table('category_types', function (Blueprint $table) {
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('website_id')->constrained('web_sites')->restrictOnDelete();
            $table->string('name');
            $table->boolean('active')->default(true);
            $table->softDeletes();
            $table->index(['customer_id', 'website_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('category_types') || ! Schema::hasColumn('category_types', 'customer_id')) {
            return;
        }

        Schema::table('category_types', function (Blueprint $table) {
            $table->dropIndex(['customer_id', 'website_id']);
            $table->dropConstrainedForeignId('customer_id');
            $table->dropConstrainedForeignId('company_id');
            $table->dropConstrainedForeignId('website_id');
            $table->dropColumn(['name', 'active', 'deleted_at']);
        });
    }
};
