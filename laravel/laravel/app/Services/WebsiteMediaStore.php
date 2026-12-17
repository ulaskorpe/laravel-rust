<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class WebsiteMediaStore
{
    public function __construct(private MediaService $files) {}

    /**
     * Where the new file is attached. This is not stored on the media row.
     *
     * @var array<int, string>
     */
    public const SLOTS = [
        'logo',
        'banner',
        'status_bg',
        'file',
    ];

    public function store(User $user, WebSite $website, UploadedFile $file, string $slot): Media
    {
        $media = $this->files->store($user, $website, $file, $slot);
        $this->attach($website, $media, $slot);

        return $media;
    }

    /**
     * Remove every file named {name}_* inside this website's month folders.
     * Original media files are kept.
     */
    public function deletePrefixedFiles(WebSite $website, string $name): void
    {
        if (! preg_match('/^[a-z0-9_-]+$/', $name)) {
            return;
        }

        $root = Storage::disk('public')->path($this->files->baseDirectory($website));

        if (! is_dir($root)) {
            return;
        }

        $originals = Media::query()
            ->where('website_id', $website->id)
            ->pluck('path')
            ->all();
        $prefix = $name.'_';

        foreach (scandir($root) ?: [] as $month) {
            $directory = $root.'/'.$month;

            if (! preg_match('/^\d{6}$/', $month) || ! is_dir($directory)) {
                continue;
            }

            foreach (scandir($directory) ?: [] as $file) {
                $absolute = $directory.'/'.$file;
                $relative = $this->files->baseDirectory($website).'/'.$month.'/'.$file;

                if (! str_starts_with($file, $prefix) || ! is_file($absolute) || in_array($relative, $originals, true)) {
                    continue;
                }

                unlink($absolute);
            }
        }
    }

    private function attach(WebSite $website, Media $media, string $slot): void
    {
        match ($slot) {
            'logo' => $this->replaceLogo($website, $media),
            'banner' => $this->replaceBanner($website, $media),
            'status_bg' => $this->replaceStatusBackground($website, $media),
            default => null,
        };
    }

    private function replaceLogo(WebSite $website, Media $media): void
    {
        $previous = $website->site_logo;
        $website->update(['site_logo' => (string) $media->id]);
        $this->forgetPrevious($previous, $media->id);
    }

    private function replaceBanner(WebSite $website, Media $media): void
    {
        $settings = $website->site_settings ?? [];
        $previous = $settings['banner_media_id'] ?? null;
        $settings['banner_media_id'] = $media->id;
        $website->update(['site_settings' => $settings]);
        $this->forgetPrevious($previous, $media->id);
    }

    private function replaceStatusBackground(WebSite $website, Media $media): void
    {
        $data = $website->suspended_data ?? WebSite::emptySuspendedData();
        $previous = $data['bg-image'] ?? null;
        $data['bg-image'] = $media->id;
        $website->update(['suspended_data' => $data]);
        $this->forgetPrevious($previous, $media->id);
    }

    private function forgetPrevious(mixed $previous, int $keepId): void
    {
        if (is_numeric($previous) && (int) $previous !== $keepId) {
            Media::query()->whereKey((int) $previous)->get()->each(fn (Media $media) => $media->delete());

            return;
        }

        if (is_string($previous) && str_contains($previous, '/')) {
            Storage::disk('public')->delete($previous);
        }
    }
}
