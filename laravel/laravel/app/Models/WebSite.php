<?php

namespace App\Models;

use App\Enums\WebsiteStatus;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\WebSiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'company_id',
    'domain',
    'status',
    'site_logo',
    'site_settings',
    'social_media_links',
    'contact_information',
    'seo_information',
    'component_list',
    'languages',
    'suspended_data',
    'media_library',
    'allowed_users',
])]
class WebSite extends Model
{
    /** @use HasFactory<WebSiteFactory> */
    use HasFactory, RecordsActivity, SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (WebSite $website): void {
            $website->media()->get()->each(fn (Media $media) => $media->delete());
        });
    }

    /**
     * Platforms stored in social_media_links. Each value is {url, active}.
     *
     * @var array<int, string>
     */
    public const SOCIAL_PLATFORMS = [
        'facebook',
        'twitter',
        'instagram',
        'linkedin',
        'youtube',
        'pinterest',
        'tiktok',
        'snapchat',
        'whatsapp',
        'telegram',
        'spotify',
        'apple_music',
    ];

    /**
     * @var array<int, string>
     */
    public const LANGUAGES = ['TR', 'EN'];

    /**
     * @return array{title: array{TR: string, EN: string}, text: array{TR: string, EN: string}}
     */
    public static function emptySuspendedData(): array
    {
        return [
            'title' => ['TR' => '', 'EN' => ''],
            'text' => ['TR' => '', 'EN' => ''],
        ];
    }

    /**
     * Sizes saved on the website. When none are saved, uploads get one 200×200 thumb.
     *
     * @var array{name: string, width: int, height: int}
     */
    public const DEFAULT_THUMB = [
        'name' => 'default',
        'width' => 200,
        'height' => 200,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'site_settings' => 'array',
            'social_media_links' => 'array',
            'contact_information' => 'array',
            'seo_information' => 'array',
            'component_list' => 'array',
            'status' => WebsiteStatus::class,
            'languages' => 'array',
            'suspended_data' => 'array',
            'media_library' => 'array',
            'allowed_users' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return HasMany<Media, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'website_id');
    }

    /**
     * @return array<int, array{name: string, width: int, height: int}>
     */
    public function thumbnailSizes(): array
    {
        $defined = $this->definedThumbnailSizes();

        return $defined === [] ? [self::DEFAULT_THUMB] : $defined;
    }

    /**
     * Sizes the website has saved. Empty means the upload uses the 200×200 default.
     *
     * @return array<int, array{name: string, width: int, height: int}>
     */
    public function definedThumbnailSizes(): array
    {
        $sizes = [];

        foreach (($this->site_settings ?? [])['thumbs'] ?? [] as $thumb) {
            if (! is_array($thumb)) {
                continue;
            }

            $name = strtolower(trim((string) ($thumb['name'] ?? '')));
            $width = (int) ($thumb['width'] ?? 0);
            $height = (int) ($thumb['height'] ?? 0);

            if ($name === '' || $name === 'default' || ! preg_match('/^[a-z0-9_-]+$/', $name)) {
                continue;
            }

            if ($width < 1 || $height < 1 || $width > 4000 || $height > 4000) {
                continue;
            }

            $sizes[] = [
                'name' => $name,
                'width' => $width,
                'height' => $height,
            ];
        }

        return $sizes;
    }

    /**
     * Lowercase language codes selected on the website.
     *
     * @return list<string>
     */
    public function languageCodes(): array
    {
        $codes = [];

        foreach ($this->languages ?? [] as $language) {
            $code = strtolower((string) $language);

            if (in_array($code, ['tr', 'en'], true) && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes === [] ? ['tr', 'en'] : $codes;
    }

    public function siteLogoUrl(): ?string
    {
        return $this->publicMediaUrl($this->site_logo);
    }

    public function publicMediaUrl(mixed $reference): ?string
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        if (is_numeric($reference)) {
            return Media::query()->find((int) $reference)?->publicUrl();
        }

        if (is_string($reference) && str_contains($reference, '/')) {
            return Storage::disk('public')->url($reference);
        }

        return null;
    }
}
