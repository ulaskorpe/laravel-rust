<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace post_id and category_id with model + model_id, matching keywordables.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        if (! Schema::hasColumn('media', 'model')) {
            Schema::table('media', function (Blueprint $table) {
                $table->string('model', 64)->nullable();
                $table->unsignedBigInteger('model_id')->nullable();
                $table->index(['model', 'model_id']);
            });
        }

        if (Schema::hasColumn('media', 'post_id')) {
            DB::table('media')->whereNotNull('post_id')->update(['model' => 'Content']);
            DB::statement('update media set model_id = post_id where post_id is not null');

            Schema::table('media', function (Blueprint $table) {
                $table->dropIndex(['post_id']);
                $table->dropColumn('post_id');
            });
        }

        if (Schema::hasColumn('media', 'category_id')) {
            DB::table('media')->whereNotNull('category_id')->update(['model' => 'Category']);
            DB::statement('update media set model_id = category_id where category_id is not null');

            Schema::table('media', function (Blueprint $table) {
                $table->dropConstrainedForeignId('category_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('media') || ! Schema::hasColumn('media', 'model') || Schema::hasColumn('media', 'post_id')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            $table->unsignedBigInteger('post_id')->nullable()->index();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
        });

        DB::statement("update media set post_id = model_id where model = 'Content'");
        DB::statement("update media set category_id = model_id where model = 'Category'");

        Schema::table('media', function (Blueprint $table) {
            $table->dropIndex(['model', 'model_id']);
            $table->dropColumn(['model', 'model_id']);
        });
    }
};
