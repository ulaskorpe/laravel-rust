<?php

namespace App\Support;

class PrimeIcons
{
    /**
     * Canonical menu classes, such as "pi pi-fw pi-home".
     *
     * @return list<string>
     */
    public static function classes(): array
    {
        static $classes = null;

        if ($classes !== null) {
            return $classes;
        }

        $names = json_decode((string) file_get_contents(resource_path('js/data/primeicons.json')), true);

        $classes = array_map(
            fn (string $name): string => 'pi pi-fw pi-'.$name,
            is_array($names) ? $names : [],
        );

        return $classes;
    }
}
