<?php

namespace Tests\Concerns;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Spatie\Permission\Models\Role;

/**
 * Two customers: Northwind (East and West companies) and Contoso (HQ).
 */
trait CreatesTenants
{
    protected Customer $customer;

    protected Company $company;

    protected Company $siblingCompany;

    protected Customer $otherCustomer;

    protected Company $otherCompany;

    protected User $superAdmin;

    protected User $admin;

    protected User $member;

    protected User $siblingMember;

    protected User $foreignMember;

    protected function createTenants(): void
    {
        $this->seed(RoleSeeder::class);

        $this->customer = Customer::factory()->create(['name' => 'Northwind']);
        $this->company = Company::factory()->for($this->customer)->create(['name' => 'Northwind East']);
        $this->siblingCompany = Company::factory()->for($this->customer)->create(['name' => 'Northwind West']);
        $this->otherCustomer = Customer::factory()->create(['name' => 'Contoso']);
        $this->otherCompany = Company::factory()->for($this->otherCustomer)->create(['name' => 'Contoso HQ']);

        $this->superAdmin = User::factory()->create(['company_id' => null, 'name' => 'Root', 'email' => 'root@example.test']);
        $this->superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));

        $this->admin = $this->userWithRole(RoleEnum::Admin, $this->company, ['name' => 'Ada Admin', 'email' => 'ada@northwind.test']);
        $this->member = $this->userWithRole(RoleEnum::User, $this->company, ['name' => 'Mia Member', 'email' => 'mia@northwind.test']);
        $this->siblingMember = $this->userWithRole(RoleEnum::User, $this->siblingCompany, ['name' => 'Wes West', 'email' => 'wes@northwind.test']);
        $this->foreignMember = $this->userWithRole(RoleEnum::User, $this->otherCompany, ['name' => 'Cora Contoso', 'email' => 'cora@contoso.test']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithRole(RoleEnum $role, ?Company $company = null, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['company_id' => $company?->id], $attributes));
        $user->assignRole(Role::findByName($role->value));

        return $user;
    }
}
