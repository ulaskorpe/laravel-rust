<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\ContentType;
use App\Models\Keyword;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class KeywordTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private WebSite $website;

    private ContentType $type;

    private Content $content;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();

        $this->website = WebSite::factory()->for($this->company)->create([
            'domain' => 'east.example',
            'allowed_users' => [$this->member->id],
        ]);
        $this->type = ContentType::factory()->create([
            'company_id' => $this->company->id,
            'website_id' => $this->website->id,
            'has_keywords' => true,
            'title' => ['tr' => 'Blog', 'en' => 'Blog'],
        ]);
        $this->content = Content::factory()->create([
            'content_type_id' => $this->type->id,
            'website_id' => $this->website->id,
            'title' => 'Yazı',
            'lang' => 'tr',
        ]);
    }

    public function test_staff_creates_an_approved_tag_and_a_user_creates_one_that_waits(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/keywords', ['name' => 'Yaz Etkinliği'])
            ->assertCreated()
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.approved', true)
            ->assertJsonPath('data.slug', 'yaz-etkinligi')
            ->assertJsonPath('data.customer_id', $this->customer->id);

        $this->actingAs($this->member)
            ->postJson('/api/keywords', ['name' => 'Yaz Etkinliği'])
            ->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('data.approved', true);

        $pending = $this->actingAs($this->member)
            ->postJson('/api/keywords', ['name' => 'Taslak etiket'])
            ->assertCreated()
            ->assertJsonPath('data.approved', false)
            ->assertJsonPath('data.slug', 'taslak-etiket')
            ->json('data');

        $this->actingAs($this->superAdmin)
            ->postJson('/api/keywords', ['name' => 'Yaz Etkinliği', 'customer_id' => $this->otherCustomer->id])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'yaz-etkinligi')
            ->assertJsonPath('data.customer_id', $this->otherCustomer->id);

        $this->actingAs($this->member)
            ->getJson('/api/keywords?search=taslak')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($this->admin)
            ->getJson('/api/keywords?pending=1')
            ->assertOk()
            ->assertJsonPath('pending_count', 1)
            ->assertJsonPath('data.0.id', $pending['id'])
            ->assertJsonPath('data.0.attachments_count', 0);

        $this->actingAs($this->admin)
            ->postJson('/api/keywords/'.$pending['id'].'/approve')
            ->assertOk()
            ->assertJsonPath('data.approved', true);

        $this->actingAs($this->member)
            ->postJson('/api/keywords/'.$pending['id'].'/approve')
            ->assertForbidden();

        $this->actingAs($this->member)
            ->deleteJson('/api/keywords/'.$pending['id'])
            ->assertForbidden();
    }

    public function test_suggestions_hide_unapproved_tags_from_users(): void
    {
        Keyword::factory()->create([
            'customer_id' => $this->customer->id,
            'name' => 'Ankara turu',
            'approved' => true,
        ]);
        Keyword::factory()->create([
            'customer_id' => $this->customer->id,
            'name' => 'Ankara taslak',
            'approved' => false,
        ]);
        Keyword::factory()->create([
            'customer_id' => $this->otherCustomer->id,
            'name' => 'Ankara disari',
            'approved' => true,
        ]);

        $user = $this->actingAs($this->member)
            ->getJson('/api/keywords/suggest?q=ankara')
            ->assertOk()
            ->json('data');

        $this->assertSame(['Ankara turu'], array_column($user, 'name'));

        $staff = $this->actingAs($this->admin)
            ->getJson('/api/keywords/suggest?q=ankara')
            ->assertOk()
            ->json('data');

        $this->assertEqualsCanonicalizing(['Ankara turu', 'Ankara taslak'], array_column($staff, 'name'));
    }

    public function test_a_content_record_keeps_each_tag_once_and_detach_leaves_the_tag(): void
    {
        $approved = Keyword::factory()->create([
            'customer_id' => $this->customer->id,
            'name' => 'Onaylı',
            'approved' => true,
        ]);
        $foreign = Keyword::factory()->create([
            'customer_id' => $this->otherCustomer->id,
            'name' => 'Yabancı',
            'approved' => true,
        ]);

        $this->actingAs($this->member)
            ->postJson('/api/contents/'.$this->content->id.'/keywords', ['keyword_id' => $approved->id])
            ->assertCreated()
            ->assertJsonPath('data.id', $approved->id);

        $this->actingAs($this->member)
            ->postJson('/api/contents/'.$this->content->id.'/keywords', ['keyword_id' => $approved->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('keyword_id');

        $this->actingAs($this->member)
            ->postJson('/api/contents/'.$this->content->id.'/keywords', ['keyword_id' => $foreign->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('keyword_id');

        $created = $this->actingAs($this->member)
            ->postJson('/api/contents/'.$this->content->id.'/keywords', ['name' => 'Yeni etiket'])
            ->assertCreated()
            ->assertJsonPath('data.approved', false)
            ->json('data');

        $this->assertDatabaseHas('keywordables', [
            'keyword_id' => $approved->id,
            'model' => 'Content',
            'model_id' => $this->content->id,
        ]);
        $this->assertSame(1, DB::table('keywordables')->where('keyword_id', $approved->id)->count());

        $this->actingAs($this->member)
            ->getJson('/api/contents/'.$this->content->id)
            ->assertOk()
            ->assertJsonPath('form.customer_id', $this->customer->id)
            ->assertJsonPath('data.tags.0.name', 'Onaylı')
            ->assertJsonPath('data.tags.1.name', 'Yeni etiket');

        $this->actingAs($this->member)
            ->deleteJson('/api/contents/'.$this->content->id.'/keywords/'.$approved->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('keywordables', ['keyword_id' => $approved->id]);
        $this->assertNotSoftDeleted('keywords', ['id' => $approved->id]);

        $this->actingAs($this->admin)
            ->deleteJson('/api/keywords/'.$created['id'])
            ->assertNoContent();

        $this->assertSoftDeleted('keywords', ['id' => $created['id']]);
        $this->assertDatabaseMissing('keywordables', ['keyword_id' => $created['id']]);
    }

    public function test_creating_content_attaches_tags_and_deleting_content_drops_only_the_link(): void
    {
        $keyword = Keyword::factory()->create([
            'customer_id' => $this->customer->id,
            'name' => 'Gezi',
            'approved' => false,
        ]);
        $fieldId = $this->type->fields[0]['id'];

        $created = $this->actingAs($this->member)
            ->postJson('/api/contents', [
                'content_type_id' => $this->type->id,
                'title' => 'Yeni yazı',
                'lang' => 'tr',
                'items' => [
                    ['field_id' => $fieldId, 'content' => '<p>Gövde</p>'],
                ],
                'tag_ids' => [$keyword->id, $keyword->id],
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(1, DB::table('keywordables')->where('model_id', $created['id'])->where('keyword_id', $keyword->id)->count());

        $this->actingAs($this->admin)
            ->getJson('/api/keywords?search=gezi')
            ->assertOk()
            ->assertJsonPath('data.0.attachments_count', 1);

        $this->actingAs($this->admin)
            ->deleteJson('/api/contents/'.$created['id'])
            ->assertNoContent();

        $this->assertDatabaseMissing('keywordables', ['model_id' => $created['id']]);
        $this->assertNotSoftDeleted('keywords', ['id' => $keyword->id]);
    }
}
