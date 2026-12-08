<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the super-admin. This account is not attached to a customer or company.
     */
    public function run(): void
    {
        $superAdmin = User::query()->updateOrCreate(
            ['email' => 'ulaskorpe@gmail.com'],
            [
                'company_id' => null,
                'name' => 'Super Admin',
                'email_verified_at' => now(),
                'password' => '123123',
            ],
        );

        $superAdmin->assignRole(Role::SuperAdmin);
    }
}
