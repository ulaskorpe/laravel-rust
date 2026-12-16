<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/uikit/table')->assertRedirect(route('login'));
        $this->get('/auth/login')->assertOk();
    }

    public function test_staff_can_sign_in_and_open_the_application(): void
    {
        $superAdmin = $this->userWithRole(RoleEnum::SuperAdmin, [
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ]);
        $admin = $this->userWithRole(RoleEnum::Admin);

        $this->postJson('/api/login', [
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'ulaskorpe@admin.com')
            ->assertJsonPath('user.roles.0', RoleEnum::SuperAdmin->value);

        $this->assertAuthenticatedAs($superAdmin);
        $this->get('/')->assertOk();
        $this->get('/uikit/table')->assertOk();

        $this->actingAs($admin)->get('/pages/crud')->assertOk();
    }

    public function test_a_regular_user_can_sign_in_but_cannot_open_application_routes(): void
    {
        $user = $this->userWithRole(RoleEnum::User, [
            'email' => 'member@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'member@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.roles.0', RoleEnum::User->value);

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/landing')->assertOk();
        $this->actingAs($user)->get('/auth/login')->assertRedirect('/');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->userWithRole(RoleEnum::SuperAdmin, [
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ]);

        $this->postJson('/api/login', [
            'email' => 'ulaskorpe@admin.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    public function test_a_suspended_account_cannot_sign_in(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create([
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);
        $user->assignRole(Role::findByName(RoleEnum::Admin->value));
        $company->suspend();

        $this->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();

        $company->unsuspend();
        $user->suspend();

        $this->actingAs($user)->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_session_payload_names_the_company_used_in_the_panel_title(): void
    {
        $company = Company::factory()->create(['name' => 'Northwind']);
        $admin = User::factory()->for($company)->create([
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole(Role::findByName(RoleEnum::Admin->value));

        $this->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.company.name', 'Northwind');

        $this->postJson('/api/logout')->assertOk();

        $superAdmin = User::factory()->create([
            'email' => 'root@example.com',
            'password' => 'password',
        ]);
        $superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));

        $this->postJson('/api/login', [
            'email' => 'root@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.company', null);
    }

    public function test_authenticated_user_can_sign_out(): void
    {
        $admin = $this->userWithRole(RoleEnum::Admin);

        $this->actingAs($admin)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertGuest();
        $this->get('/')->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(RoleEnum $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole(Role::findByName($role->value));

        return $user;
    }
}
