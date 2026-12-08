<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpaRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(RoleSeeder::class);
    }

    public function test_health_check_is_available(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_public_auth_and_notfound_pages_render_the_spa_shell(): void
    {
        foreach (['/auth/login', '/auth/access', '/auth/error', '/pages/notfound'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertViewIs('app')
                ->assertSee('<div id="app">', false)
                ->assertSee('csrf-token', false);
        }
    }

    public function test_staff_can_open_the_spa_at_the_root_and_deep_paths(): void
    {
        $admin = $this->userWithRole(RoleEnum::Admin);

        foreach ([
            '/', '/customers', '/customers/1/edit', '/companies', '/companies/1/edit', '/users', '/users/1/edit',
            '/profile', '/settings', '/uikit/charts', '/deep/nested/path',
        ] as $path) {
            $this->actingAs($admin)
                ->get($path)
                ->assertOk()
                ->assertViewIs('app')
                ->assertSee('<div id="app">', false);
        }

        $this->actingAs($this->userWithRole(RoleEnum::SuperAdmin))
            ->get('/blocks/free')
            ->assertOk()
            ->assertViewIs('app');
    }

    public function test_guests_are_redirected_from_spa_paths_to_the_login_screen(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/customers')->assertRedirect(route('login'));
        $this->get('/deep/nested/path')->assertRedirect(route('login'));
    }

    public function test_regular_users_are_redirected_from_spa_paths_to_the_access_page(): void
    {
        $user = $this->userWithRole(RoleEnum::User);

        $this->actingAs($user)->get('/')->assertRedirect(route('access'));
        $this->actingAs($user)->get('/customers')->assertRedirect(route('access'));
    }

    public function test_authenticated_staff_visiting_the_login_page_is_sent_to_the_application(): void
    {
        $this->actingAs($this->userWithRole(RoleEnum::Admin))
            ->get('/auth/login')
            ->assertRedirect('/');
    }

    public function test_the_spa_catch_all_does_not_capture_api_routes(): void
    {
        $admin = $this->userWithRole(RoleEnum::Admin);

        $this->getJson('/api/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('message', 'The route api/does-not-exist could not be found.');

        $this->actingAs($admin)
            ->getJson('/api/does-not-exist')
            ->assertNotFound();

        $this->getJson('/api')->assertNotFound();

        $this->getJson('/api/login')->assertStatus(405);

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_unknown_api_routes_return_json_even_without_an_accept_header(): void
    {
        $this->get('/api/does-not-exist')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_private_storage_get_route_is_shadowed_by_the_spa_catch_all(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('report.txt', 'private');

        $url = Storage::disk('local')->temporaryUrl('report.txt', now()->addMinutes(5));

        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($this->userWithRole(RoleEnum::Admin))
            ->get($url)
            ->assertOk()
            ->assertViewIs('app');
    }

    public function test_private_storage_upload_route_requires_a_signed_url(): void
    {
        Storage::fake('local');

        $this->call('PUT', '/storage/upload.txt', content: 'hello')
            ->assertForbidden();

        Storage::disk('local')->assertMissing('upload.txt');

        $signed = URL::temporarySignedRoute(
            'storage.local.upload',
            now()->addMinutes(5),
            ['path' => 'upload.txt', 'upload' => 1],
            absolute: false,
        );

        $this->call('PUT', $signed, content: 'hello')->assertNoContent();

        Storage::disk('local')->assertExists('upload.txt');
        $this->assertSame('hello', Storage::disk('local')->get('upload.txt'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(RoleEnum $role, array $attributes = []): User
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create($attributes);
        $user->assignRole(Role::findByName($role->value));

        return $user;
    }
}
