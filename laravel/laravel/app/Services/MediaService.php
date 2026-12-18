<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Every uploaded image goes through here: the public path, the thumbs, and the media row.
 */
class MediaService
{
    /**
     * Content-type sizes win. Otherwise the website's saved thumbs. Otherwise one 200×200 thumb.
     *
     * @param  array<int, mixed>|null  $contentSizes
     * @return array<int, array{name: string, width: int, height: int}>
     */
    public function contentThumbnailSizes(?array $contentSizes, WebSite $website): array
    {
        $fromType = $this->normalizeSizes($contentSizes);

        if ($fromType !== []) {
            return $fromType;
        }

        $siteThumbs = data_get($website->site_settings, 'thumbs');

        if (is_array($siteThumbs)) {
            $fromSite = $website->definedThumbnailSizes();

            if ($fromSite !== []) {
                return $fromSite;
            }
        }

        return [WebSite::DEFAULT_THUMB];
    }

    public function store(User $user, WebSite $website, UploadedFile $file, string $name = 'file', ?string $model = null, ?int $modelId = null, int $count = 0, ?array $thumbnailSizes = null): Media
    {
        $website->loadMissing('company.customer');

        $extension = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $file->getClientOriginalExtension() ?: $file->extension()));
        $extension = $extension !== '' ? $extension : 'bin';
        $prefix = preg_match('/^[a-z0-9_-]+$/', $name) ? $name : 'file';
        $filename = $prefix.'_'.Str::lower((string) Str::ulid()).'.'.$extension;
        $directory = $this->directory($website);
        $stored = $file->storeAs($directory, $filename, 'public');

        if (! is_string($stored) || $stored === '') {
            abort(500, __('The file could not be stored.'));
        }

        $this->writeThumbs($website, $stored, $filename, $extension, $thumbnailSizes);

        return Media::query()->create([
            'user_id' => $user->id,
            'website_id' => $website->id,
            'customer_id' => $website->company?->customer_id,
            'model' => $model,
            'model_id' => $modelId,
            'count' => $count,
            'path' => $stored,
            'size' => $file->getSize(),
        ]);
    }

    /**
     * Point a new row at an existing file. The bytes stay on disk once.
     */
    public function attach(User $user, WebSite $website, Media $source, string $model, int $modelId, int $count): Media
    {
        $website->loadMissing('company.customer');

        return Media::query()->create([
            'user_id' => $user->id,
            'website_id' => $website->id,
            'customer_id' => $source->customer_id ?: $website->company?->customer_id,
            'model' => $model,
            'model_id' => $modelId,
            'count' => $count,
            'path' => $source->path,
            'size' => $source->size,
        ]);
    }

    public function baseDirectory(WebSite $website): string
    {
        $customer = $website->company?->customer;
        $customerSlug = Str::slug((string) ($customer->name ?? ''));

        if ($customerSlug === '') {
            $customerSlug = 'customer-'.($customer->id ?? $website->id);
        }

        $domainSlug = Str::slug(str_replace('.', '-', $website->domain));

        if ($domainSlug === '') {
            $domainSlug = 'site-'.$website->id;
        }

        return 'customers/'.$customerSlug.'/'.$domainSlug;
    }

    private function directory(WebSite $website): string
    {
        return $this->baseDirectory($website).'/'.now()->format('Ym');
    }

    /**
     * @param  array<int, mixed>|null  $rows
     * @return array<int, array{name: string, width: int, height: int}>
     */
    private function normalizeSizes(?array $rows): array
    {
        $sizes = [];

        foreach ($rows ?? [] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = strtolower(trim((string) ($row['name'] ?? '')));
            $width = (int) ($row['width'] ?? 0);
            $height = (int) ($row['height'] ?? 0);

            if ($name === '' || ! preg_match('/^[a-z0-9_-]+$/', $name)) {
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
     * @param  array<int, array{name: string, width: int, height: int}>|null  $thumbnailSizes
     */
    private function writeThumbs(WebSite $website, string $path, string $filename, string $extension, ?array $thumbnailSizes = null): void
    {
        if ($extension === 'svg' || ! is_file(Storage::disk('public')->path($path))) {
            return;
        }

        $source = Storage::disk('public')->path($path);
        $directory = dirname($path);

        foreach ($thumbnailSizes ?? $website->thumbnailSizes() as $size) {
            $thumbPath = $directory.'/'.$size['name'].'_'.$filename;
            ImageThumbnail::write(
                $source,
                Storage::disk('public')->path($thumbPath),
                $size['width'],
                $size['height'],
            );
        }
    }
}
