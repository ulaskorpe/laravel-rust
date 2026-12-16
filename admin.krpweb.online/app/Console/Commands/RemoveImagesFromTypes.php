<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Type;

class RemoveImagesFromTypes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'remove-images-from-types';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remove second_image, third_image, forth_image, fifth_image from Type fields';

    /**
     * Execute the console command.
     */
    public function handle()
    {
         
        $imagesToRemove = ['second_image', 'third_image', 'forth_image', 'fifth_image'];
        
        $types = Type::whereNotNull('fields')->get();
        
        $this->info("Found {$types->count()} types with fields to process.");
        
        $updated = 0;
        
        foreach ($types as $type) {
            if (empty($type->fields)) {
                continue;
            }
            
            // Parse fields string to array
            $fields = $this->parseFields($type->fields);
            
            // Remove image fields
            $originalCount = count($fields);
            $fields = array_filter($fields, function($field) use ($imagesToRemove) {
                return !in_array(trim($field), $imagesToRemove);
            });
            
            // If fields changed, update
            if (count($fields) !== $originalCount) {
                $type->fields = $this->stringifyFields(array_values($fields));
                $type->save();
                $updated++;
                $this->line("Updated type: {$type->name} (ID: {$type->id})");
            }
        }
        
        $this->info("Successfully updated {$updated} types.");
        
        return Command::SUCCESS;
    }

    /**
     * Convert stored field string to an array.
     */
    protected function parseFields(?string $fields): array
    {
        if (empty($fields)) {
            return [];
        }

        return collect(explode(',', $fields))
            ->map(fn ($field) => trim($field, " '"))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Convert selected field array to the persisted string format.
     */
    protected function stringifyFields(?array $fields): ?string
    {
        if (empty($fields)) {
            return null;
        }

        $items = collect($fields)
            ->map(fn ($field) => trim((string) $field))
            ->filter()
            ->unique()
            ->values()
            ->map(fn ($field) => "'{$field}'")
            ->implode(',');

        return $items !== '' ? $items : null;
    }
}
