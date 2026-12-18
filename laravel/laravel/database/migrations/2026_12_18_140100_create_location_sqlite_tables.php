<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'locations';

    /**
     * Static location lookups live in their own sqlite file.
     */
    public function up(): void
    {
        if (! Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->mediumIncrements('id');
                $table->string('name', 100);
                $table->char('iso3', 3)->nullable();
                $table->char('numeric_code', 3)->nullable();
                $table->char('iso2', 2)->nullable();
                $table->string('phonecode')->nullable();
                $table->string('capital')->nullable();
                $table->string('currency')->nullable();
                $table->string('currency_name')->nullable();
                $table->string('currency_symbol')->nullable();
                $table->string('tld')->nullable();
                $table->string('native')->nullable();
                $table->string('region')->nullable();
                $table->string('subregion')->nullable();
                $table->text('timezones')->nullable();
                $table->text('translations')->nullable();
                $table->decimal('latitude', 10, 8)->nullable();
                $table->decimal('longitude', 11, 8)->nullable();
                $table->string('emoji', 191)->nullable();
                $table->string('emojiU', 191)->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->useCurrent();
                $table->boolean('flag')->default(true);
                $table->string('wikiDataId')->nullable();

                $table->index('iso2');
            });
        }

        if (! Schema::hasTable('cities')) {
            Schema::create('cities', function (Blueprint $table) {
                $table->id();
                $table->string('name', 20);
            });
        }

        if (! Schema::hasTable('towns')) {
            Schema::create('towns', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('city_id');
                $table->string('name', 100);

                $table->index('city_id');
            });
        }

        if (! Schema::hasTable('districts')) {
            Schema::create('districts', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('town_id');
                $table->string('name', 100);

                $table->index('town_id');
            });
        }

        if (! Schema::hasTable('neighborhoods')) {
            Schema::create('neighborhoods', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('district_id');
                $table->string('name');
                $table->string('postal_code', 20);

                $table->index('district_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('neighborhoods');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('towns');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('countries');
    }
};
