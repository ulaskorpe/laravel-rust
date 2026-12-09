<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_guests_cannot_use_the_company_api(): void
    {
        $id = $this->company->id;

        $this->getJson('/api/companies')->assertUnauthorized();
        $this->getJson("/api/companies/{$id}")->assertUnauthorized();
        $this->getJson("/api/companies/{$id}/users")->assertUnauthorized();
    }

    public function test_regular_users_can_view_but_not_change_companies(): void
    {
        $id = $this->company->id;

        $this->actingAs($this->member);

        $this->getJson('/api/companies')->assertOk();
        $this->getJson("/api/companies/{$id}")->assertOk();
        $this->getJson("/api/companies/{$id}/users")->assertOk();

        $this->postJson('/api/companies', ['name' => 'Nope'])->assertForbidden();
        $this->putJson("/api/companies/{$id}", ['name' => 'Nope'])->assertForbidden();
        $this->postJson("/api/companies/{$id}/suspend")->assertForbidden();
        $this->postJson("/api/companies/{$id}/unsuspend")->assertForbidden();
    }

    public function test_customer_admin_only_sees_companies_of_their_customer(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/companies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Northwind East')
            ->assertJsonPath('data.0.users_count', 2)
            ->assertJsonPath('data.1.name', 'Northwind West');

        $this->actingAs($this->admin)
            ->getJson('/api/companies?customer_id='.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_super_admin_sees_every_company_and_can_filter(): void
    {
        $this->actingAs($this->superAdmin)
            ->getJson('/api/companies')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/companies?customer_id='.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Contoso HQ');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/companies?search=west')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Northwind West');
    }

    public function test_show_returns_the_company_with_its_customer(): void
    {
        $this->otherCustomer->suspend();

        $this->actingAs($this->admin)
            ->getJson('/api/companies/'.$this->company->id)
            ->assertOk()
            ->assertJsonPath('data.id', $this->company->id)
            ->assertJsonPath('data.name', 'Northwind East')
            ->assertJsonPath('data.users_count', 2)
            ->assertJsonPath('data.suspended', null)
            ->assertJsonPath('data.customer.id', $this->customer->id)
            ->assertJsonPath('data.customer.name', 'Northwind')
            ->assertJsonPath('data.customer.suspended', null)
            ->assertJsonStructure(['data' => ['created_at']]);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/companies/'.$this->otherCompany->id)
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Contoso')
            ->assertJsonPath('data.customer.suspended', fn ($value) => $value !== null);
    }

    public function test_customer_admin_cannot_reach_a_company_of_another_customer(): void
    {
        $id = $this->otherCompany->id;

        $this->actingAs($this->admin)->getJson("/api/companies/{$id}")->assertNotFound();
        $this->actingAs($this->admin)->getJson("/api/companies/{$id}/users")->assertNotFound();
        $this->actingAs($this->admin)->putJson("/api/companies/{$id}", ['name' => 'Hijack'])->assertNotFound();
        $this->actingAs($this->admin)->postJson("/api/companies/{$id}/suspend")->assertNotFound();
        $this->actingAs($this->admin)->postJson("/api/companies/{$id}/unsuspend")->assertNotFound();
    }

    public function test_company_users_lists_only_that_companys_users(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/companies/'.$this->company->id.'/users')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.email', 'ada@northwind.test')
            ->assertJsonPath('data.0.roles.0', 'admin')
            ->assertJsonPath('data.1.email', 'mia@northwind.test')
            ->assertJsonPath('data.1.company.name', 'Northwind East')
            ->assertJsonPath('meta.total', 2);

        $this->actingAs($this->admin)
            ->getJson('/api/companies/'.$this->company->id.'/users?role=user')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'mia@northwind.test');

        $this->actingAs($this->admin)
            ->getJson('/api/companies/'.$this->company->id.'/users?search=ada')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'ada@northwind.test');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/companies/'.$this->otherCompany->id.'/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'cora@contoso.test');
    }

    public function test_customer_admin_creates_companies_under_their_own_customer(): void
    {
        $created = $this->actingAs($this->admin)
            ->postJson('/api/companies', [
                'name' => 'Northwind South',
                'customer_id' => $this->otherCustomer->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.users_count', 0)
            ->json('data');

        $this->assertSame($this->customer->id, Company::query()->find($created['id'])->customer_id);
    }

    public function test_an_admin_without_a_company_cannot_create_companies(): void
    {
        $orphan = $this->userWithRole(RoleEnum::Admin);

        $this->actingAs($orphan)
            ->postJson('/api/companies', ['name' => 'Nowhere'])
            ->assertForbidden();
    }

    public function test_super_admin_creates_a_company_under_the_requested_customer(): void
    {
        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/companies', [
                'name' => 'Contoso Branch',
                'customer_id' => $this->otherCustomer->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.customer.id', $this->otherCustomer->id)
            ->json('data');

        $this->assertSame($this->otherCustomer->id, Company::query()->find($created['id'])->customer_id);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/companies', ['name' => 'No Customer'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer_id');

        $this->actingAs($this->superAdmin)
            ->postJson('/api/companies', ['name' => 'Ghost', 'customer_id' => 9999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer_id');
    }

    public function test_super_admin_can_rename_a_company_and_move_it_to_another_customer(): void
    {
        $this->actingAs($this->superAdmin)
            ->putJson('/api/companies/'.$this->company->id, [
                'name' => 'Northwind Central',
                'customer_id' => $this->otherCustomer->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind Central')
            ->assertJsonPath('data.customer.id', $this->otherCustomer->id);

        $company = $this->company->fresh();
        $this->assertSame('Northwind Central', $company->name);
        $this->assertSame($this->otherCustomer->id, $company->customer_id);
    }

    public function test_customer_admin_can_rename_a_company_but_cannot_move_it(): void
    {
        $this->actingAs($this->admin)
            ->putJson('/api/companies/'.$this->siblingCompany->id, [
                'name' => 'Northwind West Updated',
                'customer_id' => $this->otherCustomer->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind West Updated');

        $company = $this->siblingCompany->fresh();
        $this->assertSame('Northwind West Updated', $company->name);
        $this->assertSame($this->customer->id, $company->customer_id);
    }

    public function test_company_name_is_validated_in_the_requested_locale(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/companies', [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'The name field is required.');

        $this->actingAs($this->admin)
            ->postJson('/api/companies', [], ['X-Locale' => 'tr'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'ad alanı zorunludur.');
    }

    public function test_companies_can_be_suspended_and_unsuspended_without_deleting_them(): void
    {
        $id = $this->siblingCompany->id;

        $this->actingAs($this->admin)
            ->postJson("/api/companies/{$id}/suspend")
            ->assertOk()
            ->assertJsonPath('data.suspended', fn ($value) => $value !== null);

        $this->assertNotNull($this->siblingCompany->fresh()->suspended);
        $this->assertNull($this->siblingCompany->fresh()->deleted_at);

        $this->actingAs($this->admin)
            ->postJson("/api/companies/{$id}/unsuspend")
            ->assertOk()
            ->assertJsonPath('data.suspended', null);

        $this->assertNull($this->siblingCompany->fresh()->suspended);
    }
}
