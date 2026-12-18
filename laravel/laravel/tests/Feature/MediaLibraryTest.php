<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_guests_cannot_list_the_media_library(): void
    {
        $this->getJson('/api/media-library')->assertUnauthorized();
    }

    public function test_super_admin_lists_every_customers_media_and_filters_by_customer(): void
    {
        $east = $this->site('east.example', $this->company, [$this->member->id]);
        $west = $this->site('west.example', $this->siblingCompany);
        $foreign = $this->site('foreign.example', $this->otherCompany);

        $eastMedia = $this->media($east, 'east.png');
        $this->media($west, 'west.png');
        $foreignMedia = $this->media($foreign, 'foreign.png');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/media-library')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.filename', 'foreign.png')
            ->assertJsonPath('data.0.website.domain', 'foreign.example')
            ->assertJsonPath('data.0.customer.name', 'Contoso');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/media-library?customer_id='.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $foreignMedia->id);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/media-library?website_id='.$east->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $eastMedia->id);
    }

    public function test_admin_sees_only_media_of_their_company_websites(): void
    {
        $east = $this->site('east.example', $this->company);
        $west = $this->site('west.example', $this->siblingCompany);
        $foreign = $this->site('foreign.example', $this->otherCompany);

        $eastMedia = $this->media($east, 'east.png');
        $this->media($west, 'west.png');
        $this->media($foreign, 'foreign.png');

        $this->actingAs($this->admin)
            ->getJson('/api/media-library')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $eastMedia->id)
            ->assertJsonPath('data.0.website.domain', 'east.example');

        $this->actingAs($this->admin)
            ->getJson('/api/media-library?website_id='.$west->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_a_user_sees_only_media_of_assigned_websites(): void
    {
        $assigned = $this->site('mine.example', $this->company, [$this->member->id]);
        $hidden = $this->site('hidden.example', $this->company);
        $foreign = $this->site('foreign.example', $this->otherCompany);

        $visible = $this->media($assigned, 'mine.png');
        $this->media($hidden, 'hidden.png');
        $this->media($foreign, 'foreign.png');

        $this->actingAs($this->member)
            ->getJson('/api/media-library')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $visible->id)
            ->assertJsonPath('data.0.filename', 'mine.png');

        $this->actingAs($this->member)
            ->getJson('/api/media-library?website_id='.$hidden->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    public function test_library_uploads_store_files_without_an_owner_model(): void
    {
        Storage::fake('public');

        $website = $this->site('east.example', $this->company, [$this->member->id]);

        $this->post('/api/media-library', [])->assertUnauthorized();

        $created = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $website->id,
                'images' => [
                    UploadedFile::fake()->image('one.png'),
                    UploadedFile::fake()->image('two.jpg'),
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.0.website.domain', 'east.example')
            ->json('data');

        $this->assertCount(2, $created);
        $this->assertNull($created[0]['model']);
        $this->assertNull($created[0]['model_id']);
        $this->assertNull($created[1]['model']);
        $this->assertNull($created[1]['model_id']);

        $rows = Media::query()->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertNull($rows[0]->model);
        $this->assertNull($rows[0]->model_id);
        Storage::disk('public')->assertExists($rows[0]->path);
        Storage::disk('public')->assertExists($rows[1]->path);
    }

    public function test_a_user_uploads_only_to_an_assigned_website(): void
    {
        Storage::fake('public');

        $assigned = $this->site('mine.example', $this->company, [$this->member->id]);
        $hidden = $this->site('hidden.example', $this->company);
        $foreign = $this->site('foreign.example', $this->otherCompany);

        $this->actingAs($this->member)
            ->post('/api/media-library', [
                'website_id' => $assigned->id,
                'images' => [UploadedFile::fake()->image('mine.png')],
            ])
            ->assertCreated()
            ->assertJsonPath('data.0.model', null)
            ->assertJsonPath('data.0.model_id', null);

        $this->actingAs($this->member)
            ->post('/api/media-library', [
                'website_id' => $hidden->id,
                'images' => [UploadedFile::fake()->image('hidden.png')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');

        $this->actingAs($this->member)
            ->post('/api/media-library', [
                'website_id' => $foreign->id,
                'images' => [UploadedFile::fake()->image('foreign.png')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');
    }

    public function test_admin_uploads_only_to_company_websites(): void
    {
        Storage::fake('public');

        $east = $this->site('east.example', $this->company);
        $west = $this->site('west.example', $this->siblingCompany);
        $foreign = $this->site('foreign.example', $this->otherCompany);

        $this->actingAs($this->admin)
            ->post('/api/media-library', [
                'website_id' => $east->id,
                'images' => [UploadedFile::fake()->image('east.png')],
            ])
            ->assertCreated();

        $this->actingAs($this->admin)
            ->post('/api/media-library', [
                'website_id' => $west->id,
                'images' => [UploadedFile::fake()->image('west.png')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');

        $this->actingAs($this->admin)
            ->post('/api/media-library', [
                'website_id' => $foreign->id,
                'images' => [UploadedFile::fake()->image('foreign.png')],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');
    }

    public function test_upload_requires_a_website_and_at_least_one_image(): void
    {
        Storage::fake('public');

        $website = $this->site('east.example', $this->company, [$this->member->id]);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/media-library', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['website_id', 'images']);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/media-library', ['website_id' => $website->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('images');
    }

    public function test_library_uploads_use_website_thumbs_or_the_default(): void
    {
        Storage::fake('public');

        $plain = $this->site('plain-thumbs.example', $this->company);
        $plainId = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $plain->id,
                'images' => [UploadedFile::fake()->image('square.png', 400, 400)],
            ])
            ->assertCreated()
            ->json('data.0.id');

        $plainMedia = Media::query()->findOrFail($plainId);
        [$width, $height] = getimagesize(Storage::disk('public')->path($this->thumbPath($plainMedia, 'default')));
        $this->assertSame(200, $width);
        $this->assertSame(200, $height);
        $this->assertMatchesRegularExpression('/^image_[0-9a-z]{26}\.png$/', $plainMedia->filename());

        $sized = $this->site('sized-thumbs.example', $this->company, [], [
            'site_settings' => [
                'thumbs' => [
                    ['name' => 'banner', 'width' => 80, 'height' => 40],
                ],
            ],
        ]);
        $sizedId = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $sized->id,
                'images' => [UploadedFile::fake()->image('wide.png', 400, 200)],
            ])
            ->assertCreated()
            ->json('data.0.id');

        $sizedMedia = Media::query()->findOrFail($sizedId);
        [$width, $height] = getimagesize(Storage::disk('public')->path($this->thumbPath($sizedMedia, 'banner')));
        $this->assertSame(80, $width);
        $this->assertSame(40, $height);
        Storage::disk('public')->assertMissing($this->thumbPath($sizedMedia, 'default'));
    }

    public function test_deleting_a_shared_file_keeps_the_bytes_until_the_last_row(): void
    {
        Storage::fake('public');

        $website = $this->site('shared.example', $this->company);
        $source = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $website->id,
                'images' => [UploadedFile::fake()->image('keep.png', 20, 20)],
            ])
            ->assertCreated()
            ->json('data.0');

        $original = Media::query()->findOrFail($source['id']);
        $copy = Media::query()->create([
            'user_id' => $this->superAdmin->id,
            'website_id' => $website->id,
            'customer_id' => $original->customer_id,
            'model' => Media::CONTENT,
            'model_id' => 9,
            'count' => 1,
            'path' => $original->path,
            'size' => $original->size,
        ]);

        $copy->delete();
        Storage::disk('public')->assertExists($original->path);
        $this->assertNotNull(Media::query()->find($original->id));

        $original->delete();
        Storage::disk('public')->assertMissing($original->path);
    }

    /**
     * @param  array<int, int>  $allowedUsers
     * @param  array<string, mixed>  $extra
     */
    private function site(string $domain, Company $company, array $allowedUsers = [], array $extra = []): WebSite
    {
        return WebSite::factory()->for($company)->create(array_merge([
            'domain' => $domain,
            'allowed_users' => $allowedUsers,
        ], $extra));
    }

    private function thumbPath(Media $media, string $name): string
    {
        return dirname($media->path).'/'.$name.'_'.basename($media->path);
    }

    private function media(WebSite $website, string $filename): Media
    {
        $website->loadMissing('company');

        return Media::query()->create([
            'user_id' => $this->member->id,
            'website_id' => $website->id,
            'customer_id' => $website->company?->customer_id,
            'model' => Media::CONTENT,
            'model_id' => 1,
            'count' => 1,
            'path' => 'customers/demo/'.$website->domain.'/202612/'.$filename,
            'size' => 2048,
        ]);
    }
}
