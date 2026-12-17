<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('content_types')->where('single', true)->update(['has_count' => true]);
    }

    public function down(): void
    {
        DB::table('content_types')->where('single', true)->update(['has_count' => false]);
    }
};
