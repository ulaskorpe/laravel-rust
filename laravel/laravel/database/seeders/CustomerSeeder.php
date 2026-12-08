<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    private const CUSTOMER_COUNT = 3;

    private const COMPANIES_PER_CUSTOMER = 2;

    private const ADMINS_PER_COMPANY = 3;

    /**
     * Seed customers, their companies, and each company's users.
     */
    public function run(): void
    {
        Customer::factory(self::CUSTOMER_COUNT)
            ->create()
            ->each(function (Customer $customer): void {
                Company::factory(self::COMPANIES_PER_CUSTOMER)
                    ->for($customer)
                    ->create()
                    ->each(fn (Company $company) => $this->seedCompanyUsers($company));
            });
    }

    private function seedCompanyUsers(Company $company): void
    {
        User::factory(self::ADMINS_PER_COMPANY)
            ->for($company)
            ->create()
            ->each(fn (User $user) => $user->assignRole(Role::Admin));

        User::factory(random_int(30, 40))
            ->for($company)
            ->create()
            ->each(fn (User $user) => $user->assignRole(Role::User));
    }
}
