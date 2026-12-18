<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Enums\WebsiteStatus;
use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_super_admin_can_manage_every_website(): void
    {
        $own = WebSite::factory()->for($this->company)->create(['domain' => 'east.example']);
        WebSite::factory()->for($this->otherCompany)->create(['domain' => 'contoso.example']);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/websites')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $westUser = $this->userWithRole(RoleEnum::User, $this->siblingCompany, [
            'name' => 'West User',
            'email' => 'west-user@northwind.test',
        ]);

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/websites', [
                'company_id' => $this->siblingCompany->id,
                'domain' => 'West.Example',
                'languages' => ['TR'],
                'allowed_users' => [$westUser->id],
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame('west.example', $created['domain']);
        $this->assertSame([$westUser->id], $created['allowed_users']);
        $this->assertSame('online', $created['status']);

        $this->actingAs($this->superAdmin)
            ->putJson('/api/websites/'.$own->id, array_merge($this->payload('renamed.example', [$this->member->id]), [
                'site_settings' => ['allow_comments' => false],
            ]))
            ->assertOk()
            ->assertJsonPath('data.domain', 'east.example')
            ->assertJsonPath('data.contact_information.phone', '555')
            ->assertJsonPath('data.contact_information.email', 'ada@northwind.test')
            ->assertJsonPath('data.contact_information.latitude', 41.01)
            ->assertJsonPath('data.contact_information.longitude', 29.01)
            ->assertJsonPath('data.allowed_users.0', $this->member->id)
            ->assertJsonPath('data.status', 'under_construction')
            ->assertJsonPath('data.suspended_data.text.TR', 'Yakında')
            ->assertJsonPath('data.site_settings.allow_comments', false);

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/websites/'.$own->id)
            ->assertNoContent();

        $this->assertSoftDeleted('web_sites', ['id' => $own->id]);
    }

    public function test_customer_admin_only_reaches_websites_of_their_companies(): void
    {
        $own = WebSite::factory()->for($this->company)->create(['domain' => 'east.example']);
        $sibling = WebSite::factory()->for($this->siblingCompany)->create(['domain' => 'west.example']);
        $foreign = WebSite::factory()->for($this->otherCompany)->create(['domain' => 'contoso.example']);

        $this->actingAs($this->admin)
            ->getJson('/api/websites')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/websites/'.$foreign->id)
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/websites', [
                'company_id' => $this->otherCompany->id,
                'domain' => 'nope.example',
            ])
            ->assertJsonValidationErrors('company_id');

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$sibling->id, $this->payload('west.example'))
            ->assertOk()
            ->assertJsonPath('data.domain', 'west.example');

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$own->id, $this->payload('east.example', [$this->foreignMember->id]))
            ->assertJsonValidationErrors('allowed_users');

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$own->id, $this->payload('east.example', [$this->admin->id]))
            ->assertJsonValidationErrors('allowed_users');

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$own->id, $this->payload('east.example', [$this->member->id]))
            ->assertOk()
            ->assertJsonPath('data.allowed_users.0', $this->member->id);
    }

    public function test_user_only_sees_assigned_websites_and_cannot_create_one(): void
    {
        $assigned = WebSite::factory()->for($this->company)->create([
            'domain' => 'mine.example',
            'allowed_users' => [$this->member->id],
        ]);
        $hidden = WebSite::factory()->for($this->company)->create([
            'domain' => 'hidden.example',
            'allowed_users' => [],
        ]);

        $this->actingAs($this->member)
            ->getJson('/api/websites')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.domain', 'mine.example');

        $this->actingAs($this->member)
            ->getJson('/api/websites/'.$hidden->id)
            ->assertNotFound();

        $this->actingAs($this->member)
            ->postJson('/api/websites', [
                'company_id' => $this->company->id,
                'domain' => 'new.example',
            ])
            ->assertForbidden();

        $this->actingAs($this->member)
            ->deleteJson('/api/websites/'.$assigned->id)
            ->assertForbidden();

        $this->actingAs($this->member)
            ->putJson('/api/websites/'.$assigned->id, $this->payload('mine.example', [$this->siblingMember->id]))
            ->assertOk()
            ->assertJsonPath('data.seo_information.TR.title', 'East')
            ->assertJsonPath('data.allowed_users.0', $this->member->id);
    }

    public function test_contact_email_must_be_valid(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'mail.example']);
        $payload = $this->payload('mail.example');
        $payload['contact_information']['email'] = 'not-an-email';

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$website->id, $payload)
            ->assertJsonValidationErrors('contact_information.email');
    }

    public function test_only_a_super_admin_can_suspend_or_release_a_website(): void
    {
        $website = WebSite::factory()->for($this->company)->create(['domain' => 'hold.example']);
        $suspend = $this->payload('hold.example');
        $suspend['status'] = WebsiteStatus::Suspended->value;

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$website->id, $suspend)
            ->assertJsonValidationErrors('status');

        $this->actingAs($this->superAdmin)
            ->putJson('/api/websites/'.$website->id, $suspend)
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $release = $this->payload('hold.example');
        $release['status'] = WebsiteStatus::Online->value;

        $this->actingAs($this->admin)
            ->putJson('/api/websites/'.$website->id, $release)
            ->assertJsonValidationErrors('status');

        $this->assertSame(WebsiteStatus::Suspended, $website->fresh()->status);

        $this->actingAs($this->superAdmin)
            ->putJson('/api/websites/'.$website->id, $release)
            ->assertOk()
            ->assertJsonPath('data.status', 'online');
    }

    public function test_a_logo_can_be_stored_for_a_visible_website(): void
    {
        Storage::fake('public');

        $website = WebSite::factory()->for($this->company)->create([
            'domain' => 'logo.example',
            'allowed_users' => [$this->member->id],
        ]);

        $this->actingAs($this->member)
            ->post('/api/websites/'.$website->id.'/logo', [
                'site_logo' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertOk()
            ->assertJsonPath('data.domain', 'logo.example');

        $media = Media::query()->find($website->fresh()->site_logo);

        $this->assertNotNull($media);
        Storage::disk('public')->assertExists($media->path);
        Storage::disk('public')->assertExists(dirname($media->path).'/default_'.basename($media->path));
    }

    /**
     * @param  array<int, int>  $allowedUsers
     * @return array<string, mixed>
     */
    private function payload(string $domain, array $allowedUsers = []): array
    {
        return [
            'domain' => $domain,
            'languages' => ['TR', 'EN'],
            'allowed_users' => $allowedUsers,
            'status' => 'under_construction',
            'contact_information' => [
                'phone' => '555',
                'email' => 'ada@northwind.test',
                'address' => 'East street',
                'latitude' => 41.01,
                'longitude' => 29.01,
            ],
            'social_media_links' => [
                'instagram' => ['url' => 'https://instagram.com/east', 'active' => true],
            ],
            'seo_information' => [
                'TR' => ['title' => 'East', 'keywords' => 'shop', 'description' => 'Store'],
                'EN' => ['title' => 'East', 'keywords' => 'shop', 'description' => 'Store'],
            ],
            'suspended_data' => [
                'title' => ['TR' => 'Başlık', 'EN' => 'Title'],
                'text' => ['TR' => 'Yakında', 'EN' => 'Soon'],
            ],
        ];
    }
}
