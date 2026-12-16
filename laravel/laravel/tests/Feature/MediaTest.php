<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
        Storage::fake('public');
    }

    public function test_public_route_returns_the_web_path_without_authentication(): void
    {
        $website = $this->website('media.example', [$this->member->id]);

        $id = $this->actingAs($this->member)
            ->post('/api/websites/'.$website->id.'/media', [
                'purpose' => 'logo',
                'file' => UploadedFile::fake()->image('logo.png', 400, 300),
            ])
            ->assertCreated()
            ->json('data.id');

        auth()->logout();

        $media = Media::query()->find($id);
        $original = Storage::disk('public')->get($media->path);
        $defaultThumb = Storage::disk('public')->get($this->thumbPath($media, 'default'));

        $this->get('/media/'.$id)
            ->assertOk()
            ->assertHeader('content-type', 'image/png');

        $this->assertSame($original, $this->get('/media/'.$id)->streamedContent());
        $this->assertSame($defaultThumb, $this->get('/media/'.$id.'?thumb=default')->streamedContent());
        $this->assertSame($original, $this->get('/media/'.$id.'?thumb=missing')->streamedContent());

        [$width, $height] = getimagesizefromstring($defaultThumb);
        $this->assertSame(200, $width);
        $this->assertSame(150, $height);
    }

    public function test_a_user_uploads_only_inside_an_assigned_website(): void
    {
        $assigned = $this->website('mine.example', [$this->member->id]);
        $hidden = $this->website('hidden.example', []);
        $foreign = WebSite::factory()->for($this->otherCompany)->create(['domain' => 'foreign.example']);

        $this->postJson('/api/websites/'.$assigned->id.'/media', [])
            ->assertUnauthorized();

        $this->actingAs($this->member)
            ->post('/api/websites/'.$hidden->id.'/media', [
                'purpose' => 'file',
                'file' => UploadedFile::fake()->image('file.png'),
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post('/api/websites/'.$foreign->id.'/media', [
                'purpose' => 'banner',
                'file' => UploadedFile::fake()->image('banner.png'),
            ])
            ->assertNotFound();

        $this->actingAs($this->member)
            ->post('/api/websites/'.$assigned->id.'/media', [
                'purpose' => 'file',
                'file' => UploadedFile::fake()->image('file.png'),
            ])
            ->assertCreated();

        $this->assertNull($assigned->fresh()->site_logo);
    }

    public function test_website_sizes_are_created_and_banner_slots_survive_a_save(): void
    {
        $website = $this->website('sized.example', [$this->member->id], [
            'site_settings' => [
                'thumbs' => [
                    ['name' => 'banner', 'width' => 80, 'height' => 40],
                ],
            ],
        ]);

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$website->id, $this->details('sized.example'))
            ->assertOk()
            ->assertJsonPath('data.site_settings.thumbs.0.name', 'banner')
            ->assertJsonPath('data.site_settings.thumbs.0.width', 80);

        $uploaded = $this->actingAs($this->member)
            ->post('/api/websites/'.$website->id.'/media', [
                'purpose' => 'status_bg',
                'file' => UploadedFile::fake()->image('soon.png', 160, 80),
            ])
            ->assertCreated()
            ->json();

        $record = Media::query()->find($uploaded['data']['id']);
        $bannerFile = $this->thumbPath($record, 'banner');

        [$width, $height] = getimagesize(Storage::disk('public')->path($bannerFile));
        $this->assertSame(80, $width);
        $this->assertSame(40, $height);
        Storage::disk('public')->assertMissing($this->thumbPath($record, 'default'));

        $this->actingAs($this->member)
            ->putJson('/api/websites/'.$website->id, $this->details('sized.example'))
            ->assertOk()
            ->assertJsonPath('data.suspended_data.bg-image', $uploaded['data']['id'])
            ->assertJsonPath('data.suspended_data.text.TR', 'Yakında');

        $this->assertSame(
            Storage::disk('public')->get($record->path),
            $this->get('/media/'.$record->id.'?thumb=missing')->streamedContent(),
        );
        $this->assertSame(
            Storage::disk('public')->get($bannerFile),
            $this->get('/media/'.$record->id.'?thumb=banner')->assertOk()->streamedContent(),
        );

        $older = dirname($record->path, 2).'/202501/banner_old.jpg';
        $kept = dirname($record->path, 2).'/202501/keep.jpg';
        Storage::disk('public')->put($older, 'old');
        Storage::disk('public')->put($kept, 'keep');

        $cleared = $this->details('sized.example');
        $cleared['site_settings']['thumbs'] = [];

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$website->id, $cleared)
            ->assertOk()
            ->assertJsonPath('data.site_settings.thumbs', []);

        Storage::disk('public')->assertMissing($bannerFile);
        Storage::disk('public')->assertMissing($older);
        Storage::disk('public')->assertExists($kept);
        Storage::disk('public')->assertExists($record->path);
    }

    public function test_replacing_a_logo_removes_the_previous_files(): void
    {
        $website = $this->website('logo.example', [$this->member->id]);

        $first = $this->actingAs($this->member)
            ->post('/api/websites/'.$website->id.'/logo', [
                'site_logo' => UploadedFile::fake()->image('first.png'),
            ])
            ->assertOk()
            ->json('data.site_logo_url');

        $previous = Media::query()->first();
        $previousPath = $previous->path;
        $previousThumb = $this->thumbPath($previous, 'default');

        $this->actingAs($this->member)
            ->post('/api/websites/'.$website->id.'/media', [
                'purpose' => 'logo',
                'file' => UploadedFile::fake()->image('second.png'),
            ])
            ->assertCreated();

        Storage::disk('public')->assertMissing($previousPath);
        Storage::disk('public')->assertMissing($previousThumb);
        $this->assertNull(Media::query()->find($previous->id));
        $this->assertNotSame($first, $website->fresh()->siteLogoUrl());
        $this->assertSame(1, Media::query()->count());
    }

    private function website(string $domain, array $allowedUsers, array $extra = []): WebSite
    {
        return WebSite::factory()->for($this->company)->create(array_merge([
            'domain' => $domain,
            'allowed_users' => $allowedUsers,
        ], $extra));
    }

    /**
     * @return array<string, mixed>
     */
    private function details(string $domain): array
    {
        return [
            'domain' => $domain,
            'languages' => ['TR', 'EN'],
            'status' => 'under_construction',
            'contact_information' => ['phone' => '555'],
            'social_media_links' => [],
            'seo_information' => [
                'TR' => ['title' => 'East', 'keywords' => '', 'description' => ''],
                'EN' => ['title' => 'East', 'keywords' => '', 'description' => ''],
            ],
            'suspended_data' => [
                'title' => ['TR' => '', 'EN' => ''],
                'text' => ['TR' => 'Yakında', 'EN' => 'Soon'],
            ],
            'site_settings' => [
                'thumbs' => [
                    ['name' => 'banner', 'width' => 80, 'height' => 40],
                ],
            ],
        ];
    }

    private function thumbPath(Media $media, string $name): string
    {
        return dirname($media->path).'/'.$name.'_'.basename($media->path);
    }
}
