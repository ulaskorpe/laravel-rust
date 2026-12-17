<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * keywords already lives in the application database. Tests, and a fresh
     * database, still need the table. keywordables links a keyword to a record
     * such as Content without its own model.
     */
    public function up(): void
    {
        if (! Schema::hasTable('keywords')) {
            Schema::create('keywords', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('customer_id');
                $table->string('name');
                $table->string('slug');
                $table->boolean('approved')->default(false);
                $table->softDeletes();
                $table->timestamps();
                $table->unique(['customer_id', 'slug'], 'keywords_customer_slug_unique');
            });
        } elseif (! $this->hasIndex('keywords', 'keywords_customer_slug_unique')) {
            Schema::table('keywords', function (Blueprint $table) {
                $table->unique(['customer_id', 'slug'], 'keywords_customer_slug_unique');
            });
        }

        if (! Schema::hasTable('keywordables')) {
            Schema::create('keywordables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('keyword_id')->constrained('keywords')->cascadeOnDelete();
                $table->unsignedBigInteger('model_id');
                $table->string('model', 64);
                $table->unique(['keyword_id', 'model', 'model_id'], 'keywordables_target_unique');
                $table->index(['model', 'model_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('keywordables');

        if (Schema::hasTable('keywords') && $this->hasIndex('keywords', 'keywords_customer_slug_unique')) {
            Schema::table('keywords', function (Blueprint $table) {
                $table->dropUnique('keywords_customer_slug_unique');
            });
        }
    }

    private function hasIndex(string $table, string $index): bool
    {
        foreach (Schema::getIndexes($table) as $existing) {
            if (($existing['name'] ?? null) === $index) {
                return true;
            }
        }

        return false;
    }
};
