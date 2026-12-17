<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content_type_id' => $this->content_type_id,
            'website_id' => $this->website_id,
            'keywords' => $this->keywords,
            'description' => $this->description,
            'link' => $this->link,
            'count' => (int) $this->count,
            'view_count' => (int) $this->view_count,
            'lang' => $this->lang,
            'show_post' => (bool) $this->show_post,
            'copied' => (bool) $this->copied,
            'view_until' => $this->view_until?->toDateString(),
            'created_at' => $this->created_at?->toJSON(),
        ];
    }
}
