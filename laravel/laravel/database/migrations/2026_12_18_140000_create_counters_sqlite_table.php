<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'counters';

    /**
     * Visit rows live in their own sqlite file.
     * company_id and website_id point at the main database and cannot be foreign keys here.
     */
    public function up(): void
    {
        if (Schema::hasTable('counters')) {
            return;
        }

        Schema::create('counters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('website_id')->default(0);
            $table->string('ip_address');
            $table->unsignedInteger('count')->default(0);
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->date('date')->nullable();
            $table->timestamps();

            $table->index(['website_id', 'date']);
            $table->index(['company_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('counters');
    }
};
