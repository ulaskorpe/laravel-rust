<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prologue is a content node, not a property. Existing catalog rows
     * ({key, required}) become {name, type, required, sort}.
     */
    public function up(): void
    {
        foreach (DB::table('content_types')->select('id', 'fields')->get() as $row) {
            DB::table('content_types')->where('id', $row->id)->update([
                'fields' => json_encode($this->nodes($row->fields), JSON_UNESCAPED_UNICODE),
            ]);
        }

        Schema::table('content_types', function (Blueprint $table) {
            $table->dropColumn('has_prologue');
        });
    }

    public function down(): void
    {
        Schema::table('content_types', function (Blueprint $table) {
            $table->boolean('has_prologue')->default(true);
        });

        foreach (DB::table('content_types')->select('id', 'fields')->get() as $row) {
            $decoded = json_decode((string) $row->fields, true);
            $fields = [];

            foreach (is_array($decoded) ? $decoded : [] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $name = trim((string) ($field['name'] ?? $field['key'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $fields[] = [
                    'key' => $name,
                    'required' => (bool) ($field['required'] ?? false),
                ];
            }

            DB::table('content_types')->where('id', $row->id)->update([
                'fields' => json_encode($fields, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    /**
     * @return list<array{name: string, type: string, required: bool, sort: int}>
     */
    private function nodes(mixed $stored): array
    {
        $decoded = is_string($stored) ? json_decode($stored, true) : $stored;
        $nodes = [];

        foreach (is_array($decoded) ? $decoded : [] as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));
            $type = (string) ($field['type'] ?? '');

            if ($name === '') {
                $name = trim((string) ($field['key'] ?? ''));
                $type = $name === 'content' ? 'text' : 'input';
            }

            if ($name === '' || ! in_array($type, ['input', 'text', 'video'], true)) {
                continue;
            }

            $nodes[] = [
                'name' => $name,
                'type' => $type,
                'required' => (bool) ($field['required'] ?? false),
                'sort' => count($nodes) + 1,
            ];
        }

        return $nodes;
    }
};
