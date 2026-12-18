<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Content;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_field_ids_stay_and_removed_fields_delete_their_items(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'east.example']);

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website))
            ->assertCreated()
            ->json('data');

        $this->assertTrue(Str::isUuid($created['fields'][0]['id']));

        $kept = $created['fields'][0];
        $removed = $created['fields'][1];
        $content = Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'İlk yazı',
            'count' => 1,
        ]);
        ContentItem::query()->create([
            'content_id' => $content->id,
            'field_id' => $kept['id'],
            'content' => 'prolog',
        ]);
        $doomed = ContentItem::query()->create([
            'content_id' => $content->id,
            'field_id' => $removed['id'],
            'content' => 'https://example.test/watch',
        ]);

        $updated = $this->actingAs($this->superAdmin)
            ->putJson('/api/content-types/'.$created['id'], $this->typePayload($website, [
                'has_link' => true,
                'fields' => [
                    $kept,
                    ['name' => 'yeni alan', 'type' => 'input', 'required' => false, 'sort' => 2],
                ],
            ]))
            ->assertOk()
            ->assertJsonPath('data.has_link', true)
            ->assertJsonPath('data.fields.0.id', $kept['id'])
            ->assertJsonPath('data.fields.0.name', 'prologue')
            ->assertJsonPath('data.contents_count', 1)
            ->json('data');

        $this->assertTrue(Str::isUuid($updated['fields'][1]['id']));
        $this->assertNotSame($removed['id'], $updated['fields'][1]['id']);
        $this->assertSoftDeleted('content_items', ['id' => $doomed->id]);
        $this->assertDatabaseHas('content_items', [
            'content_id' => $content->id,
            'field_id' => $kept['id'],
            'deleted_at' => null,
        ]);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/content-types/'.$created['id'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_type');

        $this->assertNotSoftDeleted('content_types', ['id' => $created['id']]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/content-types')
            ->assertOk()
            ->assertJsonPath('data.0.contents_count', 1);
    }

    public function test_navigation_follows_the_websites_a_user_can_see(): void
    {
        $east = WebSite::factory()->for($this->company)->create([
            'domain' => 'east.example',
            'allowed_users' => [$this->member->id],
        ]);
        $west = WebSite::factory()->for($this->siblingCompany)->create(['domain' => 'west.example']);
        $foreign = WebSite::factory()->for($this->otherCompany)->create(['domain' => 'contoso.example']);

        $this->menuType($east, 'Blog', 2);
        $this->menuType($east, 'Sayfa', 1);
        $this->menuType($west, 'Galeri', 1);
        $this->menuType($foreign, 'Duyuru', 1);
        ContentType::factory()->create([
            'company_id' => $east->company_id,
            'website_id' => $east->id,
            'title' => ['tr' => 'Gizli', 'en' => 'Hidden'],
            'show_in_menu' => false,
        ]);

        $admin = $this->actingAs($this->admin)
            ->getJson('/api/contents/navigation')
            ->assertOk()
            ->assertJsonPath('data.grouped', true)
            ->json('data');

        $this->assertSame(['east.example', 'west.example'], array_column($admin['websites'], 'domain'));
        $this->assertSame(
            ['Sayfa', 'Blog'],
            array_map(fn (array $type): string => $type['title']['tr'], $admin['websites'][0]['content_types']),
        );
        $this->assertSame('pi pi-fw pi-book', $admin['websites'][0]['content_types'][0]['icon']);

        $member = $this->actingAs($this->member)
            ->getJson('/api/contents/navigation')
            ->assertOk()
            ->assertJsonPath('data.grouped', false)
            ->json('data');

        $this->assertSame(['east.example'], array_column($member['websites'], 'domain'));
        $this->assertSame(
            ['Sayfa', 'Blog'],
            array_map(fn (array $type): string => $type['title']['tr'], $member['websites'][0]['content_types']),
        );

        $this->actingAs($this->member)
            ->getJson('/api/contents?content_type_id='.$admin['websites'][0]['content_types'][0]['id'])
            ->assertOk()
            ->assertJsonPath('content_type.title.tr', 'Sayfa')
            ->assertJsonPath('content_type.website.domain', 'east.example')
            ->assertJsonPath('data', []);

        $this->actingAs($this->member)
            ->getJson('/api/contents?content_type_id='.$admin['websites'][1]['content_types'][0]['id'])
            ->assertNotFound();
    }

    public function test_content_list_filters_by_title_and_language(): void
    {
        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'filter.example',
            'languages' => ['TR', 'EN'],
        ]);
        $type = ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'single' => false,
            'fields' => [
                ['id' => (string) Str::uuid(), 'name' => 'title', 'type' => 'input', 'required' => true, 'sort' => 1],
                ['id' => (string) Str::uuid(), 'name' => 'prologue', 'type' => 'text', 'required' => true, 'sort' => 2],
            ],
        ]);
        Content::factory()->create([
            'content_type_id' => $type->id,
            'website_id' => $website->id,
            'title' => 'Ankara notu',
            'lang' => 'tr',
            'count' => 1,
        ]);
        Content::factory()->create([
            'content_type_id' => $type->id,
            'website_id' => $website->id,
            'title' => 'Ankara note',
            'lang' => 'en',
            'count' => 2,
        ]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/contents?content_type_id='.$type->id.'&search=Ankara&lang=tr')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Ankara notu')
            ->assertJsonPath('content_type.languages.0', 'tr');

        $fields = $type->fresh()->contentFields();
        $prologue = collect($fields)->firstWhere('name', 'prologue');

        $this->actingAs($this->superAdmin)
            ->postJson('/api/contents', [
                'content_type_id' => $type->id,
                'title' => 'Yeni başlık',
                'lang' => 'tr',
                'items' => [
                    ['field_id' => $prologue['id'], 'content' => '<p>Gövde</p>'],
                ],
            ])
            ->assertCreated();
    }

    public function test_a_single_content_type_opens_one_record_per_website_language(): void
    {
        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'about.example',
            'languages' => ['TR', 'EN'],
        ]);

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'single' => true,
                'title' => ['tr' => 'Hakkımızda', 'en' => 'About us'],
            ]))
            ->assertCreated()
            ->assertJsonPath('data.has_count', true)
            ->json('data');

        $records = Content::query()->where('content_type_id', $created['id'])->orderBy('count')->get();

        $this->assertSame(['Hakkımızda', 'About us'], $records->pluck('title')->all());
        $this->assertSame(['tr', 'en'], $records->pluck('lang')->all());

        try {
            $records->first()->delete();
            $this->fail('A single content record was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('content', $exception->errors());
        }

        $this->assertNotSoftDeleted('contents', ['id' => $records->first()->id]);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => 'Yeni',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_type_id');

        $onlyTurkish = WebSite::factory()->for($this->company)->create([
            'domain' => 'tr-only.example',
            'languages' => ['TR'],
        ]);

        $turkish = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($onlyTurkish, [
                'single' => true,
                'title' => ['tr' => 'İletişim', 'en' => 'Contact'],
            ]))
            ->assertCreated()
            ->json('data');

        $this->assertSame(1, Content::query()->where('content_type_id', $turkish['id'])->count());
        $this->assertDatabaseHas('contents', [
            'content_type_id' => $turkish['id'],
            'title' => 'İletişim',
            'lang' => 'tr',
        ]);

        $about = $records->first();

        $this->actingAs($this->superAdmin)
            ->getJson('/api/contents/'.$about->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Hakkımızda')
            ->assertJsonPath('form.single', true);

        $this->actingAs($this->admin)
            ->getJson('/api/contents/'.$about->id)
            ->assertOk();

        $otherAdmin = $this->userWithRole(Role::Admin, $this->otherCompany, [
            'name' => 'Other Admin',
            'email' => 'other-admin@contoso.test',
        ]);

        $this->actingAs($otherAdmin)
            ->getJson('/api/contents/'.$about->id)
            ->assertNotFound();

        $this->actingAs($this->member)
            ->getJson('/api/contents/'.$about->id)
            ->assertNotFound();

        $this->actingAs($this->member)
            ->getJson('/api/contents/navigation')
            ->assertOk()
            ->assertJsonPath('data.websites', []);

        $this->actingAs($this->member)
            ->getJson('/api/content-types')
            ->assertForbidden();

        $website->update(['allowed_users' => [$this->member->id]]);
        ContentType::query()->whereKey($created['id'])->update(['show_in_menu' => true]);

        $this->actingAs($this->member)
            ->getJson('/api/contents/'.$about->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Hakkımızda');

        $this->actingAs($this->member)
            ->putJson('/api/contents/'.$about->id, [
                'title' => 'Hakkımızda güncel',
                'lang' => 'tr',
                'count' => 1,
                'items' => [
                    ['field_id' => $created['fields'][0]['id'], 'content' => '<p>Metin</p>'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Hakkımızda güncel');

        $this->actingAs($this->member)
            ->getJson('/api/contents/navigation')
            ->assertOk()
            ->assertJsonPath('data.websites.0.id', $website->id);

        $this->actingAs($this->siblingMember)
            ->getJson('/api/contents/navigation')
            ->assertOk()
            ->assertJsonPath('data.websites', []);
    }

    public function test_creating_a_content_saves_fields_order_and_images(): void
    {
        Storage::fake('public');
        Http::fake([
            'www.youtube.com/*' => Http::response(['title' => 'Video'], 200),
        ]);

        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'blog.example',
            'languages' => ['TR', 'EN'],
            'allowed_users' => [$this->member->id],
        ]);
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'has_images' => true,
                'has_link' => true,
            ]))
            ->assertCreated()
            ->json('data');

        $textId = $created['fields'][0]['id'];
        $videoId = $created['fields'][1]['id'];
        $first = Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'Bir',
            'count' => 1,
        ]);
        $second = Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'İki',
            'count' => 2,
        ]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/contents/form?content_type_id='.$created['id'])
            ->assertOk()
            ->assertJsonPath('data.identity.customer', 'Northwind')
            ->assertJsonPath('data.identity.company', 'Northwind East')
            ->assertJsonPath('data.identity.website', 'blog.example')
            ->assertJsonPath('data.record_count', 2)
            ->assertJsonPath('data.single', false)
            ->assertJsonPath('data.has_images', true);

        $this->actingAs($this->member)
            ->post('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => 'Üç',
                'lang' => 'tr',
                'count' => 2,
                'keywords' => 'ankara',
                'description' => 'Kısa açıklama',
                'link' => 'https://example.test/yazi',
                'view_until' => now()->addDay()->toDateString(),
                'items' => [
                    ['field_id' => $textId, 'content' => '<p>Gövde</p>'],
                    ['field_id' => $videoId, 'content' => 'dQw4w9WgxcQ'],
                ],
                'images' => [
                    UploadedFile::fake()->image('one.jpg', 20, 20),
                    UploadedFile::fake()->image('two.png', 20, 20),
                ],
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Üç')
            ->assertJsonPath('data.count', 2);

        $this->assertSame(1, $first->refresh()->count);
        $this->assertSame(3, $second->refresh()->count);
        $createdContent = Content::query()->where('title', 'Üç')->firstOrFail();
        $this->assertDatabaseHas('content_items', [
            'content_id' => $createdContent->id,
            'field_id' => $textId,
            'content' => '<p>Gövde</p>',
        ]);
        $this->assertSame('ankara', $createdContent->keywords);
        $this->assertSame('https://example.test/yazi', $createdContent->link);

        $stored = $createdContent->images()->get();
        $this->assertCount(2, $stored);
        $this->assertSame(1, $stored[0]->count);
        $this->assertStringStartsWith('customers/', $stored[0]->path);
        Storage::disk('public')->assertExists($stored[0]->path);

        $this->actingAs($this->member)
            ->postJson('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => 'Boş',
                'lang' => 'tr',
                'items' => [
                    ['field_id' => $textId, 'content' => '<p><br></p>'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.content');

        $this->actingAs($this->member)
            ->getJson('/api/contents/youtube?id=not-an-id')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('id');

        $hidden = WebSite::factory()->for($this->siblingCompany)->create(['domain' => 'west.example']);
        $hiddenType = ContentType::factory()->create([
            'company_id' => $hidden->company_id,
            'website_id' => $hidden->id,
            'single' => false,
        ]);

        $this->actingAs($this->member)
            ->postJson('/api/contents', [
                'content_type_id' => $hiddenType->id,
                'title' => 'Gizli',
            ])
            ->assertNotFound();
    }

    public function test_deleting_and_reordering_a_content_renumbers_the_type(): void
    {
        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'order.example',
            'languages' => ['TR'],
        ]);
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'has_lang' => true,
                'has_seo' => true,
            ]))
            ->assertCreated()
            ->json('data');

        $textId = $created['fields'][0]['id'];
        $rows = collect([1, 2, 3, 4])->map(fn (int $count) => Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'Kayıt '.$count,
            'count' => $count,
            'lang' => 'tr',
        ]));

        ContentItem::query()->create([
            'content_id' => $rows[2]->id,
            'field_id' => $textId,
            'content' => '<p>Üç</p>',
        ]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/contents/'.$rows[2]->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Kayıt 3')
            ->assertJsonPath('form.record_count', 4);

        $this->actingAs($this->superAdmin)
            ->putJson('/api/contents/'.$rows[2]->id, [
                'title' => 'Kayıt 3',
                'lang' => 'tr',
                'count' => 3,
                'description' => str_repeat('a', 256),
                'items' => [
                    ['field_id' => $textId, 'content' => '<p>Üç</p>'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('description');

        $this->actingAs($this->superAdmin)
            ->putJson('/api/contents/'.$rows[2]->id, [
                'title' => 'Öne alındı',
                'lang' => 'tr',
                'count' => 1,
                'keywords' => 'ankara, blog',
                'description' => 'Kısa açıklama',
                'items' => [
                    ['field_id' => $textId, 'content' => '<p>Üç</p>'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Öne alındı')
            ->assertJsonPath('data.count', 1);

        $this->assertSame(2, $rows[0]->refresh()->count);
        $this->assertSame(3, $rows[1]->refresh()->count);
        $this->assertSame(4, $rows[3]->refresh()->count);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/contents/'.$rows[1]->id)
            ->assertNoContent();

        $this->assertSoftDeleted('contents', ['id' => $rows[1]->id]);
        $this->assertSame(1, $rows[2]->refresh()->count);
        $this->assertSame(2, $rows[0]->refresh()->count);
        $this->assertSame(3, $rows[3]->refresh()->count);
    }

    public function test_reordering_one_language_leaves_the_other_language_in_place(): void
    {
        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'langs.example',
            'languages' => ['TR', 'EN'],
        ]);
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'has_lang' => true,
            ]))
            ->assertCreated()
            ->json('data');

        $turkish = collect([1, 2])->map(fn (int $count) => Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'TR '.$count,
            'count' => $count,
            'lang' => 'tr',
        ]));
        $english = collect([1, 2])->map(fn (int $count) => Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'EN '.$count,
            'count' => $count,
            'lang' => 'en',
        ]));

        $this->actingAs($this->superAdmin)
            ->getJson('/api/contents/form?content_type_id='.$created['id'])
            ->assertOk()
            ->assertJsonPath('data.record_counts.tr', 2)
            ->assertJsonPath('data.record_counts.en', 2);

        $this->actingAs($this->superAdmin)
            ->putJson('/api/contents/'.$turkish[0]->id, [
                'title' => 'TR 1',
                'count' => 2,
                'items' => [
                    ['field_id' => $created['fields'][0]['id'], 'content' => '<p>TR</p>'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.count', 2);

        $this->assertSame(1, $turkish[1]->refresh()->count);
        $this->assertSame(1, $english[0]->refresh()->count);
        $this->assertSame(2, $english[1]->refresh()->count);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/contents/'.$turkish[1]->id)
            ->assertNoContent();

        $this->assertSame(1, $turkish[0]->refresh()->count);
        $this->assertSame(1, $english[0]->refresh()->count);
        $this->assertSame(2, $english[1]->refresh()->count);
    }

    public function test_image_slots_renumber_saved_and_new_files(): void
    {
        Storage::fake('public');

        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'gallery.example',
            'languages' => ['TR', 'EN'],
        ]);
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'has_images' => true,
                'has_lang' => true,
            ]))
            ->assertCreated()
            ->json('data');
        $textId = $created['fields'][0]['id'];

        $content = Content::factory()->create([
            'content_type_id' => $created['id'],
            'website_id' => $website->id,
            'title' => 'Galeri',
            'count' => 1,
            'lang' => 'tr',
        ]);
        $first = Media::query()->create([
            'user_id' => $this->superAdmin->id,
            'website_id' => $website->id,
            'model' => Media::CONTENT,
            'model_id' => $content->id,
            'count' => 1,
            'path' => 'customers/one.jpg',
            'size' => 10,
        ]);
        $second = Media::query()->create([
            'user_id' => $this->superAdmin->id,
            'website_id' => $website->id,
            'model' => Media::CONTENT,
            'model_id' => $content->id,
            'count' => 2,
            'path' => 'customers/two.jpg',
            'size' => 10,
        ]);

        $this->actingAs($this->superAdmin)
            ->post('/api/contents/'.$content->id, [
                '_method' => 'PUT',
                'title' => 'Galeri',
                'lang' => 'en',
                'items' => [
                    ['field_id' => $textId, 'content' => '<p>Gövde</p>'],
                ],
                'image_slots' => [
                    'id:'.$second->id,
                    'new:0',
                    'id:'.$first->id,
                ],
                'images' => [
                    UploadedFile::fake()->image('three.jpg', 20, 20),
                ],
            ], ['Accept' => 'application/json'])
            ->assertOk();

        $ordered = $content->images()->get();

        $this->assertSame([$second->id, $ordered[1]->id, $first->id], $ordered->modelKeys());
        $this->assertSame([1, 2, 3], $ordered->pluck('count')->all());
        $this->assertSame('tr', $content->refresh()->lang);
    }

    public function test_content_images_use_type_sizes_then_website_sizes_then_the_default(): void
    {
        Storage::fake('public');

        $plain = WebSite::factory()->for($this->company)->create([
            'domain' => 'plain-thumbs.example',
            'languages' => ['TR'],
        ]);
        $sized = WebSite::factory()->for($this->company)->create([
            'domain' => 'site-thumbs.example',
            'languages' => ['TR'],
            'site_settings' => [
                'thumbs' => [
                    ['name' => 'banner', 'width' => 80, 'height' => 40],
                ],
            ],
        ]);

        $defaultMedia = $this->storeContentImage($plain, 'Varsayılan', [], 400, 400);
        [$width, $height] = getimagesize(Storage::disk('public')->path($this->thumbPath($defaultMedia, 'default')));
        $this->assertSame(200, $width);
        $this->assertSame(200, $height);
        Storage::disk('public')->assertMissing($this->thumbPath($defaultMedia, 'banner'));

        $websiteMedia = $this->storeContentImage($sized, 'Site ölçüsü', [], 400, 200);
        [$width, $height] = getimagesize(Storage::disk('public')->path($this->thumbPath($websiteMedia, 'banner')));
        $this->assertSame(80, $width);
        $this->assertSame(40, $height);
        Storage::disk('public')->assertMissing($this->thumbPath($websiteMedia, 'default'));

        $typeMedia = $this->storeContentImage($sized, 'Tür ölçüsü', [
            'resize_array' => [
                ['name' => 'card', 'width' => 50, 'height' => 50],
            ],
        ], 400, 400);
        [$width, $height] = getimagesize(Storage::disk('public')->path($this->thumbPath($typeMedia, 'card')));
        $this->assertSame(50, $width);
        $this->assertSame(50, $height);
        Storage::disk('public')->assertMissing($this->thumbPath($typeMedia, 'banner'));
        Storage::disk('public')->assertMissing($this->thumbPath($typeMedia, 'default'));
    }

    public function test_content_attaches_library_media_without_copying_the_file(): void
    {
        Storage::fake('public');

        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'reuse.example',
            'languages' => ['TR'],
            'allowed_users' => [$this->member->id],
        ]);
        $other = WebSite::factory()->for($this->company)->create([
            'domain' => 'other.example',
            'languages' => ['TR'],
            'allowed_users' => [$this->member->id],
        ]);
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, [
                'has_images' => true,
                'has_lang' => false,
            ]))
            ->assertCreated()
            ->json('data');

        $libraryId = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $website->id,
                'images' => [UploadedFile::fake()->image('stock.png', 40, 40)],
            ])
            ->assertCreated()
            ->json('data.0.id');
        $foreignId = $this->actingAs($this->superAdmin)
            ->post('/api/media-library', [
                'website_id' => $other->id,
                'images' => [UploadedFile::fake()->image('foreign.png', 40, 40)],
            ])
            ->assertCreated()
            ->json('data.0.id');

        $source = Media::query()->findOrFail($libraryId);

        $this->actingAs($this->member)
            ->post('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => 'Kütüphane',
                'items' => [
                    ['field_id' => $created['fields'][0]['id'], 'content' => '<p>Gövde</p>'],
                ],
                'image_slots' => ['lib:'.$libraryId],
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $content = Content::query()->where('title', 'Kütüphane')->firstOrFail();
        $attached = $content->images()->firstOrFail();

        $this->assertNotSame($source->id, $attached->id);
        $this->assertSame($source->path, $attached->path);
        $this->assertSame(Media::CONTENT, $attached->model);
        $this->assertSame($content->id, $attached->model_id);
        $this->assertSame(1, $attached->count);
        $this->assertSame(2, Media::query()->where('path', $source->path)->count());

        $this->actingAs($this->member)
            ->post('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => 'Yabancı',
                'items' => [
                    ['field_id' => $created['fields'][0]['id'], 'content' => '<p>Gövde</p>'],
                ],
                'image_slots' => ['lib:'.$foreignId],
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_slots');

        $attached->delete();
        Storage::disk('public')->assertExists($source->path);
        $this->assertNotNull(Media::query()->find($source->id));

        $source->delete();
        Storage::disk('public')->assertMissing($source->path);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function storeContentImage(WebSite $website, string $title, array $overrides, int $width, int $height): Media
    {
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->typePayload($website, array_replace([
                'has_images' => true,
                'has_lang' => false,
            ], $overrides)))
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->superAdmin)
            ->post('/api/contents', [
                'content_type_id' => $created['id'],
                'title' => $title,
                'items' => [
                    ['field_id' => $created['fields'][0]['id'], 'content' => '<p>Gövde</p>'],
                ],
                'images' => [
                    UploadedFile::fake()->image('photo.png', $width, $height),
                ],
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        return Content::query()->where('title', $title)->firstOrFail()->images()->firstOrFail();
    }

    private function thumbPath(Media $media, string $name): string
    {
        return dirname($media->path).'/'.$name.'_'.basename($media->path);
    }

    private function menuType(WebSite $website, string $title, int $count): ContentType
    {
        return ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'title' => ['tr' => $title, 'en' => $title],
            'show_in_menu' => true,
            'count' => $count,
            'icon' => 'pi pi-fw pi-book',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function typePayload(WebSite $website, array $overrides = []): array
    {
        return array_replace([
            'website_id' => $website->id,
            'title' => ['tr' => 'Blog', 'en' => 'Blog'],
            'fields' => [
                ['name' => 'prologue', 'type' => 'text', 'required' => true, 'sort' => 1],
                ['name' => 'youtube video', 'type' => 'video', 'required' => false, 'sort' => 2],
            ],
            'single' => false,
            'active' => true,
            'has_keywords' => false,
            'has_images' => false,
            'has_seo' => true,
            'has_lang' => true,
            'has_view_until' => true,
            'has_link' => false,
            'has_priority' => false,
            'show_in_menu' => false,
            'share_sm' => false,
        ], $overrides);
    }
}
