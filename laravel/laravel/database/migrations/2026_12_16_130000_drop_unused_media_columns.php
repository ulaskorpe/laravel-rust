<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The website row stores the media id. Thumb files are named on disk.
     */
    public function up(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        $columns = array_values(array_filter(
            ['purpose', 'name', 'mime_type', 'thumbs'],
            fn (string $column): bool => Schema::hasColumn('media', $column),
        ));

        if ($columns === []) {
            return;
        }

        Schema::table('media', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('media')) {
            return;
        }

        Schema::table('media', function (Blueprint $table) {
            if (! Schema::hasColumn('media', 'purpose')) {
                $table->string('purpose')->nullable();
            }

            if (! Schema::hasColumn('media', 'name')) {
                $table->string('name')->nullable();
            }

            if (! Schema::hasColumn('media', 'mime_type')) {
                $table->string('mime_type')->nullable();
            }

            if (! Schema::hasColumn('media', 'thumbs')) {
                $table->json('thumbs')->nullable();
            }
        });
    }
};
