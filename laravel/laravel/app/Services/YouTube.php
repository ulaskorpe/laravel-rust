<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class YouTube
{
    public function exists(string $id): bool
    {
        if (! preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
            return false;
        }

        return Http::timeout(5)
            ->get('https://www.youtube.com/oembed', [
                'url' => 'https://www.youtube.com/watch?v='.$id,
                'format' => 'json',
            ])
            ->successful();
    }

    public function embed(string $id): string
    {
        return 'https://www.youtube.com/embed/'.$id;
    }
}
