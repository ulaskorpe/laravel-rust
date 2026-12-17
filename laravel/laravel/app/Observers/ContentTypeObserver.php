<?php

namespace App\Observers;

use App\Models\Content;
use App\Models\ContentType;
use App\Models\WebSite;

class ContentTypeObserver
{
    /**
     * A single content type owns one record per language selected on its website.
     * The title of each record is the content type title written in that language.
     */
    public function created(ContentType $contentType): void
    {
        if (! $contentType->single) {
            return;
        }

        $contentType->loadMissing('website');

        foreach ($this->languages($contentType->website) as $language) {
            $title = $this->title($contentType, $language);

            if ($title === '') {
                continue;
            }

            Content::query()->create([
                'title' => $title,
                'content_type_id' => $contentType->id,
                'website_id' => $contentType->website_id,
                'lang' => $language,
                'count' => 1,
                'show_post' => true,
                'copied' => false,
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private function languages(?WebSite $website): array
    {
        $codes = [];

        foreach ($website?->languages ?? [] as $language) {
            $code = strtolower((string) $language);

            if (in_array($code, ['tr', 'en'], true) && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    private function title(ContentType $contentType, string $language): string
    {
        $title = trim((string) data_get($contentType->title, $language, ''));

        if ($title !== '') {
            return $title;
        }

        $fallback = $language === 'tr' ? 'en' : 'tr';

        return trim((string) data_get($contentType->title, $fallback, ''));
    }
}
