<?php

namespace App\Observers;

use App\Models\Category;
use Illuminate\Support\Str;

class CategoryObserver
{
    /**
     * slug follows name, one key per language, on every save.
     */
    public function saving(Category $category): void
    {
        $slugs = [];

        foreach ($category->name ?? [] as $language => $label) {
            $code = strtolower((string) $language);

            if (! in_array($code, ['tr', 'en'], true)) {
                continue;
            }

            $slug = Str::slug((string) $label);

            if ($slug !== '') {
                $slugs[$code] = $slug;
            }
        }

        $category->slug = $slugs;
    }
}
