<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Category images use the same polymorphic columns as content images.
     * Databases that already applied an earlier copy of this migration keep
     * category_id until the following migration removes it.
     */
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
