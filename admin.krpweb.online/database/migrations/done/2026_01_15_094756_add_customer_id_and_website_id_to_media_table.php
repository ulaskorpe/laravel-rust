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
        Schema::table('media', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->default(0)->after('user_id');
            $table->unsignedBigInteger('website_id')->default(0)->after('customer_id');
            $table->unsignedBigInteger('post_id')->default(0)->after('website_id');
            $table->unsignedInteger('count')->default(0)->after('post_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn(['customer_id', 'website_id', 'post_id', 'count']);
        });
    }
};
