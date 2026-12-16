<?php

namespace App\Http\Resources;

use App\Enums\WebsiteStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebsiteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'domain' => $this->domain,
            'status' => $this->status instanceof WebsiteStatus ? $this->status->value : ($this->status ?? WebsiteStatus::Online->value),
            'site_logo_url' => $this->siteLogoUrl(),
            'banner_url' => $this->publicMediaUrl(data_get($this->site_settings, 'banner_media_id')),
            'status_bg_url' => $this->publicMediaUrl(data_get($this->suspended_data, 'bg-image')),
            'site_settings' => [
                'allow_comments' => (bool) data_get($this->site_settings, 'allow_comments', true),
                'thumbs' => $this->definedThumbnailSizes(),
            ],
            'languages' => $this->languages ?? [],
            'allowed_users' => $this->allowed_users ?? [],
            'social_media_links' => $this->social_media_links ?? [],
            'contact_information' => $this->contact_information ?? [],
            'seo_information' => $this->seo_information ?? [],
            'component_list' => $this->component_list ?? [],
            'suspended_data' => [
                'title' => [
                    'TR' => (string) data_get($this->suspended_data, 'title.TR', ''),
                    'EN' => (string) data_get($this->suspended_data, 'title.EN', ''),
                ],
                'text' => [
                    'TR' => (string) data_get($this->suspended_data, 'text.TR', ''),
                    'EN' => (string) data_get($this->suspended_data, 'text.EN', ''),
                ],
                'bg-image' => is_numeric(data_get($this->suspended_data, 'bg-image'))
                    ? (int) data_get($this->suspended_data, 'bg-image')
                    : null,
            ],
            'media_library' => $this->media_library ?? [],
            'created_at' => $this->created_at?->toJSON(),
            'company' => $this->whenLoaded('company', fn () => [
                'id' => $this->company->id,
                'name' => $this->company->name,
                'suspended' => $this->company->suspended?->toJSON(),
            ]),
            'customer' => $this->when(
                $this->relationLoaded('company') && $this->company?->relationLoaded('customer') && $this->company->customer !== null,
                fn () => [
                    'id' => $this->company->customer->id,
                    'name' => $this->company->customer->name,
                ],
            ),
        ];
    }
}
