<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('web_sites', 'suspend_data') && ! Schema::hasColumn('web_sites', 'suspended_data')) {
            Schema::table('web_sites', function (Blueprint $table) {
                $table->renameColumn('suspend_data', 'suspended_data');
            });
        }

        if (! Schema::hasColumn('web_sites', 'status')) {
            Schema::table('web_sites', function (Blueprint $table) {
                $table->string('status')->default('online')->after('domain');
            });
        }

        DB::table('web_sites')->orderBy('id')->lazyById()->each(function (object $row): void {
            $shaped = $this->shape($row->suspended_data ?? null);

            if ($shaped === null) {
                return;
            }

            DB::table('web_sites')->where('id', $row->id)->update([
                'status' => $shaped['status'],
                'suspended_data' => json_encode($shaped['data'], JSON_UNESCAPED_UNICODE),
            ]);
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('web_sites', 'status')) {
            Schema::table('web_sites', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasColumn('web_sites', 'suspended_data') && ! Schema::hasColumn('web_sites', 'suspend_data')) {
            Schema::table('web_sites', function (Blueprint $table) {
                $table->renameColumn('suspended_data', 'suspend_data');
            });
        }
    }

    /**
     * Old pages stored a boolean under under_construction. Status is now a column,
     * and the page copy lives in one title/text/background payload.
     *
     * @return array{status: string, data: array<string, mixed>}|null
     */
    private function shape(mixed $raw): ?array
    {
        $data = is_array($raw) ? $raw : (is_string($raw) && $raw !== '' ? json_decode($raw, true) : []);

        if (! is_array($data)) {
            $data = [];
        }

        if (array_key_exists('title', $data) && ! array_key_exists('under_construction', $data)) {
            return null;
        }

        $next = [
            'title' => [
                'TR' => '',
                'EN' => '',
            ],
            'text' => [
                'TR' => trim((string) data_get($data, 'under_construction.text.TR', '')),
                'EN' => trim((string) data_get($data, 'under_construction.text.EN', '')),
            ],
        ];
        $background = data_get($data, 'under_construction.banner', data_get($data, 'suspend.banner'));

        if (is_numeric($background)) {
            $next['bg-image'] = (int) $background;
        }

        return [
            'status' => filter_var(data_get($data, 'under_construction.status', false), FILTER_VALIDATE_BOOLEAN)
                ? 'under_construction'
                : 'online',
            'data' => $next,
        ];
    }
};
