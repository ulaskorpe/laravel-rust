<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('counters')) {
            Schema::create('counters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('website_id')->constrained('web_sites')->cascadeOnDelete();
                $table->string('ip_address', 45);
                $table->string('country')->nullable();
                $table->string('city')->nullable();
                $table->unsignedInteger('count')->default(0);
                $table->date('date');
                $table->timestamps();

                $table->index(['website_id', 'date']);
                $table->index(['company_id', 'date']);
            });

            return;
        }

        if (! Schema::hasColumn('counters', 'company_id')) {
            Schema::table('counters', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->index(['website_id', 'date']);
                $table->index(['company_id', 'date']);
            });

            DB::statement('
                UPDATE counters
                INNER JOIN web_sites ON web_sites.id = counters.website_id
                SET counters.company_id = web_sites.company_id
            ');
        }

        if (Schema::hasColumn('counters', 'customer_id')) {
            Schema::table('counters', function (Blueprint $table) {
                $table->dropColumn('customer_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('counters')) {
            return;
        }

        $foreignKeys = collect(Schema::getForeignKeys('counters'))->pluck('name');

        if ($foreignKeys->contains('counters_company_id_foreign')) {
            Schema::dropIfExists('counters');

            return;
        }

        if (Schema::hasColumn('counters', 'company_id') && ! Schema::hasColumn('counters', 'customer_id')) {
            Schema::table('counters', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->default(0)->after('id');
                $table->dropColumn('company_id');
            });
        }
    }
};
