<?php

use App\Models\ContentType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('content_types', function (Blueprint $table) {
            $table->boolean('has_link')->default(false)->after('has_view_until');
        });

        ContentType::withTrashed()->each(function (ContentType $type): void {
            $fields = [];
            $changed = false;

            foreach ($type->fields ?? [] as $field) {
                if (! is_array($field)) {
                    continue;
                }

                if (! isset($field['id']) || ! Str::isUuid((string) $field['id'])) {
                    $field = ['id' => (string) Str::uuid()] + $field;
                    $changed = true;
                }

                $fields[] = $field;
            }

            if ($changed) {
                $type->fields = $fields;
                $type->save();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('content_types', function (Blueprint $table) {
            $table->dropColumn('has_link');
        });
    }
};
