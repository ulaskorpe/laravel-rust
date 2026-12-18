<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fill the media table when it was created from the empty stub.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media') || Schema::hasColumn('media', 'user_id')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained('web_sites')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model', 64)->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->index(['model', 'model_id']);
            $table->unsignedBigInteger('count')->default(0);
            $table->string('path');
            $table->unsignedBigInteger('size')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('media') || ! Schema::hasColumn('media', 'path')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('website_id');
            $table->dropConstrainedForeignId('customer_id');
            $table->dropIndex(['model', 'model_id']);
            $table->dropColumn(['model', 'model_id', 'count', 'path', 'size']);
        });
    }
};
