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
        if (! Schema::hasTable('user_settings')) {
            return;
        }

        if (! Schema::hasColumn('user_settings', 'appearance')) {
            Schema::table('user_settings', function (Blueprint $table) {
                $table->json('appearance')->nullable()->after('user_id');
            });
        }

        if (Schema::hasColumn('user_settings', 'theme_color')) {
            DB::table('user_settings')->orderBy('id')->lazy()->each(function (object $row): void {
                DB::table('user_settings')->where('id', $row->id)->update([
                    'appearance' => json_encode($this->appearance($row->theme_color)),
                ]);
            });

            Schema::table('user_settings', function (Blueprint $table) {
                $table->dropColumn('theme_color');
            });

            return;
        }

        DB::table('user_settings')->whereNull('appearance')->update([
            'appearance' => json_encode($this->appearance('emerald')),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('user_settings') || ! Schema::hasColumn('user_settings', 'appearance')) {
            return;
        }

        Schema::table('user_settings', function (Blueprint $table) {
            $table->string('theme_color')->default('emerald')->after('user_id');
        });

        DB::table('user_settings')->orderBy('id')->lazy()->each(function (object $row): void {
            $appearance = json_decode($row->appearance ?? '', true);
            $color = is_array($appearance) ? ($appearance['color'] ?? 'emerald') : 'emerald';

            DB::table('user_settings')->where('id', $row->id)->update([
                'theme_color' => $color,
            ]);
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn('appearance');
        });
    }

    /**
     * @return array{color: string, surface: null, preset: string, menu_mode: string, dark_light: string}
     */
    private function appearance(string $color): array
    {
        return [
            'color' => $color !== '' ? $color : 'emerald',
            'surface' => null,
            'preset' => 'Aura',
            'menu_mode' => 'static',
            'dark_light' => 'light',
        ];
    }
};
