<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class UserTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_guests_cannot_use_the_user_api(): void
    {
        $id = $this->admin->id;

        $this->getJson('/api/users')->assertUnauthorized();
        $this->getJson("/api/users/{$id}")->assertUnauthorized();
    }

    public function test_regular_users_can_view_but_not_change_users(): void
    {
        $id = $this->admin->id;

        $this->actingAs($this->member);

        $this->getJson('/api/users')->assertOk();
        $this->getJson("/api/users/{$id}")->assertOk();

        $this->postJson('/api/users', [])->assertForbidden();
        $this->putJson("/api/users/{$id}", [])->assertForbidden();
        $this->postJson("/api/users/{$id}/suspend")->assertForbidden();
        $this->postJson("/api/users/{$id}/unsuspend")->assertForbidden();
    }

    public function test_customer_admin_only_sees_users_of_their_customer(): void
    {
        $emails = collect(
            $this->actingAs($this->admin)->getJson('/api/users')->assertOk()->json('data')
        )->pluck('email');

        $this->assertEqualsCanonicalizing(
            ['ada@northwind.test', 'mia@northwind.test', 'wes@northwind.test'],
            $emails->all()
        );

        $this->actingAs($this->admin)
            ->getJson('/api/users?company_id='.$this->otherCompany->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/users?company_id='.$this->siblingCompany->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'wes@northwind.test');
    }

    public function test_super_admin_sees_and_filters_every_user_but_not_themselves(): void
    {
        $ids = collect($this->actingAs($this->superAdmin)->getJson('/api/users')->assertOk()->json('data'))->pluck('id');
        $this->assertCount(4, $ids);
        $this->assertFalse($ids->contains($this->superAdmin->id));

        $this->actingAs($this->superAdmin)
            ->getJson('/api/users?search=Cora&role=user')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'cora@contoso.test');

        $customerIds = collect(
            $this->actingAs($this->superAdmin)
                ->getJson('/api/users?customer_id='.$this->otherCustomer->id)
                ->assertOk()
                ->json('data')
        )->pluck('customer.id')->unique()->values()->all();

        $this->assertSame([$this->otherCustomer->id], $customerIds);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/users?customer_id='.$this->customer->id.'&company_id='.$this->otherCompany->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/users?customer_id='.$this->customer->id.'&company_id='.$this->siblingCompany->id)
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_search_treats_like_wildcards_literally(): void
    {
        $this->actingAs($this->superAdmin)
            ->getJson('/api/users?search=%25')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_filter_parameters_are_validated(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/users?role=super-admin&per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role', 'per_page']);
    }

    public function test_show_returns_the_user_with_company_customer_settings_and_suspension(): void
    {
        $this->siblingCompany->suspend();
        $this->siblingMember->setting()->update(['lang' => 'tr']);

        $this->actingAs($this->admin)
            ->getJson('/api/users/'.$this->siblingMember->id)
            ->assertOk()
            ->assertJsonPath('data.id', $this->siblingMember->id)
            ->assertJsonPath('data.name', 'Wes West')
            ->assertJsonPath('data.email', 'wes@northwind.test')
            ->assertJsonPath('data.roles.0', 'user')
            ->assertJsonPath('data.company.name', 'Northwind West')
            ->assertJsonPath('data.customer.name', 'Northwind')
            ->assertJsonPath('data.settings.lang', 'tr')
            ->assertJsonPath('data.settings.appearance.color', 'emerald')
            ->assertJsonPath('data.settings.avatar_url', null)
            ->assertJsonPath('data.suspension.user', null)
            ->assertJsonPath('data.suspension.company', fn ($value) => $value !== null)
            ->assertJsonPath('data.suspension.customer', null)
            ->assertJsonStructure(['data' => ['created_at', 'email_verified_at']])
            ->assertJsonMissingPath('data.password');
    }

    public function test_super_admin_can_show_users_of_any_customer(): void
    {
        $this->actingAs($this->superAdmin)
            ->getJson('/api/users/'.$this->foreignMember->id)
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Contoso');
    }

    public function test_customer_admin_cannot_reach_users_of_another_customer_or_super_admins(): void
    {
        $id = $this->foreignMember->id;

        $this->actingAs($this->admin)->getJson("/api/users/{$id}")->assertNotFound();
        $this->actingAs($this->admin)->putJson("/api/users/{$id}", [
            'name' => 'Nope',
            'email' => 'nope@northwind.test',
            'company_id' => $this->company->id,
            'role' => 'user',
        ])->assertNotFound();
        $this->actingAs($this->admin)->postJson("/api/users/{$id}/suspend")->assertNotFound();
        $this->actingAs($this->admin)->postJson("/api/users/{$id}/unsuspend")->assertNotFound();
        $this->actingAs($this->admin)->getJson('/api/users/'.$this->superAdmin->id)->assertNotFound();
    }

    public function test_customer_admin_can_create_a_user_in_their_customer(): void
    {
        $created = $this->actingAs($this->admin)
            ->postJson('/api/users', [
                'name' => 'New Person',
                'email' => 'new@northwind.test',
                'password' => 'secret1',
                'company_id' => $this->siblingCompany->id,
                'role' => 'admin',
            ])
            ->assertCreated()
            ->assertJsonPath('data.company.id', $this->siblingCompany->id)
            ->json('data');

        $this->assertSame(['admin'], $created['roles']);

        $user = User::query()->findOrFail($created['id']);
        $this->assertTrue(Hash::check('secret1', $user->password));
        $this->assertNotNull($user->setting);
    }

    public function test_user_cannot_be_created_in_a_company_of_another_customer(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/users', [
                'name' => 'Foreign',
                'email' => 'foreign@northwind.test',
                'password' => 'secret1',
                'company_id' => $this->otherCompany->id,
                'role' => 'user',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->assertDatabaseMissing('users', ['email' => 'foreign@northwind.test']);
    }

    public function test_user_input_is_validated(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/users', ['role' => 'super-admin', 'email' => 'ada@northwind.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password', 'company_id', 'role']);

        $this->actingAs($this->admin)
            ->putJson('/api/users/'.$this->member->id, [
                'name' => 'Mia',
                'email' => 'ada@northwind.test',
                'company_id' => $this->company->id,
                'role' => 'user',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_be_updated_and_moved_to_another_company_of_the_same_customer(): void
    {
        $this->actingAs($this->admin)
            ->putJson('/api/users/'.$this->siblingMember->id, [
                'name' => 'Wes Updated',
                'email' => 'wes@northwind.test',
                'company_id' => $this->company->id,
                'role' => 'admin',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Wes Updated')
            ->assertJsonPath('data.company.id', $this->company->id)
            ->assertJsonPath('data.roles.0', 'admin');

        $this->assertTrue(Hash::check('password', $this->siblingMember->fresh()->password));
    }

    public function test_updating_with_a_password_changes_it(): void
    {
        $this->actingAs($this->superAdmin)
            ->putJson('/api/users/'.$this->member->id, [
                'name' => $this->member->name,
                'email' => $this->member->email,
                'password' => 'new-secret',
                'company_id' => $this->company->id,
                'role' => 'user',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-secret', $this->member->fresh()->password));
    }

    public function test_user_can_be_suspended_and_unsuspended_without_deleting_them(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->member->id.'/suspend')
            ->assertOk()
            ->assertJsonPath('data.suspended', fn ($value) => $value !== null);

        $this->assertNotNull($this->member->fresh()->suspended);
        $this->assertDatabaseHas('users', ['id' => $this->member->id, 'deleted_at' => null]);

        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->member->id.'/unsuspend')
            ->assertOk()
            ->assertJsonPath('data.suspended', null);

        $this->assertNull($this->member->fresh()->suspended);
    }

    public function test_a_user_cannot_suspend_themselves(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->admin->id.'/suspend')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->assertNull($this->admin->fresh()->suspended);
    }

    public function test_an_admin_without_a_company_sees_no_users(): void
    {
        $orphan = $this->userWithRole(RoleEnum::Admin);

        $this->actingAs($orphan)
            ->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
