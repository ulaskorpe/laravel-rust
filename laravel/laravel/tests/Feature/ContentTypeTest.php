<?php

namespace Tests\Feature;

use App\Models\ContentType;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ContentTypeTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_super_admin_creates_updates_and_deletes_a_content_type(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'east.example']);

        $catalog = $this->actingAs($this->superAdmin)
            ->getJson('/api/content-types/catalog')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'input')
            ->json('data');

        $this->assertSame(['input', 'text', 'video'], array_column($catalog, 'type'));

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/content-types', $this->payload($website, [
                'title' => ['tr' => 'Anasayfa', 'en' => 'Homepage'],
            ]))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'anasayfa')
            ->assertJsonPath('data.company.id', $this->company->id)
            ->assertJsonPath('data.website.domain', 'east.example')
            ->assertJsonPath('data.fields.0.name', 'prologue')
            ->assertJsonPath('data.fields.0.type', 'text')
            ->assertJsonPath('data.fields.0.required', true)
            ->assertJsonPath('data.fields.0.sort', 1)
            ->assertJsonPath('data.fields.1.type', 'video')
            ->assertJsonPath('data.fields.2.name', 'alt başlık')
            ->assertJsonPath('data.fields.2.sort', 3)
            ->assertJsonPath('data.has_seo', true)
            ->assertJsonPath('data.has_link', false)
            ->assertJsonPath('data.contents_count', 0)
            ->assertJsonMissingPath('data.description')
            ->assertJsonMissingPath('data.has_prologue')
            ->assertJsonPath('data.resize_array.0.name', 'card')
            ->json('data');

        $this->assertFalse(Schema::hasColumn('content_types', 'slug'));
        $this->assertFalse(Schema::hasColumn('content_types', 'has_prologue'));

        $this->actingAs($this->superAdmin)
            ->putJson('/api/content-types/'.$created['id'], $this->payload($website, [
                'title' => ['tr' => 'Anasayfa', 'en' => 'Homepage'],
                'has_images' => false,
                'resize_array' => [['name' => 'card', 'width' => 640, 'height' => 360]],
                'show_in_menu' => false,
                'count' => 4,
                'icon' => 'pi pi-fw pi-home',
                'single' => true,
                'has_priority' => true,
            ]))
            ->assertOk()
            ->assertJsonPath('data.single', true)
            ->assertJsonPath('data.has_priority', false)
            ->assertJsonPath('data.has_count', true)
            ->assertJsonPath('data.has_images', false)
            ->assertJsonPath('data.resize_array', null)
            ->assertJsonPath('data.show_in_menu', false)
            ->assertJsonPath('data.count', null)
            ->assertJsonPath('data.icon', null);

        $stored = ContentType::query()->findOrFail($created['id']);
        $this->assertNull($stored->resize_array);
        $this->assertNull($stored->count);
        $this->assertNull($stored->icon);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/content-types/'.$created['id'])
            ->assertNoContent();

        $this->assertSoftDeleted('content_types', ['id' => $created['id']]);
    }

    public function test_admin_only_reaches_content_types_of_their_customer(): void
    {
        $ownSite = WebSite::factory()->for($this->company)->create(['domain' => 'east.example']);
        $siblingSite = WebSite::factory()->for($this->siblingCompany)->create(['domain' => 'west.example']);
        $foreignSite = WebSite::factory()->for($this->otherCompany)->create(['domain' => 'contoso.example']);

        $own = ContentType::factory()->create([
            'company_id' => $ownSite->company_id,
            'website_id' => $ownSite->id,
            'title' => ['tr' => 'Blog', 'en' => 'Blog'],
        ]);
        ContentType::factory()->create([
            'company_id' => $siblingSite->company_id,
            'website_id' => $siblingSite->id,
            'title' => ['tr' => 'Galeri', 'en' => 'Gallery'],
        ]);
        $foreign = ContentType::factory()->create([
            'company_id' => $foreignSite->company_id,
            'website_id' => $foreignSite->id,
            'title' => ['tr' => 'Duyuru', 'en' => 'Notice'],
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/content-types?search=gal')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title.tr', 'Galeri');

        $this->actingAs($this->admin)
            ->getJson('/api/content-types?website_id='.$foreignSite->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/content-types/'.$foreign->id)
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($foreignSite))
            ->assertJsonValidationErrors('website_id');

        $this->actingAs($this->admin)
            ->putJson('/api/content-types/'.$own->id, $this->payload($siblingSite, [
                'title' => ['tr' => 'Blog', 'en' => 'Blog'],
                'show_in_menu' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('data.website.id', $siblingSite->id)
            ->assertJsonPath('data.company.id', $this->siblingCompany->id);
    }

    public function test_user_cannot_open_content_types(): void
    {
        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'mine.example',
            'allowed_users' => [$this->member->id],
        ]);
        $type = ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
        ]);

        $this->actingAs($this->member)->getJson('/api/content-types')->assertForbidden();
        $this->actingAs($this->member)->getJson('/api/content-types/catalog')->assertForbidden();
        $this->actingAs($this->member)->getJson('/api/content-types/menu-orders?website_id='.$website->id)->assertForbidden();
        $this->actingAs($this->member)->getJson('/api/content-types/'.$type->id)->assertForbidden();
        $this->actingAs($this->member)
            ->postJson('/api/content-types', $this->payload($website))
            ->assertForbidden();
    }

    public function test_content_nodes_require_a_name_and_a_known_type(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'fields.example']);

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'fields' => [
                    ['name' => '   ', 'type' => 'text', 'required' => true, 'sort' => 1],
                ],
            ]))
            ->assertJsonValidationErrors('fields.0.name');

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'fields' => [
                    ['name' => 'youtube video', 'type' => 'embed', 'required' => false, 'sort' => 1],
                ],
            ]))
            ->assertJsonValidationErrors('fields.0.type');

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'fields' => [
                    ['name' => 'Prologue', 'type' => 'text', 'required' => true, 'sort' => 1],
                    ['name' => 'prologue', 'type' => 'input', 'required' => false, 'sort' => 2],
                ],
            ]))
            ->assertJsonValidationErrors('fields');
    }

    public function test_menu_order_shifts_the_other_types_on_the_website(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'menu.example']);
        $other = WebSite::factory()->for($this->company)->create(['domain' => 'other.example']);

        $first = ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'show_in_menu' => true,
            'count' => 1,
            'icon' => 'pi pi-fw pi-home',
        ]);
        $second = ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'show_in_menu' => true,
            'count' => 2,
            'icon' => 'pi pi-fw pi-book',
        ]);
        $third = ContentType::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'show_in_menu' => true,
            'count' => 3,
            'icon' => 'pi pi-fw pi-image',
        ]);
        $elsewhere = ContentType::factory()->create([
            'company_id' => $other->company_id,
            'website_id' => $other->id,
            'show_in_menu' => true,
            'count' => 1,
            'icon' => 'pi pi-fw pi-home',
        ]);

        $orders = $this->actingAs($this->admin)
            ->getJson('/api/content-types/menu-orders?website_id='.$website->id)
            ->assertOk()
            ->json('data');

        $this->assertSame([1, 2, 3], array_column($orders, 'count'));

        $created = $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, ['count' => 2]))
            ->assertCreated()
            ->assertJsonPath('data.count', 2)
            ->json('data');

        $this->assertSame(1, $first->refresh()->count);
        $this->assertSame(3, $second->refresh()->count);
        $this->assertSame(4, $third->refresh()->count);
        $this->assertSame(1, $elsewhere->refresh()->count);

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, ['count' => 6]))
            ->assertJsonValidationErrors('count');

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'count' => 2,
                'icon' => 'pi pi-fw pi-not-a-real-icon',
            ]))
            ->assertJsonValidationErrors('icon');

        $this->actingAs($this->admin)
            ->putJson('/api/content-types/'.$third->id, $this->payload($website, [
                'title' => ['tr' => 'Galeri', 'en' => 'Gallery'],
                'count' => 1,
            ]))
            ->assertOk()
            ->assertJsonPath('data.count', 1);

        $this->assertSame(2, $first->refresh()->count);
        $this->assertSame(3, ContentType::query()->findOrFail($created['id'])->count);
        $this->assertSame(4, $second->refresh()->count);

        $this->actingAs($this->admin)
            ->putJson('/api/content-types/'.$second->id, $this->payload($website, [
                'title' => ['tr' => 'Duyuru', 'en' => 'Notice'],
                'show_in_menu' => false,
            ]))
            ->assertOk()
            ->assertJsonPath('data.count', null);

        $this->assertSame(1, $third->refresh()->count);
        $this->assertSame(2, $first->refresh()->count);
        $this->assertSame(3, ContentType::query()->findOrFail($created['id'])->count);

        $this->actingAs($this->admin)
            ->deleteJson('/api/content-types/'.$created['id'])
            ->assertNoContent();

        $this->assertSame(1, $third->refresh()->count);
        $this->assertSame(2, $first->refresh()->count);
        $this->assertSame(1, $elsewhere->refresh()->count);
    }

    public function test_image_size_names_are_normalized(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'sizes.example']);

        $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'resize_array' => [
                    ['name' => 'Card', 'width' => 640, 'height' => 360],
                    ['name' => 'card', 'width' => 320, 'height' => 180],
                ],
            ]))
            ->assertJsonValidationErrors('resize_array.0.name');

        $created = $this->actingAs($this->admin)
            ->postJson('/api/content-types', $this->payload($website, [
                'show_in_menu' => false,
                'resize_array' => [
                    ['name' => 'Hero', 'width' => 1200, 'height' => 600],
                ],
            ]))
            ->assertCreated()
            ->json('data');

        $this->assertSame('hero', $created['resize_array'][0]['name']);
        $this->assertNull($created['count']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(WebSite $website, array $overrides = []): array
    {
        return array_replace($this->basePayload($website), $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function basePayload(WebSite $website): array
    {
        return [
            'website_id' => $website->id,
            'title' => ['tr' => 'Blog', 'en' => 'Blog'],
            'fields' => [
                ['name' => 'prologue', 'type' => 'text', 'required' => true, 'sort' => 1],
                ['name' => 'youtube video', 'type' => 'video', 'required' => false, 'sort' => 2],
                ['name' => 'alt başlık', 'type' => 'input', 'required' => false, 'sort' => 3],
            ],
            'single' => false,
            'active' => true,
            'has_keywords' => true,
            'has_images' => true,
            'has_seo' => true,
            'has_lang' => true,
            'has_view_until' => true,
            'has_link' => false,
            'has_priority' => true,
            'resize_array' => [
                ['name' => 'card', 'width' => 640, 'height' => 360],
            ],
            'show_in_menu' => true,
            'count' => 1,
            'icon' => 'pi pi-fw pi-book',
            'share_sm' => false,
        ];
    }
}
