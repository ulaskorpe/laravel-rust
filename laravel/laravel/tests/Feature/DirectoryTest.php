<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Company $company;

    private Company $siblingCompany;

    private Customer $otherCustomer;

    private Company $otherCompany;

    private User $admin;

    private User $member;

    private User $siblingMember;

    private User $foreignMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->customer = Customer::factory()->create(['name' => 'Northwind']);
        $this->company = Company::factory()->for($this->customer)->create(['name' => 'Northwind East']);
        $this->siblingCompany = Company::factory()->for($this->customer)->create(['name' => 'Northwind West']);
        $this->otherCustomer = Customer::factory()->create(['name' => 'Contoso']);
        $this->otherCompany = Company::factory()->for($this->otherCustomer)->create(['name' => 'Contoso HQ']);

        $this->admin = $this->userWithRole(RoleEnum::Admin, $this->company, ['name' => 'Ada Admin', 'email' => 'ada@northwind.test']);
        $this->member = $this->userWithRole(RoleEnum::User, $this->company, ['name' => 'Mia Member', 'email' => 'mia@northwind.test']);
        $this->siblingMember = $this->userWithRole(RoleEnum::User, $this->siblingCompany, ['name' => 'Wes West', 'email' => 'wes@northwind.test']);
        $this->foreignMember = $this->userWithRole(RoleEnum::User, $this->otherCompany, ['name' => 'Cora Contoso', 'email' => 'cora@contoso.test']);
    }

    public function test_customer_admin_sees_only_their_customer_companies_and_users(): void
    {
        $this->actingAs($this->admin)
            ->getJson('/api/companies')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Northwind East')
            ->assertJsonPath('data.1.name', 'Northwind West');

        $users = $this->actingAs($this->admin)->getJson('/api/users')->assertOk()->json('data');
        $emails = collect($users)->pluck('email');

        $this->assertEqualsCanonicalizing([
            'ada@northwind.test',
            'mia@northwind.test',
            'wes@northwind.test',
        ], $emails->all());

        $this->actingAs($this->admin)
            ->getJson('/api/companies?customer_id='.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/users?company_id='.$this->otherCompany->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($this->admin)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Northwind');
    }

    public function test_super_admin_can_see_and_filter_every_record(): void
    {
        $superAdmin = User::factory()->create([
            'company_id' => null,
            'email' => 'root@example.test',
        ]);
        $superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));

        $this->actingAs($superAdmin)
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($superAdmin)
            ->getJson('/api/companies?customer_id='.$this->otherCustomer->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Contoso HQ');

        $this->actingAs($superAdmin)
            ->getJson('/api/users?search=Cora&role=user')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'cora@contoso.test');

        $ids = collect($this->actingAs($superAdmin)->getJson('/api/users')->json('data'))->pluck('id');
        $this->assertFalse($ids->contains($superAdmin->id));
    }

    public function test_customer_admin_can_manage_their_companies_and_users(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/customers', ['name' => 'Nope'])
            ->assertForbidden();

        $createdCompany = $this->actingAs($this->admin)
            ->postJson('/api/companies', [
                'name' => 'Northwind South',
                'customer_id' => $this->otherCustomer->id,
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame($this->customer->id, Company::query()->find($createdCompany['id'])->customer_id);

        $this->actingAs($this->admin)
            ->putJson('/api/companies/'.$this->otherCompany->id, ['name' => 'Hijack'])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/companies/'.$this->otherCompany->id.'/suspend')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/companies/'.$createdCompany['id'].'/suspend')
            ->assertOk();

        $this->assertNotNull(Company::query()->find($createdCompany['id'])->suspended);
        $this->assertNull(Company::query()->find($createdCompany['id'])->deleted_at);

        $this->actingAs($this->admin)
            ->postJson('/api/companies/'.$createdCompany['id'].'/unsuspend')
            ->assertOk();

        $this->assertNull(Company::query()->find($createdCompany['id'])->suspended);

        $createdUser = $this->actingAs($this->admin)
            ->postJson('/api/users', [
                'name' => 'New Person',
                'email' => 'new@northwind.test',
                'password' => 'secret1',
                'company_id' => $this->siblingCompany->id,
                'role' => 'admin',
            ])
            ->assertCreated()
            ->json('data');

        $this->assertSame(['admin'], $createdUser['roles']);

        $this->actingAs($this->admin)
            ->putJson('/api/users/'.$this->siblingMember->id, [
                'name' => 'Wes Updated',
                'email' => 'wes@northwind.test',
                'company_id' => $this->company->id,
                'role' => 'user',
            ])
            ->assertOk()
            ->assertJsonPath('data.company.id', $this->company->id);

        $this->assertTrue(Hash::check('password', $this->siblingMember->fresh()->password));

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

        $this->actingAs($this->admin)
            ->putJson('/api/users/'.$this->foreignMember->id, [
                'name' => 'Nope',
                'email' => 'nope@northwind.test',
                'company_id' => $this->company->id,
                'role' => 'user',
            ])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->foreignMember->id.'/suspend')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->admin->id.'/suspend')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user');

        $this->actingAs($this->admin)
            ->postJson('/api/users/'.$this->member->id.'/suspend')
            ->assertOk();

        $this->assertNotNull($this->member->fresh()->suspended);
        $this->assertDatabaseHas('users', ['id' => $this->member->id]);

        $this->actingAs($this->admin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/suspend')
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->postJson('/api/customers/'.$this->customer->id.'/suspend')
            ->assertOk();

        $this->assertNotNull($this->customer->fresh()->suspended);
        $this->assertNull($this->customer->fresh()->deleted_at);
    }

    public function test_super_admin_can_manage_customers(): void
    {
        $superAdmin = User::factory()->create([
            'company_id' => null,
            'email' => 'root-crud@example.test',
        ]);
        $superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));

        $created = $this->actingAs($superAdmin)
            ->postJson('/api/customers', ['name' => 'Fabrikam'])
            ->assertCreated()
            ->json('data');

        $this->actingAs($superAdmin)
            ->putJson('/api/customers/'.$created['id'], ['name' => 'Fabrikam Ltd'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Fabrikam Ltd');

        $this->actingAs($superAdmin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/suspend')
            ->assertOk();

        $this->assertNotNull($this->otherCustomer->fresh()->suspended);
        $this->assertNotNull(Company::query()->find($this->otherCompany->id));
        $this->assertNotNull(User::query()->find($this->foreignMember->id));

        $this->actingAs($superAdmin)
            ->postJson('/api/customers/'.$this->otherCustomer->id.'/unsuspend')
            ->assertOk();

        $this->assertNull($this->otherCustomer->fresh()->suspended);
    }

    public function test_validation_follows_the_requested_locale(): void
    {
        $this->actingAs($this->admin)
            ->postJson('/api/companies', [], ['X-Locale' => 'tr'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'ad alanı zorunludur.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(RoleEnum $role, Company $company, array $attributes = []): User
    {
        $user = User::factory()->for($company)->create($attributes);
        $user->assignRole(Role::findByName($role->value));

        return $user;
    }
}
