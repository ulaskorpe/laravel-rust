<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Keyword;
use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_super_admin_manages_a_type_and_its_category_tree(): void
    {
        $website = $this->website();

        $createdType = $this->actingAs($this->superAdmin)
            ->postJson('/api/category-types', [
                'website_id' => $website->id,
                'name' => 'Places',
                'active' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Places')
            ->assertJsonPath('data.customer.id', $this->customer->id)
            ->assertJsonPath('data.company.id', $this->company->id)
            ->assertJsonPath('data.website.domain', 'east.example')
            ->assertJsonPath('data.languages.0', 'tr')
            ->assertJsonPath('data.categories_count', 0)
            ->json('data');

        $root = $this->actingAs($this->superAdmin)
            ->postJson('/api/categories', $this->categoryPayload($createdType['id'], [
                'name' => ['tr' => 'Kadıköy', 'en' => 'Kadikoy'],
                'count' => 2,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.slug.tr', 'kadikoy')
            ->assertJsonPath('data.slug.en', 'kadikoy')
            ->assertJsonPath('data.icon', null)
            ->assertJsonPath('data.parent_id', 0)
            ->assertJsonPath('data.product_count', 0)
            ->json('data');

        $child = $this->actingAs($this->superAdmin)
            ->postJson('/api/categories', $this->categoryPayload($createdType['id'], [
                'name' => ['tr' => 'Hasanpaşa', 'en' => 'Hasanpasa'],
                'parent_id' => $root['id'],
                'count' => 1,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.parent_id', $root['id'])
            ->assertJsonPath('data.slug.tr', 'hasanpasa')
            ->json('data');

        $room = Category::factory()->create([
            'category_type_id' => $createdType['id'],
            'name' => ['tr' => 'Oda', 'en' => 'Room'],
            'parent_id' => $child['id'],
        ]);

        $this->assertSame(
            ['Kadıköy', 'Hasanpaşa', 'Oda'],
            $room->parentTree()->map(fn (Category $category): string => (string) $category->name['tr'])->all(),
        );

        $this->actingAs($this->superAdmin)
            ->putJson('/api/categories/'.$child['id'], $this->categoryPayload($createdType['id'], [
                'name' => ['tr' => 'Moda', 'en' => 'Moda'],
                'parent_id' => $root['id'],
            ]))
            ->assertOk()
            ->assertJsonPath('data.slug.tr', 'moda');

        $this->actingAs($this->superAdmin)
            ->putJson('/api/categories/'.$root['id'], $this->categoryPayload($createdType['id'], [
                'parent_id' => $child['id'],
            ]))
            ->assertJsonValidationErrors('parent_id');

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/categories/'.$root['id'])
            ->assertJsonValidationErrors('category');

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/category-types/'.$createdType['id'])
            ->assertJsonValidationErrors('category_type');

        Category::query()->findOrFail($child['id'])->delete();
        Category::query()->findOrFail($room->id)->delete();

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/categories/'.$root['id'])
            ->assertNoContent();

        $this->assertSoftDeleted('categories', ['id' => $root['id']]);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/category-types/'.$createdType['id'])
            ->assertNoContent();

        $this->assertSoftDeleted('category_types', ['id' => $createdType['id']]);
    }

    public function test_active_flag_on_a_type_follows_onto_every_category(): void
    {
        $type = $this->type($this->website());
        $kept = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Bir', 'en' => 'One'],
            'active' => true,
        ]);
        $paused = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Iki', 'en' => 'Two'],
            'active' => false,
        ]);

        $this->actingAs($this->admin)
            ->putJson('/api/category-types/'.$type->id, [
                'website_id' => $type->website_id,
                'name' => $type->name,
                'active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.active', false);

        $this->assertFalse($kept->refresh()->active);
        $this->assertFalse($paused->refresh()->active);

        $this->actingAs($this->admin)
            ->postJson('/api/categories', $this->categoryPayload($type->id, ['active' => true]))
            ->assertCreated()
            ->assertJsonPath('data.active', false);

        $this->actingAs($this->admin)
            ->putJson('/api/category-types/'.$type->id, [
                'website_id' => $type->website_id,
                'name' => $type->name,
                'active' => true,
            ])
            ->assertOk();

        $this->assertTrue($kept->refresh()->active);
        $this->assertTrue($paused->refresh()->active);
    }

    public function test_names_follow_the_languages_selected_on_the_website(): void
    {
        $website = $this->website(['languages' => ['TR']]);
        $type = $this->type($website);

        $this->actingAs($this->admin)
            ->postJson('/api/categories', [
                'category_type_id' => $type->id,
                'name' => ['tr' => '', 'en' => 'Ignored'],
                'count' => 1,
                'parent_id' => 0,
            ])
            ->assertJsonValidationErrors('name.tr');

        $created = $this->actingAs($this->admin)
            ->postJson('/api/categories', [
                'category_type_id' => $type->id,
                'name' => ['tr' => 'Güneş Sistemi', 'en' => 'Ignored'],
                'count' => 1,
                'parent_id' => 0,
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug.tr', 'gunes-sistemi')
            ->assertJsonPath('data.slug.en', '')
            ->json('data');

        $this->assertSame(['tr' => 'Güneş Sistemi'], Category::query()->findOrFail($created['id'])->name);
    }

    public function test_admin_stays_inside_their_customer_and_cannot_delete_a_used_category(): void
    {
        $own = $this->type($this->website());
        $sibling = $this->type(WebSite::factory()->for($this->siblingCompany)->create(['domain' => 'west.example']));
        $foreign = $this->type(WebSite::factory()->for($this->otherCompany)->create(['domain' => 'contoso.example']), $this->otherCustomer->id);

        $this->actingAs($this->admin)
            ->getJson('/api/category-types')
            ->assertOk()
            ->assertJsonFragment(['id' => $own->id])
            ->assertJsonFragment(['id' => $sibling->id])
            ->assertJsonMissing(['id' => $foreign->id]);

        $this->actingAs($this->admin)
            ->postJson('/api/category-types', [
                'website_id' => $foreign->website_id,
                'name' => 'Foreign',
            ])
            ->assertJsonValidationErrors('website_id');

        $used = Category::factory()->create([
            'category_type_id' => $own->id,
            'name' => ['tr' => 'Urun', 'en' => 'Product'],
            'product_count' => 3,
        ]);

        $this->actingAs($this->admin)
            ->deleteJson('/api/categories/'.$used->id)
            ->assertJsonValidationErrors('category');

        $this->actingAs($this->admin)
            ->getJson('/api/categories/'.$foreign->categories()->create([
                'name' => ['tr' => 'Dis', 'en' => 'Out'],
                'count' => 1,
                'parent_id' => 0,
            ])->id)
            ->assertNotFound();
    }

    public function test_user_edits_categories_of_assigned_websites_and_cannot_open_types(): void
    {
        $website = $this->website(['allowed_users' => [$this->member->id]]);
        $other = WebSite::factory()->for($this->company)->create([
            'domain' => 'closed.example',
            'allowed_users' => [],
        ]);
        $type = $this->type($website);
        $hidden = $this->type($other);
        $own = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Benim', 'en' => 'Mine'],
        ]);
        Category::factory()->create([
            'category_type_id' => $hidden->id,
            'name' => ['tr' => 'Gizli', 'en' => 'Hidden'],
        ]);

        $this->actingAs($this->member)->getJson('/api/category-types')->assertForbidden();
        $this->actingAs($this->member)->getJson('/api/category-types/'.$type->id)->assertForbidden();
        $this->actingAs($this->member)
            ->postJson('/api/category-types', [
                'website_id' => $website->id,
                'name' => 'Nope',
            ])
            ->assertForbidden();

        $this->actingAs($this->member)
            ->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);

        $this->actingAs($this->member)
            ->getJson('/api/categories/types')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $type->id);

        $created = $this->actingAs($this->member)
            ->postJson('/api/categories', $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Yeni', 'en' => 'New'],
            ]))
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->member)
            ->putJson('/api/categories/'.$created['id'], $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Guncel', 'en' => 'Updated'],
            ]))
            ->assertOk()
            ->assertJsonPath('data.slug.en', 'updated');

        $this->actingAs($this->member)
            ->postJson('/api/categories', $this->categoryPayload($hidden->id))
            ->assertJsonValidationErrors('category_type_id');

        $this->actingAs($this->member)
            ->deleteJson('/api/categories/'.$created['id'])
            ->assertForbidden();

        $this->assertNotSoftDeleted('categories', ['id' => $created['id']]);
    }

    public function test_the_list_opens_one_level_at_a_time(): void
    {
        $type = $this->type($this->website(['domain' => 'tree.example']));
        $root = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Kok', 'en' => 'Root'],
            'parent_id' => 0,
            'count' => 1,
        ]);
        $child = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Alt', 'en' => 'Child'],
            'parent_id' => $root->id,
            'count' => 1,
        ]);
        Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Yaprak', 'en' => 'Leaf'],
            'parent_id' => $child->id,
            'count' => 1,
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/categories?parent_id=0')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $root->id)
            ->assertJsonPath('data.0.children_count', 1);

        $this->actingAs($this->admin)
            ->getJson('/api/categories?parent_id='.$root->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $child->id)
            ->assertJsonPath('data.0.children_count', 1);
    }

    public function test_saving_reorders_the_categories_under_the_same_parent(): void
    {
        $type = $this->type($this->website(['domain' => 'order.example']));
        $parent = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Ust', 'en' => 'Parent'],
            'parent_id' => 0,
            'count' => 1,
        ]);

        foreach (['One', 'Two', 'Three', 'Four', 'Five'] as $index => $name) {
            Category::factory()->create([
                'category_type_id' => $type->id,
                'name' => ['tr' => $name, 'en' => $name],
                'parent_id' => $parent->id,
                'count' => $index + 1,
            ]);
        }

        $created = $this->actingAs($this->admin)
            ->postJson('/api/categories', $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Yeni', 'en' => 'New'],
                'parent_id' => $parent->id,
                'count' => 2,
            ]))
            ->assertCreated()
            ->assertJsonPath('data.count', 2)
            ->json('data');

        $this->assertSame(
            ['One', 'New', 'Two', 'Three', 'Four', 'Five'],
            $this->siblingNames($parent->id),
        );

        $this->actingAs($this->admin)
            ->putJson('/api/categories/'.$created['id'], $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Yeni', 'en' => 'New'],
                'parent_id' => $parent->id,
                'count' => 4,
            ]))
            ->assertOk()
            ->assertJsonPath('data.count', 4);

        $this->assertSame(
            ['One', 'Two', 'Three', 'New', 'Four', 'Five'],
            $this->siblingNames($parent->id),
        );
        $this->assertSame(
            [1, 2, 3, 4, 5, 6],
            Category::query()->where('parent_id', $parent->id)->orderBy('count')->pluck('count')->all(),
        );
    }

    public function test_moving_a_category_shifts_both_parent_orders(): void
    {
        $type = $this->type($this->website(['domain' => 'move.example']));
        $turkey = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Türkiye', 'en' => 'Turkey'],
            'parent_id' => 0,
            'count' => 1,
        ]);
        $germany = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Almanya', 'en' => 'Germany'],
            'parent_id' => 0,
            'count' => 2,
        ]);
        $berlin = null;

        foreach (['Ankara' => 1, 'Izmir' => 2, 'Berlin' => 3, 'Antalya' => 4, 'Bursa' => 5] as $name => $count) {
            $row = Category::factory()->create([
                'category_type_id' => $type->id,
                'name' => ['tr' => $name, 'en' => $name],
                'parent_id' => $turkey->id,
                'count' => $count,
            ]);

            if ($name === 'Berlin') {
                $berlin = $row;
            }
        }

        foreach (['Munich' => 1, 'Hamburg' => 2, 'Cologne' => 3, 'Frankfurt' => 4, 'Stuttgart' => 5, 'Dresden' => 6] as $name => $count) {
            Category::factory()->create([
                'category_type_id' => $type->id,
                'name' => ['tr' => $name, 'en' => $name],
                'parent_id' => $germany->id,
                'count' => $count,
            ]);
        }

        $this->actingAs($this->admin)
            ->putJson('/api/categories/'.$berlin->id, $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Berlin', 'en' => 'Berlin'],
                'parent_id' => $germany->id,
                'count' => 5,
            ]))
            ->assertOk()
            ->assertJsonPath('data.parent_id', $germany->id)
            ->assertJsonPath('data.count', 5);

        $this->assertSame(['Ankara', 'Izmir', 'Antalya', 'Bursa'], $this->siblingNames($turkey->id));
        $this->assertSame(
            [1, 2, 3, 4],
            Category::query()->where('parent_id', $turkey->id)->orderBy('count')->pluck('count')->all(),
        );
        $this->assertSame(
            ['Munich', 'Hamburg', 'Cologne', 'Frankfurt', 'Berlin', 'Stuttgart', 'Dresden'],
            $this->siblingNames($germany->id),
        );
        $this->assertSame(
            [1, 2, 3, 4, 5, 6, 7],
            Category::query()->where('parent_id', $germany->id)->orderBy('count')->pluck('count')->all(),
        );
    }

    public function test_moving_a_category_takes_its_children_to_the_new_type(): void
    {
        $website = $this->website();
        $from = $this->type($website, $this->customer->id, ['name' => 'From']);
        $to = $this->type($website, $this->customer->id, ['name' => 'To']);
        $parent = Category::factory()->create([
            'category_type_id' => $from->id,
            'name' => ['tr' => 'Ust', 'en' => 'Parent'],
        ]);
        $child = Category::factory()->create([
            'category_type_id' => $from->id,
            'name' => ['tr' => 'Alt', 'en' => 'Child'],
            'parent_id' => $parent->id,
        ]);

        $this->actingAs($this->admin)
            ->putJson('/api/categories/'.$parent->id, $this->categoryPayload($to->id, [
                'name' => ['tr' => 'Ust', 'en' => 'Parent'],
                'parent_id' => 0,
            ]))
            ->assertOk()
            ->assertJsonPath('data.category_type_id', $to->id);

        $this->assertSame($to->id, $child->refresh()->category_type_id);
    }

    public function test_search_by_name_hides_unrelated_categories(): void
    {
        $type = $this->type($this->website(['domain' => 'search.example']));
        $turkey = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Türkiye', 'en' => 'Turkey'],
            'parent_id' => 0,
            'count' => 1,
        ]);
        $germany = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Almanya', 'en' => 'Germany'],
            'parent_id' => 0,
            'count' => 2,
        ]);
        $eskisehir = Category::factory()->create([
            'category_type_id' => $type->id,
            'name' => ['tr' => 'Eskişehir', 'en' => 'Eskisehir'],
            'parent_id' => $turkey->id,
            'count' => 1,
        ]);

        $ids = $this->actingAs($this->admin)
            ->getJson('/api/categories?search=Eskişehir')
            ->assertOk()
            ->json('data');

        $this->assertSame([$eskisehir->id], array_column($ids, 'id'));
        $this->assertNotContains($germany->id, array_column($ids, 'id'));
    }

    public function test_the_first_image_is_the_icon_and_tags_can_be_attached(): void
    {
        Storage::fake('public');
        $website = $this->website(['domain' => 'icon.example']);
        $type = $this->type($website);
        $keyword = Keyword::factory()->create([
            'customer_id' => $type->customer_id,
            'approved' => true,
        ]);

        $created = $this->actingAs($this->admin)
            ->postJson('/api/categories', $this->categoryPayload($type->id, [
                'images' => [
                    UploadedFile::fake()->image('first.png'),
                    UploadedFile::fake()->image('second.png'),
                ],
                'tag_ids' => [$keyword->id],
            ]))
            ->assertCreated()
            ->json('data');

        $this->assertCount(2, $created['images']);
        $this->assertSame($created['images'][0]['id'], $created['icon']);
        $this->assertSame($website->id, Media::query()->find($created['icon'])?->website_id);
        $this->assertSame($keyword->id, $created['tags'][0]['id']);

        $second = $created['images'][1]['id'];
        $first = $created['images'][0]['id'];

        $updated = $this->actingAs($this->admin)
            ->postJson('/api/categories/'.$created['id'], $this->categoryPayload($type->id, [
                'image_slots' => ['id:'.$second, 'id:'.$first],
            ]))
            ->assertOk()
            ->json('data');

        $this->assertSame($second, $updated['icon']);
        $this->assertSame([$second, $first], array_column($updated['images'], 'id'));

        $this->actingAs($this->admin)
            ->postJson('/api/categories', $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Diger', 'en' => 'Other'],
                'images' => [UploadedFile::fake()->create('notes.txt', 20, 'text/plain')],
            ]))
            ->assertJsonValidationErrors('images.0');
    }

    public function test_category_attaches_library_media_for_its_website(): void
    {
        Storage::fake('public');

        $website = $this->website(['domain' => 'cat-lib.example']);
        $other = $this->website(['domain' => 'cat-other.example']);
        $type = $this->type($website);
        $this->type($other);

        $libraryId = $this->actingAs($this->admin)
            ->post('/api/media-library', [
                'website_id' => $website->id,
                'images' => [UploadedFile::fake()->image('stock.png', 40, 40)],
            ])
            ->assertCreated()
            ->json('data.0.id');
        $foreignId = $this->actingAs($this->admin)
            ->post('/api/media-library', [
                'website_id' => $other->id,
                'images' => [UploadedFile::fake()->image('foreign.png', 40, 40)],
            ])
            ->assertCreated()
            ->json('data.0.id');

        $source = Media::query()->findOrFail($libraryId);

        $created = $this->actingAs($this->admin)
            ->post('/api/categories', $this->categoryPayload($type->id, [
                'image_slots' => ['lib:'.$libraryId],
            ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->json('data');

        $this->assertCount(1, $created['images']);
        $this->assertSame($created['images'][0]['id'], $created['icon']);
        $attached = Media::query()->findOrFail($created['images'][0]['id']);
        $this->assertNotSame($source->id, $attached->id);
        $this->assertSame($source->path, $attached->path);
        $this->assertSame(Media::CATEGORY, $attached->model);
        $this->assertSame($created['id'], $attached->model_id);
        $this->assertSame(1, $attached->count);

        $this->actingAs($this->admin)
            ->post('/api/categories', $this->categoryPayload($type->id, [
                'name' => ['tr' => 'Yabanci', 'en' => 'Foreign'],
                'image_slots' => ['lib:'.$foreignId],
            ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image_slots');
    }

    /**
     * @return list<string>
     */
    private function siblingNames(int $parentId): array
    {
        return Category::query()
            ->where('parent_id', $parentId)
            ->orderBy('count')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category): string => (string) $category->name['en'])
            ->all();
    }

    private function website(array $extra = []): WebSite
    {
        return WebSite::factory()->for($this->company)->create(array_merge([
            'domain' => 'east.example',
        ], $extra));
    }

    private function type(WebSite $website, ?int $customerId = null, array $extra = []): CategoryType
    {
        $website->loadMissing('company');

        return CategoryType::factory()->create(array_merge([
            'website_id' => $website->id,
            'company_id' => $website->company_id,
            'customer_id' => $customerId ?? (int) $website->company->customer_id,
        ], $extra));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function categoryPayload(int $typeId, array $extra = []): array
    {
        return array_merge([
            'category_type_id' => $typeId,
            'name' => ['tr' => 'Kategori', 'en' => 'Category'],
            'active' => true,
            'description' => null,
            'count' => 1,
            'parent_id' => 0,
            'icon' => null,
        ], $extra);
    }
}
