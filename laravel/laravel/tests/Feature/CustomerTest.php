<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_guests_cannot_use_the_customer_api(): void
    {
        $id = $this->customer->id;

        $this->getJson('/api/customers')->assertUnauthorized();
        $this->getJson("/api/customers/{$id}")->assertUnauthorized();
        $this->getJson("/api/customers/{$id}/companies")->assertUnauthorized();
        $this->getJson("/api/customers/{$id}/users")->assertUnauthorized();
    }

    public function test_regular_users_can_view_but_not_change_their_customer(): void
    {
        $id = $this->customer->id;

        $this->actingAs($this->member);

        $this->getJson('/api/customers')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/customers/{$id}")->assertOk();
        $this->getJson("/api/customers/{$id}/companies")->assertOk();
        $this->getJson("/api/customers/{$id}/users")->assertOk();

        $this->postJson("/api/customers/{$id}/suspend")->assertForbidden();
        $this->postJson("/api/customers/{$id}/unsuspend")->assertForbidden();
        $this->putJson("/api/customers/{$id}", ['name' => 'Nope'])->assertForbidden();
        $this->postJson('/api/customers', ['name' => 'Nope'])->assertForbidden();
    }

    public function test_customer_admin_only_sees_their_own_customer(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Northwind')
            ->assertJsonPath('data.0.companies_count', 2)
            ->assertJsonPath('data.0.users_count', 3);
    }

    public function test_super_admin_sees_every_customer_and_can_search(): void
    {
        $this->actingAs($this->superAdmin)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Contoso')
            ->assertJsonPath('data.1.name', 'Northwind');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/customers?search=north')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Northwind');
    }

    public function test_show_returns_the_customer_with_its_counts(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->customer->id)
            ->assertOk()
            ->assertJsonPath('data.id', $this->customer->id)
            ->assertJsonPath('data.name', 'Northwind')
            ->assertJsonPath('data.suspended', null)
            ->assertJsonPath('data.companies_count', 2)
            ->assertJsonPath('data.users_count', 3)
            ->assertJsonStructure(['data' => ['created_at']]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/customers/'.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Contoso');
    }

    public function test_customer_admin_cannot_show_another_customer(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->otherCustomer->id)
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->otherCustomer->id.'/companies')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->otherCustomer->id.'/users')
            ->assertNotFound();
    }

    public function test_customer_companies_lists_only_that_customers_companies(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->customer->id.'/companies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Northwind East')
            ->assertJsonPath('data.0.users_count', 2)
            ->assertJsonPath('data.1.name', 'Northwind West')
            ->assertJsonPath('data.1.users_count', 1)
            ->assertJsonPath('meta.total', 2);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/customers/'.$this->otherCustomer->id.'/companies')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Contoso HQ');

        $this->actingAs($this->admin)
            ->getJson('/api/customers/'.$this->customer->id.'/companies?search=west')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Northwind West');
    }

    public function test_customer_users_lists_only_that_customers_users_with_filters(): void
    {
        $emails = fn (string $query) => collect(
            $this->actingAs($this->admin)
                ->getJson('/api/customers/'.$this->customer->id.'/users'.$query)
                ->assertOk()
                ->json('data')
        )->pluck('email')->all();

        $this->assertEqualsCanonicalizing(
            ['ada@northwind.test', 'mia@northwind.test', 'wes@northwind.test'],
            $emails('')
        );
        $this->assertSame(['ada@northwind.test'], $emails('?role=admin'));
        $this->assertSame(['mia@northwind.test'], $emails('?search=mia'));
        $this->assertSame(['wes@northwind.test'], $emails('?company_id='.$this->siblingCompany->id));

        $this->actingAs($this->superAdmin)
            ->getJson('/api/customers/'.$this->otherCustomer->id.'/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'cora@contoso.test')
            ->assertJsonPath('data.0.company.name', 'Contoso HQ');
    }

    public function test_only_super_admin_can_create_and_update_customers(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/customers', ['name' => 'Nope'])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->putJson('/api/customers/'.$this->customer->id, ['name' => 'Nope'])
            ->assertForbidden();

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/customers', ['name' => 'Fabrikam'])
            ->assertCreated()
            ->assertJsonPath('data.companies_count', 0)
            ->json('data');

        $this->actingAs($this->superAdmin)
            ->putJson('/api/customers/'.$created['id'], ['name' => 'Fabrikam Ltd'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Fabrikam Ltd');

        $this->assertDatabaseHas('customers', ['id' => $created['id'], 'name' => 'Fabrikam Ltd']);
    }

    public function test_customer_name_is_validated(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/api/customers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->actingAs($this->superAdmin)
            ->putJson('/api/customers/'.$this->customer->id, ['name' => str_repeat('a', 256)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_suspending_a_customer_keeps_its_records_and_can_be_undone(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/suspend')
            ->assertOk()
            ->assertJsonPath('data.suspended', fn ($value) => $value !== null);

        $this->assertNotNull($this->otherCustomer->fresh()->suspended);
        $this->assertNull($this->otherCustomer->fresh()->deleted_at);
        $this->assertNotNull(Company::query()->find($this->otherCompany->id));
        $this->assertDatabaseHas('users', ['id' => $this->foreignMember->id]);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/unsuspend')
            ->assertOk()
            ->assertJsonPath('data.suspended', null);

        $this->assertNull($this->otherCustomer->fresh()->suspended);
    }

    public function test_customer_admin_can_only_suspend_their_own_customer(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/suspend')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/unsuspend')
            ->assertNotFound();

        $this->actingAs($this->userWithRole(RoleEnum::Admin, $this->siblingCompany))
            ->postJson('/api/customers/'.$this->customer->id.'/suspend')
            ->assertOk();

        $this->assertNotNull($this->customer->fresh()->suspended);
    }
}
