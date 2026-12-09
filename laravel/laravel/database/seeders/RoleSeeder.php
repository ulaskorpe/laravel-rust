<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's roles and their permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(PermissionEnum::cases())
            ->map(fn (PermissionEnum $permission): PermissionModel => PermissionModel::findOrCreate($permission->value));

        $viewOnly = $permissions->filter(
            fn (PermissionModel $permission): bool => str_ends_with($permission->name, '.view'),
        );

        foreach (RoleEnum::cases() as $role) {
            Role::findOrCreate($role->value);
        }

        $adminPermissions = $permissions->reject(
            fn (PermissionModel $permission): bool => $permission->name === PermissionEnum::CustomersManage->value,
        );

        Role::findByName(RoleEnum::SuperAdmin->value)->syncPermissions($permissions);
        Role::findByName(RoleEnum::Admin->value)->syncPermissions($adminPermissions);
        Role::findByName(RoleEnum::User->value)->syncPermissions($viewOnly);
    }
}
