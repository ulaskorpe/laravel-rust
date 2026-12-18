<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'calendar';

    /**
     * One row per calendar day, used by getOrCreateForDate.
     */
    public function up(): void
    {
        if (Schema::hasTable('calendar')) {
            return;
        }

        Schema::create('calendar', function (Blueprint $table) {
            $table->id();
            $table->integer('year');
            $table->integer('month');
            $table->integer('day');
            $table->integer('week');
            $table->string('week_day')->nullable();
            $table->string('weekday')->nullable();

            $table->unique(['year', 'month', 'day']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('calendar');
    }
};
