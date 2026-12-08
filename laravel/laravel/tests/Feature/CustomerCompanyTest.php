<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_owns_companies_and_their_users(): void
    {
        $customer = Customer::factory()->create();
        $company = Company::factory()->for($customer)->create();
        $user = User::factory()->for($company)->create();

        $this->assertTrue($customer->companies()->whereKey($company->id)->exists());
        $this->assertTrue($company->users()->whereKey($user->id)->exists());
        $this->assertSame($customer->id, $user->company->customer->id);
    }

    public function test_super_admin_is_outside_the_customer_tenant(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(UserSeeder::class);

        $superAdmin = User::query()->where('email', 'ulaskorpe@gmail.com')->first();

        $this->assertNotNull($superAdmin);
        $this->assertNull($superAdmin->company_id);
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse($superAdmin->hasRole(RoleEnum::Admin));
    }
}
